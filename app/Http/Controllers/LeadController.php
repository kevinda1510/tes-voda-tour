<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Job;
use App\Models\JobStatusHistory;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ReportExportService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
        private readonly ReportExportService $reportExportService
    ) {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $picId = $request->query('pic_id');
        $source = $request->query('source');
        $status = $request->query('status');

        $allLeads = Lead::query()->get();
        $totalLeads = $allLeads->count();
        $activePipeline = $allLeads->whereNotIn('status', ['Deal', 'Tidak Jadi']);
        $dealsCount = $allLeads->where('status', 'Deal')->count();
        $conversionRate = $totalLeads > 0 ? round(($dealsCount / $totalLeads) * 100, 1) : 0.0;
        $needFollowupCount = LeadFollowup::query()->where('board_column', '!=', 'Tindak lanjut selesai')->count();

        // Cumulative funnel stages
        $funnel = [
            ['label' => 'Leads masuk', 'count' => $totalLeads],
            ['label' => 'Dihubungi', 'count' => $allLeads->whereIn('status', ['Sudah Dihubungi', 'Follow Up', 'Penawaran', 'Deal'])->count()],
            ['label' => 'Follow up', 'count' => $allLeads->whereIn('status', ['Follow Up', 'Penawaran', 'Deal'])->count()],
            ['label' => 'Penawaran', 'count' => $allLeads->whereIn('status', ['Penawaran', 'Deal'])->count()],
            ['label' => 'Deal', 'count' => $dealsCount],
        ];

        $leads = Lead::query()
            ->with(['pic', 'convertedClient'])
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('needs', 'like', "%{$search}%");
                });
            })
            ->when(! empty($picId), static fn ($q) => $q->where('pic_user_id', $picId))
            ->when(! empty($source), static fn ($q) => $q->where('lead_source', $source))
            ->when(! empty($status), static fn ($q) => $q->where('status', $status))
            ->orderByDesc('entered_at')
            ->orderByDesc('id')
            ->get();

        $teamUsers = User::query()->where('is_active', true)->orderBy('name')->get();

        return view('leads.index', [
            'leads' => $leads,
            'totalLeads' => $totalLeads,
            'activePipelineAmount' => (int) $activePipeline->sum('estimated_amount'),
            'activePipelineCount' => $activePipeline->count(),
            'dealsCount' => $dealsCount,
            'conversionRate' => $conversionRate,
            'needFollowupCount' => $needFollowupCount,
            'funnel' => $funnel,
            'teamUsers' => $teamUsers,
            'filters' => [
                'search' => $search,
                'pic_id' => $picId,
                'source' => $source,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('leads.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'entered_at' => ['required', 'date'],
            'lead_source' => ['nullable', 'string', 'max:60'],
            'lead_type' => ['nullable', 'string', 'max:40'],
            'needs' => ['required', 'string'],
            'estimated_amount' => ['nullable', 'string'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(Lead::STATUSES)],
            'notes' => ['nullable', 'string'],
        ]);

        $seq = (int) Lead::withTrashed()->max('id') + 1;
        $lead = Lead::query()->create([
            'lead_code' => 'LD-'.now()->format('ym').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
            'name' => $validated['name'],
            'whatsapp' => $validated['whatsapp'] ?? null,
            'email' => $validated['email'] ?? null,
            'entered_at' => $validated['entered_at'],
            'lead_source' => $validated['lead_source'] ?? 'Instagram',
            'lead_type' => $validated['lead_type'] ?? 'Inbound',
            'needs' => $validated['needs'],
            'estimated_amount' => Format::parseCurrency($validated['estimated_amount'] ?? 0),
            'pic_user_id' => $validated['pic_user_id'] ?? $request->user()->id,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->activityLogService->log('lead_created', 'Leads', "Leads baru ditambahkan · {$lead->name}", $lead);

        return back()->with('success', 'Data leads berhasil disimpan.');
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        if (! $request->user()->hasPermission('leads.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'lead_source' => ['nullable', 'string', 'max:60'],
            'needs' => ['required', 'string'],
            'estimated_amount' => ['nullable', 'string'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(Lead::STATUSES)],
            'notes' => ['nullable', 'string'],
        ]);

        $lead->update([
            'name' => $validated['name'],
            'whatsapp' => $validated['whatsapp'] ?? null,
            'email' => $validated['email'] ?? null,
            'lead_source' => $validated['lead_source'] ?? $lead->lead_source,
            'needs' => $validated['needs'],
            'estimated_amount' => Format::parseCurrency($validated['estimated_amount'] ?? 0),
            'pic_user_id' => $validated['pic_user_id'] ?? $lead->pic_user_id,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->activityLogService->log('lead_updated', 'Leads', "Leads diperbarui: {$lead->name} ({$lead->status})", $lead);

        return back()->with('success', 'Data leads berhasil diperbarui.');
    }

    public function convert(Request $request, Lead $lead): RedirectResponse
    {
        if (! $request->user()->hasPermission('leads.manage')) {
            abort(403);
        }

        if ($lead->converted_job_id) {
            return back()->with('success', 'Leads ini sudah dikonversi menjadi klien & pekerjaan.');
        }

        $validated = $request->validate([
            'job_type' => ['required', Rule::in(Job::TYPES)],
            'job_date' => ['required', 'date'],
            'city' => ['nullable', 'string', 'max:100'],
            'transaction_amount' => ['required', 'string'],
        ]);

        DB::transaction(function () use ($lead, $validated, $request): void {
            // Prevent duplicate client by checking existing whatsapp, email, or name
            $client = Client::query()
                ->where(function ($q) use ($lead): void {
                    $q->whereRaw('LOWER(name) = ?', [strtolower($lead->name)]);
                    if ($lead->whatsapp) {
                        $q->orWhere('whatsapp', $lead->whatsapp);
                    }
                    if ($lead->email) {
                        $q->orWhere('email', $lead->email);
                    }
                })
                ->first();

            if (! $client) {
                $clientSeq = (int) Client::withTrashed()->max('id') + 1;
                $client = Client::query()->create([
                    'client_code' => 'CL-'.now()->format('ym').'-'.str_pad((string) $clientSeq, 3, '0', STR_PAD_LEFT),
                    'name' => $lead->name,
                    'whatsapp' => $lead->whatsapp,
                    'email' => $lead->email,
                    'city' => $validated['city'] ?? null,
                    'lead_source' => $lead->lead_source,
                    'lead_type' => $lead->lead_type,
                    'notes' => $lead->notes,
                ]);
            }

            $jobSeq = (int) Job::withTrashed()->max('id') + 1;
            $job = Job::query()->create([
                'job_code' => 'VT-'.now()->format('ym').'-'.str_pad((string) $jobSeq, 3, '0', STR_PAD_LEFT),
                'client_id' => $client->id,
                'title' => $lead->name.' · '.$validated['job_type'],
                'job_type' => $validated['job_type'],
                'job_date' => $validated['job_date'],
                'city' => $validated['city'] ?? $client->city,
                'location' => ! empty($validated['city']) ? 'Venue '.$validated['city'] : null,
                'needs_detail' => $lead->needs,
                'transaction_amount' => Format::parseCurrency($validated['transaction_amount']),
                'status' => 'Terjadwal',
                'preparation_status' => 'Belum Disiapkan',
                'created_by' => $request->user()->id,
            ]);

            JobStatusHistory::query()->create([
                'job_id' => $job->id,
                'user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => 'Terjadwal',
                'notes' => "Dikonversi dari Leads {$lead->lead_code}",
            ]);

            // Link existing followups to client too so communication history is unified
            LeadFollowup::query()
                ->where('lead_id', $lead->id)
                ->whereNull('client_id')
                ->update(['client_id' => $client->id]);

            $lead->update([
                'status' => 'Deal',
                'converted_client_id' => $client->id,
                'converted_job_id' => $job->id,
            ]);

            $this->activityLogService->log('lead_converted', 'Leads', "Leads {$lead->name} berhasil dikonversi ke Klien & Pekerjaan {$job->job_code}.", $lead);
        });

        return back()->with('success', "Leads {$lead->name} berhasil dikonversi menjadi klien dan pekerjaan.");
    }

    public function destroy(Request $request, Lead $lead): RedirectResponse
    {
        if (! $request->user()->hasPermission('leads.manage')) {
            abort(403);
        }

        $lead->delete();

        return back()->with('success', 'Data leads berhasil dihapus.');
    }

    public function exportExcel(): StreamedResponse
    {
        $dataset = $this->reportExportService->buildReportDataset('leads', ['period' => 'all']);

        return $this->reportExportService->downloadExcel($dataset, 'database-leads-vodatrip.xlsx');
    }
}
