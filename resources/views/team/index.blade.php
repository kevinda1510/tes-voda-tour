<x-layouts.app title="Manajemen Tim" breadcrumb="Manajemen Tim">
    <div x-data="{
        inviteOpen: false,
        editOpen: false,
        permOpen: false,
        editMember: { id: null, name: '', email: '', job_title: '', phone: '', role_id: '', is_active: true },
        openEdit(m) { this.editMember = { ...m }; this.editOpen = true; }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Manajemen Tim</h1>
                <p class="text-sm text-[#64748B] mt-1">Orang-orang di balik setiap momen berkesan.</p>
            </div>
            @if(auth()->user()->isAdmin())
                <button type="button" @click="inviteOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Undang anggota
                </button>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 text-xs">
            <span class="font-medium text-[#64748B]">{{ $activeCount }} anggota aktif</span>
            <form method="GET" action="{{ route('team.index') }}" class="flex items-center gap-2">
                <select name="role" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] bg-white px-3 py-1.5">
                    <option value="">Semua peran</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->slug }}" @selected($roleFilter === $r->slug)>{{ $r->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari anggota..." class="rounded-lg border border-[#E5E9ED] bg-white px-3 py-1.5">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#12334F] text-white font-semibold cursor-pointer">Cari</button>
            </form>
        </div>

        {{-- Member Cards (matches Figma page 14) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mb-6">
            @foreach($members as $member)
                @php
                    $totalT = $member->assignedTasks->count();
                    $doneT = $member->assignedTasks->where('status', 'Selesai')->count();
                    $pctT = $totalT > 0 ? (int) round(($doneT / $totalT) * 100) : 0;
                @endphp
                <div class="voda-card p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between">
                            <div class="w-14 h-14 rounded-full bg-[#12334F] text-white flex items-center justify-center text-lg font-bold">
                                {{ $member->initials() }}
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $member->is_active ? 'text-emerald-700' : 'text-rose-600' }}">
                                <span class="w-2 h-2 rounded-full {{ $member->is_active ? 'bg-emerald-600' : 'bg-rose-500' }}"></span>
                                {{ $member->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <h3 class="text-xl font-bold text-[#12334F] mt-4">{{ $member->name }}</h3>
                        <div class="text-xs text-[#64748B] mt-0.5">{{ $member->job_title ?? 'Tim Voda Trip' }}</div>
                        <div class="text-xs text-[#64748B] mt-0.5">{{ $member->email }}</div>

                        <div class="mt-3">
                            <span class="inline-block px-3 py-1 rounded-md bg-[#F4F6F7] text-[#172B3A] text-xs font-medium">
                                {{ $member->role?->name ?? 'Staff' }}
                            </span>
                        </div>

                        <div class="mt-5">
                            <div class="flex justify-between text-xs mb-1.5">
                                <span class="text-[#64748B]">{{ $totalT }} tugas · {{ $doneT }} selesai</span>
                                <span class="font-bold text-[#12334F]">{{ $pctT }}%</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-[#F4F6F7] overflow-hidden">
                                <div class="h-full bg-[#28596B] rounded-full" style="width: {{ $pctT }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 pt-3 border-t border-[#E5E9ED] flex items-center justify-between">
                        @if(auth()->user()->isAdmin())
                            @php
                                $editMemberData = [
                                    'id' => $member->id,
                                    'name' => $member->name,
                                    'email' => $member->email,
                                    'job_title' => $member->job_title ?? '',
                                    'phone' => $member->phone ?? '',
                                    'role_id' => $member->role_id,
                                    'is_active' => (bool)$member->is_active,
                                ];
                            @endphp
                            <button type="button"
                                    @click="openEdit(@js($editMemberData))"
                                    class="text-xs font-semibold text-[#D04A0A] hover:underline cursor-pointer">
                                Edit detail & akses →
                            </button>
                        @else
                            <span class="text-xs text-[#64748B]">Anggota tim</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Role & Access Matrix --}}
        <div class="voda-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#12334F]">Peran dan hak akses</h2>
                    <p class="text-xs text-[#64748B]">Pembatasan akses diterapkan langsung pada middleware backend.</p>
                </div>
                @if(auth()->user()->isAdmin())
                    <button type="button" @click="permOpen = true" class="text-xs font-semibold text-[#D04A0A] hover:underline cursor-pointer">
                        Kelola hak akses →
                    </button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs min-w-[600px]">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-2.5 pr-3">Akses workspace</th>
                            <th class="py-2.5 px-3">Admin</th>
                            <th class="py-2.5 px-3">Manager</th>
                            <th class="py-2.5 pl-3">Staff</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED] text-[#172B3A]">
                        <tr><td class="py-3 pr-3 font-medium">Tugas, checklist, dan laporan</td><td class="py-3 px-3">Penuh</td><td class="py-3 px-3">Sesuai izin</td><td class="py-3 pl-3">Milik sendiri</td></tr>
                        <tr><td class="py-3 pr-3 font-medium">Database klien dan leads</td><td class="py-3 px-3">Penuh</td><td class="py-3 px-3">Sesuai izin</td><td class="py-3 pl-3">Jadwal ditugaskan</td></tr>
                        <tr><td class="py-3 pr-3 font-medium">Keuangan dan keuntungan</td><td class="py-3 px-3">Penuh</td><td class="py-3 px-3">Sesuai izin</td><td class="py-3 pl-3 text-rose-600">Diblokir (403)</td></tr>
                        <tr><td class="py-3 pr-3 font-medium">Manajemen anggota</td><td class="py-3 px-3">Penuh</td><td class="py-3 px-3">Sesuai izin</td><td class="py-3 pl-3 text-rose-600">Diblokir (403)</td></tr>
                        <tr><td class="py-3 pr-3 font-medium">Export laporan perusahaan</td><td class="py-3 px-3">Penuh</td><td class="py-3 px-3">Sesuai izin</td><td class="py-3 pl-3">Laporan sendiri</td></tr>
                        <tr><td class="py-3 pr-3 font-medium">Pengaturan dan hak akses</td><td class="py-3 px-3">Penuh</td><td class="py-3 px-3 text-[#64748B]">Tidak ada</td><td class="py-3 pl-3 text-rose-600">Diblokir (403)</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        @if(auth()->user()->isAdmin())
            <x-modal name="inviteOpen" title="Undang anggota">
                <form method="POST" action="{{ route('team.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama</label>
                            <input type="text" name="name" required placeholder="Anggota baru" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Email</label>
                            <input type="email" name="email" required placeholder="nama@vodatrip.id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Jabatan / Divisi</label>
                            <input type="text" name="job_title" placeholder="Creative & Production" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Peran</label>
                            <select name="role_id" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach($roles as $r)
                                    <option value="{{ $r->id }}" @selected($r->slug === 'staff')>{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Password awal (wajib, minimal 8 karakter)</label>
                            <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="inviteOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="editOpen" title="Edit anggota tim" subtitle="Menonaktifkan akun memblokir login namun menjaga seluruh histori pekerjaan.">
                <form method="POST" :action="`/tim/${editMember.id}`" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama</label>
                            <input type="text" name="name" x-model="editMember.name" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Email</label>
                            <input type="email" name="email" x-model="editMember.email" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Jabatan</label>
                            <input type="text" name="job_title" x-model="editMember.job_title" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Peran</label>
                            <select name="role_id" x-model="editMember.role_id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach($roles as $r)
                                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Status akun</label>
                            <select name="is_active" x-model="editMember.is_active" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Reset password (opsional)</label>
                            <input type="password" name="password" placeholder="Kosongkan jika tidak diubah" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="editOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="permOpen" title="Kelola hak akses role">
                <div class="space-y-6">
                    @foreach($roles->where('slug', '!=', 'admin') as $role)
                        <form method="POST" action="{{ route('team.permissions', $role) }}" class="p-4 rounded-xl border border-[#E5E9ED] space-y-3">
                            @csrf
                            @method('PUT')
                            <div class="flex items-center justify-between">
                                <div class="font-bold text-sm text-[#12334F]">{{ $role->name }}</div>
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#D04A0A] text-white text-xs font-semibold cursor-pointer">Simpan {{ $role->name }}</button>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                                @foreach(['tasks.manage' => 'Kelola tugas', 'checklists.manage' => 'Kelola rutinitas', 'reports.view_all' => 'Lihat semua laporan', 'jobs.manage' => 'Kelola jadwal & job', 'clients.manage' => 'Kelola klien', 'leads.manage' => 'Kelola leads', 'finance.view' => 'Lihat keuangan', 'exports.all' => 'Pusat laporan'] as $permKey => $permLabel)
                                    <label class="inline-flex items-center gap-2 text-[#172B3A]">
                                        <input type="checkbox" name="permissions[{{ $permKey }}]" value="1" @checked($role->allows($permKey)) class="rounded border-[#E5E9ED]">
                                        <span>{{ $permLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </form>
                    @endforeach
                </div>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
