<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadFollowup extends Model
{
    public const COLUMNS = [
        'Perlu dihubungi',
        'Menunggu respons',
        'Tindak lanjut selesai',
    ];

    protected $fillable = [
        'lead_id',
        'client_id',
        'user_id',
        'scheduled_at',
        'status',
        'priority',
        'board_column',
        'notes',
        'result',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contactName(): string
    {
        return $this->lead?->name ?? $this->client?->name ?? 'Prospek';
    }

    public function topic(): string
    {
        return $this->lead?->needs ?? $this->notes;
    }

    public function whatsappUrl(): ?string
    {
        return $this->lead?->whatsappUrl() ?? $this->client?->whatsappUrl();
    }
}
