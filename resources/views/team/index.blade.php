<x-layouts.app title="Manajemen Tim" breadcrumb="Manajemen Tim">
    @php
        $permissionLabels = [
            'tasks.manage' => 'Kelola tugas',
            'tasks.update_own' => 'Perbarui tugas sendiri',
            'checklists.manage' => 'Kelola checklist rutin',
            'reports.view_all' => 'Lihat laporan semua anggota',
            'jobs.manage' => 'Kelola pekerjaan dan jadwal',
            'clients.manage' => 'Kelola klien',
            'leads.manage' => 'Kelola leads dan follow up',
            'finance.view' => 'Lihat data keuangan',
            'finance.manage' => 'Kelola transaksi keuangan',
            'team.manage' => 'Kelola tim',
            'exports.all' => 'Lihat dan export laporan',
            'settings.manage' => 'Kelola pengaturan',
        ];
    @endphp

    <div x-data="{ addMemberOpen: false }" class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-[#12334F] sm:text-3xl">Manajemen Tim</h1>
                <p class="mt-1 text-sm text-[#64748B]">Kelola anggota, status akun, role, dan hak akses.</p>
            </div>
            @if(auth()->user()->isAdmin())
                <button type="button" @click="addMemberOpen = true"
                        class="rounded-lg bg-[#D04A0A] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#B93E08]">
                    + Tambah anggota
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Anggota terdaftar</div>
                <div class="mt-2 text-3xl font-bold text-[#12334F]">{{ $members->count() }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Akun aktif</div>
                <div class="mt-2 text-3xl font-bold text-[#12334F]">{{ $activeCount }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Role tersedia</div>
                <div class="mt-2 text-3xl font-bold text-[#12334F]">{{ $roles->count() }}</div>
            </div>
        </div>

        <section class="voda-card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-[#E5E9ED] p-5 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="font-bold text-[#12334F]">Daftar anggota</h2>
                <form method="GET" action="{{ route('team.index') }}" class="flex flex-wrap gap-2">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau email"
                           class="min-w-48 rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <select name="role" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                        <option value="">Semua role</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->slug }}" @selected($roleFilter === $role->slug)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                    <button class="rounded-lg bg-[#12334F] px-3 py-2 text-xs font-semibold text-white">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-xs">
                    <thead class="bg-[#F4F6F7] text-[11px] text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Tugas selesai</th>
                            <th class="px-4 py-3">Status</th>
                            @if(auth()->user()->isAdmin())
                                <th class="px-4 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED]">
                        @forelse($members as $member)
                            <tr>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-[#172B3A]">{{ $member->name }}</div>
                                    <div class="mt-1 text-[#64748B]">{{ $member->email }} · {{ $member->job_title ?? 'Tim Voda Trip' }}</div>
                                </td>
                                <td class="px-4 py-4">{{ $member->role?->name ?? 'Tanpa role' }}</td>
                                <td class="px-4 py-4">
                                    {{ $member->assignedTasks->where('status', 'Selesai')->count() }} / {{ $member->assignedTasks->count() }}
                                </td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-medium {{ $member->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $member->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                @if(auth()->user()->isAdmin())
                                    <td class="px-4 py-4 text-right">
                                        <details class="inline-block text-left">
                                            <summary class="cursor-pointer rounded-lg border border-[#E5E9ED] px-3 py-2 font-medium text-[#12334F]">Ubah</summary>
                                            <form method="POST" action="{{ route('team.update', $member) }}" class="mt-2 w-72 space-y-3 rounded-xl border border-[#E5E9ED] bg-white p-4 shadow-lg">
                                                @csrf
                                                @method('PUT')
                                                <label class="block text-[11px] text-[#64748B]">Nama
                                                    <input name="name" value="{{ $member->name }}" required class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                                                </label>
                                                <label class="block text-[11px] text-[#64748B]">Email
                                                    <input type="email" name="email" value="{{ $member->email }}" required class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                                                </label>
                                                <label class="block text-[11px] text-[#64748B]">Jabatan
                                                    <input name="job_title" value="{{ $member->job_title }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                                                </label>
                                                <label class="block text-[11px] text-[#64748B]">Telepon
                                                    <input name="phone" value="{{ $member->phone }}" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                                                </label>
                                                <label class="block text-[11px] text-[#64748B]">Role
                                                    <select name="role_id" required class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                                                        @foreach($roles as $role)
                                                            <option value="{{ $role->id }}" @selected($member->role_id === $role->id)>{{ $role->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <label class="block text-[11px] text-[#64748B]">Status akun
                                                    <select name="is_active" required class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                                                        <option value="1" @selected($member->is_active)>Aktif</option>
                                                        <option value="0" @selected(! $member->is_active)>Nonaktif</option>
                                                    </select>
                                                </label>
                                                <label class="block text-[11px] text-[#64748B]">Password baru (opsional)
                                                    <input type="password" name="password" minlength="8" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                                                </label>
                                                <button class="w-full rounded-lg bg-[#12334F] px-3 py-2 text-xs font-semibold text-white">Simpan perubahan</button>
                                            </form>
                                        </details>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->isAdmin() ? 5 : 4 }}" class="px-5 py-10 text-center text-[#64748B]">Belum ada anggota yang cocok dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if(auth()->user()->isAdmin())
            <section class="space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-[#12334F]">Hak akses role</h2>
                    <p class="mt-1 text-xs text-[#64748B]">Perubahan berlaku untuk seluruh anggota dengan role terkait.</p>
                </div>
                @foreach($roles->where('slug', '!=', 'admin') as $role)
                    <form method="POST" action="{{ route('team.permissions', $role) }}" class="voda-card space-y-4 p-5">
                        @csrf
                        @method('PUT')
                        <h3 class="font-semibold text-[#172B3A]">{{ $role->name }}</h3>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($permissionLabels as $key => $label)
                                <label class="flex items-start gap-2 text-xs text-[#475569]">
                                    <input type="checkbox" name="permissions[{{ $key }}]" value="1" @checked($role->allows($key)) class="mt-0.5 rounded border-[#CBD5E1]">
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <button class="rounded-lg bg-[#12334F] px-4 py-2 text-xs font-semibold text-white">Simpan hak akses</button>
                    </form>
                @endforeach
            </section>

            <x-modal name="addMemberOpen" title="Tambah anggota tim">
                <form method="POST" action="{{ route('team.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="text-xs text-[#64748B]">Nama
                            <input name="name" required class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </label>
                        <label class="text-xs text-[#64748B]">Email
                            <input type="email" name="email" required class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </label>
                        <label class="text-xs text-[#64748B]">Jabatan
                            <input name="job_title" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </label>
                        <label class="text-xs text-[#64748B]">Telepon
                            <input name="phone" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </label>
                        <label class="text-xs text-[#64748B]">Role
                            <select name="role_id" required class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs text-[#64748B]">Password awal (minimal 8 karakter)
                            <input type="password" name="password" minlength="8" required autocomplete="new-password" class="mt-1 w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </label>
                    </div>
                    <div class="flex justify-end border-t border-[#E5E9ED] pt-4">
                        <button class="rounded-lg bg-[#D04A0A] px-5 py-2.5 text-sm font-semibold text-white">Buat akun</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
