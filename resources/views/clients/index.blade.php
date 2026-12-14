<x-layouts.app title="Database Klien" breadcrumb="Database Klien">
    @php
        $canManageClientJobs = auth()->user()->hasPermission('clients.manage')
            || auth()->user()->hasPermission('jobs.manage');
    @endphp
    <div x-data="clientDatabasePage()">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Database Klien</h1>
                <p class="text-sm text-[#64748B] mt-1">Satu sumber informasi untuk seluruh klien dan transaksi.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($search !== '' || $status !== '' || $jobDate !== '')
                    <a href="{{ route('clients.index', ['period' => $period]) }}"
                       class="px-3.5 py-2.5 rounded-lg bg-orange-50 text-[#D04A0A] border border-orange-200 text-xs font-semibold">× Reset filter</a>
                @endif
                <button type="button" @click="addClientOpen = true"
                        class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                    + Tambah klien
                </button>
            </div>
        </div>

        {{-- Primary 5 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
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
                <div class="text-2xl sm:text-[26px] font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($clientNetProfit) }}</div>
                <div class="text-xs text-[#64748B] mt-2">Margin laba {{ \App\Support\Format::percent($clientProfitMargin) }}</div>
            </div>

            <div class="voda-card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-[#64748B]">Sisa Tagihan</span>
                    <span class="voda-kpi-pill"></span>
                </div>
                <div class="text-2xl sm:text-[26px] font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($summary['total_receivables']) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $summary['unpaid_clients_count'] }} klien belum lunas · {{ $periodLabel }}</div>
            </div>
        </div>

        {{-- Table Card --}}
        <div class="voda-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E5E9ED]">
                <div class="flex items-center gap-6 text-sm">
                    <a href="{{ route('clients.index', ['tab' => 'all', 'period' => $period]) }}"
                       class="pb-2 border-b-2 transition {{ $tab === 'all' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]' }}">
                        {{ $search !== '' ? 'Hasil pencarian' : 'Semua klien' }}
                    </a>
                    <a href="{{ route('clients.index', ['tab' => 'active', 'period' => $period]) }}"
                       class="pb-2 border-b-2 transition {{ $tab === 'active' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]' }}">
                        Pekerjaan aktif
                    </a>
                    <a href="{{ route('clients.index', ['tab' => 'completed', 'period' => $period]) }}"
                       class="pb-2 border-b-2 transition {{ $tab === 'completed' ? 'border-[#D04A0A] text-[#D04A0A] font-semibold' : 'border-transparent text-[#64748B]' }}">
                        Selesai
                    </a>
                </div>
            </div>

            {{-- Toolbar --}}
            <form method="GET" action="{{ route('clients.index') }}" class="flex flex-wrap items-center gap-3 my-4">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama klien atau pekerjaan..."
                       class="flex-1 min-w-[200px] rounded-lg border border-[#E5E9ED] px-3.5 py-2 text-xs focus:outline-none focus:border-[#28596B]">
                <input type="date" name="job_date" value="{{ $jobDate }}"
                       class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs" aria-label="Cari tanggal pekerjaan">
                <select name="status" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <option value="">Status pekerjaan</option>
                    @foreach(\App\Models\Job::STATUSES as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <select name="period" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <option value="{{ now()->format('Y-m') }}" @selected($period === now()->format('Y-m'))>{{ \App\Support\Format::dateId(now(), 'month_year') }}</option>
                    <option value="2026-11" @selected($period === '2026-11')>November 2026</option>
                    <option value="2026-10" @selected($period === '2026-10')>Oktober 2026</option>
                    <option value="all" @selected($period === 'all')>Semua Periode</option>
                </select>
                <label class="inline-flex items-center gap-2 text-xs text-[#64748B]">
                    <span>Baris per halaman</span>
                    <select name="per_page" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs text-[#172B3A]">
                        @foreach([20, 50, 100] as $pageSize)
                            <option value="{{ $pageSize }}" @selected($perPage === $pageSize)>{{ $pageSize }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-[#12334F] text-white text-xs font-semibold cursor-pointer">Cari</button>

                <button type="button" @click="importOpen = true"
                        class="px-3.5 py-2 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] text-xs font-medium text-[#172B3A] hover:bg-[#E5E9ED] cursor-pointer">
                    Import Excel
                </button>

                <div class="relative" x-data="{ expOpen: false }">
                    <button type="button" @click="expOpen = !expOpen"
                            class="px-3.5 py-2 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] text-xs font-medium text-[#172B3A] hover:bg-[#E5E9ED] cursor-pointer">
                        Export ⌄
                    </button>
                    <div x-show="expOpen" @click.outside="expOpen = false" x-cloak
                         class="absolute right-0 mt-1.5 w-44 bg-white rounded-xl border border-[#E5E9ED] shadow-lg p-1.5 z-30 text-xs">
                        <a href="{{ route('clients.export.excel', ['period' => $period, 'status' => $status]) }}" class="block px-3 py-2 rounded-lg hover:bg-orange-50 text-[#D04A0A] font-medium">Excel (.xlsx)</a>
                        <a href="{{ route('clients.export.pdf', ['period' => $period, 'status' => $status]) }}" class="block px-3 py-2 rounded-lg hover:bg-[#F4F6F7] text-[#172B3A]">PDF (.pdf)</a>
                        <a href="{{ route('reports.print', ['type' => 'clients', 'period' => $period]) }}" target="_blank" class="block px-3 py-2 rounded-lg hover:bg-[#F4F6F7] text-[#172B3A]">Print</a>
                    </div>
                </div>
            </form>

            {{-- Client jobs table --}}
            <div class="overflow-x-auto pb-2">
                <table class="w-full text-left border-collapse min-w-[2100px] text-xs">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">No.</th>
                            <th class="py-3 px-3">Nama klien</th>
                            <th class="py-3 px-3">Jenis pekerjaan</th>
                            <th class="py-3 px-3">Status pekerjaan</th>
                            <th class="py-3 px-3 text-right">Nominal transaksi</th>
                            <th class="py-3 px-3 text-right">Sudah dibayar</th>
                            <th class="py-3 px-3 text-right">Sisa tagihan</th>
                            <th class="py-3 px-3 text-right">Laba bersih</th>
                            <th class="py-3 px-3">Tanggal pekerjaan</th>
                            <th class="py-3 px-3">Status persiapan</th>
                            <th class="py-3 px-3">Kru bertugas</th>
                            <th class="py-3 px-3">Kota</th>
                            <th class="py-3 px-3">Lokasi spesifik</th>
                            <th class="py-3 px-3">Rincian kebutuhan</th>
                            <th class="py-3 px-3 text-right">Biaya kru</th>
                            <th class="py-3 px-3 text-right">Biaya lain-lain</th>
                            <th class="py-3 px-3">Nomor WhatsApp</th>
                            <th class="py-3 pl-3">Keterangan</th>
                            <th class="py-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED]">
                        @forelse($jobs as $idx => $job)
                            @php
                                $rem = $job->remainingBalance();
                            @endphp
                            <tr @click="openDetail({{ $job->id }})"
                                class="{{ $job->status === 'Dibatalkan' ? 'bg-rose-50 border-l-4 border-l-rose-600 text-rose-800' : 'hover:bg-[#F4F6F7]' }} cursor-pointer transition">
                                <td class="py-3.5 pr-3 text-[#64748B]">{{ str_pad((string)($jobs->firstItem() + $idx), 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="py-3.5 px-3">
                                    <div class="font-semibold text-[#172B3A]">{{ $job->client?->name }}</div>
                                    <div class="text-[11px] text-[#64748B]">{{ $job->job_code }}</div>
                                </td>
                                <td class="py-3.5 px-3 text-[#172B3A]">{{ str_replace('Dokumentasi ', '', $job->job_type) }}</td>
                                <td class="py-3.5 px-3">
                                    @if($canManageClientJobs)
                                        <form method="POST" action="{{ route('clients.status', $job) }}" @click.stop>
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" aria-label="Status pekerjaan {{ $job->job_code }}"
                                                    data-previous-value="{{ $job->status }}"
                                                    @change.stop="changeInlineJobStatus($event, {{ $job->id }})"
                                                    class="max-w-[150px] rounded-lg border border-[#E5E9ED] bg-white px-2.5 py-1.5 text-[11px] text-[#172B3A] focus:border-[#28596B] focus:outline-none">
                                                @foreach(\App\Models\Job::STATUSES as $jobStatus)
                                                    <option value="{{ $jobStatus }}" @selected($job->status === $jobStatus)>{{ $jobStatus }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <x-status-badge :status="$job->status" />
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-right font-semibold text-[#172B3A] tabular-nums">{{ \App\Support\Format::rupiah($job->transaction_amount) }}</td>
                                <td class="py-3.5 px-3 text-right text-[#172B3A] tabular-nums">{{ \App\Support\Format::rupiah($job->totalPaid()) }}</td>
                                <td class="py-3.5 px-3 text-right font-semibold tabular-nums {{ $rem > 0 ? 'text-[#D04A0A]' : 'text-[#172B3A]' }}">{{ \App\Support\Format::rupiah($rem) }}</td>
                                <td class="py-3.5 px-3 text-right font-semibold {{ $job->receivedNetProfit() < 0 ? 'text-rose-700' : 'text-emerald-700' }} tabular-nums">{{ \App\Support\Format::rupiah($job->receivedNetProfit()) }}</td>
                                <td class="py-3.5 px-3 whitespace-nowrap text-[#64748B]">{{ \App\Support\Format::dateId($job->job_date) }}</td>
                                <td class="py-3.5 px-3">
                                    @if($canManageClientJobs)
                                        <form method="POST" action="{{ route('clients.status', $job) }}" @click.stop>
                                            @csrf
                                            @method('PATCH')
                                            <select name="preparation_status" aria-label="Status persiapan {{ $job->job_code }}"
                                                    onchange="this.form.requestSubmit()"
                                                    class="max-w-[170px] rounded-lg border border-[#E5E9ED] bg-white px-2.5 py-1.5 text-[11px] text-[#172B3A] focus:border-[#28596B] focus:outline-none">
                                                @foreach(\App\Models\Job::PREPARATION_STATUSES as $preparationStatus)
                                                    <option value="{{ $preparationStatus }}" @selected($job->preparation_status === $preparationStatus)>{{ $preparationStatus }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <x-status-badge :status="$job->preparation_status" />
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-[#172B3A]">{{ $job->crewNamesSummary() }}</td>
                                <td class="py-3.5 px-3 text-[#172B3A]">{{ $job->city ?? '-' }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $job->location ?? '-' }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $job->needs_detail ?? '-' }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($job->totalCrewCost()) }}</td>
                                <td class="py-3.5 px-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($job->totalOperationalCost()) }}</td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    @if($job->client?->whatsappUrl())
                                        <a href="{{ $job->client->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
                                           class="font-semibold text-[#28596B] hover:underline">
                                            {{ $job->client->whatsapp }}
                                        </a>
                                    @else
                                        <span class="text-[#64748B]">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 pl-3 text-[#64748B]">{{ $job->notes ?? $job->client?->notes ?? '-' }}</td>
                                <td class="py-3.5 pl-3">
                                    <div class="flex items-center justify-end gap-2 whitespace-nowrap" @click.stop>
                                        @if($canManageClientJobs)
                                            <button type="button" @click="openEditFromRow({{ $job->id }})"
                                                    class="rounded-lg border border-[#E5E9ED] px-3 py-1.5 text-[11px] font-semibold text-[#12334F] hover:bg-[#F4F6F7] cursor-pointer">
                                                Edit
                                            </button>
                                        @endif
                                        @if(auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('clients.destroy', $job) }}"
                                                  onsubmit="return confirm('Hapus pekerjaan klien ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="19" class="py-10 text-center text-xs text-[#64748B]">Tidak ada data klien pada periode/filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 pt-3 border-t border-[#E5E9ED] flex flex-wrap items-center justify-between gap-2 text-xs text-[#64748B]">
                <span>Menampilkan {{ $jobs->firstItem() ?? 0 }}–{{ $jobs->lastItem() ?? 0 }} dari {{ $jobs->total() }} pekerjaan klien</span>
                <span>19 kolom · Geser untuk informasi lengkap · Klik baris untuk detail</span>
            </div>
            @if($jobs->hasPages())
                <div class="mt-4">
                    {{ $jobs->links('pagination::simple-tailwind') }}
                </div>
            @endif
        </div>

        {{-- Modal: Tambah Klien & Pekerjaan (matches Figma pages 77-78) --}}
        <x-modal name="addClientOpen" title="Tambah klien">
            <form method="POST" action="{{ route('clients.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Pilih klien existing (opsional, untuk tambah pekerjaan baru)</label>
                        <select name="existing_client_id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            <option value="">+ Buat / cocokkan berdasarkan nama baru</option>
                            @foreach($clients as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->client_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nama klien</label>
                        <input type="text" name="name" placeholder="PT Langit Indonesia" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nomor WhatsApp</label>
                        <input type="text" name="whatsapp" placeholder="081234567890" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Email</label>
                        <input type="email" name="email" placeholder="klien@perusahaan.id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Jenis pekerjaan</label>
                        <select name="job_type" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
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
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal transaksi (Rp)</label>
                        <input type="text" name="transaction_amount" required placeholder="18000000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Sudah dibayar (Rp)</label>
                        <input type="text" name="paid_amount" placeholder="0" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        <p class="mt-1 text-[11px] text-[#64748B]">Kosongkan atau isi 0 jika belum ada pembayaran.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Biaya kru (Rp)</label>
                        <input type="text" name="crew_cost" placeholder="0" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Biaya lain-lain (Rp)</label>
                        <input type="text" name="operational_cost" placeholder="0" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Kota / lokasi</label>
                        <input type="text" name="city" placeholder="Bandung" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Rincian kebutuhan</label>
                        <input type="text" name="needs_detail" placeholder="Foto, video, drone" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Status pekerjaan</label>
                        <select name="status" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\Job::STATUSES as $st)
                                @if($st !== 'Dibatalkan')
                                    <option value="{{ $st }}">{{ $st }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Kru bertugas</label>
                        <input type="text" name="crew_names" placeholder="Fadly, Adinda, Dalfa"
                               class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="addClientOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </x-modal>

        {{-- Detail Klien Modal --}}
        <div x-show="detailOpen" x-transition.opacity x-cloak class="fixed inset-0 z-50 bg-slate-900/45 flex items-center justify-center p-4 overflow-y-auto">
            <div @click.outside="detailOpen = false" class="w-full max-w-2xl bg-white rounded-2xl border border-[#E5E9ED] shadow-2xl p-6 sm:p-7 my-8">
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <div class="text-[11px] font-bold tracking-wider text-[#D04A0A] uppercase">Detail Klien</div>
                        <h3 class="text-2xl font-bold text-[#12334F] mt-0.5" x-text="detailData.client?.name"></h3>
                        <div class="text-xs text-[#64748B] mt-0.5" x-text="detailData.job?.job_code"></div>
                    </div>
                    <button type="button" @click="detailOpen = false" class="w-8 h-8 rounded-lg bg-[#F4F6F7] text-[#64748B] flex items-center justify-center font-semibold">×</button>
                </div>

                <div class="grid grid-cols-3 gap-2 bg-[#F4F6F7] p-1 rounded-xl mb-5 text-xs font-medium">
                    <button type="button" @click="detailTab = 'info'" :class="detailTab === 'info' ? 'bg-orange-50 text-[#D04A0A] font-semibold' : 'text-[#64748B]'" class="py-2 rounded-lg transition cursor-pointer">Informasi</button>
                    <button type="button" @click="detailTab = 'payments'" :class="detailTab === 'payments' ? 'bg-orange-50 text-[#D04A0A] font-semibold' : 'text-[#64748B]'" class="py-2 rounded-lg transition cursor-pointer">Pembayaran</button>
                    <button type="button" @click="detailTab = 'crew'" :class="detailTab === 'crew' ? 'bg-orange-50 text-[#D04A0A] font-semibold' : 'text-[#64748B]'" class="py-2 rounded-lg transition cursor-pointer">Kru</button>
                </div>

                <div x-show="detailTab === 'info'" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div><span class="text-[#64748B]">Nomor</span><div class="font-semibold text-[#172B3A] mt-0.5" x-text="detailData.job?.job_code"></div></div>
                        <div><span class="text-[#64748B]">Nama klien</span><div class="font-semibold text-[#172B3A] mt-0.5" x-text="detailData.client?.name"></div></div>
                        <div><span class="text-[#64748B]">Tanggal pekerjaan</span><div class="font-semibold text-[#172B3A] mt-0.5" x-text="detailData.job?.job_date_label"></div></div>
                        <div><span class="text-[#64748B]">Status pekerjaan</span><div class="font-semibold text-[#172B3A] mt-0.5" x-text="detailData.job?.status"></div></div>
                        <div><span class="text-[#64748B]">Status persiapan</span><div class="font-semibold text-[#172B3A] mt-0.5" x-text="detailData.job?.preparation_status"></div></div>
                        <div><span class="text-[#64748B]">Kru bertugas</span><div class="font-semibold text-[#172B3A] mt-0.5" x-text="detailData.job?.crew_summary"></div></div>
                        <div><span class="text-[#64748B]">Nominal transaksi</span><div class="font-semibold text-[#172B3A] mt-0.5" x-text="formatRp(detailData.job?.transaction_amount)"></div></div>
                        <div><span class="text-[#64748B]">Sudah dibayar</span><div class="font-semibold text-[#172B3A] mt-0.5" x-text="formatRp(detailData.job?.total_paid)"></div></div>
                        <div><span class="text-[#64748B]">Sisa tagihan</span><div class="font-semibold text-[#D04A0A] mt-0.5" x-text="formatRp(detailData.job?.remaining_balance)"></div></div>
                        <div><span class="text-[#64748B]">Laba bersih</span><div class="font-semibold text-emerald-700 mt-0.5" x-text="formatRp(detailData.job?.net_profit)"></div></div>
                    </div>

                    <div class="flex flex-wrap gap-3 pt-4 border-t border-[#E5E9ED]">
                        <button type="button" @click="openEditFromDetail()" class="px-5 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-xs font-semibold cursor-pointer">Edit klien</button>
                        <template x-if="detailData.client?.whatsapp_url">
                            <a :href="detailData.client?.whatsapp_url" target="_blank" rel="noopener noreferrer"
                               aria-label="Hubungi klien melalui WhatsApp" title="Hubungi klien melalui WhatsApp"
                               class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-[#25D366] text-white transition hover:bg-[#1DA851]">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-5 w-5">
                                    <path d="M20.52 3.48A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.9 11.9 0 0 0 5.69 1.45h.01c6.55 0 11.89-5.34 11.89-11.9a11.82 11.82 0 0 0-3.43-8.42ZM12.06 21.8h-.01a9.9 9.9 0 0 1-5.03-1.37l-.36-.21-3.74.98 1-3.65-.24-.37a9.87 9.87 0 0 1-1.51-5.27c0-5.45 4.44-9.89 9.89-9.89a9.83 9.83 0 0 1 6.99 2.9 9.83 9.83 0 0 1 2.89 6.99c0 5.45-4.44 9.89-9.88 9.89Zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.18-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.06 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.5 1.69.64.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                                </svg>
                                <span class="sr-only">WhatsApp</span>
                            </a>
                        </template>
                        @if(auth()->user()->isAdmin())
                            <form method="POST" :action="`/klien/${detailData.job?.id}`" onsubmit="return confirm('Hapus pekerjaan klien ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-5 py-2.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold cursor-pointer">Hapus klien</button>
                            </form>
                        @endif
                    </div>
                </div>

                <div x-show="detailTab === 'payments'" class="space-y-4">
                    <div class="text-xs text-[#64748B]">Total diterima</div>
                    <div class="text-2xl font-bold text-emerald-700" x-text="formatRp(detailData.job?.total_paid)"></div>
                    <div class="divide-y divide-[#E5E9ED] text-xs">
                        <template x-for="p in detailData.payments || []" :key="p.id">
                            <div class="py-3 flex justify-between">
                                <div>
                                    <div class="font-semibold text-[#172B3A]" x-text="p.date + ' · ' + p.stage"></div>
                                    <div class="text-[#64748B]" x-text="p.method + ' · ' + p.verification_status"></div>
                                </div>
                                <div class="font-semibold text-[#12334F]" x-text="formatRp(p.amount)"></div>
                            </div>
                        </template>
                    </div>
                    @if(auth()->user()->hasPermission('finance.manage'))
                        <a href="{{ route('receivables.index') }}" class="block w-full text-center py-2.5 rounded-lg bg-[#D04A0A] text-white text-xs font-semibold">+ Catat pembayaran di Piutang Klien</a>
                    @endif
                </div>

                <div x-show="detailTab === 'crew'" class="divide-y divide-[#E5E9ED] text-xs">
                    <template x-for="c in detailData.crew || []" :key="c.id">
                        <div class="py-3 flex justify-between">
                            <div>
                                <div class="font-semibold text-[#172B3A]" x-text="c.name"></div>
                                <div class="text-[#64748B]" x-text="c.position"></div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold text-[#12334F]" x-text="formatRp(c.fee)"></div>
                                <div class="text-[11px]" :class="c.payment_status === 'Lunas' ? 'text-emerald-700' : 'text-[#D04A0A]'" x-text="c.payment_status"></div>
                            </div>
                        </div>
                    </template>
                </div>

            </div>
        </div>

        {{-- Edit Client/Job Modal --}}
        <x-modal name="editClientOpen" title="Edit klien">
            <form method="POST" :action="`/klien/${editForm.job_id}`" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nama klien</label>
                        <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nomor WhatsApp</label>
                        <input type="text" name="whatsapp" x-model="editForm.whatsapp" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Jenis pekerjaan</label>
                        <select name="job_type" x-model="editForm.job_type" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\Job::TYPES as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal pekerjaan</label>
                        <input type="date" name="job_date" x-model="editForm.job_date" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal transaksi</label>
                        <input type="text" name="transaction_amount" x-model="editForm.transaction_amount" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Sudah dibayar (Rp)</label>
                        <input type="text" name="paid_amount" x-model="editForm.paid_amount" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Total honor kru</label>
                        @if(auth()->user()->hasPermission('finance.manage'))
                            <input type="text" name="crew_cost" x-model="editForm.crew_cost" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            <p class="mt-1 text-[11px] text-[#64748B]">Total honor dibagi ke penugasan kru. Honor yang sudah dibayar tidak akan dikurangi.</p>
                        @else
                            <p class="rounded-lg border border-[#E5E9ED] bg-[#F8FAFC] px-3 py-2 text-sm text-[#172B3A]" x-text="formatRp(editForm.crew_cost)"></p>
                            <p class="mt-1 text-[11px] text-[#64748B]">Ubah honor tiap penugasan melalui <a href="{{ route('crew-costs.index') }}" class="font-semibold text-[#D04A0A] underline">Biaya Kru</a>.</p>
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Biaya lain-lain (Rp)</label>
                        <input type="text" name="operational_cost" x-model="editForm.operational_cost" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Kota</label>
                        <input type="text" name="city" x-model="editForm.city" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Status pekerjaan</label>
                        <select name="status" x-model="editForm.status" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\Job::STATUSES as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Status persiapan</label>
                        <select name="preparation_status" x-model="editForm.preparation_status" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\Job::PREPARATION_STATUSES as $ps)
                                <option value="{{ $ps }}">{{ $ps }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2" x-show="editForm.status === 'Dibatalkan'">
                        <label class="block text-xs font-medium text-rose-700 mb-1">Alasan pembatalan (wajib)</label>
                        <input type="text" name="cancellation_reason" x-model="editForm.cancellation_reason" placeholder="Alasan pekerjaan dibatalkan" class="w-full rounded-lg border border-rose-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="editClientOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </x-modal>

        {{-- Import Excel Modal (Template + Validation + Preview + Confirm) --}}
        <x-modal name="importOpen" title="Import Excel" subtitle="Unduh template, unggah berkas .xlsx, lalu periksa pratinjau sebelum impor.">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('clients.import.template') }}"
                       class="px-4 py-2 rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] text-xs font-semibold text-[#12334F] hover:bg-[#E5E9ED]">
                        Unduh Template (.xlsx)
                    </a>
                    <input type="file" x-ref="importFile" accept=".xlsx,.xls,.csv" @change="previewExcel()"
                           class="text-xs text-[#64748B] file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-orange-50 file:text-[#D04A0A] file:font-semibold">
                </div>

                <template x-if="importPreview">
                    <div class="space-y-3">
                        <div class="text-xs flex items-center gap-4">
                            <span class="text-emerald-700 font-semibold" x-text="'Valid: ' + importPreview.valid_count"></span>
                            <span class="text-rose-700 font-semibold" x-text="'Gagal/Duplikat: ' + importPreview.error_count"></span>
                        </div>
                        <div x-show="(importPreview.missing_columns || []).length > 0" class="p-3 rounded-lg bg-rose-50 text-xs text-rose-800">
                            Kolom wajib hilang: <span x-text="importPreview.missing_columns.join(', ')"></span>
                        </div>
                        <div class="max-h-56 overflow-y-auto border border-[#E5E9ED] rounded-xl">
                            <table class="w-full text-left text-[11px]">
                                <thead class="bg-[#F4F6F7] text-[#64748B]">
                                    <tr><th class="p-2">Baris</th><th class="p-2">Klien</th><th class="p-2">Jenis</th><th class="p-2">Tanggal</th><th class="p-2">Status</th></tr>
                                </thead>
                                <tbody class="divide-y divide-[#E5E9ED]">
                                    <template x-for="row in importPreview.rows" :key="row.line">
                                        <tr :class="row.valid ? '' : 'bg-rose-50'">
                                            <td class="p-2" x-text="row.line"></td>
                                            <td class="p-2 font-medium" x-text="row.data.name"></td>
                                            <td class="p-2" x-text="row.data.job_type"></td>
                                            <td class="p-2" x-text="row.data.job_date"></td>
                                            <td class="p-2">
                                                <span x-show="row.valid" class="text-emerald-700 font-semibold">Valid</span>
                                                <span x-show="!row.valid" class="text-rose-700" x-text="row.errors.join('; ')"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div class="flex items-center justify-between pt-2">
                            <label class="inline-flex items-center gap-2 text-xs text-[#64748B]">
                                <input type="checkbox" x-model="skipInvalid" class="rounded border-[#E5E9ED]">
                                <span>Lewati baris gagal dan impor baris valid saja</span>
                            </label>
                            <button type="button" @click="confirmExcel()" :disabled="importPreview.valid_count === 0"
                                    class="px-5 py-2 rounded-lg bg-[#D04A0A] text-white text-xs font-semibold disabled:opacity-50 cursor-pointer">
                                Konfirmasi Import
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </x-modal>
    </div>

    @push('scripts')
        <script>
            function clientDatabasePage() {
                return {
                    addClientOpen: false,
                    editClientOpen: false,
                    detailOpen: false,
                    importOpen: false,
                    detailTab: 'info',
                    detailData: {},
                    importPreview: null,
                    skipInvalid: false,
                    editForm: { job_id: null, name: '', whatsapp: '', job_type: '', job_date: '', transaction_amount: '', paid_amount: '', crew_cost: '', operational_cost: '', city: '', status: '', preparation_status: '', cancellation_reason: '' },
                    formatRp(val) {
                        return 'Rp' + Number(val || 0).toLocaleString('id-ID');
                    },
                    async openDetail(jobId) {
                        this.detailData = {};
                        const res = await fetch(`/klien/${jobId}`, { headers: { 'Accept': 'application/json' } });
                        if (res.ok) {
                            this.detailData = await res.json();
                            this.detailTab = 'info';
                            this.detailOpen = true;
                            return true;
                        }
                        return false;
                    },
                    async openEditFromRow(jobId) {
                        if (! await this.openDetail(jobId)) {
                            window.alert('Data klien gagal dimuat. Silakan coba kembali.');
                            return;
                        }
                        this.openEditFromDetail();
                    },
                    async changeInlineJobStatus(event, jobId) {
                        const statusSelect = event.target;

                        if (statusSelect.value === 'Dibatalkan') {
                            statusSelect.value = statusSelect.dataset.previousValue;
                            if (! await this.openDetail(jobId)) {
                                window.alert('Data klien gagal dimuat. Silakan coba kembali.');
                                return;
                            }
                            this.openEditFromDetail();
                            this.editForm.status = 'Dibatalkan';
                            return;
                        }

                        statusSelect.form.requestSubmit();
                    },
                    openEditFromDetail() {
                        this.editForm = {
                            job_id: this.detailData.job.id,
                            name: this.detailData.client.name,
                            whatsapp: this.detailData.client.whatsapp || '',
                            job_type: this.detailData.job.job_type,
                            job_date: this.detailData.job.job_date,
                            transaction_amount: String(this.detailData.job.transaction_amount),
                            paid_amount: String(this.detailData.job.total_paid),
                            crew_cost: String(this.detailData.job.crew_cost),
                            operational_cost: String(this.detailData.job.operational_cost),
                            city: this.detailData.job.city === '-' ? '' : this.detailData.job.city,
                            status: this.detailData.job.status,
                            preparation_status: this.detailData.job.preparation_status,
                            cancellation_reason: this.detailData.job.cancellation_reason || '',
                        };
                        this.detailOpen = false;
                        this.editClientOpen = true;
                    },
                    async previewExcel() {
                        const file = this.$refs.importFile.files[0];
                        if (!file) return;
                        const formData = new FormData();
                        formData.append('file', file);
                        const res = await fetch(`{{ route('clients.import.preview') }}`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                            body: formData
                        });
                        this.importPreview = await res.json();
                    },
                    async confirmExcel() {
                        const res = await fetch(`{{ route('clients.import.confirm') }}`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: JSON.stringify({ skip_invalid: this.skipInvalid })
                        });
                        if (res.ok) {
                            window.location.reload();
                        } else {
                            const err = await res.json();
                            alert(err.message || 'Gagal mengimpor.');
                        }
                    }
                };
            }
        </script>
    @endpush
</x-layouts.app>
