<x-layouts.app title="Pratinjau Laporan" breadcrumb="Pusat Laporan">
    <div class="space-y-5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('reports.index', ['period' => $period]) }}" class="text-xs font-medium text-[#D04A0A] hover:underline">← Kembali ke Pusat Laporan</a>
                <h1 class="mt-2 text-2xl font-bold text-[#12334F]">{{ $dataset['title'] }}</h1>
                <p class="mt-1 text-sm text-[#64748B]">Periode {{ $dataset['period_label'] }} · {{ count($dataset['rows']) }} data</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reports.excel', array_merge(['type' => $type], request()->query())) }}"
                   class="rounded-lg bg-[#12334F] px-3 py-2 text-xs font-semibold text-white">Export Excel</a>
                <a href="{{ route('reports.pdf', array_merge(['type' => $type], request()->query())) }}"
                   class="rounded-lg border border-[#E5E9ED] bg-white px-3 py-2 text-xs font-medium text-[#172B3A]">Export PDF</a>
                <a href="{{ route('reports.print', array_merge(['type' => $type], request()->query())) }}" target="_blank" rel="noopener"
                   class="rounded-lg border border-[#E5E9ED] bg-white px-3 py-2 text-xs font-medium text-[#172B3A]">Print</a>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.preview', ['type' => $type]) }}" class="voda-card flex flex-wrap items-end gap-3 p-4">
            <label class="text-xs text-[#64748B]">Periode
                <input type="month" name="period" value="{{ $period === 'all' ? now()->format('Y-m') : $period }}"
                       class="mt-1 block rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs text-[#172B3A]">
            </label>
            <label class="text-xs text-[#64748B]">Dari tanggal
                <input type="date" name="start_date" value="{{ request('start_date') }}"
                       class="mt-1 block rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs text-[#172B3A]">
            </label>
            <label class="text-xs text-[#64748B]">Sampai tanggal
                <input type="date" name="end_date" value="{{ request('end_date') }}"
                       class="mt-1 block rounded-lg border border-[#E5E9ED] px-3 py-2 text-xs text-[#172B3A]">
            </label>
            @if(request()->query('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <button class="rounded-lg bg-[#D04A0A] px-4 py-2.5 text-xs font-semibold text-white">Terapkan filter</button>
        </form>

        @if($dataset['summary'])
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($dataset['summary'] as $label => $value)
                    <div class="voda-card p-4">
                        <div class="text-[11px] font-medium text-[#64748B]">{{ $label }}</div>
                        <div class="mt-1 text-sm font-bold text-[#12334F]">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        <section class="voda-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-max text-left text-xs">
                    <thead class="bg-[#12334F] text-white">
                        <tr>
                            @foreach($dataset['headers'] as $index => $header)
                                <th class="whitespace-nowrap px-4 py-3 {{ in_array($index, $dataset['currency_columns'], true) ? 'text-right' : '' }}">{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E9ED]">
                        @forelse($dataset['rows'] as $row)
                            <tr class="odd:bg-white even:bg-[#F9FAFB]">
                                @foreach($row as $index => $cell)
                                    <td class="whitespace-nowrap px-4 py-3 text-[#475569] {{ in_array($index, $dataset['currency_columns'], true) ? 'text-right tabular-nums' : '' }}">
                                        {{ in_array($index, $dataset['currency_columns'], true) && is_numeric($cell) ? \App\Support\Format::rupiah($cell) : $cell }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ max(1, count($dataset['headers'])) }}" class="px-4 py-10 text-center text-[#64748B]">Tidak ada data untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
