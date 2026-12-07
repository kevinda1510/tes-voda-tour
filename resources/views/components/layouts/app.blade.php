@props([
    'title' => 'Dashboard',
    'breadcrumb' => 'Dashboard',
])

@php
    $user = auth()->user();
    $unreadNotifications = $user
        ? \App\Models\AppNotification::query()->where('user_id', $user->id)->whereNull('read_at')->latest()->limit(8)->get()
        : collect();
    $companyName = \App\Models\CompanySetting::getValue('company_name', 'Voda Trip') ?: 'Voda Trip';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ $companyName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F6F7] text-[#172B3A] antialiased"
      x-data="workspaceShell()"
      @keydown.window.ctrl.k.prevent="openSearch()"
      @keydown.window.meta.k.prevent="openSearch()">

<div class="min-h-screen flex flex-col lg:flex-row">
    {{-- Mobile Top Bar (matches Figma mobile frames 40-55) --}}
    <header class="lg:hidden sticky top-0 z-40 bg-[#12334F] text-white px-4 h-14 flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-3">
            <button type="button" @click="mobileNavOpen = true"
                    class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center transition"
                    aria-label="Buka navigasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <span class="font-bold tracking-wide text-sm uppercase">{{ $companyName }}</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="openSearch()" class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center" aria-label="Cari">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
            </button>
            <div class="w-8 h-8 rounded-full bg-[#28596B] border border-white/20 flex items-center justify-center text-xs font-semibold">
                {{ $user?->initials() }}
            </div>
        </div>
    </header>

    {{-- Mobile Fullscreen Navy Drawer (matches Figma pages 103-105) --}}
    <div x-show="mobileNavOpen" x-transition.opacity x-cloak
         class="fixed inset-0 z-50 bg-[#12334F] text-white flex flex-col p-6 overflow-y-auto lg:hidden">
        <div class="flex items-start justify-between mb-6">
            <div>
                <div class="text-xl font-bold tracking-wide uppercase">{{ $companyName }}</div>
                <div class="text-xs text-slate-300 mt-0.5">Business workspace</div>
            </div>
            <button type="button" @click="mobileNavOpen = false"
                    class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <nav class="space-y-1 flex-1 text-[15px]">
            @include('layouts.partials.nav-links', ['mobile' => true])
        </nav>

        <div class="pt-5 mt-6 border-t border-white/15 flex items-center justify-between">
            <div>
                <div class="font-semibold text-sm">{{ $user?->name }}</div>
                <div class="text-xs text-slate-300">{{ $user?->role?->name }} · {{ $companyName }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-[#D04A0A] text-xs font-medium transition">Keluar</button>
            </form>
        </div>
    </div>

    {{-- Desktop / Tablet Left Sidebar (#12334F) --}}
    <aside class="hidden lg:flex flex-col bg-[#12334F] text-white shrink-0 transition-all duration-200 sticky top-0 h-screen"
           :class="sidebarCollapsed ? 'w-[74px]' : 'w-[244px]'">
        <div class="px-4 pt-5 pb-3 flex items-center justify-between">
            <div x-show="!sidebarCollapsed" class="overflow-hidden">
                <div class="text-lg font-bold tracking-wide leading-tight uppercase">{{ $companyName }}</div>
                <div class="text-[10px] tracking-[0.12em] text-slate-300/80 uppercase mt-0.5">Business Workspace</div>
            </div>
            <div x-show="sidebarCollapsed" x-cloak class="w-full flex justify-center">
                <span class="text-xl font-bold tracking-tight">V</span>
            </div>
        </div>

        <div class="px-3 mb-3">
            <div class="flex items-center justify-between rounded-lg bg-white/10 px-3 py-2 text-xs text-slate-200"
                 :class="sidebarCollapsed ? 'justify-center px-0' : ''">
                <span x-show="!sidebarCollapsed" class="truncate font-medium">Workspace utama</span>
                <button type="button" @click="toggleSidebar()"
                        class="p-1 rounded hover:bg-white/15 transition" title="Ciutkan/Lebarkan Sidebar">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <nav class="sidebar-nav-scrollbar flex-1 overflow-y-auto overscroll-contain px-3 pb-4 space-y-3 text-[13px]">
            @include('layouts.partials.nav-links', ['mobile' => false])
        </nav>

        <div class="p-3 border-t border-white/10">
            <div class="flex items-center justify-between gap-2 rounded-lg px-2 py-2 hover:bg-white/5 transition"
                 :class="sidebarCollapsed ? 'justify-center' : ''">
                <div class="flex items-center gap-2.5 min-w-0" x-show="!sidebarCollapsed">
                    <div class="w-8 h-8 rounded-full bg-[#28596B] flex items-center justify-center text-xs font-semibold shrink-0">
                        {{ $user?->initials() }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold truncate">{{ $user?->name }}</div>
                        <div class="text-[11px] text-slate-300 truncate">{{ $user?->role?->name }} · {{ $companyName }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" title="Keluar">
                    @csrf
                    <button type="submit" class="p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition" aria-label="Keluar">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace Canvas --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Top Header Bar (Desktop/Tablet) --}}
        <header class="hidden lg:flex items-center justify-between bg-white border-b border-[#E5E9ED] px-7 h-16 sticky top-0 z-30">
            <div class="text-xs text-[#64748B] flex items-center gap-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-[#12334F] transition">Workspace</a>
                <span>/</span>
                <span class="text-[#172B3A] font-medium">{{ $breadcrumb }}</span>
            </div>

            <div class="flex items-center gap-4">
                <button type="button" @click="openSearch()"
                        class="flex items-center justify-between gap-8 w-64 px-3.5 py-2 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] text-xs text-[#64748B] hover:border-[#28596B] transition">
                    <span>Cari di workspace...</span>
                    <kbd class="text-[10px] font-medium text-[#64748B] bg-white px-1.5 py-0.5 rounded border border-[#E5E9ED]">⌘ K</kbd>
                </button>

                {{-- Notifications Dropdown --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open"
                            class="relative w-9 h-9 rounded-lg border border-[#E5E9ED] bg-white hover:bg-[#F4F6F7] flex items-center justify-center text-[#172B3A] transition"
                            aria-label="Notifikasi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @if($unreadNotifications->isNotEmpty())
                            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#D04A0A]"></span>
                        @endif
                    </button>

                    <div x-show="open" @click.outside="open = false" x-transition x-cloak
                         class="absolute right-0 mt-2 w-80 bg-white rounded-xl border border-[#E5E9ED] shadow-lg p-3 z-50">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-[#E5E9ED]">
                            <span class="text-xs font-semibold text-[#172B3A]">Notifikasi ({{ $unreadNotifications->count() }})</span>
                            @if($unreadNotifications->isNotEmpty())
                                <button type="button" @click="markNotificationsRead()"
                                        class="text-[11px] font-medium text-[#D04A0A] hover:underline">Tandai dibaca</button>
                            @endif
                        </div>
                        <div class="space-y-2 max-h-64 overflow-y-auto">
                            @forelse($unreadNotifications as $notif)
                                <a href="{{ $notif->link ?? '#' }}" class="block p-2 rounded-lg hover:bg-[#F4F6F7] transition">
                                    <div class="text-xs font-semibold text-[#172B3A]">{{ $notif->title }}</div>
                                    <div class="text-[11px] text-[#64748B] mt-0.5">{{ $notif->message }}</div>
                                </a>
                            @empty
                                <div class="text-xs text-[#64748B] py-4 text-center">Semua notifikasi telah dibaca.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- User Profile --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="flex items-center gap-2.5 text-left">
                        <div class="text-right hidden xl:block">
                            <div class="text-xs font-semibold text-[#172B3A] leading-tight">{{ $user?->name }}</div>
                            <div class="text-[11px] text-[#64748B]">{{ $user?->role?->name }}</div>
                        </div>
                        <div class="w-9 h-9 rounded-full bg-[#12334F] text-white flex items-center justify-center text-xs font-semibold">
                            {{ $user?->initials() }}
                        </div>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-transition x-cloak
                         class="absolute right-0 mt-2 w-48 bg-white rounded-xl border border-[#E5E9ED] shadow-lg p-1.5 z-50 text-xs">
                        <div class="px-3 py-2 border-b border-[#E5E9ED] mb-1">
                            <div class="font-semibold text-[#172B3A]">{{ $user?->name }}</div>
                            <div class="text-[#64748B] truncate">{{ $user?->email }}</div>
                        </div>
                        @if($user?->isAdmin())
                            <a href="{{ route('settings.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#F4F6F7] text-[#172B3A]">Pengaturan</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-3 py-2 rounded-lg hover:bg-red-50 text-[#D04A0A] font-medium">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page Body --}}
        <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-[1440px] w-full mx-auto">
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show"
                     class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 flex items-center justify-between text-sm text-emerald-900">
                    <span>{{ session('success') }}</span>
                    <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900 font-semibold ml-4">×</button>
                </div>
            @endif

            @if(session('warning'))
                <div x-data="{ show: true }" x-show="show" role="alert"
                     class="mb-5 flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <span>{{ session('warning') }}</span>
                    <button type="button" @click="show = false" class="ml-4 font-semibold text-amber-700 hover:text-amber-900">×</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900">
                    <div class="font-semibold mb-1">Terjadi kesalahan validasi:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}

            <footer class="mt-10 pt-4 border-t border-[#E5E9ED] text-[11px] text-[#64748B] flex items-center justify-between">
                <span>VODA TRIP · Business workspace</span>
                <span>{{ \App\Support\Format::dateId(now(), 'full') }}</span>
            </footer>
        </main>
    </div>
</div>

{{-- Global Command-K Search Modal --}}
<div x-show="searchOpen" x-transition.opacity x-cloak
     class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-start justify-center pt-20 px-4"
     @keydown.escape.window="searchOpen = false">
    <div @click.outside="searchOpen = false" class="w-full max-w-xl bg-white rounded-xl border border-[#E5E9ED] shadow-2xl overflow-hidden">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-[#E5E9ED]">
            <svg class="w-4 h-4 text-[#64748B]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
            </svg>
            <input type="text" x-ref="searchInput" x-model="searchQuery" @input.debounce.250ms="performSearch()"
                   placeholder="Cari klien, pekerjaan, leads, atau tugas..."
                   class="w-full text-sm text-[#172B3A] placeholder-[#64748B] focus:outline-none">
            <button type="button" @click="searchOpen = false" class="text-xs text-[#64748B] px-2 py-1 rounded bg-[#F4F6F7]">ESC</button>
        </div>
        <div class="max-h-80 overflow-y-auto divide-y divide-[#E5E9ED]">
            <template x-if="searchLoading">
                <div class="p-4 text-xs text-[#64748B] text-center">Mencari di database...</div>
            </template>
            <template x-if="!searchLoading && searchQuery.length >= 2 && searchResults.length === 0">
                <div class="p-6 text-xs text-[#64748B] text-center">Tidak ditemukan hasil untuk "<span x-text="searchQuery"></span>".</div>
            </template>
            <template x-for="item in searchResults" :key="item.url + item.title">
                <a :href="item.url" class="flex items-center justify-between px-4 py-3 hover:bg-[#F4F6F7] transition">
                    <div>
                        <div class="text-sm font-medium text-[#172B3A]" x-text="item.title"></div>
                        <div class="text-xs text-[#64748B]" x-text="item.subtitle"></div>
                    </div>
                    <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-[#F4F6F7] text-[#28596B]" x-text="item.type"></span>
                </a>
            </template>
        </div>
    </div>
</div>

<script>
function workspaceShell() {
    return {
        sidebarCollapsed: localStorage.getItem('voda_sidebar_collapsed') === '1',
        mobileNavOpen: false,
        searchOpen: false,
        searchQuery: '',
        searchResults: [],
        searchLoading: false,
        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('voda_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        },
        openSearch() {
            this.searchOpen = true;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        async performSearch() {
            if (this.searchQuery.trim().length < 2) {
                this.searchResults = [];
                return;
            }
            this.searchLoading = true;
            try {
                const res = await fetch(`{{ route('workspace.search') }}?q=${encodeURIComponent(this.searchQuery)}`);
                const data = await res.json();
                this.searchResults = data.results || [];
            } finally {
                this.searchLoading = false;
            }
        },
        async markNotificationsRead() {
            await fetch(`{{ route('notifications.read') }}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });
            window.location.reload();
        }
    };
}
</script>
@stack('scripts')
</body>
</html>
