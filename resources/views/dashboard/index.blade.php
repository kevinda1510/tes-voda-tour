<x-layouts.app title="Dashboard" breadcrumb="Dashboard">
    <div x-data="{ addJobOpen: false }">
        {{-- Page Title & CTA --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Halo, {{ auth()->user()->name }}!</h1>
                <p class="text-sm text-[#64748B] mt-1">Selamat datang di Voda Trip.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <form method="GET" action="{{ route('dashboard') }}">
                    <select name="period" onchange="this.form.submit()"
                            class="rounded-lg border border-[#E5E9ED] bg-white px-3 py-2 text-xs font-medium text-[#172B3A] focus:outline-none focus:border-[#28596B]">
                        <option value="2026-11" @selected($period === '2026-11')>November 2026</option>
                        <option value="2026-12" @selected($period === '2026-12')>Desember 2026</option>
                        <option value="2026-10" @selected($period === '2026-10')>Oktober 2026</option>
                        <option value="all" @selected($period === 'all')>Semua Periode</option>
                    </select>
                </form>
                @if(auth()->user()->hasPermission('jobs.manage') || auth()->user()->isManager())
                    <button type="button" @click="addJobOpen = true"
                            class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-xs sm:text-sm font-semibold transition cursor-pointer">
                        + Tambah pekerjaan
                    </button>
                @endif
            </div>
        </div>

        {{-- Primary 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-4">
            <div class="voda-card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-[#64748B]">Total Pekerjaan</span>
                    <span class="voda-kpi-pill"></span>
                </div>
                <div class="text-3xl font-bold text-[#12334F] mt-2 tabular-nums">{{ $summary['total_jobs'] }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $summary['completed_jobs'] }} selesai · {{ $summary['active_jobs'] }} dalam proses</div>
            </div>

            <div class="voda-card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-[#64748B]">Total Klien</span>
                    <span class="voda-kpi-pill"></span>
                </div>
                <div class="text-3xl font-bold text-[#12334F] mt-2 tabular-nums">{{ $summary['total_clients'] }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $summary['total_clients'] }} klien aktif · {{ $periodLabel }}</div>
            </div>

            @if($canViewFinance)
                <div class="voda-card p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-[#64748B]">Total Omzet</span>
                        <span class="voda-kpi-pill"></span>
                    </div>
                    <div class="text-2xl sm:text-[26px] font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_revenue']) }}</div>
                    <div class="text-xs text-[#64748B] mt-2">{{ $periodLabel }} · Biaya: {{ \App\Support\Format::rupiah($summary['total_cost']) }}</div>
                </div>

                <div class="voda-card p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-[#64748B]">Total Laba Bersih</span>
                        <span class="voda-kpi-pill"></span>
                    </div>
                    <div class="text-2xl sm:text-[26px] font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['net_profit']) }}</div>
                    <div class="text-xs text-[#64748B] mt-2">Margin laba {{ \App\Support\Format::percent($summary['profit_margin']) }}</div>
                </div>
            @else
                <div class="voda-card p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-[#64748B]">Tugas Terlambat</span>
                        <span class="voda-kpi-pill"></span>
                    </div>
                    <div class="text-3xl font-bold text-[#D04A0A] mt-2 tabular-nums">{{ $overdueTasks->count() }}</div>
                    <div class="text-xs text-[#64748B] mt-2">Perlu segera ditindaklanjuti</div>
                </div>

                <div class="voda-card p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-[#64748B]">Jadwal Mendatang</span>
                        <span class="voda-kpi-pill"></span>
                    </div>
                    <div class="text-3xl font-bold text-[#12334F] mt-2 tabular-nums">{{ $upcomingJobs->count() }}</div>
                    <div class="text-xs text-[#64748B] mt-2">Penugasan kru aktif</div>
                </div>
            @endif
        </div>

        {{-- Sub-KPI Strip --}}
        <div class="voda-card px-5 py-4 mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4 divide-y sm:divide-y-0 sm:divide-x divide-[#E5E9ED]">
            <div class="flex items-center gap-3 pt-1 sm:pt-0">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                <div>
                    <div class="text-[11px] text-[#64748B]">Pekerjaan berjalan</div>
                    <div class="text-sm font-bold text-[#172B3A]">{{ $summary['active_jobs'] }} pekerjaan</div>
                </div>
            </div>
            <div class="flex items-center gap-3 pt-3 sm:pt-0 sm:pl-4">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 shrink-0"></span>
                <div>
                    <div class="text-[11px] text-[#64748B]">Pekerjaan selesai</div>
                    <div class="text-sm font-bold text-[#172B3A]">{{ $summary['completed_jobs'] }} pekerjaan</div>
                </div>
            </div>
            @if($canViewFinance)
                <div class="flex items-center gap-3 pt-3 sm:pt-0 sm:pl-4">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#D04A0A] shrink-0"></span>
                    <div>
                        <div class="text-[11px] text-[#64748B]">Total piutang</div>
                        <div class="text-sm font-bold text-[#D04A0A] tabular-nums">{{ \App\Support\Format::rupiah($summary['total_receivables']) }}</div>
                    </div>
                </div>
            @else
                <div class="flex items-center gap-3 pt-3 sm:pt-0 sm:pl-4">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#28596B] shrink-0"></span>
                    <div>
                        <div class="text-[11px] text-[#64748B]">Status akun</div>
                        <div class="text-sm font-bold text-[#172B3A]">{{ auth()->user()->role?->name }}</div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Middle Charts & Breakdown Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
            @if($canViewFinance)
                <div class="voda-card p-5 lg:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h2 class="text-base font-bold text-[#12334F]">Performa bisnis</h2>
                            <p class="text-xs text-[#64748B]">Omzet, laba, dan jumlah pekerjaan · 6 bulan terakhir</p>
                        </div>
                        <div class="flex items-center gap-4 text-xs text-[#64748B]">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#28596B]"></span> Omzet</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#D04A0A]"></span> Laba bersih</span>
                        </div>
                    </div>
                    <div class="h-64">
                        <canvas id="dashboardPerformanceChart"></canvas>
                    </div>
                </div>
            @else
                <div class="voda-card p-5 lg:col-span-2">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-base font-bold text-[#12334F]">Tugas Terlambat & Prioritas</h2>
                            <p class="text-xs text-[#64748B]">Daftar tugas yang melewati tenggat waktu</p>
                        </div>
                        <a href="{{ route('tasks.index') }}" class="text-xs font-semibold text-[#D04A0A] hover:underline">Buka tugas →</a>
                    </div>
                    <div class="divide-y divide-[#E5E9ED]">
                        @forelse($overdueTasks as $ot)
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-sm font-semibold text-[#172B3A]">{{ $ot->title }}</div>
                                    <div class="text-xs text-[#64748B]">Deadline: <span class="text-[#D04A0A] font-medium">{{ \App\Support\Format::dateId($ot->due_date) }}</span> · {{ $ot->primaryPicNames() }}</div>
                                </div>
                                <x-status-badge :status="$ot->status" />
                            </div>
                        @empty
                            <div class="py-8 text-center text-xs text-[#64748B]">Tidak ada tugas yang terlambat.</div>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Distribusi Pekerjaan & Sumber Leads --}}
            <div class="voda-card p-5 space-y-5">
                <div>
                    <h2 class="text-base font-bold text-[#12334F]">Distribusi pekerjaan</h2>
                    <p class="text-xs text-[#64748B]">{{ $summary['total_jobs'] }} pekerjaan · {{ $periodLabel }}</p>

                    @php
                        $donePct = $summary['total_jobs'] > 0 ? round(($summary['completed_jobs'] / $summary['total_jobs']) * 100) : 0;
                        $actPct = 100 - $donePct;
                    @endphp
                    <div class="mt-3 h-3 rounded-full overflow-hidden bg-[#F4F6F7] flex">
                        <div class="bg-[#28596B] h-full" style="width: {{ $donePct }}%"></div>
                        <div class="bg-amber-400 h-full" style="width: {{ $actPct }}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-xs mt-2 text-[#64748B]">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#28596B]"></span> Selesai {{ $summary['completed_jobs'] }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Berjalan {{ $summary['active_jobs'] }}</span>
                    </div>

                    <div class="mt-3 pt-3 border-t border-[#E5E9ED] space-y-1.5">
                        @foreach($jobTypeDistribution->take(4) as $dist)
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-[#64748B] truncate">{{ $dist['type'] }}</span>
                                <span class="font-semibold text-[#172B3A]">{{ $dist['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pt-4 border-t border-[#E5E9ED]">
                    <h3 class="text-sm font-bold text-[#12334F] mb-3">Sumber leads terbanyak</h3>
                    @php $maxSource = max(1, (int) ($leadSourceCounts->max('total') ?? 1)); @endphp
                    <div class="space-y-2.5">
                        @foreach($leadSourceCounts->take(3) as $src)
                            <div class="grid grid-cols-12 items-center gap-2 text-xs">
                                <span class="col-span-5 text-[#64748B] truncate">{{ $src->source }}</span>
                                <div class="col-span-5 h-2 rounded-full bg-[#F4F6F7] overflow-hidden">
                                    <div class="h-full rounded-full bg-[#28596B]" style="width: {{ round(($src->total / $maxSource) * 100) }}%"></div>
                                </div>
                                <span class="col-span-2 text-right font-medium text-[#172B3A]">{{ $src->total }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom Grid: Upcoming Jobs + Follow Ups + Recent Activity + Team/Overdue/Receivables --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="voda-card p-5 lg:col-span-2 space-y-6">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-base font-bold text-[#12334F]">Pekerjaan mendatang</h2>
                        <a href="{{ route('schedules.index') }}" class="text-xs font-semibold text-[#D04A0A] hover:underline">Lihat kalender →</a>
                    </div>
                    <div class="divide-y divide-[#E5E9ED]">
                        @forelse($upcomingJobs as $job)
                            <div class="py-3 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-11 h-11 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] flex flex-col items-center justify-center shrink-0">
                                        <span class="text-sm font-bold text-[#12334F] leading-none">{{ $job->job_date->format('d') }}</span>
                                        <span class="text-[10px] font-semibold text-[#64748B] uppercase mt-0.5">{{ strtoupper(\App\Support\Format::dateId($job->job_date, 'short_day')) }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-[#172B3A] truncate">{{ $job->title }}</div>
                                        <div class="text-xs text-[#64748B] truncate">{{ $job->city ?? '-' }} · {{ $job->crewNamesSummary() }}</div>
                                    </div>
                                </div>
                                <x-status-badge :status="$job->preparation_status" />
                            </div>
                        @empty
                            <div class="py-6 text-xs text-[#64748B]">Tidak ada pekerjaan mendatang.</div>
                        @endforelse
                    </div>
                </div>

                @if(auth()->user()->isAdmin() || auth()->user()->isManager())
                    <div class="pt-4 border-t border-[#E5E9ED]">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-base font-bold text-[#12334F]">Follow up hari ini</h2>
                            <a href="{{ route('followups.index') }}" class="text-xs font-semibold text-[#D04A0A] hover:underline">{{ $followupsToday->count() }} perlu dihubungi →</a>
                        </div>
                        <div class="divide-y divide-[#E5E9ED]">
                            @forelse($followupsToday as $fu)
                                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                    <span class="font-semibold text-[#172B3A]">{{ $fu->contactName() }}</span>
                                    <span class="text-[#64748B] truncate">{{ $fu->topic() }}</span>
                                    <a href="{{ route('followups.index') }}" class="font-semibold text-[#D04A0A] shrink-0">{{ $fu->scheduled_at->format('H.i') }} WIB →</a>
                                </div>
                            @empty
                                <div class="py-4 text-xs text-[#64748B]">Semua follow up telah ditindaklanjuti.</div>
                            @endforelse
                        </div>
                    </div>
                @endif

                <div class="pt-4 border-t border-[#E5E9ED] grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <h3 class="text-xs font-bold text-[#12334F] uppercase tracking-wider mb-2">Kinerja Tim</h3>
                        <div class="space-y-2">
                            @foreach($teamPerformance as $tp)
                                <div class="text-xs">
                                    <div class="flex justify-between mb-1">
                                        <span class="font-medium text-[#172B3A]">{{ $tp['name'] }}</span>
                                        <span class="text-[#64748B]">{{ $tp['done'] }}/{{ $tp['total'] }} tugas ({{ $tp['rate'] }}%)</span>
                                    </div>
                                    <div class="h-1.5 rounded-full bg-[#F4F6F7] overflow-hidden">
                                        <div class="h-full bg-[#28596B] rounded-full" style="width: {{ $tp['rate'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @if($canViewFinance)
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-xs font-bold text-[#12334F] uppercase tracking-wider">Piutang Belum Lunas</h3>
                                <a href="{{ route('receivables.index') }}" class="text-[11px] font-semibold text-[#D04A0A] hover:underline">Detail →</a>
                            </div>
                            <div class="space-y-2">
                                @forelse($unpaidJobs as $uj)
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-[#172B3A] truncate">{{ $uj->client?->name }}</span>
                                        <span class="font-semibold text-[#D04A0A] tabular-nums">{{ \App\Support\Format::rupiah($uj->remainingBalance()) }}</span>
                                    </div>
                                @empty
                                    <div class="text-xs text-[#64748B]">Seluruh tagihan lunas.</div>
                                @endforelse
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right Panel: Recent Activity & Overdue Tasks --}}
            <div class="space-y-5">
                <div class="voda-card p-5">
                    <h2 class="text-base font-bold text-[#12334F]">Aktivitas terbaru</h2>
                    <p class="text-xs text-[#64748B] mb-4">{{ \App\Support\Format::dateId(now(), 'full') }}</p>
                    <div class="space-y-4">
                        @forelse($recentActivities as $act)
                            <div class="flex items-start gap-3">
                                <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $loop->first ? 'bg-[#D04A0A]' : 'bg-[#64748B]' }}"></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-[#172B3A]">{{ $act->module }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $act->description }}</div>
                                    <div class="text-[10px] text-[#64748B] mt-0.5">{{ $act->created_at?->diffForHumans() }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-[#64748B]">Belum ada aktivitas tercatat.</div>
                        @endforelse
                    </div>
                </div>

                @if($overdueTasks->isNotEmpty())
                    <div class="voda-card p-5 border-l-4 border-l-[#D04A0A]">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-sm font-bold text-[#12334F]">Tugas Terlambat ({{ $overdueTasks->count() }})</h3>
                            <a href="{{ route('tasks.index') }}" class="text-xs font-semibold text-[#D04A0A] hover:underline">Lihat →</a>
                        </div>
                        <div class="space-y-2">
                            @foreach($overdueTasks->take(3) as $ot)
                                <div class="text-xs">
                                    <div class="font-semibold text-[#172B3A]">{{ $ot->title }}</div>
                                    <div class="text-[#D04A0A]">Deadline {{ \App\Support\Format::dateId($ot->due_date) }} · {{ $ot->primaryPicNames() }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Modal: Tambah Pekerjaan --}}
        @if(auth()->user()->hasPermission('jobs.manage') || auth()->user()->isManager())
            <x-modal name="addJobOpen" title="Tambah pekerjaan">
                <form method="POST" action="{{ route('clients.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama pekerjaan</label>
                            <input type="text" name="title" required placeholder="Gathering PT Langit Indonesia"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:outline-none focus:border-[#28596B]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama klien</label>
                            <input type="text" name="name" required placeholder="PT Langit Indonesia" list="existing-clients-list"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:outline-none focus:border-[#28596B]">
                            <datalist id="existing-clients-list">
                                @foreach($clients as $c)
                                    <option value="{{ $c->name }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Jenis pekerjaan</label>
                            <select name="job_type" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:outline-none focus:border-[#28596B]">
                                @foreach(\App\Models\Job::TYPES as $type)
                                    <option value="{{ $type }}">{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal pekerjaan</label>
                            <input type="date" name="job_date" required value="{{ now()->toDateString() }}"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:outline-none focus:border-[#28596B]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Kota</label>
                            <input type="text" name="city" placeholder="Bandung"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:outline-none focus:border-[#28596B]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal transaksi (Rp)</label>
                            <input type="text" name="transaction_amount" required placeholder="18000000"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:outline-none focus:border-[#28596B]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Status</label>
                            <select name="status" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:outline-none focus:border-[#28596B]">
                                @foreach(\App\Models\Job::STATUSES as $st)
                                    @if($st !== 'Dibatalkan')
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Rincian kebutuhan</label>
                            <input type="text" name="needs_detail" placeholder="Foto, video, drone"
                                   class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:outline-none focus:border-[#28596B]">
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="addJobOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>

    @if($canViewFinance)
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const ctx = document.getElementById('dashboardPerformanceChart');
                    if (!ctx || !window.Chart) return;
                    const data = @json($monthlyTrend);
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: data.map(d => d.label),
                            datasets: [
                                {
                                    label: 'Omzet',
                                    data: data.map(d => d.revenue),
                                    backgroundColor: '#28596B',
                                    borderRadius: 6,
                                    barPercentage: 0.65,
                                },
                                {
                                    label: 'Laba bersih',
                                    data: data.map(d => d.profit),
                                    backgroundColor: '#D04A0A',
                                    borderRadius: 6,
                                    barPercentage: 0.65,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { grid: { display: false } },
                                y: {
                                    grid: { color: '#E5E9ED' },
                                    ticks: {
                                        callback: (v) => 'Rp' + Math.round(v / 1000000) + ' jt'
                                    }
                                }
                            }
                        }
                    });
                });
            </script>
        @endpush
    @endif
</x-layouts.app>
