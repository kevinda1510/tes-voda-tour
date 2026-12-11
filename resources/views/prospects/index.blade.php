<x-layouts.app title="Database Prospek & Klien" breadcrumb="Database Prospek & Klien">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-[#12334F]">Database Prospek & Klien</h1>
                <p class="mt-1 text-sm text-[#64748B]">Pantau sumber prospek, kebutuhan, dan tindak lanjut calon klien.</p>
            </div>
            @if($canManageProspects)
                <a href="{{ route('prospects.create') }}" class="inline-flex items-center justify-center rounded-lg bg-[#12334F] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1B4668]">
                    + Tambah Prospek
                </a>
            @else
                <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600">Mode lihat saja</span>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
            <div class="rounded-xl border border-[#D7E1F2] bg-blue-50 p-4">
                <div class="text-xs text-[#64748B]">Total Leads</div>
                <div class="mt-1 text-2xl font-bold text-[#12334F]">{{ $stats['total'] }}</div>
            </div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <div class="text-xs text-[#64748B]">Sedang Follow-up</div>
                <div class="mt-1 text-2xl font-bold text-amber-700">{{ $stats['follow_up'] }}</div>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <div class="text-xs text-[#64748B]">Closing (Deal)</div>
                <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $stats['closing'] }}</div>
            </div>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                <div class="text-xs text-[#64748B]">Batal / Ga Jadi</div>
                <div class="mt-1 text-2xl font-bold text-rose-700">{{ $stats['lost'] }}</div>
            </div>
            <div class="rounded-xl border border-orange-200 bg-orange-50 p-4">
                <div class="text-xs text-[#64748B]">Total Vodatrip</div>
                <div class="mt-1 text-2xl font-bold text-orange-700">{{ $stats['vodatrip'] }}</div>
            </div>
            <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-4">
                <div class="text-xs text-[#64748B]">Total Profesional</div>
                <div class="mt-1 text-2xl font-bold text-indigo-700">{{ $stats['professional'] }}</div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-[#E5E9ED] bg-white shadow-sm">
            <form method="GET" action="{{ route('prospects.index') }}" class="flex flex-wrap items-end gap-3 border-b border-[#E5E9ED] p-4">
                <div class="min-w-[220px] flex-1">
                    <label for="prospect-search" class="mb-1 block text-xs font-medium text-[#64748B]">Cari prospek</label>
                    <input id="prospect-search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Nama, WhatsApp, sumber, kota..."
                           class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm focus:border-[#28596B] focus:outline-none">
                </div>
                <div>
                    <label for="prospect-status" class="mb-1 block text-xs font-medium text-[#64748B]">Status</label>
                    <select id="prospect-status" name="status" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        <option value="">Semua status</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prospect-product" class="mb-1 block text-xs font-medium text-[#64748B]">Produk asal</label>
                    <select id="prospect-product" name="product_origin" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                        <option value="">Semua produk</option>
                        @foreach($productOrigins as $productOrigin)
                            <option value="{{ $productOrigin }}" @selected($filters['product_origin'] === $productOrigin)>{{ $productOrigin }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prospect-start-date" class="mb-1 block text-xs font-medium text-[#64748B]">Mulai dari</label>
                    <input id="prospect-start-date" type="date" name="start_date" value="{{ $filters['start_date'] }}" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="prospect-end-date" class="mb-1 block text-xs font-medium text-[#64748B]">Sampai</label>
                    <input id="prospect-end-date" type="date" name="end_date" value="{{ $filters['end_date'] }}" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-[#12334F] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1B4668]">Cari</button>
                @if($filters['search'] !== '' || $filters['status'] !== '' || $filters['product_origin'] !== '' || $filters['start_date'] !== '' || $filters['end_date'] !== '')
                    <a href="{{ route('prospects.index') }}" class="rounded-lg border border-[#E5E9ED] px-4 py-2 text-sm font-medium text-[#64748B] hover:bg-slate-50">Reset</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-[2100px] w-full text-left text-xs">
                    <thead class="bg-[#263C79] text-white">
                        <tr>
                            <th class="px-3 py-3">No.</th>
                            <th class="px-3 py-3">Tgl Mulai Nanya</th>
                            <th class="px-3 py-3">Pencatat</th>
                            <th class="px-3 py-3">Sumber Leads</th>
                            <th class="px-3 py-3">Nama Klien / Prospek</th>
                            <th class="px-3 py-3">No. WhatsApp</th>
                            <th class="px-3 py-3">Social Media (Thread)</th>
                            <th class="px-3 py-3">Social Media (Instagram)</th>
                            <th class="px-3 py-3">Social Media (Facebook)</th>
                            <th class="px-3 py-3">Kota / Domisili</th>
                            <th class="px-3 py-3">Produk Asal</th>
                            <th class="px-3 py-3">Kebutuhan Layanan / Produk</th>
                            <th class="px-3 py-3">Estimasi Nilai (Rp)</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">Alasan Tidak Jadi / Batal</th>
                            <th class="px-3 py-3">Follow-up Terakhir</th>
                            <th class="px-3 py-3">Catatan Tambahan</th>
                            @if($canManageProspects)
                                <th class="px-3 py-3">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED] text-[#172B3A]">
                        @forelse($prospects as $prospect)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-3 py-3">{{ $prospects->firstItem() + $loop->index }}</td>
                                <td class="whitespace-nowrap px-3 py-3">{{ \App\Support\Format::dateId($prospect->inquiry_date) }}</td>
                                <td class="px-3 py-3">{{ $prospect->recorder?->name ?? '-' }}</td>
                                <td class="max-w-40 px-3 py-3">{{ $prospect->lead_source ?: '-' }}</td>
                                <td class="max-w-48 px-3 py-3 font-semibold">{{ $prospect->name }}</td>
                                <td class="whitespace-nowrap px-3 py-3">{{ $prospect->whatsapp ?: '-' }}</td>
                                <td class="max-w-36 px-3 py-3">{{ $prospect->thread ?: '-' }}</td>
                                <td class="max-w-36 px-3 py-3">{{ $prospect->instagram ?: '-' }}</td>
                                <td class="max-w-36 px-3 py-3">{{ $prospect->facebook ?: '-' }}</td>
                                <td class="px-3 py-3">{{ $prospect->city ?: '-' }}</td>
                                <td class="px-3 py-3">{{ $prospect->product_origin }}</td>
                                <td class="max-w-56 whitespace-pre-line px-3 py-3">{{ $prospect->needs }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums">{{ \App\Support\Format::rupiah($prospect->estimated_amount) }}</td>
                                <td class="px-3 py-3">
                                    <span @class([
                                        'rounded-full px-2 py-1 font-semibold',
                                        'bg-emerald-100 text-emerald-700' => $prospect->status === 'Closing',
                                        'bg-rose-100 text-rose-700' => $prospect->status === 'Batal',
                                        'bg-amber-100 text-amber-700' => ! in_array($prospect->status, ['Closing', 'Batal'], true),
                                    ])>{{ $prospect->status }}</span>
                                </td>
                                <td class="max-w-48 whitespace-pre-line px-3 py-3">{{ $prospect->lost_reason ?: '-' }}</td>
                                <td class="whitespace-nowrap px-3 py-3">{{ $prospect->last_follow_up ? \App\Support\Format::dateId($prospect->last_follow_up) : '-' }}</td>
                                <td class="max-w-56 whitespace-pre-line px-3 py-3">{{ $prospect->notes ?: '-' }}</td>
                                @if($canManageProspects)
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('prospects.edit', $prospect) }}" class="font-semibold text-[#12334F] hover:underline">Edit</a>
                                            <form method="POST" action="{{ route('prospects.destroy', $prospect) }}" onsubmit="return confirm('Hapus prospek ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-semibold text-rose-700 hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManageProspects ? 18 : 17 }}" class="px-4 py-12 text-center text-sm text-[#64748B]">
                                    Belum ada data prospek. @if($canManageProspects)<a href="{{ route('prospects.create') }}" class="font-semibold text-[#12334F] underline">Tambah prospek pertama</a>@endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($prospects->hasPages())
                <div class="border-t border-[#E5E9ED] p-4">{{ $prospects->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
