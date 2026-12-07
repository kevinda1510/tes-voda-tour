<x-layouts.app title="Pengaturan" breadcrumb="Pengaturan">
    @php
        $tabs = [
            'profile' => 'Profil perusahaan',
            'notifications' => 'Notifikasi',
            'security' => 'Keamanan',
            'sessions' => 'Sesi aktif',
        ];
        $activeTab = array_key_exists($tab, $tabs) ? $tab : 'profile';
    @endphp

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-[#12334F] sm:text-3xl">Pengaturan</h1>
            <p class="mt-1 text-sm text-[#64748B]">Kelola profil workspace, notifikasi, dan keamanan akun.</p>
        </div>

        <nav class="flex flex-wrap gap-2 border-b border-[#E5E9ED] pb-3">
            @foreach($tabs as $key => $label)
                <a href="{{ route('settings.index', ['tab' => $key]) }}"
                   class="rounded-lg px-3 py-2 text-xs font-medium {{ $activeTab === $key ? 'bg-[#12334F] text-white' : 'bg-white text-[#64748B] hover:bg-[#F4F6F7]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        @if($activeTab === 'profile')
            <section class="voda-card max-w-3xl p-5 sm:p-7">
                <h2 class="mb-5 font-bold text-[#12334F]">Profil perusahaan</h2>
                <form method="POST" action="{{ route('settings.profile') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <label class="text-xs text-[#64748B]">Nama perusahaan
                        <input name="company_name" required maxlength="120" value="{{ $settings['company_name'] ?? 'Voda Trip' }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Industri
                        <input name="company_industry" value="{{ $settings['company_industry'] ?? 'Tour & Travel' }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Email
                        <input type="email" name="company_email" value="{{ $settings['company_email'] ?? '' }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Website
                        <input name="company_website" value="{{ $settings['company_website'] ?? '' }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Nomor WhatsApp Owner
                        <input type="tel" inputmode="numeric" name="owner_whatsapp" value="{{ $settings['owner_whatsapp'] ?? '' }}" pattern="[1-9][0-9]{7,14}" autocomplete="tel" placeholder="6281234567890" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                        <span class="mt-1 block text-[11px]">Gunakan format internasional, hanya angka (contoh: 6281234567890).</span>
                        @error('owner_whatsapp')
                            <span class="mt-1 block text-[11px] text-rose-600">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="text-xs text-[#64748B]">Mata uang
                        <input name="currency" required value="{{ $settings['currency'] ?? 'IDR' }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Zona waktu
                        <input name="timezone" required value="{{ $settings['timezone'] ?? 'Asia/Jakarta' }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Format tanggal
                        <input name="date_format" value="{{ $settings['date_format'] ?? 'd M Y' }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Bahasa
                        <input name="language" required value="{{ $settings['language'] ?? 'id' }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <div class="flex justify-end border-t border-[#E5E9ED] pt-4 sm:col-span-2">
                        <button class="rounded-lg bg-[#D04A0A] px-5 py-2.5 text-sm font-semibold text-white">Simpan profil</button>
                    </div>
                </form>
            </section>
        @elseif($activeTab === 'notifications')
            <section class="voda-card max-w-3xl p-5 sm:p-7">
                <h2 class="mb-2 font-bold text-[#12334F]">Preferensi notifikasi</h2>
                <p class="mb-5 text-xs text-[#64748B]">Pilih pengingat yang ingin diaktifkan untuk workspace.</p>
                <form method="POST" action="{{ route('settings.notifications') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @foreach([
                        'notify_deadlines' => 'Pengingat tenggat tugas',
                        'notify_followups' => 'Pengingat jadwal follow up',
                        'notify_payments' => 'Pengingat pembayaran dan piutang',
                    ] as $key => $label)
                        <label class="flex items-center justify-between gap-4 rounded-lg border border-[#E5E9ED] p-4 text-sm text-[#172B3A]">
                            <span>{{ $label }}</span>
                            <input type="checkbox" name="{{ $key }}" value="1" @checked(($settings[$key] ?? '1') === '1') class="rounded border-[#CBD5E1]">
                        </label>
                    @endforeach
                    <button class="rounded-lg bg-[#D04A0A] px-5 py-2.5 text-sm font-semibold text-white">Simpan notifikasi</button>
                </form>
            </section>
        @elseif($activeTab === 'security')
            <section class="voda-card max-w-3xl p-5 sm:p-7">
                <h2 class="mb-2 font-bold text-[#12334F]">Keamanan akun</h2>
                <p class="mb-5 text-xs text-[#64748B]">Gunakan password yang kuat dan jangan membagikannya.</p>
                <form method="POST" action="{{ route('settings.security') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <label class="text-xs text-[#64748B] sm:col-span-2">Password saat ini
                        <input type="password" name="current_password" required autocomplete="current-password" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Password baru
                        <input type="password" name="password" required minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <label class="text-xs text-[#64748B]">Konfirmasi password baru
                        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2.5 text-sm">
                    </label>
                    <div class="flex justify-end border-t border-[#E5E9ED] pt-4 sm:col-span-2">
                        <button class="rounded-lg bg-[#D04A0A] px-5 py-2.5 text-sm font-semibold text-white">Perbarui password</button>
                    </div>
                </form>
            </section>
        @else
            <section class="voda-card space-y-4 p-5 sm:p-7">
                <div>
                    <h2 class="font-bold text-[#12334F]">Sesi login</h2>
                    <p class="mt-1 text-xs text-[#64748B]">Daftar sesi yang tersimpan untuk akun Anda.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[520px] text-left text-xs">
                        <thead class="border-b border-[#E5E9ED] text-[#64748B]">
                            <tr><th class="py-3 pr-4">Alamat IP</th><th class="py-3 pr-4">Perangkat</th><th class="py-3">Aktivitas terakhir</th></tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9ED]">
                            @forelse($sessions as $session)
                                <tr>
                                    <td class="py-3 pr-4">{{ $session->ip_address ?: 'Tidak diketahui' }}</td>
                                    <td class="max-w-xs truncate py-3 pr-4">{{ $session->user_agent ?: 'Perangkat tidak diketahui' }}</td>
                                    <td class="py-3">{{ \App\Support\Format::dateId(\Carbon\Carbon::createFromTimestamp($session->last_activity)) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-6 text-center text-[#64748B]">Belum ada sesi tersimpan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="voda-card flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-[#12334F]">Pengaturan hak akses</h2>
                <p class="mt-1 text-xs text-[#64748B]">Atur izin akses anggota berdasarkan role.</p>
            </div>
            <a href="{{ route('team.index') }}" class="w-fit rounded-lg border border-[#E5E9ED] px-4 py-2 text-xs font-semibold text-[#12334F]">Buka Manajemen Tim</a>
        </section>
    </div>
</x-layouts.app>
