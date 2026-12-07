<x-layouts.app :title="$dataset['title']" breadcrumb="Pusat Laporan / Pratinjau">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <a href="{{ route('reports.index', ['period' => $period]) }}" class="text-xs font-semibold text-[#D04A0A] hover:underline">← Kembali ke Pusat Laporan</a>
            <h1 class="text-2xl font-bold text-[#12334F] mt-1">{{ $dataset['title'] }}</h1>
            <p class="text-xs text-[#64748B] mt-0.5">Periode: {{ $dataset['period_label'] }} · Total Data: {{ count($dataset['rows']) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.excel', ['type' => $type, 'period' => $period]) }}"
               class="px-4 py-2 rounded-lg bg-white border border-[#E5E9ED] text-xs font-semibold text-[#172B3A] hover:bg-[#F4F6F7]">Export Excel</a>
            <a href="{{ route('reports.pdf', ['type' => $type, 'period' => $period]) }}"
               class="px-4 py-2 rounded-lg bg-white border border-[#E5E9ED] text-xs font-semibold text-[#172B3A] hover:bg-[#F4F6F7]">Export PDF</a>
            <a href="{{ route('reports.print', ['type' => $type, 'period' => $period]) }}" target="_blank"
               class="px-4 py-2 rounded-lg bg-[#D04A0A] text-white text-xs font-semibold hover:bg-[#B93E08]">Print</a>
        </div>
    </div>

    @if(!empty($dataset['summary']))
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5">
            @foreach($dataset['summary'] as $k => $v)
                <div class="voda-card p-4">
                    <div class="text-xs text-[#64748B]">{{ $k }}</div>
                    <div class="text-lg font-bold text-[#12334F] mt-1 tabular-nums">{{ $v }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="voda-card p-5 overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs min-w-[720px]">
            <thead>
                <tr class="border-b border-[#E5E9ED] text-[11px] font-medium text-[#64748B]">
                    @foreach($dataset['headers'] as $idx => $h)
                        <th class="py-3 px-2.5 {{ in_array($idx, $dataset['currency_columns'], true) ? 'text-right' : '' }}">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E9ED]">
                @forelse($dataset['rows'] as $row)
                    <tr class="hover:bg-[#F4F6F7]/60">
                        @foreach($row as $idx => $cell)
                            @php $isCurr = in_array($idx, $dataset['currency_columns'], true); @endphp
                            <td class="py-3 px-2.5 {{ $isCurr ? 'text-right font-semibold tabular-nums' : '' }}">
                                {{ $isCurr && is_numeric($cell) ? \App\Support\Format::rupiah($cell) : $cell }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($dataset['headers']) }}" class="py-10 text-center text-[#64748B]">Tidak ada data untuk periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
