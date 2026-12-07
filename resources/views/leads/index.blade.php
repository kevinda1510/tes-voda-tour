<x-layouts.app title="Database Leads" breadcrumb="Database Leads">
    <div x-data="{
        addLeadOpen: false,
        convertOpen: false,
        convertLead: { id: null, name: '', needs: '', est: 0 },
        openConvert(lead) { this.convertLead = { ...lead }; this.convertOpen = true; }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Database Leads</h1>
                <p class="text-sm text-[#64748B] mt-1">Ubah peluang menjadi perjalanan berikutnya.</p>
            </div>
            <button type="button" @click="addLeadOpen = true"
                    class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                + Tambah leads
            </button>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Leads masuk</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $totalLeads }}</div>
                <div class="text-xs text-[#64748B] mt-2">Total prospek tercatat</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Potensi aktif</span><span class="voda-kpi-pill"></span></div>
                <div class="text-2xl font-bold text-[#12334F] mt-2 tabular-nums">{{ \App\Support\Format::rupiah($activePipelineAmount) }}</div>
                <div class="text-xs text-[#64748B] mt-2">{{ $activePipelineCount }} peluang dalam pipeline</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Deal</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#12334F] mt-2">{{ $dealsCount }}</div>
                <div class="text-xs text-[#64748B] mt-2">Konversi {{ \App\Support\Format::percent($conversionRate, 1) }}</div>
            </div>
            <div class="voda-card p-5">
                <div class="flex items-center justify-between"><span class="text-xs font-medium text-[#64748B]">Perlu follow up</span><span class="voda-kpi-pill"></span></div>
                <div class="text-3xl font-bold text-[#D04A0A] mt-2">{{ $needFollowupCount }}</div>
                <div class="text-xs text-[#64748B] mt-2">Prioritas tindak lanjut</div>
            </div>
        </div>

        {{-- Conversion Funnel Card (matches Figma page 7) --}}
        <div class="voda-card p-5 mb-6">
            <h2 class="text-base font-bold text-[#12334F]">Dari percakapan menjadi perjalanan</h2>
            <p class="text-xs text-[#64748B] mb-5">Funnel konversi · jumlah kumulatif per tahap</p>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                @php $maxFunnel = max(1, $totalLeads); @endphp
                @foreach($funnel as $stage)
                    @php $w = round(($stage['count'] / $maxFunnel) * 100); @endphp
                    <div>
                        <div class="text-xs text-[#64748B]">{{ $stage['label'] }}</div>
                        <div class="text-2xl font-bold mt-1 {{ $stage['label'] === 'Deal' ? 'text-[#D04A0A]' : 'text-[#12334F]' }}">{{ $stage['count'] }}</div>
                        <div class="h-2 rounded-full bg-[#F4F6F7] overflow-hidden mt-2.5">
                            <div class="h-full rounded-full {{ $stage['label'] === 'Deal' ? 'bg-[#D04A0A]' : 'bg-[#28596B]' }}" style="width: {{ $w }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Leads Table --}}
        <div class="voda-card p-5">
            <h2 class="text-base font-bold text-[#12334F] mb-4">Semua leads</h2>

            <form method="GET" action="{{ route('leads.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 mb-4">
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama atau kebutuhan..."
                       class="lg:col-span-2 rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                <select name="pic_id" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <option value="">Semua PIC</option>
                    @foreach($teamUsers as $u)
                        <option value="{{ $u->id }}" @selected((string)$filters['pic_id'] === (string)$u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <select name="source" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <option value="">Semua sumber</option>
                    @foreach(['Instagram', 'Google Maps', 'Website', 'Threads', 'Facebook', 'Referensi Teman', 'Relasi Lama', 'WhatsApp'] as $src)
                        <option value="{{ $src }}" @selected($filters['source'] === $src)>{{ $src }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs">
                    <option value="">Status</option>
                    @foreach(\App\Models\Lead::STATUSES as $st)
                        <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <a href="{{ route('leads.export.excel') }}"
                   class="rounded-lg bg-[#F4F6F7] border border-[#E5E9ED] text-xs font-medium text-[#172B3A] flex items-center justify-center py-2 hover:bg-[#E5E9ED]">
                    Export ↓
                </a>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[820px] text-xs">
                    <thead>
                        <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                            <th class="py-3 pr-3">Nama calon klien</th>
                            <th class="py-3 px-3">Kebutuhan</th>
                            <th class="py-3 px-3">Sumber leads</th>
                            <th class="py-3 px-3 text-right">Estimasi</th>
                            <th class="py-3 px-3">PIC</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Masuk</th>
                            <th class="py-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED]">
                        @forelse($leads as $lead)
                            <tr class="hover:bg-[#F4F6F7]/60">
                                <td class="py-3.5 pr-3">
                                    <div class="font-semibold text-sm text-[#172B3A]">{{ $lead->name }}</div>
                                    <div class="text-[11px] text-[#64748B]">{{ $lead->lead_type }} · {{ $lead->whatsapp ? 'WhatsApp tersedia' : '-' }}</div>
                                </td>
                                <td class="py-3.5 px-3 text-[#172B3A]">{{ $lead->needs }}</td>
                                <td class="py-3.5 px-3 text-[#64748B]">{{ $lead->lead_source ?? '-' }}</td>
                                <td class="py-3.5 px-3 text-right font-semibold text-[#172B3A] tabular-nums">{{ \App\Support\Format::rupiah($lead->estimated_amount) }}</td>
                                <td class="py-3.5 px-3">{{ $lead->pic?->name ?? '-' }}</td>
                                <td class="py-3.5 px-3"><x-status-badge :status="$lead->status" /></td>
                                <td class="py-3.5 px-3 whitespace-nowrap text-[#64748B]">{{ \App\Support\Format::dateId($lead->entered_at) }}</td>
                                <td class="py-3.5 pl-3 text-right whitespace-nowrap space-x-2">
                                    @if(! $lead->converted_job_id && $lead->status !== 'Tidak Jadi')
                                        @php
                                            $convertLeadData = [
                                                'id' => $lead->id,
                                                'name' => $lead->name,
                                                'needs' => $lead->needs,
                                                'est' => $lead->estimated_amount,
                                            ];
                                        @endphp
                                        <button type="button"
                                                @click="openConvert(@js($convertLeadData))"
                                                class="text-xs font-semibold text-[#D04A0A] hover:underline cursor-pointer">
                                            Konversi Deal →
                                        </button>
                                    @elseif($lead->converted_job_id)
                                        <span class="text-[11px] font-semibold text-emerald-700">✓ Klien</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-10 text-center text-xs text-[#64748B]">Belum ada data leads.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Add Lead Modal --}}
        <x-modal name="addLeadOpen" title="Tambah leads">
            <form method="POST" action="{{ route('leads.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nama calon klien</label>
                        <input type="text" name="name" required placeholder="PT Harmoni Jaya" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">WhatsApp</label>
                        <input type="text" name="whatsapp" placeholder="081234567890" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal masuk</label>
                        <input type="date" name="entered_at" required value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Sumber leads</label>
                        <select name="lead_source" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(['Instagram', 'Google Maps', 'Website', 'Threads', 'Facebook', 'Referensi Teman', 'Member', 'Relasi Lama', 'WhatsApp', 'Lainnya'] as $src)
                                <option value="{{ $src }}">{{ $src }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Kebutuhan</label>
                        <input type="text" name="needs" required placeholder="Gathering 80 orang" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Estimasi transaksi (Rp)</label>
                        <input type="text" name="estimated_amount" placeholder="35000000" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">PIC</label>
                        <select name="pic_user_id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach($teamUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Status</label>
                        <select name="status" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\Lead::STATUSES as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Catatan</label>
                        <input type="text" name="notes" placeholder="Kirim penawaran hari ini" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="addLeadOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </x-modal>

        {{-- Convert Deal Lead to Client + Job Modal --}}
        <x-modal name="convertOpen" title="Konversi Leads ke Klien & Pekerjaan" subtitle="Data klien duplikat dicegah otomatis; histori komunikasi tetap tersimpan.">
            <form method="POST" :action="`/leads/${convertLead.id}/convert`" class="space-y-4">
                @csrf
                <div class="p-3 rounded-lg bg-[#F4F6F7] text-xs">
                    <div class="font-bold text-[#12334F]" x-text="convertLead.name"></div>
                    <div class="text-[#64748B]" x-text="convertLead.needs"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Kota</label>
                        <input type="text" name="city" placeholder="Bandung" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Nominal transaksi (Rp)</label>
                        <input type="text" name="transaction_amount" x-model="convertLead.est" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="convertOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Konversi Sekarang</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
