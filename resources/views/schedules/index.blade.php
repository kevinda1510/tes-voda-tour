<x-layouts.app title="Jadwal Pekerjaan" breadcrumb="Jadwal Pekerjaan">
    <div x-data="{
        detailOpen: false,
        detail: { title: '', job_date_label: '', time_range: '', city: '', crew: '', preparation_status: '', needs_detail: '' },
        openDetail(item) {
            this.detail = item;
            this.detailOpen = true;
        }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#12334F]">Jadwal Pekerjaan</h1>
                <p class="text-sm text-[#64748B] mt-1">Tanggal pekerjaan diatur dari menu Database Klien. Kalender ini hanya menampilkan agenda.</p>
            </div>
        </div>

        {{-- Conflict & Readiness Alerts --}}
        @if(!empty($conflicts) || $unpreparedJobs->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                @if(!empty($conflicts))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-900">
                        <div class="font-bold mb-1">Peringatan Jadwal Kru Bertabrakan</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($conflicts as $c)
                                <li>{{ $c }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if($unpreparedJobs->isNotEmpty())
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
                        <div class="font-bold mb-1">{{ $unpreparedJobs->count() }} Pekerjaan Belum Sepenuhnya Siap</div>
                        <div class="text-amber-800">
                            {{ $unpreparedJobs->pluck('title')->take(3)->implode(', ') }}
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Calendar Card --}}
        <div class="voda-card p-5 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                <div class="flex items-center gap-3">
                    <h2 class="text-lg font-bold text-[#12334F]">
                        @if($viewMode === 'month')
                            {{ \App\Support\Format::dateId($anchor, 'month_year') }}
                        @elseif($viewMode === 'week')
                            {{ \App\Support\Format::dateId($rangeStart, 'short_day') }} – {{ \App\Support\Format::dateId($rangeEnd) }}
                        @else
                            {{ \App\Support\Format::dateId($anchor, 'full') }}
                        @endif
                    </h2>
                    <div class="flex items-center gap-1.5 text-xs">
                        @php
                            $prevDate = match($viewMode) {
                                'week' => $anchor->copy()->subWeek()->toDateString(),
                                'day' => $anchor->copy()->subDay()->toDateString(),
                                default => $anchor->copy()->subMonth()->toDateString(),
                            };
                            $nextDate = match($viewMode) {
                                'week' => $anchor->copy()->addWeek()->toDateString(),
                                'day' => $anchor->copy()->addDay()->toDateString(),
                                default => $anchor->copy()->addMonth()->toDateString(),
                            };
                        @endphp
                        <a href="{{ route('schedules.index', ['view' => $viewMode, 'date' => $prevDate]) }}" class="px-2 py-1 rounded border border-[#E5E9ED] hover:bg-[#F4F6F7]">‹</a>
                        <a href="{{ route('schedules.index', ['view' => $viewMode, 'date' => now()->toDateString()]) }}" class="px-2.5 py-1 rounded border border-[#E5E9ED] font-medium hover:bg-[#F4F6F7]">Hari ini</a>
                        <a href="{{ route('schedules.index', ['view' => $viewMode, 'date' => $nextDate]) }}" class="px-2 py-1 rounded border border-[#E5E9ED] hover:bg-[#F4F6F7]">›</a>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 bg-[#F4F6F7] p-1 rounded-lg border border-[#E5E9ED] text-xs">
                    <a href="{{ route('schedules.index', ['view' => 'month', 'date' => $anchor->toDateString()]) }}"
                       class="px-3 py-1.5 rounded-md font-semibold {{ $viewMode === 'month' ? 'bg-orange-50 text-[#D04A0A] border border-orange-200' : 'text-[#64748B]' }}">Bulanan</a>
                    <a href="{{ route('schedules.index', ['view' => 'week', 'date' => $anchor->toDateString()]) }}"
                       class="px-3 py-1.5 rounded-md font-semibold {{ $viewMode === 'week' ? 'bg-orange-50 text-[#D04A0A] border border-orange-200' : 'text-[#64748B]' }}">Mingguan</a>
                    <a href="{{ route('schedules.index', ['view' => 'day', 'date' => $anchor->toDateString()]) }}"
                       class="px-3 py-1.5 rounded-md font-semibold {{ $viewMode === 'day' ? 'bg-orange-50 text-[#D04A0A] border border-orange-200' : 'text-[#64748B]' }}">Harian</a>
                </div>
            </div>

            @if($viewMode === 'month')
                <div class="overflow-x-auto">
                    <div class="min-w-[760px]">
                        <div class="grid grid-cols-7 text-xs font-medium text-[#64748B] border-b border-[#E5E9ED] pb-2 mb-2">
                            <div class="px-2">Senin</div><div class="px-2">Selasa</div><div class="px-2">Rabu</div><div class="px-2">Kamis</div><div class="px-2">Jumat</div><div class="px-2">Sabtu</div><div class="px-2">Minggu</div>
                        </div>
                        <div class="grid grid-cols-7 border-t border-l border-[#E5E9ED]">
                            @php $cursor = $rangeStart->copy(); @endphp
                            @while($cursor->lte($rangeEnd))
                                @php
                                    $dayStr = $cursor->toDateString();
                                    $dayJobs = $jobs->filter(static fn ($j) => $j->job_date->toDateString() === $dayStr);
                                    $isCurrentMonth = $cursor->month === $anchor->month;
                                    $isToday = $dayStr === now()->toDateString();
                                @endphp
                                <div class="min-h-[110px] border-r border-b border-[#E5E9ED] p-2 {{ $isCurrentMonth ? 'bg-white' : 'bg-[#F4F6F7]/60' }}">
                                    <div class="text-xs font-semibold mb-1.5 {{ $isToday ? 'text-[#D04A0A]' : ($isCurrentMonth ? 'text-[#172B3A]' : 'text-slate-400') }}">
                                        {{ $cursor->day }}
                                    </div>
                                    <div class="space-y-1.5">
                                        @foreach($dayJobs as $dj)
                                            @php
                                                $cardColor = match($dj->preparation_status) {
                                                    'Selesai', 'Semua Siap' => $dj->status === 'Nunggu DP' ? 'bg-orange-50 text-[#D04A0A] border-orange-200' : 'bg-emerald-50 text-emerald-900 border-emerald-200',
                                                    'Belum Ploting Kru' => 'bg-red-700 text-white border-red-800',
                                                    'Dibatalkan' => 'bg-rose-50 text-rose-800 border-rose-200',
                                                    default => 'bg-slate-100 text-[#172B3A] border-slate-200',
                                                };
                                            @endphp
                                            <button type="button"
                                                    @click="openDetail(@js([
                                                        "title" => $dj->title,
                                                        "job_date_label" => \App\Support\Format::dateId($dj->job_date),
                                                        "time_range" => ($dj->start_time ? substr($dj->start_time, 0, 5) : "08:00")." – ".($dj->end_time ? substr($dj->end_time, 0, 5) : "17:00")." WIB",
                                                        "city" => ($dj->city ?? "-")." · ".$dj->crewNamesSummary(),
                                                        "preparation_status" => $dj->preparation_status,
                                                        "needs_detail" => $dj->needs_detail ?? "Dokumentasi & koordinasi tim.",
                                                    ]))"
                                                    class="w-full text-left p-2 rounded-lg border text-[11px] hover:opacity-90 transition cursor-pointer {{ $cardColor }}">
                                                <div class="font-semibold truncate">{{ $dj->title }}</div>
                                                <div class="text-[10px] opacity-80 truncate">{{ $dj->crewNamesSummary() }}</div>
                                                <div class="text-[10px] font-medium mt-0.5">{{ in_array($dj->preparation_status, ['Selesai', 'Semua Siap'], true) ? $dj->status : $dj->preparation_status }}</div>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                                @php $cursor->addDay(); @endphp
                            @endwhile
                        </div>
                    </div>
                </div>
            @else
                {{-- Weekly or Daily Timeline View (matches Figma pages 18-19) --}}
                <div class="space-y-4">
                    @forelse($jobs as $dj)
                        @php
                            $cardClass = match ($dj->preparation_status) {
                                'Selesai', 'Semua Siap' => 'bg-emerald-50 border-emerald-200',
                                'Belum Ploting Kru' => 'bg-red-50 border-red-200',
                                'Dibatalkan' => 'bg-rose-50 border-rose-200',
                                default => 'bg-slate-50 border-slate-200',
                            };
                        @endphp
                        <div class="rounded-xl border p-5 {{ $cardClass }}">
                            <div class="text-xs font-semibold text-[#64748B]">
                                {{ strtoupper(\App\Support\Format::dateId($dj->job_date, 'short_day')) }} · {{ $dj->start_time ? substr($dj->start_time, 0, 5) : '08:00' }}–{{ $dj->end_time ? substr($dj->end_time, 0, 5) : '17:00' }} WIB
                            </div>
                            <h3 class="text-lg font-bold text-[#12334F] mt-1">{{ $dj->title }}</h3>
                            <div class="text-xs text-[#64748B] mt-1">{{ $dj->city ?? '-' }} · {{ $dj->crewNamesSummary() }} · {{ $dj->preparation_status }}</div>
                            <button type="button"
                                    @click="openDetail(@js([
                                        "title" => $dj->title,
                                        "job_date_label" => \App\Support\Format::dateId($dj->job_date),
                                        "time_range" => ($dj->start_time ? substr($dj->start_time, 0, 5) : "08:00")." – ".($dj->end_time ? substr($dj->end_time, 0, 5) : "17:00")." WIB",
                                        "city" => ($dj->city ?? "-")." · ".$dj->crewNamesSummary(),
                                        "preparation_status" => $dj->preparation_status,
                                        "needs_detail" => $dj->needs_detail ?? "Dokumentasi & koordinasi tim.",
                                    ]))"
                                    class="mt-3 text-xs font-semibold text-[#28596B] hover:underline cursor-pointer">
                                Lihat detail pekerjaan →
                            </button>
                        </div>
                    @empty
                        <div class="py-12 text-center text-sm text-[#64748B]">Tidak ada jadwal pekerjaan pada rentang tanggal ini.</div>
                    @endforelse
                </div>
            @endif
        </div>

        {{-- Nearest Preparation Card --}}
        <div class="voda-card p-5">
            <h2 class="text-base font-bold text-[#12334F] mb-3">Persiapan pekerjaan terdekat</h2>
            <div class="divide-y divide-[#E5E9ED]">
                @forelse($upcomingJobs as $uj)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-4">
                            <span class="font-bold text-[#D04A0A] w-16">{{ strtoupper(\App\Support\Format::dateId($uj->job_date, 'short_day')) }}</span>
                            <div>
                                <div class="font-semibold text-sm text-[#172B3A]">{{ $uj->title }}</div>
                                <div class="text-[#64748B]">{{ $uj->city ?? '-' }} · {{ $uj->start_time ? substr($uj->start_time, 0, 5) : '08:00' }}–{{ $uj->end_time ? substr($uj->end_time, 0, 5) : '17:00' }} WIB</div>
                            </div>
                        </div>
                        <div class="text-[#64748B]">{{ $uj->crewNamesSummary() }}</div>
                        <x-status-badge :status="$uj->preparation_status" />
                    </div>
                @empty
                    <div class="py-6 text-xs text-[#64748B]">Tidak ada agenda terdekat.</div>
                @endforelse
            </div>
        </div>

        {{-- Modal: Detail Jadwal (matches Figma pages 116-131) --}}
        <div x-show="detailOpen" x-transition.opacity x-cloak class="fixed inset-0 z-50 bg-slate-900/45 flex items-center justify-center p-4">
            <div @click.outside="detailOpen = false" class="w-full max-w-md bg-white rounded-2xl border border-[#E5E9ED] shadow-2xl p-6">
                <h3 class="text-2xl font-bold text-[#12334F]" x-text="detail.title"></h3>
                <div class="text-sm text-[#64748B] mt-2" x-text="detail.job_date_label + ' · ' + detail.time_range"></div>
                <div class="text-sm text-[#172B3A] mt-3" x-text="detail.city"></div>
                <div class="text-sm font-medium text-emerald-700 mt-2">Persiapan: <span x-text="detail.preparation_status"></span></div>
                <div class="text-sm text-[#64748B] mt-2">Kebutuhan: <span x-text="detail.needs_detail"></span></div>
                <button type="button" @click="detailOpen = false"
                        class="mt-6 w-full py-2.5 rounded-lg bg-[#D04A0A] hover:bg-[#B93E08] text-white text-sm font-semibold cursor-pointer">
                    Tutup detail
                </button>
            </div>
        </div>
    </div>
</x-layouts.app>
