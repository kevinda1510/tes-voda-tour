<x-layouts.app title="Pusat Laporan" breadcrumb="Pusat Laporan">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-[#12334F] sm:text-3xl">Pusat Laporan</h1>
                <p class="mt-1 text-sm text-[#64748B]">Pratinjau dan export laporan berdasarkan data yang tersimpan.</p>
            </div>
            <form method="GET" action="{{ route('reports.index') }}" class="flex items-end gap-2">
                <label class="text-xs font-medium text-[#64748B]">Periode
                    <input type="month" name="period" value="{{ $period === 'all' ? now()->format('Y-m') : $period }}"
                           class="mt-1 block rounded-lg border border-[#E5E9ED] bg-white px-3 py-2 text-xs text-[#172B3A]">
                </label>
                <button class="rounded-lg bg-[#12334F] px-4 py-2.5 text-xs font-semibold text-white">Terapkan</button>
            </form>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($cards as $card)
                <article class="voda-card flex flex-col gap-4 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#D04A0A]">Laporan {{ $card['num'] }}</div>
                            <h2 class="mt-1 font-bold text-[#12334F]">{{ $card['title'] }}</h2>
                            <p class="mt-1 text-xs text-[#64748B]">{{ $card['desc'] }}</p>
                        </div>
                        <span class="rounded-full bg-[#F4F6F7] px-2.5 py-1 text-[11px] font-semibold text-[#28596B]">{{ $card['metric'] }}</span>
                    </div>
                    <div class="mt-auto flex flex-wrap gap-2 border-t border-[#E5E9ED] pt-4">
                        <a href="{{ route('reports.preview', ['type' => $card['key'], 'period' => $period]) }}"
                           class="rounded-lg bg-[#12334F] px-3 py-2 text-xs font-semibold text-white">Pratinjau</a>
                        <a href="{{ route('reports.excel', ['type' => $card['key'], 'period' => $period]) }}"
                           class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs font-medium text-[#172B3A]">Excel</a>
                        <a href="{{ route('reports.pdf', ['type' => $card['key'], 'period' => $period]) }}"
                           class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs font-medium text-[#172B3A]">PDF</a>
                        <a href="{{ route('reports.print', ['type' => $card['key'], 'period' => $period]) }}" target="_blank" rel="noopener"
                           class="rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs font-medium text-[#172B3A]">Print</a>
                    </div>
                </article>
            @endforeach
        </div>

        <p class="text-xs text-[#64748B]">Periode laporan: <span class="font-semibold text-[#172B3A]">{{ $periodLabel }}</span></p>
    </div>
</x-layouts.app>
