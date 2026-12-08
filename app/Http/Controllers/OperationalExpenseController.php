<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\OperationalExpense;
use App\Services\ActivityLogService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OperationalExpenseController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function index(Request $request): View
    {
        $period = (string) $request->query('period', now()->format('Y-m'));
        $category = (string) $request->query('category', '');
        $search = trim((string) $request->query('search', ''));
        $bounds = Format::resolvePeriod($period);
        $periodOptions = collect(['2026-11', '2026-12', now()->format('Y-m'), $bounds['period']])
            ->filter(static fn (string $periodOption): bool => preg_match('/^\d{4}-\d{2}$/', $periodOption) === 1)
            ->unique()
            ->sortDesc()
            ->mapWithKeys(static fn (string $periodOption): array => [
                $periodOption => Format::resolvePeriod($periodOption)['label'],
            ]);

        $baseQuery = OperationalExpense::query()
            ->with(['job.client', 'client'])
            ->when($bounds['start'] && $bounds['end'], static fn (Builder $q) => $q->whereBetween('expense_date', [$bounds['start']->toDateString(), $bounds['end']->toDateString()]));

        $allPeriod = (clone $baseQuery)->get();
        $totalAmount = (int) $allPeriod->sum('amount');

        $categorySummary = [];
        foreach (OperationalExpense::CATEGORIES as $cat) {
            $sum = (int) $allPeriod->where('category', $cat)->sum('amount');
            $categorySummary[] = [
                'category' => $cat,
                'amount' => $sum,
                'percent' => $totalAmount > 0 ? round(($sum / $totalAmount) * 100, 2) : 0.0,
            ];
        }

        $expenses = (clone $baseQuery)
            ->when($category !== '', static fn (Builder $q) => $q->where('category', $category))
            ->when($search !== '', static function (Builder $q) use ($search): void {
                $q->where(static function (Builder $sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('client', static fn (Builder $cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $jobs = Job::query()->with('client')->where('status', '!=', 'Dibatalkan')->orderByDesc('job_date')->get();

        return view('finance.operational-expenses', [
            'period' => $bounds['period'],
            'periodLabel' => $bounds['label'],
            'periodOptions' => $periodOptions,
            'category' => $category,
            'search' => $search,
            'expenses' => $expenses,
            'totalAmount' => $totalAmount,
            'categorySummary' => $categorySummary,
            'jobs' => $jobs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403, 'Hanya Owner yang dapat mencatat biaya operasional.');
        }

        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(OperationalExpense::CATEGORIES)],
            'job_id' => ['nullable', 'integer', 'exists:jobs,id'],
            'amount' => ['required', 'string'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'notes' => ['nullable', 'string'],
        ]);

        $amount = Format::parseCurrency($validated['amount']);
        if ($amount <= 0) {
            return back()->withErrors(['amount' => 'Nominal pengeluaran harus lebih dari Rp0.'])->withInput();
        }

        $proofPath = null;
        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('proofs/expenses', 'local');
        }

        $job = ! empty($validated['job_id']) ? Job::query()->find($validated['job_id']) : null;
        $seq = (int) OperationalExpense::withTrashed()->max('id') + 1;

        $expense = OperationalExpense::query()->create([
            'expense_code' => 'EXP-'.now()->format('ym').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'job_id' => $job?->id,
            'client_id' => $job?->client_id,
            'expense_date' => $validated['expense_date'],
            'name' => $validated['name'],
            'category' => $validated['category'],
            'amount' => $amount,
            'proof_path' => $proofPath,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);

        $this->activityLogService->log('expense_created', 'Biaya Operasional', "Pengeluaran dicatat: {$expense->name} (".Format::rupiah($amount).')', $expense);

        return redirect()
            ->route('operational-expenses.index', ['period' => $expense->expense_date->format('Y-m')])
            ->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    public function update(Request $request, OperationalExpense $expense): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(OperationalExpense::CATEGORIES)],
            'amount' => ['required', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $old = ['name' => $expense->name, 'amount' => $expense->amount, 'category' => $expense->category];
        $newAmount = Format::parseCurrency($validated['amount']);

        $expense->update([
            'expense_date' => $validated['expense_date'],
            'name' => $validated['name'],
            'category' => $validated['category'],
            'amount' => $newAmount,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->activityLogService->log('expense_corrected', 'Biaya Operasional', "Koreksi pengeluaran {$expense->name}: ".Format::rupiah($old['amount']).' → '.Format::rupiah($newAmount), $expense, $old, ['amount' => $newAmount]);

        return back()->with('success', 'Pengeluaran diperbarui dan tercatat di audit log.');
    }

    public function destroy(Request $request, OperationalExpense $expense): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403);
        }

        $name = $expense->name;
        $expense->delete();
        $this->activityLogService->log('expense_deleted', 'Biaya Operasional', "Pengeluaran dihapus: {$name}", $expense);

        return back()->with('success', 'Catatan pengeluaran dihapus.');
    }

    public function downloadProof(OperationalExpense $expense): BinaryFileResponse
    {
        if (! $expense->proof_path || ! Storage::disk('local')->exists($expense->proof_path)) {
            abort(404, 'Bukti transaksi belum diunggah.');
        }

        return response()->file(Storage::disk('local')->path($expense->proof_path));
    }
}
