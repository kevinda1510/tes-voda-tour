<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrewPayment extends Model
{
    protected $fillable = [
        'job_crew_id',
        'amount',
        'paid_date',
        'method',
        'proof_path',
        'notes',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_date' => 'date',
        ];
    }

    public function jobCrew(): BelongsTo
    {
        return $this->belongsTo(JobCrew::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
