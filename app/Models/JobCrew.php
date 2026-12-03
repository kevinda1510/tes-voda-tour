<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobCrew extends Model
{
    protected $table = 'job_crew';

    protected $fillable = [
        'job_id',
        'crew_member_id',
        'position',
        'fee',
        'assigned_date',
        'payment_status',
        'paid_at',
        'proof_path',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fee' => 'integer',
            'assigned_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function crewMember(): BelongsTo
    {
        return $this->belongsTo(CrewMember::class);
    }

    public function crewPayments(): HasMany
    {
        return $this->hasMany(CrewPayment::class);
    }
}
