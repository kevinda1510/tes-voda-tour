<x-layouts.app title="Biaya Kru" breadcrumb="Biaya Kru">
    <div x-data="{ addCrewOpen: false, payModalOpen: false, payCrewId: null, payLabel: '', openPay(id, label) { this.payCrewId = id; this.payLabel = label; this.payModalOpen = true; } }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Biaya Kru</h1>
                <p class="text-sm text-[#64748B] mt-1">Kelola honor dan pembayaran seluruh kru.</p>
            </div>
            @if(auth()->user()->hasPermission('finance.manage'))
                <button type="button" @click="addCrewOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Tambah biaya kru
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Total biaya kru</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($totalFee) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $periodLabel }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Sudah dibayar</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($paidFee) }}</div>
                <div class="text-xs text-[#64748B] mt-2">Bukti transfer tersedia</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Belum dibayar</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#D04A0A] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($unpaidFee) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $unpaidCount }} penugasan menunggu</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Total penugasan</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $totalAssignments }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $jobsCount }} pekerjaan · {{ $positionsCount }} posisi kru</div>
            </div>
        </div>

        <div class="voda-card p-5">
            <h2 class="text-base font-bold text-[#12334F] mb-4">Honor kru per pekerjaan</h2>

            <form method="GET" action="{{ route('crew-costs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 mb-4 text-xs">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari kru atau pekerjaan..." class="lg:col-span-2 rounded-lg border border-[#E5E9ED] px-3 py-2">
                <select name="position" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2">
                    <option value="">Semua posisi</option>
                    @foreach(\App\Models\CrewMember::POSITIONS as $pos)
                        <option value="{{ $pos }}" @selected($position === $pos)>{{ $pos }}</option>
                    @endforeach
                </select>
                <select name="payment_status" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2">
                    <option value="">Status pembayaran</option>
                    <option value="Lunas" @selected($paymentStatus === 'Lunas')>Lunas</option>
                    <option value="Belum Dibayar" @selected($paymentStatus === 'Belum Dibayar')>Belum Dibayar</option>
                </select>
                <select name="period" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2">
                    <option value="2026-11" @selected($period === '2026-11')>November 2026</option>
                    <option value="2026-12" @selected($period === '2026-12')>Desember 2026</option>
                    <option value="all" @selected($period === 'all')>Semua Periode</option>
                </select>
                <a href="{{ route('reports.excel', ['type' => 'crew', 'period' => $period]) }}" class="rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] flex items-center justify-center py-2 font-medium">Export ↓</a>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[780px] text-xs">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">Klien / pekerjaan</th>
                            <th class="py-3 px-3">Nama kru</th>
                            <th class="py-3 px-3">Posisi</th>
                            <th class="py-3 px-3">Tanggal</th>
                            <th class="py-3 px-3 text-right">Nominal</th>
                            <th class="py-3 px-3">Status pembayaran</th>
                            <th class="py-3 pl-3 text-right">Bukti / aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED]">
                        @forelse($assignments as $item)
                            <tr class="hover:bg-[#F4F6F7]/60">
                                <td class="py-3.5 pr-3 font-semibold text-[#172B3A]">{{ $item->job?->client?->name }}</td>
                                <td class="py-3.5 px-3">{{ $item->crewMember?->name }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $item->position }}</td>
                                <td class="py-3.5 px-3 text-[#64748B] whitespace-nowrap">{{ \App\Support\Format::dateId($item->assigned_date) }}</td>
                                <td class="py-3.5 px-3 text-right font-semibold tabular-nums">{{ \App\Support\Format::rupiah($item->fee) }}</td>
                                <td class="py-3.5 px-3"><x-status-badge :status="$item->payment_status" /></td>
                                <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                                    @if($item->payment_status === 'Lunas')
                                        @if($item->proof_path)
                                            <a href="{{ route('crew-costs.proof', $item) }}" target="_blank" class="text-[#28596B] font-semibold hover:underline">Lihat bukti ↗</a>
                                        @else
                                            <span class="text-[#28596B] font-medium">Terverifikasi ✓</span>
                                        @endif
                                    @elseif(auth()->user()->hasPermission('finance.manage'))
                                        <button type="button" @click="openPay({{ $item->id }}, '{{ $item->crewMember?->name }} · {{ \App\Support\Format::rupiah($item->fee) }}')"
                                                class="text-[#D04A0A] font-semibold hover:underline cursor-pointer">
                                            Bayar kru →
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-10 text-center text-[#64748B]">Tidak ada data biaya kru.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if(auth()->user()->hasPermission('finance.manage'))
            <x-modal name="addCrewOpen" title="Tambah biaya kru">
                <form method="POST" action="{{ route('crew-costs.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Klien / pekerjaan</label>
                            <select name="job_id" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach($jobs as $j)
                                    <option value="{{ $j->id }}">{{ $j->client?->name }} ({{ $j->job_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama kru</label>
                            <select name="crew_member_id" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach($crewMembers as $cm)
                                    <option value="{{ $cm->id }}">{{ $cm->name }} ({{ $cm->default_position }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Posisi</label>
                            <select name="position" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\CrewMember::POSITIONS as $pos)
                                    <option value="{{ $pos }}">{{ $pos }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal</label>
                            <input type="date" name="assigned_date" required value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal (Rp)</label>
                            <input type="text" name="fee" required placeholder="2000000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Status pembayaran</label>
                            <select name="payment_status" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="Belum Dibayar">Belum Dibayar</option>
                                <option value="Lunas">Lunas</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Catatan</label>
                            <input type="text" name="notes" placeholder="Honor dokumentasi" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="addCrewOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="payModalOpen" title="Bayar honor kru">
                <form method="POST" :action="`/biaya-kru/${payCrewId}/pay`" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="text-sm font-bold text-[#12334F]" x-text="payLabel"></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal transfer</label>
                            <input type="date" name="paid_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Metode</label>
                            <select name="method" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="Cash">Cash</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Bukti transfer (opsional)</label>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-1.5 text-xs">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="payModalOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Tandai Lunas</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
