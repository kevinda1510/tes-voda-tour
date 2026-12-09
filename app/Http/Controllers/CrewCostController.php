<?php

namespace App\Http\Controllers;

use App\Models\CrewMember;
use App\Models\CrewPayment;
use App\Models\Job;
use App\Models\JobCrew;
use App\Services\ActivityLogService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CrewCostController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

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
            ->with(['job.client', 'crewMember'])
            ->whereHas('job', static fn (Builder $q) => $q->where('status', '!=', 'Dibatalkan'))
            ->when($bounds['start'] && $bounds['end'], static fn (Builder $q) => $q->whereBetween('assigned_date', [$bounds['start']->toDateString(), $bounds['end']->toDateString()]));

        $allForStats = (clone $baseQuery)->get();
        $totalFee = (int) $allForStats->sum('fee');
        $paidFee = (int) $allForStats->where('payment_status', 'Lunas')->sum('fee');
        $unpaidItems = $allForStats->where('payment_status', 'Belum Dibayar');

        $assignments = (clone $baseQuery)
            ->when($position !== '', static fn (Builder $q) => $q->where('position', $position))
            ->when($paymentStatus !== '', static fn (Builder $q) => $q->where('payment_status', $paymentStatus))
            ->when($search !== '', static function (Builder $q) use ($search): void {
                $q->where(static function (Builder $sub) use ($search): void {
                    $sub->whereHas('crewMember', static fn (Builder $cq) => $cq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('job.client', static fn (Builder $jq) => $jq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('assigned_date')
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
            'position' => ['required', Rule::in(CrewMember::POSITIONS)],
            'assigned_date' => ['required', 'date'],
            'fee' => ['required', 'string'],
            'payment_status' => ['required', 'in:Belum Dibayar,Lunas'],
            'notes' => ['nullable', 'string'],
        ]);

        $fee = Format::parseCurrency($validated['fee']);

        $assignment = DB::transaction(function () use ($validated, $fee, $request): JobCrew {
            if (! empty($validated['crew_member_id'])) {
                $crewMember = CrewMember::query()->findOrFail($validated['crew_member_id']);
            } else {
                $crewMember = CrewMember::query()->firstOrCreate(
                    ['name' => trim((string) $validated['crew_name'])],
                    ['default_position' => $validated['position'], 'is_active' => true]
                );
            }

            $assignment = JobCrew::query()->create([
                'job_id' => $validated['job_id'],
                'crew_member_id' => $crewMember->id,
                'position' => $validated['position'],
                'fee' => $fee,
                'assigned_date' => $validated['assigned_date'],
                'payment_status' => $validated['payment_status'],
                'paid_at' => $validated['payment_status'] === 'Lunas' ? now() : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($validated['payment_status'] === 'Lunas' && $fee > 0) {
                CrewPayment::query()->create([
                    'job_crew_id' => $assignment->id,
                    'amount' => $fee,
                    'paid_date' => $validated['assigned_date'],
                    'method' => 'Transfer Bank',
                    'notes' => $validated['notes'] ?? 'Honor kru dibayarkan',
                    'recorded_by' => $request->user()->id,
                ]);
            }

            $this->activityLogService->log('crew_cost_added', 'Biaya Kru', "Biaya kru {$crewMember->name} ({$validated['position']}) dicatat: ".Format::rupiah($fee), $assignment);

            return $assignment;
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

        if ($jobCrew->payment_status === 'Lunas') {
            return back()->with('success', 'Honor kru ini sudah berstatus Lunas.');
        }

        $validated = $request->validate([
            'paid_date' => ['nullable', 'date'],
            'method' => ['nullable', 'string', 'max:40'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $jobCrew, $request): void {
            $proofPath = null;
            if ($request->hasFile('proof')) {
                $proofPath = $request->file('proof')->store('proofs/crew', 'local');
            }

            $jobCrew->update([
                'payment_status' => 'Lunas',
                'paid_at' => now(),
                'proof_path' => $proofPath ?? $jobCrew->proof_path,
            ]);

            CrewPayment::query()->create([
                'job_crew_id' => $jobCrew->id,
                'amount' => $jobCrew->fee,
                'paid_date' => $validated['paid_date'] ?? now()->toDateString(),
                'method' => $validated['method'] ?? 'Transfer Bank',
                'proof_path' => $proofPath,
                'notes' => $validated['notes'] ?? 'Pembayaran honor kru',
                'recorded_by' => $request->user()->id,
            ]);

            $this->activityLogService->log(
                'crew_paid',
                'Biaya Kru',
                "Honor kru {$jobCrew->crewMember?->name} dibayarkan: ".Format::rupiah($jobCrew->fee),
                $jobCrew
            );
        });

        return back()->with('success', 'Pembayaran kru berhasil dicatat sebagai Lunas.');
    }

    public function destroy(Request $request, JobCrew $jobCrew): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403);
        }

        $jobCrew->delete();

        return back()->with('success', 'Penugasan & biaya kru dihapus.');
    }

    public function downloadProof(JobCrew $jobCrew): BinaryFileResponse
    {
        if (! $jobCrew->proof_path || ! Storage::disk('local')->exists($jobCrew->proof_path)) {
            abort(404, 'Bukti transfer kru belum diunggah.');
        }

        return response()->file(Storage::disk('local')->path($jobCrew->proof_path));
    }
}
