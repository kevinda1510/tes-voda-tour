<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prospect extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'Lead Baru',
        'Follow-up',
        'Penawaran',
        'Closing',
        'Batal',
    ];

    public const PRODUCT_ORIGINS = [
        'Vodatrip',
        'Profesional Indonesia',
    ];

    protected $fillable = [
        'inquiry_date',
        'recorded_by',
        'lead_source',
        'name',
        'whatsapp',
        'thread',
        'instagram',
        'facebook',
        'city',
        'product_origin',
        'needs',
        'estimated_amount',
        'status',
        'lost_reason',
        'last_follow_up',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inquiry_date' => 'date',
            'last_follow_up' => 'date',
            'estimated_amount' => 'integer',
        ];
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
