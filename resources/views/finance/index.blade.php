<x-layouts.app title="Keuangan" breadcrumb="Keuangan">
    <div x-data="{ txModalOpen: false }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Keuangan</h1>
                <p class="text-sm text-[#64748B] mt-1">Pantau arus bisnis dengan angka yang jelas.</p>
            </div>
            @if(auth()->user()->hasPermission('finance.manage'))
                <button type="button" @click="txModalOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Catat transaksi
                </button>
            @endif
        </div>

        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h2 class="text-sm font-bold text-[#12334F]">Ringkasan keuangan</h2>
            <div class="flex items-center gap-2.5">
                <form method="GET" action="{{ route('finance.index') }}">
                    <select name="period" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] bg-white px-3 py-2 text-xs font-medium">
                        <option value="2026-11" @selected($period === '2026-11')>November 2026</option>
                        <option value="2026-12" @selected($period === '2026-12')>Desember 2026</option>
                        <option value="2026-10" @selected($period === '2026-10')>Oktober 2026</option>
                        <option value="all" @selected($period === 'all')>Semua Periode</option>
                    </select>
                </form>
                <a href="{{ route('reports.pdf', ['type' => 'profit', 'period' => $period]) }}"
                   class="px-3.5 py-2 rounded-lg bg-white border border-[#E5E9ED] text-xs font-medium text-[#172B3A] hover:bg-[#F4F6F7]">
                    Export laporan ↓
                </a>
            </div>
        </div>

        {{-- 5 Financial KPI Cards (matches Figma page 9 with Dark Navy Total Laba card) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Total Omzet</div>
                <div class="text-xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_revenue']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $summary['total_jobs'] }} transaksi · {{ $periodLabel }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Total Biaya Kru</div>
                <div class="text-xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_crew_cost']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ \App\Support\Format::percent($summary['crew_cost_ratio']) }} dari omzet</div>
            </div>
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Biaya Lain-lain</div>
                <div class="text-xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_operational_cost']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ \App\Support\Format::percent($summary['operational_cost_ratio']) }} dari omzet</div>
            </div>
            <div class="rounded-xl bg-[#12334F] text-white p-5">
                <div class="text-xs font-medium text-slate-300">Total Laba</div>
                <div class="text-xl font-bold mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['net_profit']) }}</div>
                <div class="text-xs text-slate-300 mt-2">Margin {{ \App\Support\Format::percent($summary['profit_margin']) }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="text-xs font-medium text-[#64748B]">Sisa Piutang</div>
                <div class="text-xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_receivables']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $summary['unpaid_clients_count'] }} klien belum lunas</div>
            </div>
        </div>

        {{-- Middle Charts --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
            <div class="voda-card p-5 lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-[#12334F]">Kinerja keuangan</h2>
                        <p class="text-xs text-[#64748B]">Perbandingan bulanan · 6 bulan terakhir</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs text-[#64748B]">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#12334F]"></span> Omzet</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> Biaya</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#D04A0A]"></span> Laba</span>
                    </div>
                </div>
                <div class="h-64">
                    <canvas id="financePerformanceChart"></canvas>
                </div>
            </div>

            <div class="voda-card p-5 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#12334F]">Ke mana omzet dialokasikan?</h2>
                    <p class="text-xs text-[#64748B]">Komposisi {{ $periodLabel }}</p>
                    <div class="text-2xl font-bold text-[#12334F] mt-4 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_revenue']) }}</div>

                    <div class="h-3 rounded-full overflow-hidden bg-[#F4F6F7] flex mt-3">
                        <div class="bg-[#28596B] h-full" style="width: {{ min(100, $summary['crew_cost_ratio']) }}%"></div>
                        <div class="bg-slate-300 h-full" style="width: {{ min(100, $summary['operational_cost_ratio']) }}%"></div>
                        <div class="bg-[#D04A0A] h-full" style="width: {{ max(0, min(100, $summary['profit_margin'])) }}%"></div>
                    </div>

                    <div class="space-y-3 mt-5 text-xs">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="font-medium text-[#172B3A] inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#28596B]"></span> Biaya kru</div>
                                <div class="text-[11px] text-[#64748B] pl-3.5">{{ \App\Support\Format::percent($summary['crew_cost_ratio']) }}</div>
                            </div>
                            <span class="font-semibold text-[#172B3A] tabular-nums">{{ \App\Support\Format::rupiah($summary['total_crew_cost']) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="font-medium text-[#172B3A] inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-300"></span> Biaya lain-lain</div>
                                <div class="text-[11px] text-[#64748B] pl-3.5">{{ \App\Support\Format::percent($summary['operational_cost_ratio']) }}</div>
                            </div>
                            <span class="font-semibold text-[#172B3A] tabular-nums">{{ \App\Support\Format::rupiah($summary['total_operational_cost']) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="font-medium text-[#172B3A] inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#D04A0A]"></span> Laba bersih</div>
                                <div class="text-[11px] text-[#64748B] pl-3.5">{{ \App\Support\Format::percent($summary['profit_margin']) }}</div>
                            </div>
                            <span class="font-semibold text-[#172B3A] tabular-nums">{{ \App\Support\Format::rupiah($summary['net_profit']) }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t border-[#E5E9ED] text-xs flex justify-between">
                    <span class="text-[#64748B]">Arus Kas Bersih Aktual</span>
                    <span class="font-bold text-emerald-700 tabular-nums">{{ \App\Support\Format::rupiah($summary['net_cashflow']) }}</span>
                </div>
            </div>
        </div>

        {{-- Bottom Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="voda-card p-5 lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-[#12334F]">Transaksi terbaru</h2>
                    <a href="{{ route('reports.preview', ['type' => 'cashflow', 'period' => $period]) }}" class="text-xs font-semibold text-[#D04A0A] hover:underline">Lihat seluruh transaksi →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs min-w-[500px]">
                        <thead>
                            <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                                <th class="py-2.5 pr-3">Keterangan</th>
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3">Kategori</th>
                                <th class="py-2.5 pl-3 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9ED]">
                            @forelse($recentTransactions as $tx)
                                <tr>
                                    <td class="py-3 pr-3 font-medium text-[#172B3A]">{{ $tx['title'] }}</td>
                                    <td class="py-3 px-3 text-[#64748B]">{{ \App\Support\Format::dateId($tx['date']) }}</td>
                                    <td class="py-3 px-3 text-[#64748B]">{{ $tx['category'] }}</td>
                                    <td class="py-3 pl-3 text-right font-semibold tabular-nums {{ $tx['is_inflow'] ? 'text-emerald-700' : 'text-[#172B3A]' }}">
                                        {{ $tx['is_inflow'] ? '+ ' : '– ' }}{{ \App\Support\Format::rupiah($tx['amount']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-[#64748B]">Belum ada transaksi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="voda-card p-5 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#12334F]">Piutang perlu ditindaklanjuti</h2>
                    <div class="text-2xl font-bold text-[#D04A0A] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_receivables']) }}</div>
                    <div class="text-xs text-[#64748B] mb-4">{{ $summary['unpaid_clients_count'] }} klien · {{ $periodLabel }}</div>
                    <div class="divide-y divide-[#E5E9ED] text-xs">
                        @forelse($receivables->take(5) as $rec)
                            <div class="py-2.5 flex items-center justify-between">
                                <span class="font-medium text-[#172B3A]">{{ $rec->client?->name }}</span>
                                <span class="font-semibold text-[#12334F] tabular-nums">{{ \App\Support\Format::rupiah($rec->remainingBalance()) }}</span>
                            </div>
                        @empty
                            <div class="py-4 text-[#64748B]">Tidak ada piutang tertunggak.</div>
                        @endforelse
                    </div>
                </div>
                <a href="{{ route('receivables.index', ['period' => $period]) }}"
                   class="mt-4 block w-full py-2.5 rounded-lg bg-orange-50 text-[#D04A0A] text-xs font-semibold text-center hover:bg-orange-100 transition">
                    Lihat semua piutang →
                </a>
            </div>
        </div>

        @if(auth()->user()->hasPermission('finance.manage'))
            <x-modal name="txModalOpen" title="Catat transaksi">
                <form method="POST" action="{{ route('finance.transactions.store') }}" class="space-y-4" x-data="{ transactionType: 'Pemasukan' }">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div x-show="transactionType !== 'Biaya Kru'">
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Klien / Pekerjaan</label>
                            <select name="job_id" :required="transactionType !== 'Biaya Kru'" :disabled="transactionType === 'Biaya Kru'" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="">Pilih pekerjaan</option>
                                @foreach($jobs as $j)
                                    <option value="{{ $j->id }}">{{ $j->client?->name }} ({{ $j->job_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="transactionType === 'Biaya Kru'">
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Penugasan kru</label>
                            <select name="job_crew_id" :required="transactionType === 'Biaya Kru'" :disabled="transactionType !== 'Biaya Kru'" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="">Pilih kru dan pekerjaan</option>
                                @foreach($crewAssignments as $assignment)
                                    <option value="{{ $assignment->id }}">
                                        {{ $assignment->crewMember?->name }} · {{ $assignment->position }} · {{ $assignment->job?->client?->name }} ({{ $assignment->job?->job_code }}) · sisa {{ \App\Support\Format::rupiah($assignment->remainingAmount()) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal</label>
                            <input type="date" name="transaction_date" required value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Jenis transaksi</label>
                            <select name="type" x-model="transactionType" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="Pemasukan">Pemasukan</option>
                                <option value="Biaya Kru">Biaya Kru</option>
                                <option value="Operasional">Operasional</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal (Rp)</label>
                            <input type="text" name="amount" required placeholder="3000000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Metode</label>
                            <select name="method" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="Cash">Cash</option>
                                <option value="Metode Lainnya">Metode Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Catatan</label>
                            <input type="text" name="notes" placeholder="Pembayaran tahap 3" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="txModalOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const ctx = document.getElementById('financePerformanceChart');
                if (!ctx || !window.Chart) return;
                const data = @json($monthlyTrend);
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: data.map(d => d.label),
                        datasets: [
                            { label: 'Omzet', data: data.map(d => d.revenue), backgroundColor: '#12334F', borderRadius: 5 },
                            { label: 'Biaya', data: data.map(d => d.cost), backgroundColor: '#CBD5E1', borderRadius: 5 },
                            { label: 'Laba', data: data.map(d => d.profit), backgroundColor: '#D04A0A', borderRadius: 5 }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { grid: { color: '#E5E9ED' }, ticks: { callback: v => 'Rp' + Math.round(v / 1000000) + ' jt' } }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-layouts.app>
