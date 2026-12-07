<x-layouts.app title="Pelacak Keuntungan" breadcrumb="Pelacak Keuntungan">
    <div x-data="{
        addJobOpen: false,
        cancelledOpen: false,
        cancelledDetail: { title: '', job_type: '', date: '', reason: '' },
        openCancelled(c) { this.cancelledDetail = c; this.cancelledOpen = true; }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Pelacak Keuntungan</h1>
                <p class="text-sm text-[#64748B] mt-1">Ketahui nilai setiap pekerjaan yang Anda selesaikan.</p>
            </div>
            @if(auth()->user()->hasPermission('clients.manage'))
                <button type="button" @click="addJobOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Tambah transaksi
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Total laba bersih</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['net_profit']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">Setelah seluruh biaya</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Margin perusahaan</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ \App\Support\Format::percent($summary['profit_margin']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">Laba ÷ omzet × 100%</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Laba tertinggi</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($highestProfitJob?->netProfit() ?? 0) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $highestProfitJob?->client?->name ?? '-' }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Transaksi dihitung</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $summary['total_jobs'] }}</div>
                <div class="text-xs text-[#64748B] mt-2">Transaksi batal tidak dihitung</div>
            </div>
        </div>

        {{-- Profitability Table --}}
        <div class="voda-card p-5 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E5E9ED]">
                <div>
                    <h2 class="text-base font-bold text-[#12334F]">Profitabilitas transaksi</h2>
                    <div class="flex items-center gap-6 text-sm mt-2">
                        <a href="{{ route('profit.index', ['tab' => 'all', 'period' => $period]) }}"
                           class="pb-1 border-b-2 {{ $tab === 'all' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]' }}">Semua transaksi</a>
                        <a href="{{ route('profit.index', ['tab' => 'cancelled', 'period' => $period]) }}"
                           class="pb-1 border-b-2 {{ $tab === 'cancelled' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]' }}">Dibatalkan ({{ $cancelledCount }})</a>
                    </div>
                </div>

                <form method="GET" action="{{ route('profit.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari klien..." class="rounded-lg border border-[#E5E9ED] px-3 py-1.5">
                    <select name="period" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-1.5">
                        <option value="2026-11" @selected($period === '2026-11')>November 2026</option>
                        <option value="2026-12" @selected($period === '2026-12')>Desember 2026</option>
                        <option value="all" @selected($period === 'all')>Semua Periode</option>
                    </select>
                    <select name="job_type" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-1.5">
                        <option value="">Jenis pekerjaan</option>
                        @foreach(\App\Models\Job::TYPES as $type)
                            <option value="{{ $type }}" @selected($jobType === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('reports.excel', ['type' => 'profit', 'period' => $period]) }}" class="px-3 py-1.5 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] font-medium">Export ↓</a>
                </form>
            </div>

            <div class="overflow-x-auto mt-3">
                <table class="w-full text-left border-collapse min-w-[880px] text-xs">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">Nama klien</th>
                            <th class="py-3 px-3 text-right">Transaksi</th>
                            <th class="py-3 px-3 text-right">Dibayar</th>
                            <th class="py-3 px-3 text-right">Sisa tagihan</th>
                            <th class="py-3 px-3 text-right">Biaya kru</th>
                            <th class="py-3 px-3 text-right">Biaya lain</th>
                            <th class="py-3 px-3 text-right">Laba bersih</th>
                            <th class="py-3 pl-3 text-right">Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED]">
                        @if($tab === 'cancelled')
                            @forelse($jobs as $cj)
                                @php
                                    $cjData = [
                                        'title' => $cj->client?->name,
                                        'job_type' => $cj->job_type,
                                        'date' => \App\Support\Format::dateId($cj->job_date),
                                        'reason' => $cj->cancellation_reason ?? 'Transaksi tidak terealisasi.',
                                    ];
                                @endphp
                                <tr @click="openCancelled(@js($cjData))"
                                    class="hover:bg-rose-50/40 cursor-pointer">
                                    <td class="py-3.5 pr-3 font-semibold text-[#172B3A]">{{ $cj->client?->name }} <span class="text-[11px] text-rose-600 ml-1">(Dibatalkan)</span></td>
                                    <td class="py-3.5 px-3 text-right line-through text-[#64748B]">{{ \App\Support\Format::rupiah($cj->transaction_amount) }}</td>
                                    <td colspan="6" class="py-3.5 pl-3 text-right text-[#64748B]">Klik untuk lihat alasan pembatalan →</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="py-8 text-center text-[#64748B]">Tidak ada transaksi dibatalkan.</td></tr>
                            @endforelse
                        @else
                            @forelse($jobs as $job)
                                @php $rem = $job->remainingBalance(); @endphp
                                <tr class="hover:bg-[#F4F6F7]/60">
                                    <td class="py-3.5 pr-3 font-semibold text-[#172B3A]">{{ $job->client?->name }}</td>
                                    <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($job->transaction_amount) }}</td>
                                    <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($job->totalPaid()) }}</td>
                                    <td class="py-3.5 px-3 text-right tabular-nums {{ $rem > 0 ? 'text-[#D04A0A] font-semibold' : '' }}">{{ \App\Support\Format::rupiah($rem) }}</td>
                                    <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($job->totalCrewCost()) }}</td>
                                    <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($job->totalOperationalCost()) }}</td>
                                    <td class="py-3.5 px-3 text-right font-semibold text-emerald-700 tabular-nums">{{ \App\Support\Format::rupiah($job->netProfit()) }}</td>
                                    <td class="py-3.5 pl-3 text-right font-medium tabular-nums">{{ \App\Support\Format::percent($job->profitMargin()) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="py-8 text-center text-[#64748B]">Tidak ada transaksi pada filter ini.</td></tr>
                            @endforelse
                        @endif
                    </tbody>
                    @if($tab !== 'cancelled' && $jobs->isNotEmpty())
                        <tfoot>
                            <tr class="border-t-2 border-[#E5E9ED] font-bold text-[#12334F] bg-[#F4F6F7]/50">
                                <td class="py-3.5 pr-3">TOTAL</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($summary['total_revenue']) }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($summary['total_paid']) }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($summary['total_receivables']) }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($summary['total_crew_cost']) }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($summary['total_operational_cost']) }}</td>
                                <td class="py-3.5 px-3 text-right text-emerald-700 tabular-nums">{{ \App\Support\Format::rupiah($summary['net_profit']) }}</td>
                                <td class="py-3.5 pl-3 text-right tabular-nums">{{ \App\Support\Format::percent($summary['profit_margin']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- Rankings & Charts --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
            <div class="voda-card p-5">
                <h2 class="text-base font-bold text-[#12334F] mb-4">Pekerjaan dengan laba tertinggi</h2>
                @php $maxTop = max(1, (int) ($topProfitable->max(fn($j) => $j->netProfit()) ?? 1)); @endphp
                <div class="space-y-4">
                    @foreach($topProfitable as $idx => $tp)
                        @php $np = $tp->netProfit(); @endphp
                        <div class="grid grid-cols-12 items-center gap-3 text-xs">
                            <span class="col-span-1 text-[#64748B] font-semibold">{{ str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="col-span-4 min-w-0">
                                <div class="font-semibold text-[#172B3A] truncate">{{ $tp->client?->name }}</div>
                                <div class="text-[11px] text-[#64748B] truncate">{{ str_replace('Dokumentasi ', '', $tp->job_type) }}</div>
                            </div>
                            <div class="col-span-4 h-2 rounded-full bg-[#F4F6F7] overflow-hidden">
                                <div class="h-full rounded-full bg-[#28596B]" style="width: {{ max(0, round(($np / $maxTop) * 100)) }}%"></div>
                            </div>
                            <span class="col-span-3 text-right font-semibold text-[#12334F] tabular-nums">{{ \App\Support\Format::rupiah($np) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="voda-card p-5">
                <h2 class="text-base font-bold text-[#12334F] mb-4">Laba berdasarkan jenis pekerjaan</h2>
                @php $maxType = max(1, (int) ($profitByType->max('profit') ?? 1)); @endphp
                <div class="space-y-4">
                    @foreach($profitByType as $idx => $pt)
                        <div class="grid grid-cols-12 items-center gap-3 text-xs">
                            <span class="col-span-4 text-[#172B3A] font-medium truncate">{{ str_replace('Dokumentasi ', '', $pt['type']) }}</span>
                            <div class="col-span-5 h-2 rounded-full bg-[#F4F6F7] overflow-hidden">
                                <div class="h-full rounded-full {{ $idx === 0 ? 'bg-[#D04A0A]' : 'bg-[#28596B]' }}" style="width: {{ max(0, round(($pt['profit'] / $maxType) * 100)) }}%"></div>
                            </div>
                            <span class="col-span-3 text-right font-semibold text-[#12334F] tabular-nums">{{ \App\Support\Format::rupiah($pt['profit']) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="voda-card p-5">
                <h2 class="text-base font-bold text-[#12334F] mb-3">Grafik laba per bulan</h2>
                <div class="h-52"><canvas id="profitMonthlyChart"></canvas></div>
            </div>
            <div class="voda-card p-5">
                <h2 class="text-base font-bold text-[#12334F] mb-3">Laba per klien</h2>
                <div class="divide-y divide-[#E5E9ED] text-xs">
                    @foreach($profitByClient as $pbc)
                        <div class="py-3 flex justify-between items-center">
                            <div>
                                <div class="font-semibold text-[#172B3A]">{{ $pbc['client'] }}</div>
                                <div class="text-[11px] text-[#64748B]">Omzet: {{ \App\Support\Format::rupiah($pbc['revenue']) }}</div>
                            </div>
                            <span class="font-bold text-emerald-700 tabular-nums">{{ \App\Support\Format::rupiah($pbc['profit']) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Cancelled Job Detail Modal (Page 132) --}}
        <div x-show="cancelledOpen" x-transition.opacity x-cloak class="fixed inset-0 z-50 bg-slate-900/45 flex items-center justify-center p-4">
            <div @click.outside="cancelledOpen = false" class="w-full max-w-md bg-white rounded-2xl border border-[#E5E9ED] shadow-2xl p-6">
                <h3 class="text-xl font-bold text-[#12334F]">Transaksi dibatalkan</h3>
                <p class="text-xs text-[#64748B] mt-1">Arsip · tidak masuk perhitungan omzet, biaya, laba, dan piutang</p>
                <div class="mt-4">
                    <div class="text-lg font-bold text-[#172B3A]" x-text="cancelledDetail.title"></div>
                    <div class="text-xs text-[#64748B]" x-text="cancelledDetail.job_type + ' · ' + cancelledDetail.date"></div>
                    <div class="text-xs font-bold text-[#D04A0A] uppercase mt-3">Dibatalkan</div>
                    <p class="text-xs text-[#172B3A] mt-1.5" x-text="cancelledDetail.reason"></p>
                </div>
                <button type="button" @click="cancelledOpen = false" class="mt-6 w-full py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Tutup arsip</button>
            </div>
        </div>

        {{-- Add Transaction / Job Modal --}}
        @if(auth()->user()->hasPermission('clients.manage'))
            <x-modal name="addJobOpen" title="Tambah transaksi">
                <form method="POST" action="{{ route('clients.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Klien</label>
                            <input type="text" name="name" required placeholder="PT Langit Indonesia" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal transaksi (Rp)</label>
                            <input type="text" name="transaction_amount" required placeholder="18000000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Jenis pekerjaan</label>
                            <select name="job_type" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\Job::TYPES as $type)
                                    <option value="{{ $type }}">{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal pekerjaan</label>
                            <input type="date" name="job_date" required value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Status</label>
                            <select name="status" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\Job::STATUSES as $st)
                                    @if($st !== 'Dibatalkan')
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="addJobOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const ctx = document.getElementById('profitMonthlyChart');
                if (!ctx || !window.Chart) return;
                const data = @json($monthlyTrend);
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: data.map(d => d.label),
                        datasets: [{ label: 'Laba Bersih', data: data.map(d => d.profit), backgroundColor: '#28596B', borderRadius: 6 }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { ticks: { callback: v => 'Rp' + Math.round(v / 1000000) + ' jt' } } }
                    }
                });
            });
        </script>
    @endpush
</x-layouts.app>
