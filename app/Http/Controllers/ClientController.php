<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CrewMember;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\JobStatusHistory;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Services\ActivityLogService;
use App\Services\ClientImportService;
use App\Services\CrewAssignmentService;
use App\Services\FinanceService;
use App\Services\ReportExportService;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    public function __construct(
        private readonly FinanceService $financeService,
        private readonly CrewAssignmentService $crewAssignmentService,
        private readonly ActivityLogService $activityLogService,
        private readonly ClientImportService $clientImportService,
        private readonly ReportExportService $reportExportService
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'all');
        $period = (string) $request->query('period', now()->format('Y-m'));
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', Rule::in([20, 50, 100])],
            'job_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $perPage = (int) ($validated['per_page'] ?? 20);
        $jobDate = (string) ($validated['job_date'] ?? '');
        $bounds = Format::resolvePeriod($period);

        $summary = $this->financeService->summarizePeriod($period);
        $clientNetProfit = $this->financeService->receivedNetProfitForPeriod($period);
        $clientProfitMargin = $summary['total_revenue'] > 0
            ? round(($clientNetProfit / $summary['total_revenue']) * 100, 2)
            : 0.0;

        $jobsQuery = Job::query()
            ->with(['payments', 'crewAssignments.crewMember', 'operationalExpenses'])
            ->when($jobDate === '' && $bounds['start'] && $bounds['end'], static function (Builder $q) use ($bounds): void {
                $q->whereBetween('job_date', [$bounds['start']->toDateString(), $bounds['end']->toDateString()]);
            })
            ->when($jobDate !== '', static fn (Builder $q) => $q->whereDate('job_date', $jobDate))
            ->when($tab === 'active', static fn (Builder $q) => $q->whereNotIn('status', ['Selesai', 'Dibatalkan']))
            ->when($tab === 'completed', static fn (Builder $q) => $q->where('status', 'Selesai'))
            ->when($status !== '', static fn (Builder $q) => $q->where('status', $status))
            ->when($search !== '', static function (Builder $q) use ($search): void {
                $q->where(static function (Builder $sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('job_code', 'like', "%{$search}%")
                        ->orWhere('job_type', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhereHas('client', static fn (Builder $cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('job_code');

        $jobs = $jobsQuery->paginate($perPage)->withQueryString();
        $clients = Client::query()->orderBy('name')->get();
        $crewMembers = CrewMember::query()->where('is_active', true)->orderBy('name')->get();

        return view('clients.index', [
            'jobs' => $jobs,
            'clients' => $clients,
            'crewMembers' => $crewMembers,
            'summary' => $summary,
            'clientNetProfit' => $clientNetProfit,
            'clientProfitMargin' => $clientProfitMargin,
            'tab' => $tab,
            'period' => $bounds['period'],
            'periodLabel' => $bounds['label'],
            'status' => $status,
            'search' => $search,
            'jobDate' => $jobDate,
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('clients.manage') && ! $request->user()->hasPermission('jobs.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'existing_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'name' => ['required_without:existing_client_id', 'nullable', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'job_type' => ['required', Rule::in(Job::TYPES)],
            'job_date' => ['required', 'date'],
            'start_time' => ['nullable', 'string'],
            'end_time' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'needs_detail' => ['nullable', 'string'],
            'transaction_amount' => ['required', 'string'],
            'paid_amount' => ['nullable', 'string'],
            'crew_cost' => ['nullable', 'string'],
            'operational_cost' => ['nullable', 'string'],
            'status' => ['required', Rule::in(Job::STATUSES)],
            'preparation_status' => ['nullable', Rule::in(Job::PREPARATION_STATUSES)],
            'crew_names' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string'],
        ]);

        $job = null;
        DB::transaction(function () use ($validated, $request, &$job): void {
            if (! empty($validated['existing_client_id'])) {
                $client = Client::query()->findOrFail($validated['existing_client_id']);
            } else {
                $name = trim((string) $validated['name']);
                $client = Client::query()->whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
                if (! $client) {
                    $clientSeq = (int) Client::withTrashed()->max('id') + 1;
                    $client = Client::query()->create([
                        'client_code' => 'CL-'.now()->format('ym').'-'.str_pad((string) $clientSeq, 3, '0', STR_PAD_LEFT),
                        'name' => $name,
                        'whatsapp' => $validated['whatsapp'] ?? null,
                        'email' => $validated['email'] ?? null,
                        'city' => $validated['city'] ?? null,
                        'address' => $validated['address'] ?? null,
                        'notes' => $validated['notes'] ?? null,
                    ]);
                }
            }

            $jobSeq = (int) Job::withTrashed()->max('id') + 1;
            $dateCode = Carbon::parse($validated['job_date'])->format('ym');
            $amount = Format::parseCurrency($validated['transaction_amount']);
            $paidAmount = Format::parseCurrency($validated['paid_amount'] ?? 0);
            $crewCost = Format::parseCurrency($validated['crew_cost'] ?? 0);
            $operationalCost = Format::parseCurrency($validated['operational_cost'] ?? 0);
            if ($paidAmount > $amount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Sudah dibayar tidak boleh melebihi nominal transaksi.',
                ]);
            }

            $job = Job::query()->create([
                'job_code' => 'VT-'.$dateCode.'-'.str_pad((string) $jobSeq, 3, '0', STR_PAD_LEFT),
                'client_id' => $client->id,
                'title' => filled($validated['title'] ?? null) ? $validated['title'] : $client->name,
                'job_type' => $validated['job_type'],
                'job_date' => $validated['job_date'],
                'start_time' => $validated['start_time'] ?? '08:00',
                'end_time' => $validated['end_time'] ?? '17:00',
                'city' => $validated['city'] ?? $client->city,
                'location' => filled($validated['location'] ?? null)
                    ? $validated['location']
                    : (($validated['city'] ?? $client->city) ? 'Venue '.($validated['city'] ?? $client->city) : null),
                'needs_detail' => $validated['needs_detail'] ?? null,
                'transaction_amount' => $amount,
                'status' => $validated['status'],
                'preparation_status' => $validated['preparation_status'] ?? 'Belum Ploting Kru',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            JobStatusHistory::query()->create([
                'job_id' => $job->id,
                'user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => $job->status,
                'notes' => 'Pekerjaan dibuat melalui Database Klien',
            ]);

            if ($paidAmount > 0) {
                $paymentSeq = (int) Payment::withTrashed()->max('id') + 1;
                Payment::query()->create([
                    'payment_code' => 'PAY-'.now()->format('ym').'-'.str_pad((string) $paymentSeq, 4, '0', STR_PAD_LEFT),
                    'job_id' => $job->id,
                    'client_id' => $client->id,
                    'payment_date' => $job->job_date,
                    'amount' => $paidAmount,
                    'payment_stage' => $paidAmount >= $amount ? 'Pembayaran' : 'DP pertama',
                    'method' => 'Transfer Bank',
                    'verification_status' => 'Terverifikasi',
                    'is_overpayment_confirmed' => false,
                    'notes' => 'Pembayaran awal dicatat saat menambah klien',
                    'recorded_by' => $request->user()->id,
                ]);
            }

            $crewNames = collect(preg_split('/[,\n;]+/', (string) ($validated['crew_names'] ?? '')) ?: [])
                ->map(static fn (string $crewName): string => trim($crewName))
                ->filter()
                ->unique()
                ->values();
            if ($crewNames->isNotEmpty()) {
                $baseFee = intdiv($crewCost, $crewNames->count());
                $remainder = $crewCost - ($baseFee * $crewNames->count());

                foreach ($crewNames as $index => $crewName) {
                    $crew = CrewMember::query()->firstOrCreate(
                        ['name' => $crewName],
                        ['default_position' => 'Kru Tambahan', 'is_active' => true]
                    );

                    $this->crewAssignmentService->assign(
                        $job,
                        $crew,
                        $crew->default_position,
                        $baseFee + ($index === $crewNames->count() - 1 ? $remainder : 0)
                    );
                }
            }

            if ($operationalCost > 0) {
                $expenseSeq = (int) OperationalExpense::withTrashed()->max('id') + 1;
                OperationalExpense::query()->create([
                    'expense_code' => 'EXP-'.now()->format('ym').'-'.str_pad((string) $expenseSeq, 4, '0', STR_PAD_LEFT),
                    'job_id' => $job->id,
                    'client_id' => $client->id,
                    'expense_date' => $job->job_date,
                    'name' => 'Biaya lain-lain '.$job->job_code,
                    'category' => 'Operasional Lainnya',
                    'amount' => $operationalCost,
                    'notes' => 'Dicatat saat menambah klien/pekerjaan',
                    'recorded_by' => $request->user()->id,
                ]);
            }

            $this->activityLogService->log('client_job_created', 'Database Klien', "Klien & pekerjaan dibuat: {$client->name} ({$job->job_code})", $job);
        });

        $referer = (string) $request->headers->get('referer', '');
        $dashboardPath = parse_url(route('dashboard'), PHP_URL_PATH);
        $refererPath = parse_url($referer, PHP_URL_PATH);

        if ($refererPath === $dashboardPath && $job instanceof Job) {
            return redirect()
                ->route('dashboard', ['period' => $job->job_date->format('Y-m')])
                ->with('success', 'Data klien & pekerjaan berhasil disimpan.');
        }

        if ($job instanceof Job) {
            return redirect()
                ->route('clients.index', ['period' => $job->job_date->format('Y-m')])
                ->with('success', 'Data klien & pekerjaan berhasil disimpan.');
        }

        return back()->with('success', 'Data klien & pekerjaan berhasil disimpan.');
    }

    public function show(Job $job): JsonResponse
    {
        $job->load(['client.jobs', 'payments', 'crewAssignments.crewMember', 'operationalExpenses', 'statusHistories.user']);
        $totalPaid = $job->totalPaid();

        return response()->json([
            'job' => [
                'id' => $job->id,
                'job_code' => $job->job_code,
                'title' => $job->title,
                'job_type' => $job->job_type,
                'job_date' => $job->job_date->format('Y-m-d'),
                'job_date_label' => Format::dateId($job->job_date),
                'status' => $job->status,
                'preparation_status' => $job->preparation_status,
                'cancellation_reason' => $job->cancellation_reason,
                'city' => $job->city ?? '-',
                'location' => $job->location ?? '-',
                'needs_detail' => $job->needs_detail ?? '-',
                'transaction_amount' => (int) $job->transaction_amount,
                'total_paid' => $totalPaid,
                'remaining_balance' => $job->remainingBalance(),
                'crew_cost' => $job->totalCrewCost(),
                'operational_cost' => $job->totalOperationalCost(),
                'net_profit' => $job->receivedNetProfit(),
                'crew_summary' => $job->crewNamesSummary(),
                'notes' => $job->notes ?? '-',
            ],
            'client' => [
                'id' => $job->client->id,
                'client_code' => $job->client->client_code,
                'name' => $job->client->name,
                'whatsapp' => $job->client->whatsapp,
                'whatsapp_url' => $job->client->whatsappUrl(),
                'email' => $job->client->email,
                'city' => $job->client->city,
                'notes' => $job->client->notes ?? '-',
                'jobs_count' => $job->client->jobs->count(),
            ],
            'payments' => $job->payments->map(static fn ($p): array => [
                'id' => $p->id,
                'date' => Format::dateId($p->payment_date),
                'stage' => $p->payment_stage ?? 'Pembayaran',
                'method' => $p->method,
                'amount' => (int) $p->amount,
                'verification_status' => $p->verification_status,
            ])->values(),
            'crew' => $job->crewAssignments->map(static fn ($c): array => [
                'id' => $c->id,
                'name' => $c->crewMember?->name ?? '-',
                'position' => $c->position,
                'fee' => (int) $c->fee,
                'payment_status' => $c->payment_status,
            ])->values(),
        ]);
    }

    public function update(Request $request, Job $job): RedirectResponse
    {
        if (! $request->user()->hasPermission('clients.manage') && ! $request->user()->hasPermission('jobs.manage')) {
            abort(403);
        }

        if ($request->has('crew_cost') && ! $request->user()->hasPermission('finance.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'job_type' => ['required', Rule::in(Job::TYPES)],
            'job_date' => ['required', 'date'],
            'transaction_amount' => ['required', 'string'],
            'paid_amount' => ['nullable', 'string'],
            'crew_cost' => ['nullable', 'string'],
            'operational_cost' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'needs_detail' => ['nullable', 'string'],
            'status' => ['required', Rule::in(Job::STATUSES)],
            'preparation_status' => ['nullable', Rule::in(Job::PREPARATION_STATUSES)],
            'cancellation_reason' => ['required_if:status,Dibatalkan', 'nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ], [
            'cancellation_reason.required_if' => 'Alasan pembatalan wajib diisi ketika status pekerjaan Dibatalkan.',
        ]);

        DB::transaction(function () use ($validated, $job, $request): void {
            $transactionAmount = Format::parseCurrency($validated['transaction_amount']);
            $paidAmount = array_key_exists('paid_amount', $validated)
                ? Format::parseCurrency($validated['paid_amount'])
                : $job->totalPaid();
            $operationalCost = array_key_exists('operational_cost', $validated)
                ? Format::parseCurrency($validated['operational_cost'])
                : $job->totalOperationalCost();
            $crewCost = array_key_exists('crew_cost', $validated)
                ? Format::parseCurrency($validated['crew_cost'] ?? 0)
                : null;

            if ($paidAmount > $transactionAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Sudah dibayar tidak boleh melebihi nominal transaksi.',
                ]);
            }

            $job->client->update([
                'name' => $validated['name'],
                'whatsapp' => $validated['whatsapp'] ?? $job->client->whatsapp,
                'email' => $validated['email'] ?? $job->client->email,
                'city' => $validated['city'] ?? $job->client->city,
            ]);

            $oldStatus = $job->status;
            $newStatus = $validated['status'];

            $job->update([
                'title' => $validated['name'],
                'job_type' => $validated['job_type'],
                'job_date' => $validated['job_date'],
                'transaction_amount' => $transactionAmount,
                'city' => $validated['city'] ?? null,
                'location' => $validated['location'] ?? $job->location,
                'needs_detail' => $validated['needs_detail'] ?? null,
                'status' => $newStatus,
                'preparation_status' => $validated['preparation_status'] ?? $job->preparation_status,
                'cancellation_reason' => $newStatus === 'Dibatalkan' ? $validated['cancellation_reason'] : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($crewCost !== null) {
                $crewAssignments = $job->crewAssignments()
                    ->with('crewPayments')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($crewAssignments->isEmpty() && $crewCost > 0) {
                    throw ValidationException::withMessages([
                        'crew_cost' => 'Tambahkan penugasan kru sebelum mengisi biaya kru.',
                    ]);
                }

                if ($crewAssignments->isNotEmpty()) {
                    $paidAmounts = $crewAssignments->map(
                        static fn (JobCrew $assignment): int => $assignment->paidAmount()
                    );
                    $paidTotal = (int) $paidAmounts->sum();

                    if ($crewCost < $paidTotal) {
                        throw ValidationException::withMessages([
                            'crew_cost' => 'Total biaya kru tidak boleh lebih kecil dari honor yang sudah dibayar.',
                        ]);
                    }

                    $remainingFee = $crewCost - $paidTotal;
                    $baseFee = intdiv($remainingFee, $crewAssignments->count());
                    $remainder = $remainingFee % $crewAssignments->count();
                    $lastAssignmentIndex = $crewAssignments->count() - 1;

                    foreach ($crewAssignments as $index => $assignment) {
                        $newFee = $paidAmounts[$index] + $baseFee + ($index === $lastAssignmentIndex ? $remainder : 0);

                        if ($newFee !== (int) $assignment->fee) {
                            $this->crewAssignmentService->updateFee($assignment, $newFee);
                        }
                    }
                }
            }

            if ($oldStatus !== $newStatus) {
                JobStatusHistory::query()->create([
                    'job_id' => $job->id,
                    'user_id' => $request->user()->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'notes' => $validated['cancellation_reason'] ?? 'Perubahan status pekerjaan',
                ]);
            }

            $currentPaidAmount = (int) $job->payments()
                ->where('verification_status', '!=', 'Ditolak')
                ->sum('amount');
            $paymentDifference = $paidAmount - $currentPaidAmount;

            if ($paymentDifference > 0) {
                $paymentSeq = (int) Payment::withTrashed()->max('id') + 1;
                Payment::query()->create([
                    'payment_code' => 'PAY-'.now()->format('ym').'-'.str_pad((string) $paymentSeq, 4, '0', STR_PAD_LEFT),
                    'job_id' => $job->id,
                    'client_id' => $job->client_id,
                    'payment_date' => $job->job_date,
                    'amount' => $paymentDifference,
                    'payment_stage' => $paidAmount >= $transactionAmount ? 'Pembayaran' : 'Pembayaran',
                    'method' => 'Transfer Bank',
                    'verification_status' => 'Terverifikasi',
                    'is_overpayment_confirmed' => false,
                    'notes' => 'Penyesuaian sudah dibayar saat mengedit klien',
                    'recorded_by' => $request->user()->id,
                ]);
            } elseif ($paymentDifference < 0) {
                $excessToRemove = abs($paymentDifference);
                $verifiedPayments = $job->payments()
                    ->where('verification_status', '!=', 'Ditolak')
                    ->orderByDesc('id')
                    ->get();

                foreach ($verifiedPayments as $payment) {
                    if ($excessToRemove <= 0) {
                        break;
                    }

                    if ($payment->amount <= $excessToRemove) {
                        $excessToRemove -= (int) $payment->amount;
                        $payment->delete();
                    } else {
                        $payment->update(['amount' => (int) $payment->amount - $excessToRemove]);
                        $excessToRemove = 0;
                    }
                }

            }

            $systemExpenseName = 'Biaya lain-lain '.$job->job_code;
            $systemExpenses = $job->operationalExpenses()
                ->withTrashed()
                ->where('name', $systemExpenseName)
                ->get();

            if ($operationalCost > 0) {
                $systemExpense = $systemExpenses->first();
                if ($systemExpense) {
                    $systemExpense->restore();
                    $systemExpense->update([
                        'expense_date' => $job->job_date,
                        'amount' => $operationalCost,
                        'client_id' => $job->client_id,
                        'category' => 'Operasional Lainnya',
                    ]);
                } else {
                    $expenseSeq = (int) OperationalExpense::withTrashed()->max('id') + 1;
                    OperationalExpense::query()->create([
                        'expense_code' => 'EXP-'.now()->format('ym').'-'.str_pad((string) $expenseSeq, 4, '0', STR_PAD_LEFT),
                        'job_id' => $job->id,
                        'client_id' => $job->client_id,
                        'expense_date' => $job->job_date,
                        'name' => $systemExpenseName,
                        'category' => 'Operasional Lainnya',
                        'amount' => $operationalCost,
                        'notes' => 'Dicatat melalui Database Klien',
                        'recorded_by' => $request->user()->id,
                    ]);
                }
            } else {
                foreach ($systemExpenses as $systemExpense) {
                    $systemExpense->delete();
                }
            }

            $this->activityLogService->log('client_job_updated', 'Database Klien', "Data klien/pekerjaan diperbarui: {$job->client->name} ({$job->job_code})", $job);
        });

        return back()->with('success', 'Data klien & pekerjaan berhasil diperbarui.');
    }

    public function destroy(Request $request, Job $job): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Owner yang dapat menghapus data pekerjaan klien.');
        }

        $label = $job->client?->name.' ('.$job->job_code.')';
        $job->delete();

        $this->activityLogService->log('client_job_deleted', 'Database Klien', "Pekerjaan dihapus: {$label}", $job);

        return back()->with('success', 'Data pekerjaan klien berhasil dihapus.');
    }

    public function updateStatus(Request $request, Job $job): RedirectResponse
    {
        if (! $request->user()->hasPermission('clients.manage') && ! $request->user()->hasPermission('jobs.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => [
                'required_without:preparation_status',
                'nullable',
                Rule::in(Job::STATUSES),
            ],
            'preparation_status' => [
                'required_without:status',
                'nullable',
                Rule::in(Job::PREPARATION_STATUSES),
            ],
            'cancellation_reason' => ['required_if:status,Dibatalkan', 'nullable', 'string'],
        ]);

        $oldStatus = $job->status;
        $oldPreparationStatus = $job->preparation_status;
        $newStatus = $validated['status'] ?? $oldStatus;
        $newPreparationStatus = $validated['preparation_status'] ?? $oldPreparationStatus;
        $newCancellationReason = $newStatus === 'Dibatalkan'
            ? ($validated['cancellation_reason'] ?? $job->cancellation_reason)
            : null;

        if (
            $oldStatus === $newStatus
            && $oldPreparationStatus === $newPreparationStatus
            && $job->cancellation_reason === $newCancellationReason
        ) {
            return back()->with('success', 'Status pekerjaan tidak berubah.');
        }

        DB::transaction(function () use ($job, $request, $validated, $oldStatus, $oldPreparationStatus, $newStatus, $newPreparationStatus, $newCancellationReason): void {
            $job->update([
                'status' => $newStatus,
                'preparation_status' => $newPreparationStatus,
                'cancellation_reason' => $newCancellationReason,
            ]);

            if ($oldStatus !== $newStatus) {
                JobStatusHistory::query()->create([
                    'job_id' => $job->id,
                    'user_id' => $request->user()->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'notes' => $validated['cancellation_reason'] ?? 'Perubahan status pekerjaan',
                ]);
            }

            $this->activityLogService->log(
                'client_job_status_updated',
                'Database Klien',
                "Status pekerjaan {$job->client?->name} ({$job->job_code}) diperbarui.",
                $job,
                [
                    'status' => $oldStatus,
                    'preparation_status' => $oldPreparationStatus,
                ],
                [
                    'status' => $newStatus,
                    'preparation_status' => $newPreparationStatus,
                ]
            );
        });

        return back()->with('success', 'Status pekerjaan berhasil diperbarui.');
    }

    public function downloadTemplate(): StreamedResponse
    {
        return $this->clientImportService->downloadTemplate();
    }

    public function previewImport(Request $request): JsonResponse
    {
        if (! $request->user()->hasPermission('clients.manage')) {
            abort(403);
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $preview = $this->clientImportService->parseAndValidate($request->file('file'));
        $request->session()->put('client_import_preview', $preview['rows']);

        return response()->json($preview);
    }

    public function confirmImport(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->user()->hasPermission('clients.manage')) {
            abort(403);
        }

        $rows = $request->session()->get('client_import_preview', []);
        if (empty($rows)) {
            return response()->json(['message' => 'Tidak ada data preview untuk diimpor.'], 422);
        }

        // Reject if any invalid row exists unless user explicitly confirms partial valid-only import
        $hasErrors = collect($rows)->contains(static fn (array $r): bool => ! ($r['valid'] ?? false));
        if ($hasErrors && ! $request->boolean('skip_invalid')) {
            return response()->json(['message' => 'Masih terdapat baris tidak valid. Perbaiki file atau centang lewati baris gagal.'], 422);
        }

        $count = $this->clientImportService->commitImport($rows);
        $request->session()->forget('client_import_preview');

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'imported' => $count]);
        }

        return back()->with('success', "{$count} data klien & pekerjaan berhasil diimpor.");
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $dataset = $this->reportExportService->buildReportDataset('clients', [
            'period' => $request->query('period', '2026-11'),
            'status' => $request->query('status'),
        ]);

        return $this->reportExportService->downloadExcel($dataset, 'database-klien-vodatrip.xlsx');
    }

    public function exportPdf(Request $request): Response
    {
        $dataset = $this->reportExportService->buildReportDataset('clients', [
            'period' => $request->query('period', '2026-11'),
            'status' => $request->query('status'),
        ]);

        return $this->reportExportService->downloadPdf($dataset, 'database-klien-vodatrip.pdf');
    }
}
