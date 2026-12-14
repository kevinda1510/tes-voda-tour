<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Job extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'Dokumentasi Gathering',
        'Dokumentasi Seminar',
        'Dokumentasi Event',
        'Dokumentasi Travel',
        'Wedding',
        'Sewa VR',
        'Sewa Drone',
        'Videografi',
        'Fotografi',
        'Mapping',
        'Lainnya',
    ];

    public const STATUSES = [
        'Terjadwal',
        'Berjalan',
        'Selesai',
        'Dibatalkan',
        'Edit belum selesai',
        'Follow Up',
        'Nunggu DP',
    ];

    public const PREPARATION_STATUSES = [
        'Selesai',
        'Semua Siap',
        'Belum Ploting Kru',
        'Dibatalkan',
    ];

    protected $fillable = [
        'job_code',
        'client_id',
        'title',
        'job_type',
        'job_date',
        'start_time',
        'end_time',
        'city',
        'location',
        'needs_detail',
        'transaction_amount',
        'status',
        'preparation_status',
        'cancellation_reason',
        'editing_notes',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'job_date' => 'date',
            'transaction_amount' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function crewAssignments(): HasMany
    {
        return $this->hasMany(JobCrew::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function operationalExpenses(): HasMany
    {
        return $this->hasMany(OperationalExpense::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(JobStatusHistory::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function totalPaid(): int
    {
        if ($this->relationLoaded('payments')) {
            return (int) $this->payments
                ->where('verification_status', '!=', 'Ditolak')
                ->sum('amount');
        }

        return (int) $this->payments()
            ->where('verification_status', '!=', 'Ditolak')
            ->sum('amount');
    }

    public function remainingBalance(): int
    {
        if ($this->status === 'Dibatalkan') {
            return 0;
        }

        return max(0, (int) $this->transaction_amount - $this->totalPaid());
    }

    public function effectiveRevenue(): int
    {
        return $this->status === 'Dibatalkan'
            ? $this->totalPaid()
            : (int) $this->transaction_amount;
    }

    public function paymentStatus(): string
    {
        if ($this->status === 'Dibatalkan') {
            return 'Dibatalkan';
        }

        $paid = $this->totalPaid();
        $total = (int) $this->transaction_amount;

        if ($paid <= 0) {
            return 'Belum Dibayar';
        }

        if ($paid >= $total && $total > 0) {
            return 'Lunas';
        }

        $count = $this->relationLoaded('payments')
            ? $this->payments->where('verification_status', '!=', 'Ditolak')->count()
            : $this->payments()->where('verification_status', '!=', 'Ditolak')->count();

        return $count === 1 ? 'DP' : 'Dibayar Sebagian';
    }

    public function totalCrewCost(): int
    {
        if ($this->relationLoaded('crewAssignments')) {
            return (int) $this->crewAssignments->sum('fee');
        }

        return (int) $this->crewAssignments()->sum('fee');
    }

    public function totalOperationalCost(): int
    {
        if ($this->relationLoaded('operationalExpenses')) {
            return (int) $this->operationalExpenses->sum('amount');
        }

        return (int) $this->operationalExpenses()->sum('amount');
    }

    public function totalCost(): int
    {
        return $this->totalCrewCost() + $this->totalOperationalCost();
    }

    public function netProfit(): int
    {
        if ($this->status === 'Dibatalkan') {
            return max(0, $this->totalPaid() - $this->totalCost());
        }

        return (int) $this->transaction_amount - $this->totalCost();
    }

    public function receivedNetProfit(): int
    {
        $netProfit = $this->netProfit();
        if ($netProfit < 0) {
            return $netProfit;
        }

        $totalPaid = $this->totalPaid();

        return $totalPaid > 0 ? $totalPaid - $this->totalCost() : 0;
    }

    public function profitMargin(): float
    {
        $baseAmount = $this->status === 'Dibatalkan'
            ? $this->totalPaid()
            : (int) $this->transaction_amount;

        if ($baseAmount <= 0) {
            return 0.0;
        }

        return round(($this->netProfit() / $baseAmount) * 100, 2);
    }

    public function crewNamesSummary(): string
    {
        $names = $this->crewAssignments
            ->map(static fn (JobCrew $assignment): ?string => $assignment->crewMember?->name)
            ->filter()
            ->unique()
            ->values();

        return $names->isNotEmpty() ? $names->implode(', ') : '-';
    }
}
