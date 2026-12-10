<x-layouts.app title="Biaya Kru" breadcrumb="Biaya Kru">
    <div x-data="{ addCrewOpen: false, payModalOpen: false, refundModalOpen: false, editFeeModalOpen: false, payCrewId: null, payLabel: '', payRemaining: 0, refundPaid: 0, feeValue: '', formatRupiah(value) { return 'Rp' + Number(value || 0).toLocaleString('id-ID'); }, openPay(id, label, remaining) { this.payCrewId = id; this.payLabel = label; this.payRemaining = remaining; this.payModalOpen = true; }, openRefund(id, label, paid) { this.payCrewId = id; this.payLabel = label; this.refundPaid = paid; this.refundModalOpen = true; }, openEditFee(id, label, fee) { this.payCrewId = id; this.payLabel = label; this.feeValue = String(fee); this.editFeeModalOpen = true; } }">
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
                <div class="text-xs text-[#64748B] mt-2">Berdasarkan pembayaran dikurangi refund</div>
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
                    <option value="Belum Dibayar" @selected($paymentStatus === 'Belum Dibayar')>Belum Dibayar</option>
                    <option value="Dibayar Sebagian" @selected($paymentStatus === 'Dibayar Sebagian')>Dibayar Sebagian</option>
                    <option value="Lunas" @selected($paymentStatus === 'Lunas')>Lunas</option>
                </select>
                <select name="period" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2">
                    @foreach($periodOptions as $periodValue => $label)
                        <option value="{{ $periodValue }}" @selected($period === $periodValue)>{{ $label }}</option>
                    @endforeach
                    <option value="all" @selected($period === 'all')>Semua Periode</option>
                </select>
                <a href="{{ route('reports.excel', ['type' => 'crew', 'period' => $period]) }}" class="rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] flex items-center justify-center py-2 font-medium">Export ↓</a>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1100px] text-xs">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">Klien / pekerjaan</th>
                            <th class="py-3 px-3">Nama kru</th>
                            <th class="py-3 px-3">Posisi</th>
                            <th class="py-3 px-3">Tanggal</th>
                            <th class="py-3 px-3 text-right">Nominal</th>
                            <th class="py-3 px-3 text-right">Dibayar</th>
                            <th class="py-3 px-3 text-right">Sisa</th>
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
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($item->paidAmount()) }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($item->remainingAmount()) }}</td>
                                <td class="py-3.5 px-3"><x-status-badge :status="$item->payment_status" /></td>
                                <td class="py-3.5 pl-3 text-right">
                                        <div class="space-y-1">
                                            @foreach($item->crewPayments->sortByDesc('paid_date') as $payment)
                                                <div class="whitespace-nowrap text-[10px] text-[#64748B]">
                                                    {{ $payment->type === \App\Models\CrewPayment::TYPE_REFUND ? 'Refund' : 'Bayar' }}
                                                    {{ \App\Support\Format::rupiah($payment->amount) }}
                                                    · {{ \App\Support\Format::dateId($payment->paid_date) }}
                                                    @if($payment->proof_path)
                                                        <a href="{{ route('crew-costs.proof', $payment) }}" target="_blank" class="font-semibold text-[#28596B] hover:underline">Bukti</a>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                        @if(auth()->user()->hasPermission('finance.manage'))
                                            <div class="mt-2 flex flex-wrap justify-end gap-x-3 gap-y-1">
                                                @if($item->remainingAmount() > 0)
                                                    <button type="button" @click="openPay({{ $item->id }}, @js(($item->crewMember?->name ?? 'Kru').' · '.\App\Support\Format::rupiah($item->remainingAmount())), {{ $item->remainingAmount() }})" class="text-[#D04A0A] font-semibold hover:underline cursor-pointer">Bayar</button>
                                                @endif
                                                @if($item->paidAmount() > 0)
                                                    <button type="button" @click="openRefund({{ $item->id }}, @js($item->crewMember?->name ?? 'Kru'), {{ $item->paidAmount() }})" class="text-amber-700 font-semibold hover:underline cursor-pointer">Refund</button>
                                                @endif
                                                <button type="button" @click="openEditFee({{ $item->id }}, @js($item->crewMember?->name ?? 'Kru'), {{ $item->fee }})" class="text-[#28596B] font-semibold hover:underline cursor-pointer">Edit honor</button>
                                                <form method="POST" action="{{ route('crew-costs.destroy', $item) }}" onsubmit="return confirm('Hapus penugasan kru ini? Penugasan dengan riwayat pembayaran tidak dapat dihapus.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-700 font-semibold hover:underline cursor-pointer">Hapus</button>
                                                </form>
                                            </div>
                                        @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-10 text-center text-[#64748B]">Tidak ada data biaya kru.</td></tr>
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
                            <input type="text" name="crew_name" required maxlength="120" placeholder="Masukkan nama kru" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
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
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal penugasan</label>
                            <input type="date" name="assigned_date" required value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Honor manual (opsional)</label>
                            <input type="text" name="fee" placeholder="Kosongkan untuk memakai tarif standar" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            <p class="mt-1 text-[11px] text-[#64748B]">Tarif yang diterapkan mengikuti posisi kru dan jenis pekerjaan.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Pembayaran awal (opsional)</label>
                            <input type="text" name="initial_paid" placeholder="0" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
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
                    <p class="text-xs text-[#64748B]">Sisa honor: <span class="font-semibold text-[#12334F]" x-text="formatRupiah(payRemaining)"></span></p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal pembayaran (Rp)</label>
                            <input type="text" name="amount" required placeholder="Nominal cicilan" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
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
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Catatan</label>
                            <input type="text" name="notes" placeholder="Catatan pembayaran" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Bukti transfer (opsional)</label>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-1.5 text-xs">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="payModalOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Catat pembayaran</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="refundModalOpen" title="Catat refund kru">
                <form method="POST" :action="`/biaya-kru/${payCrewId}/refund`" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="text-sm font-bold text-[#12334F]" x-text="payLabel"></div>
                    <p class="text-xs text-[#64748B]">Maksimal refund: <span class="font-semibold text-[#12334F]" x-text="formatRupiah(refundPaid)"></span></p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal refund (Rp)</label>
                            <input type="text" name="amount" required placeholder="Nominal refund" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal</label>
                            <input type="date" name="paid_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Metode</label>
                            <select name="method" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="Cash">Cash</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Bukti refund (opsional)</label>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-1.5 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Alasan refund</label>
                            <input type="text" name="notes" required placeholder="Alasan pengembalian dana" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="refundModalOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-amber-700 text-white text-sm font-semibold cursor-pointer">Catat refund</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="editFeeModalOpen" title="Ubah honor kru">
                <form method="POST" :action="`/biaya-kru/${payCrewId}`" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="text-sm font-bold text-[#12334F]" x-text="payLabel"></div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Honor baru (Rp)</label>
                        <input type="text" name="fee" x-model="feeValue" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="editFeeModalOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Simpan honor</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
