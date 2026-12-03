@php
    $user = auth()->user();
    $canClient = $user && ($user->isAdmin() || $user->isManager() || $user->hasPermission('clients.manage') || $user->hasPermission('leads.manage'));
    $canFinance = $user && ($user->isAdmin() || $user->hasPermission('finance.view'));
    $canTeam = $user && ($user->isAdmin() || $user->isManager());
    $canReports = $user && ($user->isAdmin() || $user->isManager() || $user->hasPermission('exports.all'));
    $canSettings = $user && $user->isAdmin();

    $linkClass = static function (string $pattern) use ($mobile): string {
        $active = request()->routeIs($pattern);
        if ($mobile) {
            return $active
                ? 'block px-3 py-2.5 rounded-lg bg-white/15 font-semibold text-white'
                : 'block px-3 py-2.5 rounded-lg text-slate-200 hover:bg-white/10 transition';
        }
        return $active
            ? 'flex items-center gap-3 px-3 py-2 rounded-lg bg-white/15 text-white font-semibold'
            : 'flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition';
    };
@endphp

<div>
    @unless($mobile)
        <div x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">Overview</div>
    @endunless
    <a href="{{ route('dashboard') }}" class="{{ $linkClass('dashboard') }}" title="Dashboard">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
        @else
            Dashboard
        @endunless
    </a>
</div>

<div class="space-y-0.5">
    @unless($mobile)
        <div x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">Work Management</div>
    @endunless
    <a href="{{ route('tasks.index') }}" class="{{ $linkClass('tasks.*') }}" title="Tugas Harian">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Tugas Harian</span>
        @else
            Tugas Harian
        @endunless
    </a>
    <a href="{{ route('checklists.index') }}" class="{{ $linkClass('checklists.*') }}" title="Checklist Harian">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/><rect x="3" y="3" width="18" height="18" rx="3"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Checklist Harian</span>
        @else
            Checklist Harian
        @endunless
    </a>
    <a href="{{ route('daily-reports.index') }}" class="{{ $linkClass('daily-reports.*') }}" title="Laporan Harian">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Laporan Harian</span>
        @else
            Laporan Harian
        @endunless
    </a>
    <a href="{{ route('schedules.index') }}" class="{{ $linkClass('schedules.*') }}" title="Jadwal Pekerjaan">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Jadwal Pekerjaan</span>
        @else
            Jadwal Pekerjaan
        @endunless
    </a>
</div>

@if($canClient)
<div class="space-y-0.5">
    @unless($mobile)
        <div x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">Client Management</div>
    @endunless
    <a href="{{ route('clients.index') }}" class="{{ $linkClass('clients.*') }}" title="Database Klien">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Database Klien</span>
        @else
            Database Klien
        @endunless
    </a>
    <a href="{{ route('leads.index') }}" class="{{ $linkClass('leads.*') }}" title="Database Leads">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Database Leads</span>
        @else
            Database Leads
        @endunless
    </a>
    <a href="{{ route('followups.index') }}" class="{{ $linkClass('followups.*') }}" title="Follow Up Klien">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Follow Up Klien</span>
        @else
            Follow Up Klien
        @endunless
    </a>
</div>
@endif

@if($canFinance)
<div class="space-y-0.5">
    @unless($mobile)
        <div x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">Finance Management</div>
    @endunless
    <a href="{{ route('finance.index') }}" class="{{ $linkClass('finance.*') }}" title="Keuangan">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path stroke-linecap="round" d="M2 10h20"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Keuangan</span>
        @else
            Keuangan
        @endunless
    </a>
    <a href="{{ route('profit.index') }}" class="{{ $linkClass('profit.*') }}" title="Pelacak Keuntungan">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Pelacak Keuntungan</span>
        @else
            Pelacak Keuntungan
        @endunless
    </a>
    <a href="{{ route('receivables.index') }}" class="{{ $linkClass('receivables.*') }}" title="Piutang Klien">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Piutang Klien</span>
        @else
            Piutang Klien
        @endunless
    </a>
    <a href="{{ route('crew-costs.index') }}" class="{{ $linkClass('crew-costs.*') }}" title="Biaya Kru">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Biaya Kru</span>
        @else
            Biaya Kru
        @endunless
    </a>
    <a href="{{ route('operational-expenses.index') }}" class="{{ $linkClass('operational-expenses.*') }}" title="Biaya Operasional">
        @unless($mobile)
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Biaya Operasional</span>
        @else
            Biaya Operasional
        @endunless
    </a>
</div>
@endif

@if($canTeam || $canReports || $canSettings)
<div class="space-y-0.5">
    @unless($mobile)
        <div x-show="!sidebarCollapsed" class="px-3 mb-1.5 text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">Management</div>
    @endunless
    @if($canTeam)
        <a href="{{ route('team.index') }}" class="{{ $linkClass('team.*') }}" title="Manajemen Tim">
            @unless($mobile)
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span x-show="!sidebarCollapsed" class="truncate">Manajemen Tim</span>
            @else
                Manajemen Tim
            @endunless
        </a>
    @endif
    @if($canReports)
        <a href="{{ route('reports.index') }}" class="{{ $linkClass('reports.*') }}" title="Pusat Laporan">
            @unless($mobile)
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span x-show="!sidebarCollapsed" class="truncate">Pusat Laporan</span>
            @else
                Pusat Laporan
            @endunless
        </a>
    @endif
    @if($canSettings)
        <a href="{{ route('settings.index') }}" class="{{ $linkClass('settings.*') }}" title="Pengaturan">
            @unless($mobile)
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
                <span x-show="!sidebarCollapsed" class="truncate">Pengaturan</span>
            @else
                Pengaturan
            @endunless
        </a>
    @endif
</div>
@endif
