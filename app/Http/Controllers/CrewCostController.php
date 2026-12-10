<?php

namespace App\Http\Controllers;

use App\Models\CrewMember;
use App\Models\CrewPayment;
use App\Models\Job;
use App\Models\JobCrew;
use App\Services\CrewAssignmentService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CrewCostController extends Controller
{
    public function __construct(private readonly CrewAssignmentService $crewAssignmentService) {}

    public function index(Request $request): View
    {
        $period = (string) $request->query('period', now()->format('Y-m'));
        $position = (string) $request->query('position', '');
        $paymentStatus = (string) $request->query('payment_status', '');
        $search = trim((string) $request->query('search', ''));
        $bounds = Format::resolvePeriod($period);
        $periodOptions = collect(['2026-11', '2026-12', now()->format('Y-m'), $bounds['period']])
            ->filter(static fn (string $periodOption): bool => preg_match('/^\d{4}-\d{2}$/', $periodOption) === 1)
            ->unique()
            ->sortDesc()
            ->mapWithKeys(static fn (string $periodOption): array => [
                $periodOption => Format::resolvePeriod($periodOption)['label'],
            ]);

        $baseQuery = JobCrew::query()
            ->reportable($bounds['period'])
            ->with(['job.client', 'crewMember', 'crewPayments']);

        $allForStats = (clone $baseQuery)->get();
        $totalFee = (int) $allForStats->sum('fee');
        $paidFee = (int) $allForStats->sum(static fn (JobCrew $assignment): int => $assignment->paidAmount());
        $unpaidItems = $allForStats->filter(static fn (JobCrew $assignment): bool => $assignment->remainingAmount() > 0);

        $assignments = (clone $baseQuery)
            ->when($position !== '', static fn (Builder $q) => $q->where('position', $position))
            ->when($paymentStatus !== '', static fn (Builder $q) => $q->where('payment_status', $paymentStatus))
            ->when($search !== '', static function (Builder $q) use ($search): void {
                $q->where(static function (Builder $sub) use ($search): void {
                    $sub->whereHas('crewMember', static fn (Builder $cq) => $cq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('job.client', static fn (Builder $jq) => $jq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('id')
            ->orderBy('id')
            ->get();

        $jobs = Job::query()->with('client')->where('status', '!=', 'Dibatalkan')->orderByDesc('job_date')->get();

        return view('finance.crew-costs', [
            'period' => $bounds['period'],
            'periodLabel' => $bounds['label'],
            'periodOptions' => $periodOptions,
            'position' => $position,
            'paymentStatus' => $paymentStatus,
            'search' => $search,
            'assignments' => $assignments,
            'totalFee' => $totalFee,
            'paidFee' => $paidFee,
            'unpaidFee' => max(0, $totalFee - $paidFee),
            'unpaidCount' => $unpaidItems->count(),
            'totalAssignments' => $allForStats->count(),
            'jobsCount' => $allForStats->pluck('job_id')->unique()->count(),
            'positionsCount' => $allForStats->pluck('position')->unique()->count(),
            'jobs' => $jobs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403, 'Hanya Owner yang dapat menambah biaya kru.');
        }

        $validated = $request->validate([
            'job_id' => ['required', 'integer', 'exists:jobs,id'],
            'crew_member_id' => ['nullable', 'integer', 'exists:crew_members,id'],
            'crew_name' => ['required_without:crew_member_id', 'nullable', 'string', 'max:120'],
            'position' => ['required', 'in:'.implode(',', CrewMember::POSITIONS)],
            'assigned_date' => ['required', 'date'],
            'fee' => ['nullable', 'string'],
            'initial_paid' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $fee = filled($validated['fee'] ?? null) ? Format::parseCurrency($validated['fee']) : null;
        $initialPaid = filled($validated['initial_paid'] ?? null) ? Format::parseCurrency($validated['initial_paid']) : null;
        $assignment = DB::transaction(function () use ($validated, $fee, $initialPaid): JobCrew {
            $crewMember = ! empty($validated['crew_member_id'])
                ? CrewMember::query()->findOrFail($validated['crew_member_id'])
                : CrewMember::query()->firstOrCreate(
                    ['name' => trim((string) $validated['crew_name'])],
                    ['default_position' => $validated['position'], 'is_active' => true]
                );

            return $this->crewAssignmentService->assign(
                Job::query()->findOrFail($validated['job_id']),
                $crewMember,
                $validated['position'],
                $fee,
                $initialPaid,
                $validated['notes'] ?? null,
                $validated['assigned_date']
            );
        });

        return redirect()
            ->route('crew-costs.index', ['period' => $assignment->assigned_date->format('Y-m')])
            ->with('success', 'Biaya kru berhasil ditambahkan.');
    }

    public function pay(Request $request, JobCrew $jobCrew): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403, 'Hanya Owner yang dapat memproses pembayaran kru.');
        }

        $validated = $request->validate([
            'paid_date' => ['nullable', 'date'],
            'method' => ['nullable', 'string', 'max:40'],
            'amount' => ['required', 'string'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->crewAssignmentService->pay(
            $jobCrew,
            Format::parseCurrency($validated['amount']),
            $validated['paid_date'] ?? null,
            $validated['method'] ?? 'Transfer Bank',
            $request->file('proof'),
            $validated['notes'] ?? null,
            $request->user()
        );

        return back()->with('success', 'Pembayaran kru berhasil dicatat.');
    }

    public function refund(Request $request, JobCrew $jobCrew): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403, 'Hanya Owner yang dapat mencatat refund kru.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'string'],
            'paid_date' => ['nullable', 'date'],
            'method' => ['nullable', 'string', 'max:40'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->crewAssignmentService->refund(
            $jobCrew,
            Format::parseCurrency($validated['amount']),
            $validated['paid_date'] ?? null,
            $validated['method'] ?? 'Transfer Bank',
            $request->file('proof'),
            $validated['notes'] ?? null,
            $request->user()
        );

        return back()->with('success', 'Refund kru berhasil dicatat.');
    }

    public function updateFee(Request $request, JobCrew $jobCrew): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403, 'Hanya Owner yang dapat mengubah honor kru.');
        }

        $validated = $request->validate([
            'fee' => ['required', 'string'],
        ]);

        $this->crewAssignmentService->updateFee($jobCrew, Format::parseCurrency($validated['fee']));

        return back()->with('success', 'Honor kru berhasil diperbarui.');
    }

    public function destroy(Request $request, JobCrew $jobCrew): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403);
        }

        $period = $jobCrew->job?->job_date?->format('Y-m');
        $this->crewAssignmentService->remove($jobCrew);

        return redirect()
            ->route('crew-costs.index', ['period' => $period ?? now()->format('Y-m')])
            ->with('success', 'Penugasan kru berhasil dihapus.');
    }

    public function downloadProof(CrewPayment $crewPayment): BinaryFileResponse
    {
        if (! $crewPayment->proof_path || ! Storage::disk('local')->exists($crewPayment->proof_path)) {
            abort(404, 'Bukti transfer kru belum diunggah.');
        }

        return response()->file(Storage::disk('local')->path($crewPayment->proof_path));
    }
}
