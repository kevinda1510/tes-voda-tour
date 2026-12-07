<x-layouts.app title="Follow Up Klien" breadcrumb="Follow Up Klien">
    <div x-data="{
        addFollowupOpen: false,
        resultOpen: false,
        activeFollowup: { id: null, name: '', board_column: 'Tindak lanjut selesai', status: 'Follow Up', result: '' },
        openResult(f) { this.activeFollowup = { ...f }; this.resultOpen = true; }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Follow Up Klien</h1>
                <p class="text-sm text-[#64748B] mt-1">Jaga percakapan, bangun hubungan jangka panjang.</p>
            </div>
            <button type="button" @click="addFollowupOpen = true"
                    class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                + Tambah follow up
            </button>
        </div>

        {{-- Dark Navy Banner (matches Figma page 8) --}}
        <div class="rounded-2xl bg-[#12334F] text-white p-5 sm:p-6 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold">Percakapan yang tidak boleh terlewat.</h2>
                <p class="text-xs text-slate-300 mt-1">{{ $totalCount }} follow up terjadwal · {{ $highPriorityCount }} prioritas tinggi · {{ \App\Support\Format::dateId(now(), 'full') }}</p>
            </div>
            <a href="{{ route('leads.index') }}" class="text-xs font-semibold text-white hover:underline whitespace-nowrap">Lihat semua leads →</a>
        </div>

        {{-- 3-Column Follow Up Board --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            @foreach($columns as $colTitle => $items)
                <div class="rounded-2xl bg-[#F4F6F7] border border-[#E5E9ED] p-4">
                    <div class="flex items-center justify-between mb-3 px-1">
                        <h3 class="text-sm font-bold text-[#12334F]">{{ $colTitle }}</h3>
                        <span class="text-xs font-semibold text-[#64748B]">{{ $items->count() }}</span>
                    </div>
                    <div class="space-y-3">
                        @forelse($items as $fu)
                            <div class="bg-white rounded-xl border border-[#E5E9ED] p-4 shadow-2xs">
                                <x-status-badge :status="$fu->status" />
                                <div class="text-base font-bold text-[#12334F] mt-2">{{ $fu->contactName() }}</div>
                                <div class="text-xs text-[#64748B] mt-0.5">{{ $fu->topic() }}</div>
                                <div class="text-xs font-semibold text-[#172B3A] mt-2.5">
                                    {{ $fu->scheduled_at->format('H.i') }} WIB · {{ $fu->user?->name ?? 'Tim' }}
                                </div>
                                <p class="text-xs text-[#64748B] mt-1">{{ $fu->notes }}</p>
                                @if($fu->result)
                                    <div class="text-[11px] text-emerald-700 mt-1.5 font-medium">Hasil: {{ $fu->result }}</div>
                                @endif
                                <div class="grid grid-cols-2 gap-2 mt-4">
                                    @if($fu->whatsappUrl())
                                        <a href="{{ $fu->whatsappUrl() }}" target="_blank" rel="noopener"
                                           class="py-2 px-3 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-semibold text-center hover:bg-emerald-100 transition">
                                            Hubungi WhatsApp
                                        </a>
                                    @else
                                        <span class="py-2 px-3 rounded-lg bg-[#F4F6F7] text-[#64748B] text-xs text-center">No. WA Kosong</span>
                                    @endif
                                    @php
                                        $fuData = [
                                            'id' => $fu->id,
                                            'name' => $fu->contactName(),
                                            'board_column' => 'Tindak lanjut selesai',
                                            'status' => $fu->status,
                                            'result' => $fu->result ?? '',
                                        ];
                                    @endphp
                                    <button type="button"
                                            @click="openResult(@js($fuData))"
                                            class="py-2 px-3 rounded-lg bg-[#F4F6F7] hover:bg-[#E5E9ED] text-[#172B3A] text-xs font-semibold transition cursor-pointer">
                                        Catat hasil →
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-xs text-[#64748B]">Tidak ada kartu di kolom ini.</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Add Follow Up Modal --}}
        <x-modal name="addFollowupOpen" title="Tambah follow up">
            <form method="POST" action="{{ route('followups.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Leads</label>
                        <select name="lead_id" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            <option value="">Pilih Leads (atau pilih Klien)</option>
                            @foreach($leads as $l)
                                <option value="{{ $l->id }}">{{ $l->name }} ({{ $l->needs }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">PIC</label>
                        <select name="user_id" required class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach($teamUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Tanggal / waktu</label>
                        <input type="datetime-local" name="scheduled_at" required value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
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
                        <input type="text" name="notes" required placeholder="Kirim revisi penawaran" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="addFollowupOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </x-modal>

        {{-- Log Result Modal --}}
        <x-modal name="resultOpen" title="Catat hasil follow up">
            <form method="POST" :action="`/follow-up/${activeFollowup.id}/result`" class="space-y-4">
                @csrf
                <div class="text-sm font-bold text-[#12334F]" x-text="activeFollowup.name"></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Pindahkan kolom</label>
                        <select name="board_column" x-model="activeFollowup.board_column" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\LeadFollowup::COLUMNS as $col)
                                <option value="{{ $col }}">{{ $col }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Status leads</label>
                        <select name="status" x-model="activeFollowup.status" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach(\App\Models\Lead::STATUSES as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Ringkasan hasil komunikasi</label>
                        <textarea name="result" x-model="activeFollowup.result" required rows="3" placeholder="Klien menyetujui penawaran awal..." class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="resultOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">Simpan Hasil</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
