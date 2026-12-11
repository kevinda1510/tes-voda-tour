<?php

namespace App\Http\Controllers;

use App\Models\Prospect;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProspectController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Prospect::STATUSES)],
            'product_origin' => ['nullable', Rule::in(Prospect::PRODUCT_ORIGINS)],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $status = (string) ($validated['status'] ?? '');
        $productOrigin = (string) ($validated['product_origin'] ?? '');

        $prospects = Prospect::query()
            ->with('recorder')
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $query->where(static function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('whatsapp', 'like', "%{$search}%")
                        ->orWhere('lead_source', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('needs', 'like', "%{$search}%")
                        ->orWhereHas('recorder', static fn (Builder $recorderQuery) => $recorderQuery
                            ->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', static fn (Builder $query) => $query->where('status', $status))
            ->when($productOrigin !== '', static fn (Builder $query) => $query->where('product_origin', $productOrigin))
            ->when($validated['start_date'] ?? null, static fn (Builder $query, string $date) => $query->where('inquiry_date', '>=', $date))
            ->when($validated['end_date'] ?? null, static fn (Builder $query, string $date) => $query->where('inquiry_date', '<=', $date))
            ->orderByDesc('inquiry_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('prospects.index', [
            'prospects' => $prospects,
            'stats' => [
                'total' => Prospect::query()->count(),
                'follow_up' => Prospect::query()->whereNotIn('status', ['Closing', 'Batal'])->count(),
                'closing' => Prospect::query()->where('status', 'Closing')->count(),
                'lost' => Prospect::query()->where('status', 'Batal')->count(),
                'vodatrip' => Prospect::query()->where('product_origin', 'Vodatrip')->count(),
                'professional' => Prospect::query()->where('product_origin', 'Profesional Indonesia')->count(),
            ],
            'statuses' => Prospect::STATUSES,
            'productOrigins' => Prospect::PRODUCT_ORIGINS,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'product_origin' => $productOrigin,
                'start_date' => $validated['start_date'] ?? '',
                'end_date' => $validated['end_date'] ?? '',
            ],
            'canManageProspects' => $request->user()->isStaff(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeStaff($request);

        return view('prospects.form', [
            'prospect' => new Prospect,
            'statuses' => Prospect::STATUSES,
            'productOrigins' => Prospect::PRODUCT_ORIGINS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->authorizeStaff($request);
        $validated = $this->validatedProspect($request);
        $validated['estimated_amount'] = $validated['estimated_amount'] ?? 0;

        Prospect::query()->create([
            ...$validated,
            'recorded_by' => $user->id,
        ]);

        return redirect()
            ->route('prospects.index')
            ->with('success', 'Prospek berhasil ditambahkan.');
    }

    public function edit(Request $request, Prospect $prospect): View
    {
        $this->authorizeStaff($request);

        return view('prospects.form', [
            'prospect' => $prospect,
            'statuses' => Prospect::STATUSES,
            'productOrigins' => Prospect::PRODUCT_ORIGINS,
        ]);
    }

    public function update(Request $request, Prospect $prospect): RedirectResponse
    {
        $this->authorizeStaff($request);
        $validated = $this->validatedProspect($request);
        $validated['estimated_amount'] = $validated['estimated_amount'] ?? 0;
        $prospect->update($validated);

        return redirect()
            ->route('prospects.index')
            ->with('success', 'Prospek berhasil diperbarui.');
    }

    public function destroy(Request $request, Prospect $prospect): RedirectResponse
    {
        $this->authorizeStaff($request);
        $prospect->delete();

        return redirect()
            ->route('prospects.index')
            ->with('success', 'Prospek berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedProspect(Request $request): array
    {
        return $request->validate([
            'inquiry_date' => ['required', 'date'],
            'lead_source' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'thread' => ['nullable', 'string', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'facebook' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'product_origin' => ['required', Rule::in(Prospect::PRODUCT_ORIGINS)],
            'needs' => ['required', 'string', 'max:5000'],
            'estimated_amount' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(Prospect::STATUSES)],
            'lost_reason' => ['required_if:status,Batal', 'nullable', 'string', 'max:2000'],
            'last_follow_up' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function authorizeStaff(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isStaff(), 403, 'Hanya karyawan yang dapat mengubah data prospek.');

        return $user;
    }
}
