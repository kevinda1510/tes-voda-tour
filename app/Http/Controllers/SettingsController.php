<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\Role;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'profile');
        $settings = CompanySetting::allAsMap();
        $roles = Role::query()->orderBy('id')->get();
        $sessions = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get();

        return view('settings.index', [
            'tab' => $tab,
            'settings' => $settings,
            'roles' => $roles,
            'sessions' => $sessions,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Owner yang dapat mengubah pengaturan perusahaan.');
        }

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'company_website' => ['nullable', 'string', 'max:120'],
            'company_email' => ['nullable', 'email', 'max:120'],
            'company_industry' => ['nullable', 'string', 'max:160'],
            'currency' => ['required', 'string', 'max:60'],
            'timezone' => ['required', 'string', 'max:60'],
            'date_format' => ['nullable', 'string', 'max:40'],
            'language' => ['required', 'string', 'max:60'],
            'owner_whatsapp' => ['nullable', 'string', 'regex:/^[1-9][0-9]{7,14}$/'],
        ]);

        foreach ($validated as $k => $v) {
            CompanySetting::setValue($k, (string) $v);
        }

        $this->activityLogService->log('settings_updated', 'Pengaturan', 'Profil perusahaan & preferensi workspace diperbarui.');

        return back()->with('success', 'Pengaturan workspace berhasil disimpan.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        CompanySetting::setValue('notify_deadlines', $request->boolean('notify_deadlines') ? '1' : '0');
        CompanySetting::setValue('notify_followups', $request->boolean('notify_followups') ? '1' : '0');
        CompanySetting::setValue('notify_payments', $request->boolean('notify_payments') ? '1' : '0');

        return back()->with('success', 'Preferensi notifikasi disimpan.');
    }

    public function updateSecurity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->activityLogService->log('password_updated', 'Pengaturan', "{$request->user()->name} memperbarui kata sandi.");

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function toggleTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['two_factor_enabled' => ! $user->two_factor_enabled]);

        return back()->with('success', 'Status autentikasi dua langkah diperbarui.');
    }
}
