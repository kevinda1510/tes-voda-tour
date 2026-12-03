<?php

namespace App\Http\Controllers;

use App\Models\CrewMember;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService)
    {
    }

    public function index(Request $request): View
    {
        $roleFilter = (string) $request->query('role', '');
        $search = trim((string) $request->query('search', ''));

        $members = User::query()
            ->with(['role', 'assignedTasks' => static fn ($q) => $q->where('is_archived', false)])
            ->when($roleFilter !== '', static fn ($q) => $q->whereHas('role', static fn ($rq) => $rq->where('slug', $roleFilter)))
            ->when($search !== '', static function ($q) use ($search): void {
                $q->where(static function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('job_title', 'like', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->get();

        $roles = Role::query()->orderBy('id')->get();
        $activeCount = User::query()->where('is_active', true)->count();

        return view('team.index', [
            'members' => $members,
            'roles' => $roles,
            'activeCount' => $activeCount,
            'roleFilter' => $roleFilter,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menambah anggota tim.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $member = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'job_title' => $validated['job_title'] ?? 'Tim Voda Trip',
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'is_active' => true,
            'password' => Hash::make($validated['password']),
        ]);

        CrewMember::query()->firstOrCreate(
            ['name' => $member->name],
            [
                'user_id' => $member->id,
                'default_position' => 'Kru Tambahan',
                'phone' => $member->phone,
                'email' => $member->email,
                'is_active' => true,
            ]
        );

        $this->activityLogService->log('team_member_created', 'Manajemen Tim', "Anggota baru ditambahkan: {$member->name}", $member);

        return back()->with('success', "Anggota {$member->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengubah data anggota.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ((int) $user->id === (int) $request->user()->id && ! $validated['is_active']) {
            return back()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'job_title' => $validated['job_title'] ?? $user->job_title,
            'phone' => $validated['phone'] ?? $user->phone,
            'role_id' => $validated['role_id'],
            'is_active' => (bool) $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        $this->activityLogService->log('team_member_updated', 'Manajemen Tim', "Data anggota diperbarui: {$user->name} (Aktif: ".($user->is_active ? 'Ya' : 'Tidak').')', $user);

        return back()->with('success', "Data {$user->name} berhasil diperbarui.");
    }

    public function updatePermissions(Request $request, Role $role): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        if ($role->slug === 'admin') {
            return back()->withErrors(['role' => 'Hak akses Administrator selalu penuh dan tidak dapat dibatasi.']);
        }

        $keys = [
            'tasks.manage',
            'tasks.update_own',
            'checklists.manage',
            'reports.view_all',
            'jobs.manage',
            'clients.manage',
            'leads.manage',
            'finance.view',
            'finance.manage',
            'team.manage',
            'exports.all',
            'settings.manage',
        ];

        $permissions = [];
        $submitted = $request->input('permissions', []);
        foreach ($keys as $k) {
            $permissions[$k] = ! empty($submitted[$k]);
        }

        $role->update(['permissions' => $permissions]);
        $this->activityLogService->log('role_permissions_updated', 'Manajemen Tim', "Hak akses role {$role->name} diperbarui.", $role);

        return back()->with('success', "Hak akses role {$role->name} berhasil disimpan.");
    }
}
