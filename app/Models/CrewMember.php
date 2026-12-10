<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrewMember extends Model
{
    use SoftDeletes;

    public const POSITIONS = [
        'FG',
        'VG',
        'Pilot Drone',
        'Editor',
        'SDE',
        'Kru Tambahan',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'default_position',
        'phone',
        'email',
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

    public function assignments(): HasMany
    {
        return $this->hasMany(JobCrew::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(CrewRate::class);
    }
}
