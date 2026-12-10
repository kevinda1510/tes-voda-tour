<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobCrew extends Model
{
    use SoftDeletes;

    protected $table = 'job_crew';

    protected $fillable = [
        'job_id',
        'crew_member_id',
        'position',
        'fee',
        'fee_source',
        'crew_rate_id',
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

    public function crewRate(): BelongsTo
    {
        return $this->belongsTo(CrewRate::class);
    }

    public function paidAmount(): int
    {
        if ($this->relationLoaded('crewPayments')) {
            $netPaid = $this->crewPayments->sum(static fn (CrewPayment $payment): int => match ($payment->type) {
                CrewPayment::TYPE_PAYMENT => (int) $payment->amount,
                CrewPayment::TYPE_REFUND => -((int) $payment->amount),
                default => 0,
            });

            return max(0, (int) $netPaid);
        }

        $netPaid = $this->crewPayments()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount WHEN type = ? THEN -amount ELSE 0 END), 0) AS net_paid',
                [CrewPayment::TYPE_PAYMENT, CrewPayment::TYPE_REFUND]
            )
            ->value('net_paid');

        return max(0, (int) $netPaid);
    }

    public function calculatedPaymentStatus(): string
    {
        $paidAmount = $this->paidAmount();

        return match (true) {
            $paidAmount <= 0 => 'Belum Dibayar',
            $paidAmount < (int) $this->fee => 'Dibayar Sebagian',
            default => 'Lunas',
        };
    }

    public function remainingAmount(): int
    {
        return max(0, (int) $this->fee - $this->paidAmount());
    }

    public function scopeReportable(Builder $query, ?string $period = null): Builder
    {
        $bounds = Format::resolvePeriod($period);

        return $query->whereHas('job', static function (Builder $jobQuery) use ($bounds): void {
            $jobQuery->where('status', '!=', 'Dibatalkan')
                ->when($bounds['start'] && $bounds['end'], static function (Builder $jobQuery) use ($bounds): void {
                    $jobQuery->where('job_date', '>=', $bounds['start']->toDateString())
                        ->where('job_date', '<', $bounds['end']->copy()->addDay()->toDateString());
                });
        });
    }
}
