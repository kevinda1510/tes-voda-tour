<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Job;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientImportService
{
    public const REQUIRED_HEADERS = [
        'nama_klien',
        'whatsapp',
        'email',
        'kota',
        'jenis_pekerjaan',
        'tanggal_pekerjaan',
        'nominal_transaksi',
        'lokasi_spesifik',
        'sumber_leads',
        'tipe_leads',
        'rincian_kebutuhan',
        'status',
    ];

    public function __construct(private readonly ActivityLogService $activityLogService)
    {
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import Klien');

        foreach (self::REQUIRED_HEADERS as $idx => $header) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($col.'1', $header);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->getStyle('A1:L1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '12334F']],
        ]);

        $sample = [
            'PT Samudera Wisata',
            '081234567890',
            'halo@samuderawisata.id',
            'Bandung',
            'Dokumentasi Gathering',
            '2026-12-20',
            '15000000',
            'Lembang Highland',
            'Instagram',
            'Inbound',
            'Foto, video, drone',
            'Penawaran',
        ];
        foreach ($sample as $idx => $val) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($col.'2', $val);
        }

        return response()->streamDownload(static function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template-import-klien-vodatrip.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{
     *   valid: bool,
     *   missing_columns: array<int, string>,
     *   rows: array<int, array<string, mixed>>,
     *   valid_count: int,
     *   error_count: int
     * }
     */
    public function parseAndValidate(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, true, false);

        if (count($rawRows) < 2) {
            return [
                'valid' => false,
                'missing_columns' => self::REQUIRED_HEADERS,
                'rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
            ];
        }

        $headers = array_map(static fn ($h): string => strtolower(trim((string) $h)), $rawRows[0]);
        $required = ['nama_klien', 'jenis_pekerjaan', 'tanggal_pekerjaan', 'nominal_transaksi'];
        $missing = array_values(array_diff($required, $headers));

        if (! empty($missing)) {
            return [
                'valid' => false,
                'missing_columns' => $missing,
                'rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
            ];
        }

        $headerIndex = array_flip($headers);
        $parsedRows = [];
        $seenInFile = [];
        $validCount = 0;
        $errorCount = 0;

        foreach (array_slice($rawRows, 1) as $offset => $rawRow) {
            $lineNumber = $offset + 2;
            $get = static fn (string $key): string => isset($headerIndex[$key]) ? trim((string) ($rawRow[$headerIndex[$key]] ?? '')) : '';

            // Skip completely empty rows
            if (implode('', array_map('strval', $rawRow)) === '') {
                continue;
            }

            $errors = [];
            $name = $get('nama_klien');
            $whatsapp = $get('whatsapp');
            $email = $get('email');
            $city = $get('kota');
            $jobType = $get('jenis_pekerjaan') ?: 'Lainnya';
            $rawDate = $get('tanggal_pekerjaan');
            $amount = Format::parseCurrency($get('nominal_transaksi'));
            $location = $get('lokasi_spesifik');
            $leadSource = $get('sumber_leads') ?: 'Lainnya';
            $leadType = $get('tipe_leads') ?: 'Inbound';
            $needs = $get('rincian_kebutuhan');
            $status = $get('status') ?: 'Penawaran';

            if ($name === '') {
                $errors[] = 'Nama klien wajib diisi';
            }
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format email tidak valid';
            }

            $parsedDate = null;
            if ($rawDate === '') {
                $errors[] = 'Tanggal pekerjaan wajib diisi';
            } else {
                try {
                    $parsedDate = Carbon::parse($rawDate)->toDateString();
                } catch (\Throwable) {
                    $errors[] = 'Format tanggal tidak valid';
                }
            }

            if (! in_array($status, Job::STATUSES, true)) {
                $errors[] = 'Status pekerjaan tidak dikenali';
            }

            // Duplicate check (DB + in-file)
            $dupKey = strtolower($name).'|'.($parsedDate ?? '').'|'.strtolower($jobType);
            if (isset($seenInFile[$dupKey])) {
                $errors[] = 'Duplikat dalam file (baris '.$seenInFile[$dupKey].')';
            } else {
                $seenInFile[$dupKey] = $lineNumber;
            }

            if ($name !== '' && $parsedDate !== null) {
                $exists = Job::query()
                    ->whereDate('job_date', $parsedDate)
                    ->where('job_type', $jobType)
                    ->whereHas('client', static fn ($q) => $q->whereRaw('LOWER(name) = ?', [strtolower($name)]))
                    ->exists();
                if ($exists) {
                    $errors[] = 'Data pekerjaan klien pada tanggal & jenis ini sudah ada';
                }
            }

            $isRowValid = empty($errors);
            if ($isRowValid) {
                $validCount++;
            } else {
                $errorCount++;
            }

            $parsedRows[] = [
                'line' => $lineNumber,
                'valid' => $isRowValid,
                'errors' => $errors,
                'data' => [
                    'name' => $name,
                    'whatsapp' => $whatsapp,
                    'email' => $email,
                    'city' => $city,
                    'job_type' => $jobType,
                    'job_date' => $parsedDate,
                    'transaction_amount' => $amount,
                    'location' => $location,
                    'lead_source' => $leadSource,
                    'lead_type' => $leadType,
                    'needs_detail' => $needs,
                    'status' => $status,
                ],
            ];
        }

        return [
            'valid' => $errorCount === 0 && $validCount > 0,
            'missing_columns' => [],
            'rows' => $parsedRows,
            'valid_count' => $validCount,
            'error_count' => $errorCount,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function commitImport(array $rows): int
    {
        $validRows = array_values(array_filter($rows, static fn (array $r): bool => (bool) ($r['valid'] ?? false)));
        if (empty($validRows)) {
            return 0;
        }

        $imported = 0;

        DB::transaction(function () use ($validRows, &$imported): void {
            foreach ($validRows as $item) {
                $d = $item['data'];
                $client = Client::query()
                    ->whereRaw('LOWER(name) = ?', [strtolower((string) $d['name'])])
                    ->first();

                if (! $client) {
                    $nextClientSeq = (int) Client::withTrashed()->max('id') + 1;
                    $client = Client::query()->create([
                        'client_code' => 'CL-'.now()->format('ym').'-'.str_pad((string) $nextClientSeq, 3, '0', STR_PAD_LEFT),
                        'name' => $d['name'],
                        'whatsapp' => $d['whatsapp'] ?: null,
                        'email' => $d['email'] ?: null,
                        'city' => $d['city'] ?: null,
                        'lead_source' => $d['lead_source'] ?: 'Lainnya',
                        'lead_type' => $d['lead_type'] ?: 'Inbound',
                    ]);
                }

                $nextJobSeq = (int) Job::withTrashed()->max('id') + 1;
                $datePart = Carbon::parse($d['job_date'])->format('ym');
                Job::query()->create([
                    'job_code' => 'VT-'.$datePart.'-'.str_pad((string) $nextJobSeq, 3, '0', STR_PAD_LEFT),
                    'client_id' => $client->id,
                    'title' => $d['name'].' · '.$d['job_type'],
                    'job_type' => $d['job_type'],
                    'job_date' => $d['job_date'],
                    'city' => $d['city'] ?: null,
                    'location' => $d['location'] ?: null,
                    'needs_detail' => $d['needs_detail'] ?: null,
                    'transaction_amount' => (int) $d['transaction_amount'],
                    'status' => $d['status'],
                    'preparation_status' => 'Belum Disiapkan',
                    'created_by' => Auth::id(),
                ]);

                $imported++;
            }

            $this->activityLogService->log(
                'clients_imported',
                'Database Klien',
                "Import Excel berhasil: {$imported} data pekerjaan klien ditambahkan."
            );
        });

        return $imported;
    }
}
