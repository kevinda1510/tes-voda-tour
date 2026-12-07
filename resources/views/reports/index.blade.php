<x-layouts.app title="Pusat Laporan" breadcrumb="Pusat Laporan">
    <div x-data="{ customReportOpen: false }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Pusat Laporan</h1>
                <p class="text-sm text-[#64748B] mt-1">Data yang Anda butuhkan untuk keputusan berikutnya.</p>
            </div>
            <button type="button" @click="customReportOpen = true"
                    class="px-4 py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold transition cursor-pointer">
                + Buat laporan
            </button>
        </div>

        {{-- Dark Navy Banner (matches Figma page 15) --}}
        <div class="rounded-2xl bg-[#12334F] text-white p-6 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold">Dari data menjadi keputusan.</h2>
                <p class="text-xs text-slate-300 mt-1">Pilih laporan, atur periode, lalu unduh Excel/PDF atau cetak langsung.</p>
            </div>
            <form method="GET" action="{{ route('reports.index') }}">
                <div class="text-[11px] text-slate-300 mb-1">Periode laporan</div>
                <select name="period" onchange="this.form.submit()" class="rounded-lg bg-white/10 border border-white/20 text-white px-3 py-2 text-xs font-medium">
                    <option value="2026-11" class="text-[#172B3A]" @selected($period === '2026-11')>01 – 30 November 2026</option>
                    <option value="2026-12" class="text-[#172B3A]" @selected($period === '2026-12')>01 – 31 Desember 2026</option>
                    <option value="2026-10" class="text-[#172B3A]" @selected($period === '2026-10')>01 – 31 Oktober 2026</option>
                    <option value="all" class="text-[#172B3A]" @selected($period === 'all')>Semua Periode</option>
                </select>
            </form>
        </div>

        {{-- Report Cards Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mb-6">
            @foreach($cards as $card)
                <div class="voda-card p-5 flex flex-col justify-between">
                    <div>
                        <div class="text-xs font-bold text-[#D04A0A]">{{ $card['num'] }}</div>
                        <h3 class="text-base font-bold text-[#12334F] mt-1">{{ $card['title'] }}</h3>
                        <p class="text-xs text-[#64748B] mt-0.5">{{ $card['desc'] }}</p>
                        <div class="text-2xl font-bold text-[#12334F] mt-4 tabular-nums">{{ $card['metric'] }}</div>
                    </div>

                    <div class="mt-5 pt-3 border-t border-[#E5E9ED] flex items-center justify-between text-xs">
                        <div class="flex items-center gap-3 text-[#64748B] font-medium">
                            <a href="{{ route('reports.excel', ['type' => $card['key'], 'period' => $period]) }}" class="hover:text-[#12334F]">Excel</a>
                            <a href="{{ route('reports.pdf', ['type' => $card['key'], 'period' => $period]) }}" class="hover:text-[#12334F]">PDF</a>
                            <a href="{{ route('reports.print', ['type' => $card['key'], 'period' => $period]) }}" target="_blank" class="hover:text-[#12334F]">Print</a>
                        </div>
                        <a href="{{ route('reports.preview', ['type' => $card['key'], 'period' => $period]) }}"
                           class="font-semibold text-[#D04A0A] hover:underline">Pratinjau →</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="voda-card p-5">
            <div class="font-bold text-sm text-[#12334F]">Laporan yang konsisten, untuk seluruh tim.</div>
            <p class="text-xs text-[#64748B] mt-1">Semua laporan mengambil data aktual dari database dan mengikuti filter periode serta hak akses pengguna.</p>
        </div>

        {{-- Custom Report Generator Modal --}}
        <x-modal name="customReportOpen" title="Buat laporan">
            <form method="GET" action="{{ route('reports.preview', ['type' => 'profit']) }}"
                  x-data="{ reportType: 'profit', format: 'preview' }"
                  @submit.prevent="
                    const params = new URLSearchParams({ period: $refs.periodSel.value, start_date: $refs.startIn.value, end_date: $refs.endIn.value });
                    if (format === 'excel') window.location.href = `/pusat-laporan/${reportType}/excel?` + params.toString();
                    else if (format === 'pdf') window.location.href = `/pusat-laporan/${reportType}/pdf?` + params.toString();
                    else if (format === 'print') window.open(`/pusat-laporan/${reportType}/print?` + params.toString(), '_blank');
                    else window.location.href = `/pusat-laporan/${reportType}/preview?` + params.toString();
                  "
                  class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Jenis laporan</label>
                        <select x-model="reportType" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            @foreach($cards as $card)
                                <option value="{{ $card['key'] }}">{{ $card['title'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Periode</label>
                        <select x-ref="periodSel" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            <option value="2026-11">November 2026</option>
                            <option value="2026-12">Desember 2026</option>
                            <option value="all">Semua Periode</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Periode awal (label opsional)</label>
                        <input type="date" x-ref="startIn" value="2026-11-01" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Periode akhir (label opsional)</label>
                        <input type="date" x-ref="endIn" value="2026-11-30" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#64748B] mb-1">Format keluaran</label>
                        <select x-model="format" class="w-full rounded-lg border border-[#E5E9ED] px-3 py-2 text-sm">
                            <option value="preview">Pratinjau di layar</option>
                            <option value="pdf">PDF (.pdf)</option>
                            <option value="excel">Excel (.xlsx)</option>
                            <option value="print">Print</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4 border-t border-[#E5E9ED]">
                    <button type="button" @click="customReportOpen = false" class="px-5 py-2.5 rounded-lg bg-[#F4F6F7] text-sm font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#D04A0A] text-white text-sm font-semibold cursor-pointer">Proses Laporan</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
