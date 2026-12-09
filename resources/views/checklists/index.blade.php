<x-layouts.app title="Checklist Harian" breadcrumb="Checklist Harian">
    <div x-data="checklistPage({
        overall: {{ $overallPercent }},
        members: @js(collect($memberProgress)->pluck('percent', 'user_id'))
    })">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Checklist Harian</h1>
                <p class="text-sm text-[#64748B] mt-1">
                    @if(auth()->user()->isStaff())
                        Centang rutinitas yang ditugaskan kepada Anda.
                    @else
                        Pantau progres tim; hanya karyawan PIC yang dapat mencentang tugasnya.
                    @endif
                </p>
            </div>
            @if(auth()->user()->hasPermission('checklists.manage'))
                <button type="button" @click="addRoutineOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Tambah rutinitas
                </button>
            @endif
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Tugas rutin</div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $totalToday }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $distinctRoutineTypes }} jenis rutinitas harian</div>
            </div>
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Progress hari ini ({{ \App\Support\Format::dateId($selectedDate) }})</div>
                <div class="text-3xl font-bold text-[#12334F] mt-2" x-text="overall + '%'">{{ $overallPercent }}%</div>
                <div class="text-xs text-[#64748B] mt-2">Penyelesaian tanggal terpilih</div>
            </div>
            @foreach(array_slice($memberProgress, 0, 2) as $mp)
                <div class="voda-card p-5">
                    <div class="text-xs font-medium text-[#64748B]">{{ $mp['name'] }}</div>
                    <div class="text-3xl font-bold text-[#12334F] mt-2" x-text="(members[{{ $mp['user_id'] }}] ?? {{ $mp['percent'] }}) + '%'">{{ $mp['percent'] }}%</div>
                    <div class="text-xs text-[#64748B] mt-2">Penyelesaian ({{ $mp['done'] }}/{{ $mp['total'] }})</div>
                </div>
            @endforeach
        </div>

        {{-- Weekly Routine Matrix --}}
        <div class="voda-card p-5 mb-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#12334F]">Rutinitas tim</h2>
                    <p class="text-xs text-[#64748B]">
                        {{ \App\Support\Format::dateId($weekStart, 'short_day') }} – {{ \App\Support\Format::dateId($weekEnd) }}
                    </p>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <a href="{{ route('checklists.index', ['week_start' => $weekStart->copy()->subWeek()->toDateString(), 'date' => $selectedDate]) }}"
                       class="px-2.5 py-1.5 rounded-lg border border-[#E5E9ED] hover:bg-[#F4F6F7]">‹ Minggu lalu</a>
                    <a href="{{ route('checklists.index', ['week_start' => now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString(), 'date' => now()->toDateString()]) }}"
                       class="px-2.5 py-1.5 rounded-lg border border-[#E5E9ED] font-medium hover:bg-[#F4F6F7]">Hari ini</a>
                    <a href="{{ route('checklists.index', ['week_start' => $weekStart->copy()->addWeek()->toDateString(), 'date' => $selectedDate]) }}"
                       class="px-2.5 py-1.5 rounded-lg border border-[#E5E9ED] hover:bg-[#F4F6F7]">Minggu depan ›</a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[780px]">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">PIC</th>
                            <th class="py-3 px-3">Uraian tugas</th>
                            <th class="py-3 px-3">Tenggat</th>
                            <th class="py-3 px-3 text-center">Total</th>
                            @foreach($days as $day)
                                <th class="py-2 px-2 text-center rounded-t-lg {{ $day['date'] === $selectedDate ? 'bg-orange-50 text-[#D04A0A] font-semibold' : '' }}">
                                    <a href="{{ route('checklists.index', ['week_start' => $weekStart->toDateString(), 'date' => $day['date']]) }}" class="block">
                                        <div>{{ $day['day_label'] }}</div>
                                        <div class="text-[10px]">{{ $day['date_label'] }}</div>
                                    </a>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED] text-xs">
                        @forelse($routines as $routine)
                            @php
                                $weekDoneCount = 0;
                                $activeWeekCount = 0;
                                foreach ($days as $d) {
                                    if (! $routine->isActiveOn($d['date'])) {
                                        continue;
                                    }
                                    $activeWeekCount++;
                                    $ent = $entryMap[$routine->id.'|'.$d['date']] ?? null;
                                    if ($ent && $ent->is_completed) {
                                        $weekDoneCount++;
                                    }
                                }
                            @endphp
                            <tr class="hover:bg-[#F4F6F7]/60">
                                <td class="py-3.5 pr-3 font-semibold text-[#172B3A]">{{ $routine->user?->name }}</td>
                                <td class="py-3.5 px-3 text-[#172B3A]">{{ $routine->name }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $routine->due_time }}</td>
                                <td class="py-3.5 px-3 text-center font-semibold text-[#12334F] tabular-nums">{{ $weekDoneCount }} / {{ $activeWeekCount }}</td>
                                @foreach($days as $day)
                                    @php
                                        $entry = $entryMap[$routine->id.'|'.$day['date']] ?? null;
                                        $checked = $entry && $entry->is_completed;
                                        $isSelectedCol = $day['date'] === $selectedDate;
                                        $isActiveDay = $routine->isActiveOn($day['date']);
                                        $isFutureDay = $day['date'] > now()->toDateString();
                                        $canCheck = $isActiveDay && ! $isFutureDay && auth()->user()->isStaff() && (int) $routine->user_id === (int) auth()->id();
                                    @endphp
                                    <td class="py-3 px-2 text-center {{ $isSelectedCol ? 'bg-orange-50/70' : '' }}">
                                        <button type="button"
                                                @if($canCheck)
                                                    @click="toggleCheck({{ $routine->id }}, '{{ $day['date'] }}', $event)"
                                                @else
                                                    disabled
                                                @endif
                                                data-checked="{{ $checked ? '1' : '0' }}"
                                                title="{{ $isFutureDay ? 'Checklist belum dapat diisi untuk hari mendatang' : ($isActiveDay ? ($canCheck ? ($checked && $entry->completed_at ? 'Selesai '.$entry->completed_at->format('H:i') : 'Klik untuk tandai selesai') : 'Hanya karyawan yang ditugaskan dapat mencentang') : 'Hari nonaktif untuk rutinitas ini') }}"
                                                class="w-6 h-6 rounded-md inline-flex items-center justify-center border transition {{ $canCheck ? 'cursor-pointer' : 'cursor-not-allowed' }} {{ $isFutureDay || ! $isActiveDay ? 'bg-[#F4F6F7] border-[#E5E9ED] text-[#CBD5E1]' : ($checked ? ($isSelectedCol ? 'bg-[#D04A0A] border-[#D04A0A] text-white' : 'bg-[#12334F] border-[#12334F] text-white') : 'bg-white border-[#E5E9ED] hover:border-[#28596B]') }}">
                                            @if($checked)
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @endif
                                        </button>
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="py-10 text-center text-xs text-[#64748B]">Belum ada tugas rutin terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="voda-card p-5">
            <div class="font-bold text-sm text-[#12334F]">Satu checklist, progres seluruh tim.</div>
            <p class="text-xs text-[#64748B] mt-1">Karyawan PIC mencentang rutinitasnya sendiri. Owner dapat melihat progres dan menambahkan rutinitas; histori dan persentase tim tersimpan otomatis.</p>
        </div>

        @if(auth()->user()->hasPermission('checklists.manage'))
            <x-modal name="addRoutineOpen" title="Tambah rutinitas">
                <form method="POST" action="{{ route('checklists.routines.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Uraian tugas</label>
                            <input type="text" name="name" required placeholder="Posting Poster" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">PIC</label>
                            <select name="user_id" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach($teamUsers as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tenggat waktu</label>
                            <input type="text" name="due_time" required value="09.00 WIB" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Hari aktif</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 rounded-lg border border-[#E5E9ED] p-3">
                                @foreach(\App\Models\RoutineTask::ACTIVE_DAYS as $day)
                                    <label class="flex items-center gap-2 text-xs text-[#172B3A]">
                                        <input type="checkbox" name="active_days[]" value="{{ $day }}" @checked(in_array($day, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'], true)) class="rounded border-[#CBD5E1]">
                                        {{ $day }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="addRoutineOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>

    @push('scripts')
        <script>
            function checklistPage(init) {
                return {
                    addRoutineOpen: false,
                    overall: init.overall,
                    members: init.members,
                    async toggleCheck(routineId, dateStr, event) {
                        const btn = event.currentTarget;
                        const res = await fetch(`{{ route('checklists.toggle') }}`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: JSON.stringify({ routine_task_id: routineId, checklist_date: dateStr })
                        });
                        if (res.ok) {
                            window.location.reload();
                        }
                    }
                };
            }
        </script>
    @endpush
</x-layouts.app>
