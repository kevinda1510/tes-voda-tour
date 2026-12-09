<x-layouts.app title="Piutang Klien" breadcrumb="Piutang Klien">
    <div x-data="{
        payOpen: false,
        correctOpen: false,
        selectedJobId: '{{ $selectedJob?->id }}',
        selectedAmount: '{{ $selectedJob?->remainingBalance() ?? 0 }}',
        jobSummaries: @js($allJobs->mapWithKeys(static fn ($job) => [
            (string) $job->id => [
                'transaction_amount' => (int) $job->transaction_amount,
                'paid_amount' => $job->totalPaid(),
                'remaining_balance' => $job->remainingBalance(),
            ],
        ])->all()),
        correctForm: { id: null, payment_date: '', amount: '', method: 'Transfer Bank', verification_status: 'Terverifikasi', notes: '' },
        openPay(jobId, remaining) {
            this.selectedJobId = String(jobId);
            this.selectedAmount = String(remaining);
            this.payOpen = true;
        },
        syncSelectedJob() {
            const summary = this.jobSummaries[this.selectedJobId];
            if (summary) {
                this.selectedAmount = String(summary.remaining_balance);
            }
        },
        formatRp(val) {
            return 'Rp' + Number(val || 0).toLocaleString('id-ID');
        },
        openCorrection(p) {
            this.correctForm = { ...p };
            this.correctOpen = true;
        }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Piutang Klien</h1>
                <p class="text-sm text-[#64748B] mt-1">Pantau tagihan dan terima pembayaran tepat waktu.</p>
            </div>
            @if(auth()->user()->hasPermission('finance.manage'))
                <button type="button" @click="payOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Catat pembayaran
                </button>
            @endif
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Total tagihan</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_revenue']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $periodLabel }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Pembayaran diterima</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_paid']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ \App\Support\Format::percent($summary['collection_rate']) }} tagihan terbayar</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Sisa piutang</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#D04A0A] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_receivables']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $unpaidCount }} klien belum lunas</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Klien lunas</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $paidCount }}</div>
                <div class="text-xs text-[#64748B] mt-2">Dari {{ $summary['total_clients'] }} klien terdaftar</div>
            </div>
        </div>

        {{-- Tagihan Klien Table --}}
        <div class="voda-card p-5 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E5E9ED]">
                <div>
                    <h2 class="text-base font-bold text-[#12334F]">Tagihan klien</h2>
                    <div class="flex items-center gap-5 text-xs mt-2">
                        <a href="{{ route('receivables.index', ['tab' => 'unpaid', 'period' => $period]) }}"
                           class="font-semibold {{ $tab === 'unpaid' ? 'text-[#D04A0A]' : 'text-[#64748B]' }}">Belum lunas ({{ $unpaidCount }})</a>
                        <a href="{{ route('receivables.index', ['tab' => 'paid', 'period' => $period]) }}"
                           class="font-semibold {{ $tab === 'paid' ? 'text-[#D04A0A]' : 'text-[#64748B]' }}">Lunas ({{ $paidCount }})</a>
                        <a href="{{ route('receivables.index', ['tab' => 'all', 'period' => $period]) }}"
                           class="font-semibold {{ $tab === 'all' ? 'text-[#D04A0A]' : 'text-[#64748B]' }}">Semua</a>
                    </div>
                </div>
                <form method="GET" action="{{ route('receivables.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <select name="period" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-1.5">
                        <option value="{{ now()->format('Y-m') }}" @selected($period === now()->format('Y-m'))>{{ \App\Support\Format::dateId(now(), 'month_year') }}</option>
                        <option value="2026-11" @selected($period === '2026-11')>November 2026</option>
                        <option value="all" @selected($period === 'all')>Semua Periode</option>
                    </select>
                    <select name="payment_status" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-1.5">
                        <option value="">Status pembayaran</option>
                        @foreach(['Belum Dibayar', 'DP', 'Dibayar Sebagian', 'Lunas'] as $pst)
                            <option value="{{ $pst }}" @selected($paymentStatusFilter === $pst)>{{ $pst }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('reports.excel', ['type' => 'receivables', 'period' => $period]) }}" class="px-3 py-1.5 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED]">Export ↓</a>
                </form>
            </div>

            <div class="overflow-x-auto mt-3">
                <table class="w-full text-left border-collapse min-w-[760px] text-xs">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">Nama klien</th>
                            <th class="py-3 px-3 text-right">Nominal transaksi</th>
                            <th class="py-3 px-3 text-right">Total pembayaran</th>
                            <th class="py-3 px-3 text-right">Sisa tagihan</th>
                            <th class="py-3 px-3">Tgl. pekerjaan</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED]">
                        @forelse($displayedJobs as $job)
                            @php
                                $rem = $job->remainingBalance();
                                $waMsg = "Halo {$job->client?->name}, mengingatkan sisa tagihan {$job->job_code} sebesar ".\App\Support\Format::rupiah($rem).". Terima kasih - Voda Trip.";
                                $waLink = $job->client?->whatsappUrl($waMsg);
                            @endphp
                            <tr class="hover:bg-[#F4F6F7]/60 {{ $selectedJob?->id === $job->id ? 'bg-orange-50/40' : '' }}">
                                <td class="py-3.5 pr-3">
                                    <a href="{{ route('receivables.index', ['tab' => $tab, 'period' => $period, 'job_id' => $job->id]) }}"
                                       class="font-semibold text-[#172B3A] hover:text-[#D04A0A]">
                                        {{ $job->client?->name }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($job->transaction_amount) }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($job->totalPaid()) }}</td>
                                <td class="py-3.5 px-3 text-right font-semibold tabular-nums {{ $rem > 0 ? 'text-[#D04A0A]' : 'text-emerald-700' }}">{{ \App\Support\Format::rupiah($rem) }}</td>
                                <td class="py-3.5 px-3 whitespace-nowrap text-[#64748B]">{{ \App\Support\Format::dateId($job->job_date) }}</td>
                                <td class="py-3.5 px-3"><x-status-badge :status="$job->paymentStatus()" /></td>
                                <td class="py-3.5 pl-3 text-right whitespace-nowrap space-x-2">
                                    @if($waLink && $rem > 0)
                                        <a href="{{ $waLink }}" target="_blank" rel="noopener"
                                           class="inline-block px-3 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold hover:bg-emerald-100">
                                            WhatsApp ↗
                                        </a>
                                    @endif
                                    @if(auth()->user()->hasPermission('finance.manage') && $rem > 0)
                                        <button type="button" @click="openPay({{ $job->id }}, {{ $rem }})"
                                                class="px-2.5 py-1 rounded-lg bg-[#F4F6F7] text-[#12334F] font-semibold hover:bg-[#E5E9ED] cursor-pointer">
                                            Bayar
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-8 text-center text-[#64748B]">Tidak ada tagihan pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Bottom Grid: Staged Payment History + Dark Navy Callout Card --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="voda-card p-5 lg:col-span-2">
                <h2 class="text-base font-bold text-[#12334F]">Histori pembayaran · {{ $selectedJob?->client?->name ?? '-' }}</h2>
                <p class="text-xs text-[#64748B] mb-4">Setiap penerimaan disimpan sebagai transaksi terpisah. Koreksi pembayaran dicatat dalam audit log.</p>

                <div class="divide-y divide-[#E5E9ED] text-xs">
                    @if($selectedJob)
                        @forelse($selectedJob->payments as $p)
                            <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                                <span class="text-[#64748B] w-24">{{ \App\Support\Format::dateId($p->payment_date) }}</span>
                                <span class="font-semibold text-[#172B3A] flex-1">{{ $p->payment_stage ?? 'Pembayaran' }}</span>
                                <span class="text-[#64748B] w-28">{{ $p->method }}</span>
                                <span class="font-bold text-emerald-700 tabular-nums">{{ \App\Support\Format::rupiah($p->amount) }}</span>
                                @if($p->proof_path)
                                    <a href="{{ route('payments.proof', $p) }}" target="_blank" class="text-[#28596B] underline">Bukti</a>
                                @endif
                                @if(auth()->user()->hasPermission('finance.manage'))
                                    <button type="button"
                                            @click="openCorrection(@js(["id" => $p->id, "payment_date" => $p->payment_date->format("Y-m-d"), "amount" => $p->amount, "method" => $p->method, "verification_status" => $p->verification_status, "notes" => $p->notes ?? ""]))"
                                            class="text-[#D04A0A] font-medium hover:underline cursor-pointer">Koreksi</button>
                                @endif
                            </div>
                        @empty
                            <div class="py-6 text-[#64748B]">Belum ada pembayaran tercatat untuk pekerjaan ini.</div>
                        @endforelse
                    @endif
                </div>

                @if($selectedJob)
                    <div class="mt-4 pt-3 border-t border-[#E5E9ED] flex items-center justify-between text-sm font-bold">
                        <span class="text-[#12334F]">Total diterima</span>
                        <span class="text-emerald-700 tabular-nums">{{ \App\Support\Format::rupiah($selectedJob->totalPaid()) }}</span>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl bg-[#12334F] text-white p-6 flex flex-col justify-between">
                <div>
                    <h3 class="text-xl font-bold leading-snug">Pembayaran bertahap, tetap tercatat rapi.</h3>
                    <p class="text-xs text-slate-300 mt-2">Catat nominal, tanggal, metode, dan bukti pembayaran untuk setiap penerimaan.</p>
                </div>
                <div class="mt-6">
                    <div class="text-xs text-slate-300">Sisa tagihan {{ $selectedJob?->client?->name ?? '-' }}</div>
                    <div class="text-3xl font-bold mt-1 tabular-nums">{{ \App\Support\Format::rupiah($selectedJob?->remainingBalance() ?? 0) }}</div>
                    @if(auth()->user()->hasPermission('finance.manage') && $selectedJob)
                        <button type="button" @click="openPay({{ $selectedJob->id }}, {{ $selectedJob->remainingBalance() }})"
                                class="mt-5 w-full py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">
                            + Catat pembayaran
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Record Payment Modal --}}
        @if(auth()->user()->hasPermission('finance.manage'))
            <x-modal name="payOpen" title="Catat pembayaran">
                <form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Klien / Pekerjaan</label>
                            <select name="job_id" x-model="selectedJobId" @change="syncSelectedJob()" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach($allJobs as $j)
                                    <option value="{{ $j->id }}">{{ $j->client?->name }} · Sisa {{ \App\Support\Format::rupiah($j->remainingBalance()) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal transaksi</label>
                            <input type="text" :value="formatRp(jobSummaries[selectedJobId]?.transaction_amount)" readonly class="w-full rounded-lg border border-[#E5E9ED] bg-[#F4F6F7] px-3 py-2 text-sm text-[#64748B]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Sudah dibayar</label>
                            <input type="text" :value="formatRp(jobSummaries[selectedJobId]?.paid_amount)" readonly class="w-full rounded-lg border border-[#E5E9ED] bg-[#F4F6F7] px-3 py-2 text-sm text-[#64748B]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Sisa piutang</label>
                            <input type="text" :value="formatRp(jobSummaries[selectedJobId]?.remaining_balance)" readonly class="w-full rounded-lg border border-[#E5E9ED] bg-[#F4F6F7] px-3 py-2 text-sm text-[#64748B]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal bayar</label>
                            <input type="date" name="payment_date" required value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal pembayaran (Rp)</label>
                            <input type="text" name="amount" x-model="selectedAmount" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Metode</label>
                            <select name="method" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\Payment::METHODS as $m)
                                    <option value="{{ $m }}">{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Bukti pembayaran (JPG/PNG/PDF)</label>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tahap / Catatan</label>
                            <input type="text" name="payment_stage" placeholder="Pelunasan tagihan" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#64748B]">
                        <input type="checkbox" name="confirm_overpayment" value="1" class="rounded border-[#E5E9ED]">
                        <span>Konfirmasi khusus jika nominal melebihi sisa tagihan</span>
                    </label>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="payOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="correctOpen" title="Koreksi pembayaran" subtitle="Perubahan akan dicatat ke audit log dan tidak menghapus histori.">
                <form method="POST" :action="`/piutang/pembayaran/${correctForm.id}`" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal</label>
                            <input type="date" name="payment_date" x-model="correctForm.payment_date" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal (Rp)</label>
                            <input type="text" name="amount" x-model="correctForm.amount" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Metode</label>
                            <select name="method" x-model="correctForm.method" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\Payment::METHODS as $m)
                                    <option value="{{ $m }}">{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Status verifikasi</label>
                            <select name="verification_status" x-model="correctForm.verification_status" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\Payment::VERIFICATION_STATUSES as $vs)
                                    <option value="{{ $vs }}">{{ $vs }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Alasan koreksi (wajib)</label>
                            <input type="text" name="notes" x-model="correctForm.notes" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="correctOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Simpan Koreksi</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
