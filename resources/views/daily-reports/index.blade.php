<x-layouts.app title="Laporan Harian" breadcrumb="Laporan Harian">
    <div x-data="{
        addReportOpen: false,
        editReportOpen: false,
        editReport: { id: null, report_date: '', task_type: 'Rutinan', description: '', due_date: '', notes: '' },
        openEdit(r) { this.editReport = { ...r }; this.editReportOpen = true; }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Laporan Harian</h1>
                <p class="text-sm text-[#64748B] mt-1">Catat progres dan pencapaian setiap hari.</p>
            </div>
            @if(! $canViewAll)
                <button type="button" @click="addReportOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Tambah laporan
                </button>
            @endif
        </div>

        <div class="voda-card p-5 mb-6">
            <div class="mb-4">
                <h2 class="text-sm font-bold tracking-wide text-[#12334F] uppercase">LAPORAN HARIAN - {{ $selectedMemberName }}</h2>
                <p class="text-xs text-[#64748B] mt-0.5">Rekam pekerjaan rutin dan permintaan khusus.</p>
            </div>

            <form method="GET" action="{{ route('daily-reports.index') }}" class="flex flex-wrap items-center gap-3 mb-5">
                @if($canViewAll)
                    <select name="user_id" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                        <option value="">Pilih karyawan</option>
                        @foreach($teamUsers as $u)
                            <option value="{{ $u->id }}" @selected((string)$filters['user_id'] === (string)$u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                @endif
                @if(! $canViewAll || $filters['user_id'])
                    <input type="date" name="start_date" value="{{ $filters['start_date'] }}" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <input type="date" name="end_date" value="{{ $filters['end_date'] }}" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <select name="task_type" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                        <option value="">Tipe tugas</option>
                        @foreach(\App\Models\DailyReport::TYPES as $type)
                            <option value="{{ $type }}" @selected($filters['task_type'] === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-[#12334F] text-white text-xs font-semibold cursor-pointer">Terapkan</button>

                    <div class="ml-auto flex items-center gap-2">
                        <a href="{{ route('daily-reports.export.excel', $filters) }}"
                           class="px-3.5 py-2 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] text-xs font-medium text-[#172B3A] hover:bg-[#E5E9ED]">Export Excel</a>
                        <a href="{{ route('daily-reports.export.pdf', $filters) }}"
                           class="px-3.5 py-2 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] text-xs font-medium text-[#172B3A] hover:bg-[#E5E9ED]">PDF ↓</a>
                    </div>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[740px]">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">Tanggal</th>
                            <th class="py-3 px-3">PIC</th>
                            <th class="py-3 px-3">Tipe tugas</th>
                            <th class="py-3 px-3">Uraian tugas</th>
                            <th class="py-3 px-3">Tenggat waktu</th>
                            <th class="py-3 px-3">Catatan</th>
                            @unless($canViewAll)
                                <th class="py-3 pl-3 text-right">Aksi</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED] text-xs">
                        @if($canViewAll && ! $filters['user_id'])
                            <tr>
                                <td colspan="6" class="py-10 text-center text-xs text-[#64748B]">Pilih karyawan untuk melihat laporan hariannya.</td>
                            </tr>
                        @else
                        @forelse($reports as $report)
                            <tr class="hover:bg-[#F4F6F7]/60">
                                <td class="py-3.5 pr-3 whitespace-nowrap text-[#64748B]">{{ \App\Support\Format::dateId($report->report_date) }}</td>
                                <td class="py-3.5 px-3 font-medium text-[#172B3A]">{{ $report->user?->name }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $report->task_type }}</td>
                                <td class="py-3.5 px-3 font-semibold text-[#172B3A]">
                                    {{ $report->description }}
                                    @if($report->task)
                                        <span class="block text-[10px] font-normal text-[#28596B]">Terkait: {{ $report->task->task_code }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap text-[#64748B]">{{ \App\Support\Format::dateId($report->due_date) }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $report->notes ?? '-' }}</td>
                                @unless($canViewAll)
                                    <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                                        <button type="button"
                                                @click="openEdit(@js([
                                                    "id" => $report->id,
                                                    "report_date" => $report->report_date->format("Y-m-d"),
                                                    "task_type" => $report->task_type,
                                                    "description" => $report->description,
                                                    "due_date" => $report->due_date?->format("Y-m-d") ?? "",
                                                    "notes" => $report->notes ?? "",
                                                ]))"
                                                class="text-xs font-semibold text-[#28596B] mr-2 cursor-pointer">Edit</button>
                                        <form method="POST" action="{{ route('daily-reports.destroy', $report) }}" class="inline" onsubmit="return confirm('Hapus laporan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                @endunless
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canViewAll ? 6 : 7 }}" class="py-10 text-center text-xs text-[#64748B]">Belum ada laporan harian pada filter ini.</td>
                            </tr>
                        @endforelse
                        @endif
                    </tbody>
                </table>
            </div>

            <div class="mt-4 pt-3 border-t border-[#E5E9ED] text-xs text-[#64748B]">
                {{ $totalReports }} laporan · {{ $workingDaysCount }} hari kerja
            </div>
        </div>

        @if(! $canViewAll || $filters['user_id'])
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="voda-card p-5 lg:col-span-2">
                <h2 class="text-base font-bold text-[#12334F]">Aktivitas tujuh hari terakhir</h2>
                <p class="text-xs text-[#64748B] mb-4">Rutinan dan by request</p>
                <div class="h-48">
                    <canvas id="dailyReportChart"></canvas>
                </div>
            </div>
            <div class="voda-card p-5">
                <h2 class="text-base font-bold text-[#12334F] mb-4">Rekapitulasi periode</h2>
                <div class="space-y-4 text-sm">
                    <div class="flex justify-between"><span class="text-[#64748B]">Total laporan</span><span class="font-bold text-[#12334F]">{{ $totalReports }}</span></div>
                    <div class="flex justify-between"><span class="text-[#64748B]">Tugas rutin</span><span class="font-bold text-[#12334F]">{{ $rutinanCount }}</span></div>
                    <div class="flex justify-between"><span class="text-[#64748B]">By request</span><span class="font-bold text-[#12334F]">{{ $byRequestCount }}</span></div>
                    <div class="flex justify-between"><span class="text-[#64748B]">Tepat waktu</span><span class="font-bold text-[#12334F]">{{ $onTimeRate }}%</span></div>
                </div>
            </div>
        </div>
        @endif

        {{-- Add Report Modal --}}
        @unless($canViewAll)
        <x-modal name="addReportOpen" title="Tambah laporan">
            <form method="POST" action="{{ route('daily-reports.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Anggota</label>
                        <input type="text" readonly value="{{ auth()->user()->name }}" class="w-full rounded-lg border border-[#E5E9ED] bg-[#F4F6F7] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal</label>
                        <input type="date" name="report_date" required value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tipe tugas</label>
                        <select name="task_type" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\DailyReport::TYPES as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Terkait tugas (opsional)</label>
                        <select name="task_id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            <option value="">Tidak ada tugas terkait</option>
                            @foreach($tasks as $t)
                                <option value="{{ $t->id }}">{{ $t->task_code }} · {{ $t->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Uraian tugas</label>
                        <input type="text" name="description" required placeholder="Koordinasi gathering Bandung" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tenggat waktu</label>
                        <input type="date" name="due_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Catatan</label>
                        <input type="text" name="notes" placeholder="Rundown terkonfirmasi" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="addReportOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </x-modal>
        @endunless

        {{-- Edit Report Modal --}}
        @unless($canViewAll)
        <x-modal name="editReportOpen" title="Edit laporan harian">
            <form method="POST" :action="`/laporan-harian/${editReport.id}`" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal</label>
                        <input type="date" name="report_date" x-model="editReport.report_date" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tipe tugas</label>
                        <select name="task_type" x-model="editReport.task_type" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\DailyReport::TYPES as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Uraian tugas</label>
                        <input type="text" name="description" x-model="editReport.description" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tenggat waktu</label>
                        <input type="date" name="due_date" x-model="editReport.due_date" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Catatan</label>
                        <input type="text" name="notes" x-model="editReport.notes" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="editReportOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </x-modal>
        @endunless
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const ctx = document.getElementById('dailyReportChart');
                if (!ctx || !window.Chart) return;
                const rows = @json($sevenDays);
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: rows.map(r => r.label),
                        datasets: [{
                            data: rows.map(r => r.count),
                            backgroundColor: rows.map(r => r.is_today ? '#D04A0A' : '#28596B'),
                            borderRadius: 6,
                            barThickness: 28,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#E5E9ED' } }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-layouts.app>
