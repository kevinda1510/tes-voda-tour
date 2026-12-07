<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    public const PRIORITIES = [
        'Tinggi',
        'Sedang',
        'Rendah',
    ];

    public const STATUSES = [
        'Belum Diproses',
        'Sedang Diproses',
        'Selesai',
    ];

    protected $fillable = [
        'task_code',
        'job_id',
        'title',
        'description',
        'priority',
        'status',
        'progress_percent',
        'due_date',
        'completed_at',
        'accepted_at',
        'notes',
        'is_archived',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'progress_percent' => 'integer',
            'is_archived' => 'boolean',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_assignments')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class);
    }

    public function isOverdue(?CarbonInterface $referenceDate = null): bool
    {
        if (! $this->due_date || $this->status === 'Selesai') {
            return false;
        }

        $today = ($referenceDate ?? now())->copy()->startOfDay();

        return $this->due_date->copy()->startOfDay()->lt($today);
    }

    public function primaryPicNames(): string
    {
        $names = $this->assignees->pluck('name')->values();

        return $names->isNotEmpty() ? $names->implode(', ') : '-';
    }
}
