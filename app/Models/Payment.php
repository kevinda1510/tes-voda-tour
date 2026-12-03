<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;

    public const METHODS = [
        'Transfer Bank',
        'Cash',
        'Metode Lainnya',
    ];

    public const VERIFICATION_STATUSES = [
        'Menunggu Verifikasi',
        'Terverifikasi',
        'Ditolak',
    ];

    protected $fillable = [
        'payment_code',
        'job_id',
        'client_id',
        'payment_date',
        'amount',
        'payment_stage',
        'method',
        'proof_path',
        'verification_status',
        'is_overpayment_confirmed',
        'notes',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'integer',
            'is_overpayment_confirmed' => 'boolean',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
