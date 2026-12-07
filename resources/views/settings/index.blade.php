<x-layouts.app title="Pengaturan" breadcrumb="Pengaturan">
    <div x-data="{ tab: '{{ $tab }}' }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Pengaturan</h1>
                <p class="text-sm text-[#64748B] mt-1">Sesuaikan ruang kerja dengan kebutuhan tim Anda.</p>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="flex items-center gap-6 border-b border-[#E5E9ED] mb-6 text-sm overflow-x-auto">
            <button type="button" @click="tab = 'profile'" :class="tab === 'profile' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]'" class="pb-3 border-b-2 whitespace-nowrap cursor-pointer">Profil perusahaan</button>
            <button type="button" @click="tab = 'access'" :class="tab === 'access' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]'" class="pb-3 border-b-2 whitespace-nowrap cursor-pointer">Anggota & akses</button>
            <button type="button" @click="tab = 'notifications'" :class="tab === 'notifications' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]'" class="pb-3 border-b-2 whitespace-nowrap cursor-pointer">Notifikasi</button>
            <button type="button" @click="tab = 'security'" :class="tab === 'security' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]'" class="pb-3 border-b-2 whitespace-nowrap cursor-pointer">Keamanan</button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Main Left Column --}}
            <div class="lg:col-span-2 space-y-5">
                <div class="voda-card p-6" x-show="tab === 'profile'">
                    <h2 class="text-base font-bold text-[#12334F]">Profil perusahaan</h2>
                    <p class="text-xs text-[#64748B] mb-5">Identitas yang ditampilkan pada workspace dan laporan.</p>

                    <form method="POST" action="{{ route('settings.profile') }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-[#64748B] mb-1">Nama perusahaan</label>
                                <input type="text" name="company_name" value="{{ $settings['company_name'] ?? 'Voda Trip' }}" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#64748B] mb-1">Website</label>
                                <input type="text" name="company_website" value="{{ $settings['company_website'] ?? 'vodatrip.id' }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#64748B] mb-1">Email perusahaan</label>
                                <input type="email" name="company_email" value="{{ $settings['company_email'] ?? 'halo@vodatrip.id' }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#64748B] mb-1">Bidang usaha</label>
                                <input type="text" name="company_industry" value="{{ $settings['company_industry'] ?? 'Tour, travel, event & dokumentasi' }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#64748B] mb-1">Mata uang</label>
                                <input type="text" name="currency" value="{{ $settings['currency'] ?? 'IDR · Rupiah Indonesia' }}" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#64748B] mb-1">Zona waktu</label>
                                <input type="text" name="timezone" value="{{ $settings['timezone'] ?? 'Asia/Jakarta · WIB' }}" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#64748B] mb-1">Format tanggal</label>
                                <input type="text" name="date_format" value="{{ $settings['date_format'] ?? 'DD MMM YYYY' }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#64748B] mb-1">Bahasa</label>
                                <input type="text" name="language" value="{{ $settings['language'] ?? 'Bahasa Indonesia' }}" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div class="pt-4 flex justify-end">
                            <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">
                                Simpan perubahan
                            </button>
                        </div>
                    </form>
                </div>

                <div class="voda-card p-6" x-show="tab === 'access'" x-cloak>
                    <h2 class="text-base font-bold text-[#12334F]">Ringkasan Peran</h2>
                    <p class="text-xs text-[#64748B] mb-4">Kelola anggota dan detail hak akses di halaman Manajemen Tim.</p>
                    <div class="divide-y divide-[#E5E9ED] text-xs">
                        @foreach($roles as $role)
                            <div class="py-3">
                                <div class="font-bold text-sm text-[#12334F]">{{ $role->name }}</div>
                                <div class="text-[#64748B] mt-0.5">{{ $role->description }}</div>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('team.index') }}" class="inline-block mt-4 text-xs font-semibold text-[#D04A0A] hover:underline">Buka Manajemen Tim →</a>
                </div>

                <div class="voda-card p-6" x-show="tab === 'notifications'" x-cloak>
                    <h2 class="text-base font-bold text-[#12334F]">Preferensi Notifikasi</h2>
                    <p class="text-xs text-[#64748B] mb-4">Atur pengingat otomatis di workspace.</p>
                    <form method="POST" action="{{ route('settings.notifications') }}" class="space-y-4 text-sm">
                        @csrf
                        @method('PUT')
                        <label class="flex items-center justify-between py-2 border-b border-[#E5E9ED]">
                            <span>Tenggat tugas dan pekerjaan</span>
                            <input type="checkbox" name="notify_deadlines" value="1" @checked(($settings['notify_deadlines'] ?? '1') === '1') class="w-4 h-4 accent-[#12334F]">
                        </label>
                        <label class="flex items-center justify-between py-2 border-b border-[#E5E9ED]">
                            <span>Pengingat follow up</span>
                            <input type="checkbox" name="notify_followups" value="1" @checked(($settings['notify_followups'] ?? '1') === '1') class="w-4 h-4 accent-[#12334F]">
                        </label>
                        <label class="flex items-center justify-between py-2">
                            <span>Pembayaran dan piutang</span>
                            <input type="checkbox" name="notify_payments" value="1" @checked(($settings['notify_payments'] ?? '1') === '1') class="w-4 h-4 accent-[#12334F]">
                        </label>
                        <div class="pt-3 flex justify-end">
                            <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-xs font-semibold cursor-pointer">Simpan Notifikasi</button>
                        </div>
                    </form>
                </div>

                {{-- Keamanan & Sesi --}}
                <div class="voda-card p-6" x-show="tab === 'profile' || tab === 'security'">
                    <h2 class="text-base font-bold text-[#12334F] mb-4">Keamanan & sesi</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs pb-5 border-b border-[#E5E9ED]">
                        <div>
                            <div class="font-semibold text-[#172B3A]">Autentikasi dua langkah</div>
                            <p class="text-[#64748B] mt-1">Status saat ini: <strong class="text-[#12334F]">{{ auth()->user()->two_factor_enabled ? 'Aktif' : 'Nonaktif' }}</strong></p>
                            <form method="POST" action="{{ route('settings.two-factor') }}" class="mt-2">
                                @csrf
                                <button type="submit" class="font-semibold text-[#D04A0A] hover:underline cursor-pointer">
                                    {{ auth()->user()->two_factor_enabled ? 'Nonaktifkan →' : 'Aktifkan →' }}
                                </button>
                            </form>
                        </div>
                        <div>
                            <div class="font-semibold text-[#172B3A]">Sesi aktif ({{ $sessions->count() }})</div>
                            @foreach($sessions->take(2) as $sess)
                                <div class="text-[#64748B] mt-1 truncate">{{ $sess->ip_address }} · {{ \Carbon\Carbon::createFromTimestamp($sess->last_activity)->diffForHumans() }}</div>
                            @endforeach
                        </div>
                    </div>

                    <form method="POST" action="{{ route('settings.security') }}" class="mt-5 space-y-3" x-show="tab === 'security'" x-cloak>
                        @csrf
                        @method('PUT')
                        <div class="text-sm font-bold text-[#12334F]">Ubah Kata Sandi</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <input type="password" name="current_password" required placeholder="Password saat ini" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                            <input type="password" name="password" required placeholder="Password baru (min 8)" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                            <input type="password" name="password_confirmation" required placeholder="Konfirmasi password baru" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                        </div>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-[#12334F] text-white text-xs font-semibold cursor-pointer">Perbarui Password</button>
                    </form>
                </div>
            </div>

            {{-- Right Summary Cards --}}
            <div class="space-y-5">
                <div class="voda-card p-5">
                    <h3 class="text-base font-bold text-[#12334F]">Workspace Anda, tetap aman.</h3>
                    <p class="text-xs text-[#64748B] mt-1 mb-4">Kelola hak akses berdasarkan peran.</p>
                    <div class="space-y-3 text-xs">
                        @foreach($roles as $role)
                            <div>
                                <div class="font-bold text-[#12334F]">{{ $role->name }}</div>
                                <div class="text-[#64748B]">{{ $role->description }}</div>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('team.index') }}" class="inline-block mt-4 text-xs font-semibold text-[#D04A0A] hover:underline">Atur peran & hak akses →</a>
                </div>

                <div class="voda-card p-5">
                    <h3 class="text-base font-bold text-[#12334F] mb-3">Notifikasi penting</h3>
                    <div class="space-y-3 text-xs text-[#64748B]">
                        <div class="flex justify-between"><span>Tenggat tugas dan pekerjaan</span><span class="font-semibold text-[#12334F]">{{ ($settings['notify_deadlines'] ?? '1') === '1' ? 'Aktif' : 'Mati' }}</span></div>
                        <div class="flex justify-between"><span>Pengingat follow up</span><span class="font-semibold text-[#12334F]">{{ ($settings['notify_followups'] ?? '1') === '1' ? 'Aktif' : 'Mati' }}</span></div>
                        <div class="flex justify-between"><span>Pembayaran dan piutang</span><span class="font-semibold text-[#12334F]">{{ ($settings['notify_payments'] ?? '1') === '1' ? 'Aktif' : 'Mati' }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
