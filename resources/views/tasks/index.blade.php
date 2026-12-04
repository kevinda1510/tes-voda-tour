<x-layouts.app title="Tugas Harian" breadcrumb="Tugas Harian">
    <div x-data="{
        addTaskOpen: false,
        editTaskOpen: false,
        editTask: { id: null, title: '', description: '', pic_ids: [], priority: 'Sedang', status: 'Belum Dikerjakan', progress_percent: 0, due_date: '', notes: '' },
        openEdit(task) {
            this.editTask = { ...task };
            this.editTaskOpen = true;
        }
    }">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Tugas Harian</h1>
                <p class="text-sm text-[#64748B] mt-1">Atur prioritas, selesaikan pekerjaan bersama.</p>
            </div>
            @if(auth()->user()->hasPermission('tasks.manage'))
                <button type="button" @click="addTaskOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Tambah tugas
                </button>
            @endif
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Total tugas</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $stats['total'] }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ \App\Support\Format::dateId(now(), 'full') }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Sedang dikerjakan</span><span class="voda-kpi-pill"></span></div>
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
                    <a href="{{ route('tasks.index', ['tab' => 'all', 'view' => $viewMode]) }}"
                       class="pb-2 border-b-2 transition {{ $tab === 'all' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#172B3A]' }}">
                        Semua tugas
                    </a>
                    <a href="{{ route('tasks.index', ['tab' => 'mine', 'view' => $viewMode]) }}"
                       class="pb-2 border-b-2 transition {{ $tab === 'mine' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#172B3A]' }}">
                        Tugas saya
                    </a>
                    <a href="{{ route('tasks.index', ['tab' => 'archived', 'view' => $viewMode]) }}"
                       class="pb-2 border-b-2 transition {{ $tab === 'archived' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B] hover:text-[#172B3A]' }}">
                        Arsip
                    </a>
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
                <select name="pic_id" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <option value="">Semua PIC</option>
                    @foreach($teamMembers as $member)
                        <option value="{{ $member->id }}" @selected((string)$filters['pic_id'] === (string)$member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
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
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mt-4">
                    @foreach(\App\Models\Task::STATUSES as $colStatus)
                        @php $colTasks = $tasks->where('status', $colStatus); @endphp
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
                                            <form method="POST" action="{{ route('tasks.status', $task) }}">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status" onchange="this.form.submit()" class="text-[11px] border border-[#E5E9ED] rounded px-1.5 py-0.5 text-[#172B3A]">
                                                    @foreach(\App\Models\Task::STATUSES as $st)
                                                        <option value="{{ $st }}" @selected($task->status === $st)>{{ $st }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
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
                                        <form method="POST" action="{{ route('tasks.status', $task) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" onchange="this.form.submit()"
                                                    class="rounded-full border border-[#E5E9ED] bg-white px-2.5 py-1 text-[11px] font-medium text-[#172B3A]">
                                                @foreach(\App\Models\Task::STATUSES as $st)
                                                    <option value="{{ $st }}" @selected($task->status === $st)>{{ $st }}</option>
                                                @endforeach
                                            </select>
                                        </form>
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
                                                'pic_ids' => $task->assignees->pluck('id')->values()->all(),
                                                'priority' => $task->priority,
                                                'status' => $task->status,
                                                'progress_percent' => $task->progress_percent,
                                                'due_date' => $task->due_date?->format('Y-m-d') ?? '',
                                                'notes' => $task->notes ?? '',
                                            ];
                                        @endphp
                                        <button type="button"
                                                @click="openEdit(@js($editTaskData))"
                                                class="text-xs font-semibold text-[#28596B] hover:text-[#12334F] mr-2 cursor-pointer">
                                            Edit
                                        </button>
                                        @if(auth()->user()->hasPermission('tasks.manage'))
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

        {{-- Add Task Modal --}}
        @if(auth()->user()->hasPermission('tasks.manage'))
            <x-modal name="addTaskOpen" title="Tambah tugas">
                <form method="POST" action="{{ route('tasks.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama tugas</label>
                            <input type="text" name="title" required placeholder="Kirim rundown gathering"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">PIC (bisa pilih lebih dari satu)</label>
                            <select name="pic_ids[]" multiple required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm h-20">
                                @foreach($teamMembers as $m)
                                    <option value="{{ $m->id }}" @selected($m->id === auth()->id())>{{ $m->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Deskripsi</label>
                            <input type="text" name="description" placeholder="Kirim rundown final ke klien"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Deadline</label>
                            <input type="date" name="due_date" value="{{ now()->toDateString() }}"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Prioritas</label>
                            <select name="priority" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\Task::PRIORITIES as $pr)
                                    <option value="{{ $pr }}">{{ $pr }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Progress (%)</label>
                            <input type="number" name="progress_percent" min="0" max="100" value="0"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Status</label>
                            <select name="status" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\Task::STATUSES as $st)
                                    <option value="{{ $st }}">{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Pekerjaan terkait (opsional)</label>
                            <select name="job_id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="">Tanpa pekerjaan terkait</option>
                                @foreach($jobs as $j)
                                    <option value="{{ $j->id }}">{{ $j->job_code }} · {{ $j->client?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="addTaskOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>
        @endif

        {{-- Edit Task Modal --}}
        <x-modal name="editTaskOpen" title="Perbarui tugas">
            <form method="POST" :action="`/tugas-harian/${editTask.id}`" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if(auth()->user()->hasPermission('tasks.manage'))
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama tugas</label>
                            <input type="text" name="title" x-model="editTask.title" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">PIC</label>
                            <select name="pic_ids[]" multiple required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm h-20">
                                @foreach($teamMembers as $m)
                                    <option value="{{ $m->id }}" :selected="editTask.pic_ids.includes({{ $m->id }})">{{ $m->name }}</option>
                                @endforeach
                            </select>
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
                    @endif
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Status</label>
                        <select name="status" x-model="editTask.status" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\Task::STATUSES as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Progress (%)</label>
                        <input type="number" name="progress_percent" x-model="editTask.progress_percent" min="0" max="100" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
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
    </div>
</x-layouts.app>
