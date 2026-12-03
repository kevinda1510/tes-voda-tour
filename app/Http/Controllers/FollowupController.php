<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FollowupController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $followups = LeadFollowup::query()
            ->with(['lead', 'client', 'user'])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('notes', 'like', "%{$search}%")
                        ->orWhereHas('lead', static fn ($lq) => $lq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('client', static fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('scheduled_at')
            ->get();

        $columns = [
            'Perlu dihubungi' => $followups->where('board_column', 'Perlu dihubungi')->values(),
            'Menunggu respons' => $followups->where('board_column', 'Menunggu respons')->values(),
            'Tindak lanjut selesai' => $followups->where('board_column', 'Tindak lanjut selesai')->values(),
        ];

        $highPriorityCount = $followups
            ->where('board_column', '!=', 'Tindak lanjut selesai')
            ->where('priority', 'Tinggi')
            ->count();

        return view('followups.index', [
            'columns' => $columns,
            'totalCount' => $followups->count(),
            'highPriorityCount' => $highPriorityCount,
            'leads' => Lead::query()->orderBy('name')->get(),
            'clients' => Client::query()->orderBy('name')->get(),
            'teamUsers' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('leads.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'scheduled_at' => ['required', 'date'],
            'status' => ['required', Rule::in(Lead::STATUSES)],
            'priority' => ['nullable', Rule::in(['Tinggi', 'Sedang', 'Rendah'])],
            'board_column' => ['nullable', Rule::in(LeadFollowup::COLUMNS)],
            'notes' => ['required', 'string'],
        ]);

        if (empty($validated['lead_id']) && empty($validated['client_id'])) {
            return back()->withErrors(['lead_id' => 'Pilih Leads atau Klien terlebih dahulu.']);
        }

        $followup = LeadFollowup::query()->create([
            'lead_id' => $validated['lead_id'] ?? null,
            'client_id' => $validated['client_id'] ?? null,
            'user_id' => $validated['user_id'],
            'scheduled_at' => $validated['scheduled_at'],
            'status' => $validated['status'],
            'priority' => $validated['priority'] ?? 'Sedang',
            'board_column' => $validated['board_column'] ?? 'Perlu dihubungi',
            'notes' => $validated['notes'],
        ]);

        $this->activityLogService->log('followup_created', 'Follow Up', "Follow up dijadwalkan untuk {$followup->contactName()}", $followup);

        return back()->with('success', 'Jadwal follow up berhasil ditambahkan.');
    }

    public function logResult(Request $request, LeadFollowup $followup): RedirectResponse
    {
        if (! $request->user()->hasPermission('leads.manage') && (int) $followup->user_id !== (int) $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'board_column' => ['required', Rule::in(LeadFollowup::COLUMNS)],
            'status' => ['required', Rule::in(Lead::STATUSES)],
            'result' => ['required', 'string'],
        ]);

        $followup->update([
            'board_column' => $validated['board_column'],
            'status' => $validated['status'],
            'result' => $validated['result'],
            'completed_at' => $validated['board_column'] === 'Tindak lanjut selesai' ? now() : null,
        ]);

        if ($followup->lead) {
            $followup->lead->update(['status' => $validated['status']]);
        }

        $this->activityLogService->log('followup_logged', 'Follow Up', "Hasil follow up {$followup->contactName()}: {$validated['result']}", $followup);

        return back()->with('success', 'Hasil follow up berhasil dicatat.');
    }
}
