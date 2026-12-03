<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'client_code',
        'name',
        'whatsapp',
        'email',
        'city',
        'address',
        'lead_source',
        'lead_type',
        'notes',
    ];

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function followups(): HasMany
    {
        return $this->hasMany(LeadFollowup::class);
    }

    public function maskedWhatsapp(): string
    {
        if (! $this->whatsapp) {
            return '-';
        }

        $digits = preg_replace('/\D+/', '', $this->whatsapp) ?? '';
        if (strlen($digits) < 6) {
            return $this->whatsapp;
        }

        return substr($digits, 0, 2).'•• •••• '.substr($digits, -4);
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        if (! $this->whatsapp) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $this->whatsapp) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        $url = 'https://wa.me/'.$digits;
        if ($message !== null && $message !== '') {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }
}
