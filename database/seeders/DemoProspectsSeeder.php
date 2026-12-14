<?php

namespace Database\Seeders;

use App\Models\Prospect;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoProspectsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Data prospek demo hanya boleh dibuat di environment lokal atau testing.');
        }

        $staff = User::query()
            ->where('is_active', true)
            ->whereHas('role', static fn ($query) => $query->where('slug', 'staff'))
            ->orderBy('id')
            ->first();

        if (! $staff) {
            throw new RuntimeException('Tidak ada akun karyawan aktif untuk dicatat sebagai pencatat prospek demo.');
        }

        $prospects = [
            ['2026-11-18', '[DEMO] Arunika Event Studio', 'Instagram', 'Bandung', 'Vodatrip', 'Dokumentasi gathering internal', 18000000, 'Lead Baru', null, null],
            ['2026-11-20', '[DEMO] Cakrawala Kreatif', 'Referral', 'Jakarta', 'Profesional Indonesia', 'Fotografi produk dan video promosi', 12500000, 'Follow-up', null, '2026-12-08'],
            ['2026-11-22', '[DEMO] Nusa Rasa Group', 'WhatsApp', 'Bogor', 'Vodatrip', 'Paket outing perusahaan', 32000000, 'Penawaran', null, '2026-12-10'],
            ['2026-11-24', '[DEMO] Langit Biru Organizer', 'Website', 'Bandung', 'Profesional Indonesia', 'Videografi acara tahunan', 22000000, 'Closing', null, '2026-12-09'],
            ['2026-11-26', '[DEMO] Pijar Teknologi', 'Threads', 'Depok', 'Vodatrip', 'Team building satu hari', 15000000, 'Batal', 'Jadwal acara berubah', '2026-12-01'],
            ['2026-11-28', '[DEMO] Karsa Properti', 'Instagram', 'Jakarta', 'Profesional Indonesia', 'Foto dan video listing properti', 9500000, 'Follow-up', null, '2026-12-11'],
            ['2026-11-30', '[DEMO] Bumi Sejuk Resort', 'Referral', 'Lembang', 'Vodatrip', 'Dokumentasi kegiatan resort', 27500000, 'Penawaran', null, '2026-12-10'],
            ['2026-12-01', '[DEMO] Sora Edukasi', 'Facebook', 'Bandung', 'Profesional Indonesia', 'Dokumentasi wisuda sekolah', 14000000, 'Lead Baru', null, null],
            ['2026-12-02', '[DEMO] Reka Medika', 'Website', 'Bekasi', 'Vodatrip', 'Family gathering kantor', 24000000, 'Closing', null, '2026-12-10'],
            ['2026-12-02', '[DEMO] Puspa Fashion House', 'Instagram', 'Jakarta', 'Profesional Indonesia', 'Katalog foto koleksi baru', 11000000, 'Batal', 'Anggaran belum tersedia', '2026-12-05'],
            ['2026-12-03', '[DEMO] Tirta Energi', 'WhatsApp', 'Cirebon', 'Vodatrip', 'Paket wisata tim regional', 38000000, 'Follow-up', null, '2026-12-11'],
            ['2026-12-04', '[DEMO] Awan Digital', 'Threads', 'Tangerang', 'Profesional Indonesia', 'Video profil perusahaan', 20000000, 'Penawaran', null, '2026-12-10'],
            ['2026-12-05', '[DEMO] Pelita Komunitas', 'Referral', 'Garut', 'Vodatrip', 'Wisata komunitas akhir pekan', 12500000, 'Lead Baru', null, null],
            ['2026-12-06', '[DEMO] Rona Hospitality', 'Facebook', 'Bandung', 'Profesional Indonesia', 'Foto interior dan fasilitas hotel', 16500000, 'Closing', null, '2026-12-10'],
            ['2026-12-07', '[DEMO] Delta Logistik', 'Website', 'Karawang', 'Vodatrip', 'Outing dan aktivitas tim', 29000000, 'Batal', 'Memilih jadwal lain', '2026-12-09'],
            ['2026-12-08', '[DEMO] Senja Wedding', 'Instagram', 'Sukabumi', 'Profesional Indonesia', 'Paket foto dan video pernikahan', 24000000, 'Follow-up', null, '2026-12-11'],
            ['2026-12-09', '[DEMO] Kawan Sehat', 'WhatsApp', 'Bandung', 'Vodatrip', 'Paket rekreasi komunitas', 17500000, 'Penawaran', null, '2026-12-11'],
            ['2026-12-10', '[DEMO] Mahoni Konsultan', 'Referral', 'Jakarta', 'Profesional Indonesia', 'Dokumentasi seminar dan wawancara', 19500000, 'Lead Baru', null, null],
            ['2026-12-10', '[DEMO] Teras Kopi Nusantara', 'Facebook', 'Bogor', 'Vodatrip', 'Gathering tahunan cabang', 21000000, 'Closing', null, '2026-12-11'],
            ['2026-12-11', '[DEMO] Rakit Inovasi', 'Website', 'Yogyakarta', 'Profesional Indonesia', 'Video peluncuran produk', 26000000, 'Follow-up', null, '2026-12-11'],
        ];

        DB::transaction(function () use ($prospects, $staff): void {
            foreach ($prospects as [$date, $name, $source, $city, $origin, $needs, $amount, $status, $lostReason, $lastFollowUp]) {
                Prospect::query()->firstOrCreate(
                    ['name' => $name],
                    [
                        'inquiry_date' => $date,
                        'recorded_by' => $staff->id,
                        'lead_source' => $source,
                        'city' => $city,
                        'product_origin' => $origin,
                        'needs' => $needs,
                        'estimated_amount' => $amount,
                        'status' => $status,
                        'lost_reason' => $lostReason,
                        'last_follow_up' => $lastFollowUp,
                        'notes' => 'Data demo sintetis. Bukan data klien aktual.',
                    ]
                );
            }
        });
    }
}
