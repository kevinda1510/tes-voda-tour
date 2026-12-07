@php
    $isOwner = auth()->user()->isAdmin();
@endphp

<x-layouts.app title="Tugas Request" breadcrumb="Tugas Request">
    <div x-data="{
        addTaskOpen: false,
        editTaskOpen: false,
        completionConfirmationOpen: false,
        pendingStatusSelect: null,
        editTask: { id: null, title: '', description: '', pic_id: null, priority: 'Sedang', due_date: '', notes: '' },
        openEdit(task) {
            this.editTask = { ...task };
            this.editTaskOpen = true;
        },
        handleTaskStatusChange(select) {
            if (select.value === 'Selesai') {
                this.pendingStatusSelect = select;
                this.completionConfirmationOpen = true;
                return;
            }

            select.form.submit();
        },
        cancelTaskCompletion() {
            if (this.pendingStatusSelect) {
                this.pendingStatusSelect.value = this.pendingStatusSelect.dataset.previousStatus;
            }

            this.pendingStatusSelect = null;
            this.completionConfirmationOpen = false;
        },
        confirmTaskCompletion() {
            if (! this.pendingStatusSelect) {
                this.completionConfirmationOpen = false;
                return;
            }

            const form = this.pendingStatusSelect.form;
            this.pendingStatusSelect = null;
            this.completionConfirmationOpen = false;
            form.submit();
        }
    }">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Tugas Request</h1>
                <p class="text-sm text-[#64748B] mt-1">Owner memberi tugas; karyawan menerima lalu memperbarui statusnya.</p>
            </div>
            @if($isOwner)
                <button type="button" @click="addTaskOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Buat request
                </button>
            @endif
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Total request</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $stats['total'] }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ \App\Support\Format::dateId(now(), 'full') }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Sedang diproses</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $stats['in_progress'] }}</div>
                <div class="text-xs text-[#64748B] mt-2">Dalam progres tim</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Selesai</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $stats['done'] }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $stats['done_rate'] }}% dari seluruh tugas</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Perlu perhatian</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#D04A0A] mt-2">{{ $stats['overdue'] }}</div>
                <div class="text-xs text-[#64748B] mt-2">Melewati tenggat waktu</div>
            </div>
        </div>

        {{-- Main Card --}}
        <div class="voda-card p-5 mb-6">
            {{-- Tabs + View Toggle --}}
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E5E9ED]">
                <div class="flex items-center gap-6 text-sm">
                    @unless($isStaff)
                        <a href="{{ route('tasks.index', ['tab' => 'all', 'view' => $viewMode]) }}"
                           class="pb-2 border-b-2 transition {{ $tab === 'all' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#172B3A]' }}">
                            Semua tugas
                        </a>
                    @endunless
                    <a href="{{ route('tasks.index', ['tab' => 'mine', 'view' => $viewMode]) }}"
                       class="pb-2 border-b-2 transition {{ $tab === 'mine' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#172B3A]' }}">
                        Tugas saya
                    </a>
                    @unless($isStaff)
                        <a href="{{ route('tasks.index', ['tab' => 'archived', 'view' => $viewMode]) }}"
                           class="pb-2 border-b-2 transition {{ $tab === 'archived' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#172B3A]' }}">
                            Arsip
                        </a>
                    @endunless
                </div>

                <div class="flex items-center gap-2 bg-[#F4F6F7] p-1 rounded-lg border border-[#E5E9ED]">
                    <a href="{{ route('tasks.index', array_merge($filters, ['tab' => $tab, 'view' => 'table'])) }}"
                       class="px-3 py-1.5 rounded-md text-xs font-semibold transition {{ $viewMode === 'table' ? 'bg-orange-50 text-[#D04A0A] border border-orange-200' : 'text-[#64748B]' }}">
                        ≡ Tabel
                    </a>
                    <a href="{{ route('tasks.index', array_merge($filters, ['tab' => $tab, 'view' => 'kanban'])) }}"
                       class="px-3 py-1.5 rounded-md text-xs font-semibold transition {{ $viewMode === 'kanban' ? 'bg-orange-50 text-[#D04A0A] border border-orange-200' : 'text-[#64748B]' }}">
                        ▥ Kanban
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('tasks.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 my-4">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari tugas..."
                       class="lg:col-span-2 rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs focus:outline-none focus:border-[#28596B]">
                @unless($isStaff)
                    <select name="pic_id" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                        <option value="">Semua PIC</option>
                        @foreach($teamMembers as $member)
                            <option value="{{ $member->id }}" @selected((string)$filters['pic_id'] === (string)$member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                @endunless
                <select name="status" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <option value="">Semua status</option>
                    @foreach(\App\Models\Task::STATUSES as $st)
                        <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <select name="priority" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <option value="">Prioritas</option>
                    @foreach(\App\Models\Task::PRIORITIES as $pr)
                        <option value="{{ $pr }}" @selected($filters['priority'] === $pr)>{{ $pr }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-[#12334F] text-white text-xs font-semibold px-3 py-2 cursor-pointer">Filter</button>
                    @if(array_filter($filters))
                        <a href="{{ route('tasks.index', ['tab' => $tab, 'view' => $viewMode]) }}"
                           class="rounded-lg bg-orange-50 text-[#D04A0A] border border-orange-200 text-xs font-semibold px-3 py-2">×</a>
                    @endif
                </div>
            </form>

            @if($viewMode === 'kanban')
                {{-- Kanban View (matches Figma page 17) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mt-4">
                    @foreach(\App\Models\Task::STATUSES as $colStatus)
                        @php
                            $colTasks = $tasks->where('status', $colStatus);
                        @endphp
                        <div class="rounded-xl bg-[#F4F6F7] border border-[#E5E9ED] p-3.5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xs font-bold text-[#12334F]">{{ $colStatus }}</span>
                                <span class="text-xs font-semibold text-[#64748B]">{{ $colTasks->count() }}</span>
                            </div>
                            <div class="space-y-3">
                                @forelse($colTasks as $task)
                                    <div class="bg-white rounded-xl border border-[#E5E9ED] p-3.5 shadow-2xs">
                                        <div class="font-semibold text-sm text-[#172B3A]">{{ $task->title }}</div>
                                        <div class="text-xs text-[#64748B] mt-2">{{ $task->primaryPicNames() }}</div>
                                        <div class="text-xs mt-0.5 {{ $task->isOverdue() ? 'text-[#D04A0A] font-semibold' : 'text-[#64748B]' }}">
                                            {{ \App\Support\Format::dateId($task->due_date) }}
                                        </div>
                                        <div class="flex items-center justify-between mt-3 pt-2.5 border-t border-[#E5E9ED]">
                                            <span class="text-[11px] font-medium {{ $task->status === 'Selesai' ? 'text-emerald-700' : 'text-[#D04A0A]' }}">
                                                {{ $task->status === 'Selesai' ? '✓ Selesai' : 'Prioritas '.strtolower($task->priority) }}
                                            </span>
                                            @if($isOwner)
                                                <span class="text-[10px] {{ $task->accepted_at ? 'text-emerald-700' : 'text-amber-700' }}">
                                                    {{ $task->accepted_at ? 'Diterima' : 'Menunggu diterima' }}
                                                </span>
                                            @elseif($task->accepted_at)
                                                <form method="POST" action="{{ route('tasks.status', $task) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="status" @change="handleTaskStatusChange($event.target)" data-previous-status="{{ $task->status }}" class="text-[11px] border border-[#E5E9ED] rounded px-1.5 py-0.5 text-[#172B3A]">
                                                        @foreach(\App\Models\Task::STATUSES as $st)
                                                            <option value="{{ $st }}" @selected($task->status === $st)>{{ $st }}</option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('tasks.accept', $task) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded bg-[#D04A0A] px-2 py-1 text-[10px] font-semibold text-white cursor-pointer">
                                                        Terima
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-xs text-[#64748B] text-center py-6">Kosong</div>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                {{-- Table View (matches Figma page 2) --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[760px]">
                        <thead>
                            <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                                <th class="py-3 pr-4">Nama tugas</th>
                                <th class="py-3 px-3">PIC</th>
                                <th class="py-3 px-3">Deadline</th>
                                <th class="py-3 px-3">Prioritas</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3">Progress</th>
                                <th class="py-3 pl-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9ED] text-xs">
                            @forelse($tasks as $task)
                                <tr class="hover:bg-[#F4F6F7]/60">
                                    <td class="py-3.5 pr-4">
                                        <div class="font-semibold text-sm text-[#172B3A]">{{ $task->title }}</div>
                                        @if($task->description)
                                            <div class="text-xs text-[#64748B] mt-0.5">{{ $task->description }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 font-medium text-[#172B3A]">{{ $task->primaryPicNames() }}</td>
                                    <td class="py-3.5 px-3 whitespace-nowrap {{ $task->isOverdue() ? 'text-[#D04A0A] font-semibold' : 'text-[#64748B]' }}">
                                        {{ \App\Support\Format::dateId($task->due_date) }}
                                        @if($task->isOverdue())
                                            <span class="block text-[10px]">Terlambat</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <span class="font-medium {{ $task->priority === 'Tinggi' ? 'text-[#D04A0A]' : 'text-[#64748B]' }}">{{ $task->priority }}</span>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        @if($isOwner)
                                            <div class="font-medium text-[#172B3A]">{{ $task->status }}</div>
                                            <div class="mt-1 text-[10px] {{ $task->accepted_at ? 'text-emerald-700' : 'text-amber-700' }}">
                                                {{ $task->accepted_at ? 'Sudah diterima' : 'Menunggu diterima' }}
                                            </div>
                                        @elseif($task->accepted_at)
                                            <form method="POST" action="{{ route('tasks.status', $task) }}">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status" @change="handleTaskStatusChange($event.target)" data-previous-status="{{ $task->status }}"
                                                        class="rounded-full border border-[#E5E9ED] bg-white px-2.5 py-1 text-[11px] font-medium text-[#172B3A]">
                                                    @foreach(\App\Models\Task::STATUSES as $st)
                                                        <option value="{{ $st }}" @selected($task->status === $st)>{{ $st }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('tasks.accept', $task) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-[#D04A0A] px-3 py-1.5 text-[11px] font-semibold text-white cursor-pointer">
                                                    Terima tugas
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <div class="flex items-center gap-2">
                                            <div class="w-20 h-1.5 rounded-full bg-[#F4F6F7] overflow-hidden">
                                                <div class="h-full bg-[#28596B] rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                                            </div>
                                            <span class="font-medium text-[#172B3A] tabular-nums">{{ $task->progress_percent }}%</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                                        @php
                                            $editTaskData = [
                                                'id' => $task->id,
                                                'title' => $task->title,
                                                'description' => $task->description ?? '',
                                                'pic_id' => $task->assignees->firstWhere('pivot.is_primary', true)?->id
                                                    ?? $task->assignees->first()?->id,
                                                'priority' => $task->priority,
                                                'due_date' => $task->due_date?->format('Y-m-d') ?? '',
                                                'notes' => $task->notes ?? '',
                                            ];
                                        @endphp
                                        @if($isOwner)
                                            <button type="button"
                                                    @click="openEdit(@js($editTaskData))"
                                                    class="text-xs font-semibold text-[#28596B] hover:text-[#12334F] mr-2 cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="inline" onsubmit="return confirm('Hapus tugas ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-xs text-[#64748B]">Tidak ada tugas yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="mt-4 pt-3 border-t border-[#E5E9ED] text-xs text-[#64748B]">
                Menampilkan {{ $tasks->count() }} tugas
            </div>
        </div>

        {{-- Team Workload Card --}}
        @unless($isStaff)
        <div class="voda-card p-5">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-center">
                <div class="font-bold text-sm text-[#12334F]">Beban kerja tim</div>
                @foreach($teamMembers as $member)
                    @php
                        $mTotal = $member->assignedTasks->count();
                        $mDone = $member->assignedTasks->where('status', 'Selesai')->count();
                    @endphp
                    <div>
                        <div class="text-sm font-semibold text-[#172B3A]">{{ $member->name }}</div>
                        <div class="text-xs text-[#64748B]">{{ $mTotal }} tugas · {{ $mDone }} selesai</div>
                    </div>
                @endforeach
            </div>
        </div>
        @endunless

        <div x-show="completionConfirmationOpen" x-cloak x-transition.opacity
             class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/45 p-4 backdrop-blur-[1px]"
             role="dialog" aria-modal="true" aria-labelledby="task-completion-title"
             @click.self="cancelTaskCompletion()"
             @keydown.escape.window="cancelTaskCompletion()">
            <div class="w-full max-w-md rounded-2xl border border-[#E5E9ED] bg-white p-6 shadow-2xl">
                <h2 id="task-completion-title" class="text-lg font-bold text-[#12334F]">Konfirmasi penyelesaian tugas</h2>
                <p class="mt-2 text-sm text-[#64748B]">
                    Setelah dikonfirmasi, status menjadi Selesai dan laporan pekerjaan akan dikirim otomatis ke Owner melalui WhatsApp.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="cancelTaskCompletion()"
                            class="rounded-lg bg-[#F4F6F7] px-4 py-2.5 text-sm font-medium text-[#64748B]">
                        Belum, kembali
                    </button>
                    <button type="button" @click="confirmTaskCompletion()"
                            class="rounded-lg bg-[#D04A0A] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#B93E08]">
                        Ya, tugas telah selesai
                    </button>
                </div>
            </div>
        </div>

        {{-- Add Task Modal --}}
        @if($isOwner)
            <x-modal name="addTaskOpen" title="Buat tugas request">
                <form method="POST" action="{{ route('tasks.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama tugas</label>
                            <input type="text" name="title" required placeholder="Kirim rundown gathering"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Karyawan penerima</label>
                            <select name="pic_id" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="">Pilih karyawan</option>
                                @foreach($teamMembers as $m)
                                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Deadline (opsional)</label>
                            <input type="date" name="due_date"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <p class="text-xs text-[#64748B]">Request dimulai dengan status Belum Diproses. Karyawan perlu menerima request sebelum mengubah status.</p>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="addTaskOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>
        @endif

        {{-- Edit Task Modal --}}
        @if($isOwner)
        <x-modal name="editTaskOpen" title="Perbarui tugas request">
            <form method="POST" :action="`/tugas-harian/${editTask.id}`" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Karyawan penerima</label>
                        <select name="pic_id" x-model="editTask.pic_id" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach($teamMembers as $m)
                                <option value="{{ $m->id }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nama tugas</label>
                        <input type="text" name="title" x-model="editTask.title" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Deskripsi</label>
                        <input type="text" name="description" x-model="editTask.description" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Deadline</label>
                        <input type="date" name="due_date" x-model="editTask.due_date" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Prioritas</label>
                        <select name="priority" x-model="editTask.priority" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\Task::PRIORITIES as $pr)
                                <option value="{{ $pr }}">{{ $pr }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Catatan</label>
                        <textarea name="notes" x-model="editTask.notes" rows="2" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="editTaskOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </x-modal>
        @endif
    </div>
</x-layouts.app>
