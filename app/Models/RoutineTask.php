<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class RoutineTask extends Model
{
    use SoftDeletes;

    public const ACTIVE_DAYS = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
        'Minggu',
    ];

    protected $fillable = [
        'name',
        'user_id',
        'frequency',
        'active_days',
        'due_time',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dailyChecklists(): HasMany
    {
        return $this->hasMany(DailyChecklist::class);
    }

    /**
     * @return array<int, string>
     */
    public function activeDayNames(): array
    {
        $value = trim($this->active_days);
        if ($value === '') {
            return [];
        }

        if (str_contains($value, '-')) {
            $parts = array_map('trim', explode('-', $value));
            $start = array_search($parts[0] ?? '', self::ACTIVE_DAYS, true);
            $end = array_search($parts[1] ?? '', self::ACTIVE_DAYS, true);

            if ($start !== false && $end !== false) {
                $direction = $start <= $end ? 1 : -1;
                $names = [];
                for ($i = $start; $direction > 0 ? $i <= $end : $i >= $end; $i += $direction) {
                    $names[] = self::ACTIVE_DAYS[$i];
                }

                return $names;
            }
        }

        $names = array_map('trim', preg_split('/[,|]/', $value) ?: []);

        return array_values(array_intersect(self::ACTIVE_DAYS, $names));
    }

    public function isActiveOn(string $date): bool
    {
        $dayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
        $dayName = $dayNames[Carbon::parse($date)->dayOfWeekIso] ?? null;

        return $dayName !== null && in_array($dayName, $this->activeDayNames(), true);
    }
}
