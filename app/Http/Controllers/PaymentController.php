<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\Payment;
use App\Services\ActivityLogService;
use App\Services\FinanceService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly FinanceService $financeService,
        private readonly ActivityLogService $activityLogService
    ) {}

    public function receivables(Request $request): View
    {
        $period = (string) $request->query('period', now()->format('Y-m'));
        $tab = (string) $request->query('tab', 'unpaid'); // unpaid | paid | all
        $paymentStatusFilter = (string) $request->query('payment_status', '');
        $selectedJobId = $request->query('job_id');
        $bounds = Format::resolvePeriod($period);

        $summary = $this->financeService->summarizePeriod($period);
        $allJobs = $this->financeService->getReportableJobs($period, false);

        $unpaidJobs = $allJobs->filter(static fn (Job $j): bool => $j->remainingBalance() > 0)->values();
        $paidJobs = $allJobs->filter(static fn (Job $j): bool => $j->remainingBalance() === 0 && $j->transaction_amount > 0)->values();

        $displayedJobs = match ($tab) {
            'paid' => $paidJobs,
            'all' => $allJobs,
            default => $unpaidJobs,
        };

        if ($paymentStatusFilter !== '') {
            $displayedJobs = $displayedJobs->filter(static fn (Job $j): bool => $j->paymentStatus() === $paymentStatusFilter)->values();
        }

        $selectedJob = $selectedJobId
            ? $allJobs->firstWhere('id', (int) $selectedJobId)
            : ($unpaidJobs->first() ?? $allJobs->first());

        if ($selectedJob) {
            $selectedJob->load(['client', 'payments' => static fn ($q) => $q->orderBy('payment_date')->orderBy('id')]);
        }

        return view('finance.receivables', [
            'period' => $bounds['period'],
            'periodLabel' => $bounds['label'],
            'tab' => $tab,
            'paymentStatusFilter' => $paymentStatusFilter,
            'summary' => $summary,
            'displayedJobs' => $displayedJobs,
            'unpaidCount' => $unpaidJobs->count(),
            'paidCount' => $paidJobs->count(),
            'selectedJob' => $selectedJob,
            'allJobs' => $allJobs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403, 'Hanya Owner yang dapat mencatat pembayaran.');
        }

        $validated = $request->validate([
            'job_id' => ['required', 'integer', 'exists:jobs,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'string'],
            'payment_stage' => ['nullable', 'string', 'max:60'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'verification_status' => ['nullable', Rule::in(Payment::VERIFICATION_STATUSES)],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'confirm_overpayment' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $amount = Format::parseCurrency($validated['amount']);
        if ($amount <= 0) {
            return back()->withErrors(['amount' => 'Nominal pembayaran harus lebih dari Rp0.'])->withInput();
        }

        $job = Job::query()->with(['client', 'payments'])->findOrFail($validated['job_id']);
        $remaining = $job->remainingBalance();

        if ($amount > $remaining && ! $request->boolean('confirm_overpayment')) {
            return back()
                ->withErrors([
                    'amount' => 'Nominal pembayaran ('.Format::rupiah($amount).') melebihi sisa tagihan ('.Format::rupiah($remaining).'). Centang konfirmasi kelebihan bayar untuk melanjutkan.',
                ])
                ->withInput();
        }

        DB::transaction(function () use ($validated, $amount, $job, $request): void {
            $proofPath = null;
            if ($request->hasFile('proof')) {
                $proofPath = $request->file('proof')->store('proofs/payments', 'local');
            }

            $seq = (int) Payment::withTrashed()->max('id') + 1;
            $stage = ($validated['payment_stage'] ?? null) ?: ($job->payments->isEmpty() ? 'DP pertama' : 'Pembayaran tahap '.($job->payments->count() + 1));

            $payment = Payment::query()->create([
                'payment_code' => 'PAY-'.now()->format('ym').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'job_id' => $job->id,
                'client_id' => $job->client_id,
                'payment_date' => $validated['payment_date'],
                'amount' => $amount,
                'payment_stage' => $stage,
                'method' => $validated['method'],
                'proof_path' => $proofPath,
                'verification_status' => $validated['verification_status'] ?? 'Terverifikasi',
                'is_overpayment_confirmed' => $request->boolean('confirm_overpayment'),
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            $this->activityLogService->log(
                'payment_recorded',
                'Piutang',
                "Pembayaran diterima · {$job->client->name} · ".Format::rupiah($amount),
                $payment,
                null,
                ['amount' => $amount, 'stage' => $stage]
            );
        });

        return back()->with('success', 'Pembayaran berhasil dicatat dan sisa tagihan diperbarui.');
    }

    public function update(Request $request, Payment $payment): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403, 'Hanya Owner yang dapat mengoreksi pembayaran.');
        }

        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'string'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'verification_status' => ['required', Rule::in(Payment::VERIFICATION_STATUSES)],
            'notes' => ['required', 'string'],
        ]);

        $newAmount = Format::parseCurrency($validated['amount']);
        $oldValues = [
            'amount' => $payment->amount,
            'payment_date' => $payment->payment_date?->toDateString(),
            'verification_status' => $payment->verification_status,
        ];

        $payment->update([
            'payment_date' => $validated['payment_date'],
            'amount' => $newAmount,
            'method' => $validated['method'],
            'verification_status' => $validated['verification_status'],
            'notes' => $validated['notes'],
        ]);

        $this->activityLogService->log(
            'payment_corrected',
            'Piutang',
            "Koreksi pembayaran {$payment->payment_code}: ".Format::rupiah($oldValues['amount']).' → '.Format::rupiah($newAmount),
            $payment,
            $oldValues,
            ['amount' => $newAmount, 'verification_status' => $validated['verification_status'], 'notes' => $validated['notes']]
        );

        return back()->with('success', 'Koreksi pembayaran tersimpan dan tercatat dalam audit log.');
    }

    public function downloadProof(Payment $payment): BinaryFileResponse
    {
        if (! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            abort(404, 'Bukti pembayaran belum diunggah.');
        }

        return response()->file(Storage::disk('local')->path($payment->proof_path));
    }
}
