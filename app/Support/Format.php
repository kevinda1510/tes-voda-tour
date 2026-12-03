<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class Format
{
    public static function rupiah(int|float|null $amount): string
    {
        $value = (int) round((float) ($amount ?? 0));
        $prefix = $value < 0 ? '-Rp' : 'Rp';

        return $prefix.number_format(abs($value), 0, ',', '.');
    }

    public static function percent(float|int|null $value, int $decimals = 2): string
    {
        return number_format((float) ($value ?? 0), $decimals, ',', '.').'%';
    }

    public static function dateId(CarbonInterface|string|null $date, string $format = 'd M Y'): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $carbon = $date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date);
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $fullMonths = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $days = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];

        return match ($format) {
            'full' => $days[$carbon->dayOfWeek].', '.$carbon->format('d').' '.$fullMonths[$carbon->month].' '.$carbon->format('Y'),
            'month_year' => $fullMonths[$carbon->month].' '.$carbon->format('Y'),
            'short_day' => $carbon->format('d').' '.$months[$carbon->month],
            default => $carbon->format('d').' '.$months[$carbon->month].' '.$carbon->format('Y'),
        };
    }

    public static function parseCurrency(mixed $input): int
    {
        if (is_int($input) || is_float($input)) {
            return max(0, (int) round((float) $input));
        }

        $clean = preg_replace('/[^\d]/', '', (string) $input) ?? '0';

        return (int) ($clean === '' ? 0 : $clean);
    }

    /**
     * @return array{period: string, start: Carbon|null, end: Carbon|null, label: string}
     */
    public static function resolvePeriod(?string $period): array
    {
        $period = $period ?: '2026-11';

        if ($period === 'all') {
            return [
                'period' => 'all',
                'start' => null,
                'end' => null,
                'label' => 'Semua Periode',
            ];
        }

        if (preg_match('/^\d{4}-\d{2}$/', $period) === 1) {
            $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            return [
                'period' => $period,
                'start' => $start,
                'end' => $end,
                'label' => self::dateId($start, 'month_year'),
            ];
        }

        $start = Carbon::create(2026, 11, 1)->startOfMonth();

        return [
            'period' => '2026-11',
            'start' => $start,
            'end' => $start->copy()->endOfMonth(),
            'label' => 'November 2026',
        ];
    }
}
