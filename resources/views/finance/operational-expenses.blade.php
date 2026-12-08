<x-layouts.app title="Biaya Operasional" breadcrumb="Biaya Operasional">
    <div x-data="{ addExpenseOpen: false, editOpen: false, editForm: { id: null, expense_date: '', name: '', category: 'Transportasi', amount: '', notes: '' }, openEdit(e) { this.editForm = { ...e }; this.editOpen = true; } }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Biaya Operasional</h1>
                <p class="text-sm text-[#64748B] mt-1">Setiap pengeluaran tercatat, setiap biaya terkontrol.</p>
            </div>
            @if(auth()->user()->hasPermission('finance.manage'))
                <button type="button" @click="addExpenseOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Catat pengeluaran
                </button>
            @endif
        </div>

        {{-- Dark Navy Banner (matches Figma page 13) --}}
        <div class="rounded-2xl bg-[#12334F] text-white p-6 mb-6 grid grid-cols-1 lg:grid-cols-4 gap-5 items-center">
            <div>
                <div class="text-xs text-slate-300">Total pengeluaran operasional</div>
                <div class="text-3xl font-bold mt-1 tabular-nums">{{ \App\Support\Format::rupiah($totalAmount) }}</div>
                <div class="text-xs text-slate-300 mt-1">{{ $periodLabel }} · seluruh catatan tersimpan</div>
            </div>
            @foreach(array_slice($categorySummary, 0, 3) as $cs)
                <div>
                    <div class="text-xs text-slate-300">{{ $cs['category'] }}</div>
                    <div class="text-xl font-bold mt-1 tabular-nums">{{ \App\Support\Format::rupiah($cs['amount']) }}</div>
                </div>
            @endforeach
        </div>

        {{-- Expense Table --}}
        <div class="voda-card p-5 mb-6">
            <h2 class="text-base font-bold text-[#12334F] mb-4">Catatan pengeluaran</h2>

            <form method="GET" action="{{ route('operational-expenses.index') }}" class="flex flex-wrap items-center gap-3 mb-4 text-xs">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari pengeluaran..." class="flex-1 min-w-[180px] rounded-lg border border-[#E5E9ED] px-3 py-2">
                <select name="category" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2">
                    <option value="">Semua kategori</option>
                    @foreach(\App\Models\OperationalExpense::CATEGORIES as $cat)
                        <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <select name="period" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2">
                    @foreach($periodOptions as $periodValue => $label)
                        <option value="{{ $periodValue }}" @selected($period === $periodValue)>{{ $label }}</option>
                    @endforeach
                    <option value="all" @selected($period === 'all')>Semua Periode</option>
                </select>
                <a href="{{ route('reports.excel', ['type' => 'operational', 'period' => $period]) }}" class="px-3.5 py-2 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] font-medium">Export ↓</a>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[740px] text-xs">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">Tanggal</th>
                            <th class="py-3 px-3">Keterangan</th>
                            <th class="py-3 px-3">Kategori</th>
                            <th class="py-3 px-3">Terkait klien</th>
                            <th class="py-3 px-3 text-right">Nominal</th>
                            <th class="py-3 pl-3 text-right">Bukti / Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED]">
                        @forelse($expenses as $exp)
                            <tr class="hover:bg-[#F4F6F7]/60">
                                <td class="py-3.5 pr-3 whitespace-nowrap text-[#64748B]">{{ \App\Support\Format::dateId($exp->expense_date) }}</td>
                                <td class="py-3.5 px-3 font-semibold text-[#172B3A]">{{ $exp->name }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $exp->category }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $exp->client?->name ?? 'Umum / Beberapa klien' }}</td>
                                <td class="py-3.5 px-3 text-right font-semibold tabular-nums">{{ \App\Support\Format::rupiah($exp->amount) }}</td>
                                <td class="py-3.5 pl-3 text-right whitespace-nowrap space-x-2">
                                    @if($exp->proof_path)
                                        <a href="{{ route('operational-expenses.proof', $exp) }}" target="_blank" class="text-[#D04A0A] font-medium hover:underline">Lihat bukti ↗</a>
                                    @endif
                                    @if(auth()->user()->hasPermission('finance.manage'))
                                        <button type="button"
                                                @click="openEdit(@js(["id" => $exp->id, "expense_date" => $exp->expense_date->format("Y-m-d"), "name" => $exp->name, "category" => $exp->category, "amount" => $exp->amount, "notes" => $exp->notes ?? ""]))"
                                                class="text-[#28596B] font-semibold cursor-pointer">Koreksi</button>
                                        <form method="POST" action="{{ route('operational-expenses.destroy', $exp) }}" class="inline" onsubmit="return confirm('Hapus catatan pengeluaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus catatan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-[#64748B]">Belum ada pengeluaran operasional.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 pt-3 border-t border-[#E5E9ED] flex justify-between text-xs font-bold text-[#12334F]">
                <span>{{ count(\App\Models\OperationalExpense::CATEGORIES) }} kategori pengeluaran</span>
                <span class="tabular-nums">{{ \App\Support\Format::rupiah($expenses->sum('amount')) }}</span>
            </div>
        </div>

        {{-- Category Breakdown --}}
        <div class="voda-card p-5">
            <h2 class="text-base font-bold text-[#12334F] mb-4">Rekap pengeluaran berdasarkan kategori</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-5">
                @foreach($categorySummary as $idx => $cs)
                    <div>
                        <div class="text-xs text-[#64748B]">{{ $cs['category'] }}</div>
                        <div class="text-xl font-bold text-[#12334F] mt-1">{{ \App\Support\Format::percent($cs['percent']) }}</div>
                        <div class="h-2 rounded-full bg-[#F4F6F7] overflow-hidden mt-2.5">
                            <div class="h-full rounded-full {{ $idx === 0 ? 'bg-[#D04A0A]' : 'bg-[#28596B]' }}" style="width: {{ min(100, $cs['percent']) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if(auth()->user()->hasPermission('finance.manage'))
            <x-modal name="addExpenseOpen" title="Catat pengeluaran">
                <form method="POST" action="{{ route('operational-expenses.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama pengeluaran</label>
                            <input type="text" name="name" required placeholder="Transportasi kru" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Kategori</label>
                            <select name="category" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\OperationalExpense::CATEGORIES as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Pekerjaan terkait (opsional)</label>
                            <select name="job_id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                <option value="">Pengeluaran Umum (Tanpa Pekerjaan)</option>
                                @foreach($jobs as $j)
                                    <option value="{{ $j->id }}">{{ $j->client?->name }} ({{ $j->job_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal</label>
                            <input type="date" name="expense_date" required value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal (Rp)</label>
                            <input type="text" name="amount" required placeholder="850000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Bukti transaksi (JPG/PNG/PDF)</label>
                            <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-1.5 text-xs">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="addExpenseOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="editOpen" title="Koreksi pengeluaran" subtitle="Setiap perubahan tercatat di audit log.">
                <form method="POST" :action="`/biaya-operasional/${editForm.id}`" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nama pengeluaran</label>
                            <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Kategori</label>
                            <select name="category" x-model="editForm.category" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                                @foreach(\App\Models\OperationalExpense::CATEGORIES as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal</label>
                            <input type="date" name="expense_date" x-model="editForm.expense_date" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal (Rp)</label>
                            <input type="text" name="amount" x-model="editForm.amount" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="editOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Simpan Koreksi</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
