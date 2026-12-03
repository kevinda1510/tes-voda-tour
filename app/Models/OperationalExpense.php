<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperationalExpense extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'Transportasi',
        'Akomodasi',
        'Konsumsi',
        'Sewa Kendaraan',
        'Peralatan',
        'Operasional Lainnya',
    ];

    protected $fillable = [
        'expense_code',
        'job_id',
        'client_id',
        'expense_date',
        'name',
        'category',
        'amount',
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
            'expense_date' => 'date',
            'amount' => 'integer',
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
