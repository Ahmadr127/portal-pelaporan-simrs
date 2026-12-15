@props([
    'period',
    'rows',
    'navigation',
    'zoom',
])

@php
    $todayLeft = $period['today_index'] !== null
        ? (($period['today_index'] + 0.5) * $period['cell_width'])
        : null;

    $gridStyle = 'width: '.$period['width'].'px; background-image: repeating-linear-gradient(to right, rgba(148, 163, 184, 0.16) 0, rgba(148, 163, 184, 0.16) 1px, transparent 1px, transparent '.$period['cell_width'].'px);';
    // Garis vertikal per sel header: posisi 1px di tepi kiri, sama dengan gradient baris.
    $cellLineStyle = 'background-image: linear-gradient(to right, rgba(148, 163, 184, 0.16) 0, rgba(148, 163, 184, 0.16) 1px, transparent 1px);';

    // Latar akhir pekan per kolom agar area timeline tidak tampak kosong.
    // Tahun (365 kolom) dilewati agar markup tetap ringan.
    if ($period['zoom'] !== 'year' && $period['cell_width'] >= 28) {
        $weekendStops = [];
        foreach ($period['days'] as $dayIndex => $day) {
            $from = $dayIndex * $period['cell_width'];
            $to = $from + $period['cell_width'];
            $color = $day['is_weekend'] ? 'rgba(148, 163, 184, 0.10)' : 'transparent';
            $weekendStops[] = $color.' '.$from.'px '.$to.'px';
        }

        if ($weekendStops !== []) {
            $gridStyle = 'width: '.$period['width'].'px; background-image: '
                .'repeating-linear-gradient(to right, rgba(148, 163, 184, 0.16) 0, rgba(148, 163, 184, 0.16) 1px, transparent 1px, transparent '.$period['cell_width'].'px), '
                .'linear-gradient(to right, '.implode(', ', $weekendStops).');';
        }
    }

    $stageBadge = [
        'done' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
        'blocked' => 'bg-red-50 text-red-700 border-red-200',
        'pending' => 'bg-gray-100 text-gray-600 border-gray-200',
    ];

    $stageBar = [
        'done' => 'bg-emerald-500 border-emerald-600',
        'in_progress' => 'bg-blue-500 border-blue-600',
        'blocked' => 'bg-red-500 border-red-600',
        'pending' => 'bg-gray-400 border-gray-500',
    ];

    // Ikon status pengganti nomor urut tahap di panel kiri.
    $stageIcon = [
        'done' => ['bi-check-circle-fill', 'text-emerald-500'],
        'in_progress' => ['bi-arrow-repeat', 'text-blue-500'],
        'blocked' => ['bi-exclamation-octagon-fill', 'text-red-500'],
        'pending' => ['bi-clock', 'text-gray-400'],
    ];

    // Sorotan milestone (tahap bertanggal tunggal) memakai bentuk kotak rounded
    // dan warna status yang sama dengan bar rentang agar konsisten.
    $stageCellText = [
        'done' => 'text-emerald-700',
        'in_progress' => 'text-blue-700',
        'blocked' => 'text-red-700',
        'pending' => 'text-gray-700',
    ];

    // Offset horizontal untuk menggulir timeline ke kolom tanggal tertentu.
    $scrollOffset = fn (?int $index) => $index === null ? null : $index * $period['cell_width'];

    // Indeks tahap berjadwal pertama pada sebuah pelaporan (untuk fallback klik).
    $firstDatedStageIndex = function (array $stages): ?int {
        foreach ($stages as $stage) {
            if (! $stage['schedule']['visible']) {
                continue;
            }

            $index = $stage['schedule']['start_index'] ?? $stage['schedule']['marker_index'];
            if ($index !== null) {
                return $index;
            }
        }

        return null;
    };
@endphp

<div x-data="ganttChart()" class="relative">
    {{-- Kontrol navigasi, info periode, dan zoom dalam satu baris ringkas. --}}
    <div class="border-b border-gray-100 bg-gray-50/70">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-2.5 sm:flex-nowrap">
            <div class="flex shrink-0 items-center gap-1.5">
                <a href="{{ $navigation['prev'] }}"
                   class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 hover:text-sp-primary"
                   title="Periode sebelumnya">
                    <i class="bi bi-chevron-left text-[11px]"></i>
                </a>
                <a href="{{ $navigation['today'] }}"
                   class="inline-flex h-7 items-center rounded-md border border-gray-300 bg-white px-2.5 text-[11px] font-semibold text-gray-600 hover:bg-gray-50 hover:text-sp-primary">
                    Hari Ini
                </a>
                <a href="{{ $navigation['next'] }}"
                   class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 hover:text-sp-primary"
                   title="Periode berikutnya">
                    <i class="bi bi-chevron-right text-[11px]"></i>
                </a>
            </div>

            <div class="min-w-0 flex-1 truncate text-center text-[11px] font-semibold text-gray-500">
                @if($zoom === 'year')
                    {{ $period['label'] }} · {{ $period['day_count'] }} hari
                @elseif($zoom === 'week')
                    {{ $period['start']->format('d/m/Y') }} – {{ $period['end']->format('d/m/Y') }} · {{ $period['day_count'] }} hari
                @else
                    {{-- Nama bulan sudah tampil di header kalender; cukup jumlah hari. --}}
                    {{ $period['day_count'] }} hari
                @endif
            </div>

            <div class="inline-flex shrink-0 rounded-lg border border-gray-200 bg-white p-0.5 shadow-sm">
                @foreach(['year' => 'Tahun', 'month' => 'Bulan', 'week' => 'Minggu'] as $key => $label)
                    <a href="{{ $navigation[$key] }}"
                       class="rounded-md px-2.5 py-1 text-[11px] font-semibold transition-colors {{ $zoom === $key ? 'bg-sp-primary text-white shadow-sm' : 'text-gray-500 hover:text-sp-primary' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="relative max-h-[70vh] overflow-auto" data-gantt-scroller x-ref="ganttScroller">
        <div class="min-w-max">
            {{-- Header kalender. Satu grid dan satu lebar kolom untuk header dan seluruh bar. --}}
            <div class="sticky top-0 z-30 flex border-b border-gray-200 bg-white">
                <div class="sticky left-0 z-40 flex w-[26rem] shrink-0 flex-col justify-center border-r border-gray-200 bg-white px-4 py-2 shadow-[4px_0_8px_-6px_rgba(15,23,42,0.25)]" data-gantt-left-panel>
                    <span class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Pelaporan / Tahap</span>
                </div>

                <div class="shrink-0 self-center bg-white" style="width: {{ $period['width'] }}px;">
                    <div class="grid" style="grid-template-columns: repeat({{ $period['day_count'] }}, {{ $period['cell_width'] }}px);">
                        @foreach($period['segments'] as $segment)
                            <div class="flex h-7 items-center justify-center border-r border-b border-gray-100 bg-gray-50/70 px-1 text-center text-[10px] font-bold text-sp-navy"
                                 style="grid-column: span {{ $segment['span'] }};">
                                {{ $segment['label'] }}
                            </div>
                        @endforeach
                    </div>

                    {{-- Garis vertikal header memakai gradient yang sama dengan baris timeline. --}}
                    <div class="grid" style="grid-template-columns: repeat({{ $period['day_count'] }}, {{ $period['cell_width'] }}px);">
                        @foreach($period['days'] as $day)
                            <div class="flex h-8 flex-col items-center justify-center text-[9px] leading-tight
                                        {{ $day['is_weekend'] ? 'bg-gray-50/80 text-gray-400' : 'text-gray-500' }}
                                        {{ $day['is_today'] ? 'bg-amber-50 font-bold text-amber-700' : '' }}"
                                 style="{{ $cellLineStyle }}">
                                @if($zoom === 'week')
                                    <span class="font-semibold">{{ $day['weekday'] }}</span>
                                    <span>{{ $day['day'] }}</span>
                                @else
                                    <span>{{ $day['day'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @forelse($rows as $row)
                @php
                    $rowScrollLeft = $scrollOffset($row['target_index'] ?? $firstDatedStageIndex($row['stages']));
                @endphp
                <div x-data="{ open: true }" class="gantt-group">
                    {{-- Baris utama pelaporan. --}}
                    <div class="flex border-b border-gray-100 bg-white hover:bg-gray-50/60">
                        <div class="sticky left-0 z-20 w-[26rem] shrink-0 border-r border-gray-200 bg-white px-3 py-2.5 shadow-[4px_0_8px_-6px_rgba(15,23,42,0.25)] {{ $rowScrollLeft !== null ? 'cursor-pointer' : '' }}"
                             @if($rowScrollLeft !== null)
                                 @click="scrollToDate({{ $rowScrollLeft }})"
                                 title="Klik untuk melihat tanggal di timeline"
                             @endif>
                            <div class="flex items-start gap-2">
                                @if($row['stage_count'] > 0)
                                    <button type="button"
                                            @click.stop="open = !open"
                                            :aria-expanded="open.toString()"
                                            class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded border border-gray-200 bg-white text-gray-500 transition-colors hover:border-sp-primary hover:text-sp-primary"
                                            title="Buka/tutup tahapan">
                                        <i class="bi bi-chevron-down text-[10px] transition-transform" :class="open ? '' : '-rotate-90'"></i>
                                    </button>
                                @else
                                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center text-gray-300" title="Belum ada tahapan">
                                        <i class="bi bi-dash"></i>
                                    </span>
                                @endif

                                <div class="min-w-0 flex-1">
                                    {{-- Judul keluhan maksimal dua baris agar tidak memanjang ke samping. --}}
                                    @if($row['detail_url'])
                                        <a href="{{ $row['detail_url'] }}"
                                           @click.stop
                                           class="line-clamp-2 text-[13px] font-bold leading-snug text-sp-navy hover:text-sp-primary hover:underline"
                                           title="{{ $row['title'] }}">
                                            {{ $row['title'] }}
                                        </a>
                                    @else
                                        <span class="line-clamp-2 text-[13px] font-bold leading-snug text-sp-navy" title="{{ $row['title'] }}">
                                            {{ $row['title'] }}
                                        </span>
                                    @endif

                                    {{-- Pembuat dan unit ditempatkan di sisi kanan baris. --}}
                                    <div class="mt-1.5 flex min-w-0 items-center justify-end gap-x-2 text-[10px] leading-snug">
                                        <span class="inline-flex min-w-0 items-center gap-1 text-gray-400">
                                            <i class="bi bi-building text-[9px]"></i>
                                            <span class="truncate">{{ $row['unit'] }}</span>
                                        </span>

                                        <span class="inline-flex max-w-full shrink-0 items-center gap-1.5 rounded-full bg-gray-50 py-0.5 pl-0.5 pr-2 text-gray-600 ring-1 ring-gray-200/70">
                                            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-sp-primary/10 text-[8px] font-bold uppercase leading-none text-sp-primary">
                                                {{ mb_substr(trim($row['creator']) !== '' ? $row['creator'] : '—', 0, 1) }}
                                            </span>
                                            <span class="truncate font-medium">{{ $row['creator'] }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="relative min-h-16 shrink-0 self-stretch" style="{{ $gridStyle }}">
                            @if($todayLeft !== null)
                                <div class="pointer-events-none absolute inset-y-0 z-0 w-px bg-amber-400/80"
                                     style="left: {{ $todayLeft }}px;"
                                     title="Hari ini"></div>
                            @endif

                            {{-- Target hanya digambar bila tanggalnya tersedia: kotak rounded pada sel tanggal. --}}
                            @if($row['target_index'] !== null)
                                @php
                                    $targetLeft = $row['target_index'] * $period['cell_width'];
                                    $targetCellStyle = 'left: '.$targetLeft.'px; width: '.$period['cell_width'].'px;';
                                    $showTargetLabel = $period['cell_width'] >= 88;
                                @endphp
                                @if($row['detail_url'])
                                    <a href="{{ $row['detail_url'] }}"
                                       class="group absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border border-dashed border-sp-primary bg-sp-primary/15 transition-colors hover:bg-sp-primary/25"
                                       style="{{ $targetCellStyle }}"
                                       data-tooltip="{{ json_encode($row['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}"
                                       @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                       @mouseleave="hideTooltip()"
                                       @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                       @blur="hideTooltip()"
                                       aria-label="Target Go Live: {{ $row['target_date'] }}">
                                        @if($showTargetLabel)
                                            <span class="pointer-events-none truncate px-1 text-[9px] font-bold leading-tight text-sp-primary">
                                                {{ $row['target_date'] }}
                                            </span>
                                        @else
                                            {{-- Sel target sempit (zoom Tahun): tanggal ditaruh di samping sel. --}}
                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold text-sp-primary">
                                                {{ $row['target_date'] }}
                                            </span>
                                        @endif
                                    </a>
                                @else
                                    <span class="group absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border border-dashed border-sp-primary bg-sp-primary/15 transition-colors hover:bg-sp-primary/25"
                                          tabindex="0"
                                          style="{{ $targetCellStyle }}"
                                          data-tooltip="{{ json_encode($row['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}"
                                          @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                          @mouseleave="hideTooltip()"
                                          @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                          @blur="hideTooltip()"
                                          aria-label="Target Go Live: {{ $row['target_date'] }}">
                                        @if($showTargetLabel)
                                            <span class="pointer-events-none truncate px-1 text-[9px] font-bold leading-tight text-sp-primary">
                                                {{ $row['target_date'] }}
                                            </span>
                                        @else
                                            {{-- Sel target sempit (zoom Tahun): tanggal ditaruh di samping sel. --}}
                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold text-sp-primary">
                                                {{ $row['target_date'] }}
                                            </span>
                                        @endif
                                    </span>
                                @endif
                            @endif
                        </div>
                    </div>

                    {{-- Baris tahap. Satu baris memuat panel kiri dan kanan agar tinggi selalu sama. --}}
                    @if($row['stage_count'] > 0)
                        <div x-show="open">
                            @foreach($row['stages'] as $stage)
                                @php
                                    $stageScrollIndex = $stage['schedule']['visible']
                                        ? ($stage['schedule']['start_index'] ?? $stage['schedule']['marker_index'])
                                        : null;
                                    // Tahap tanpa tanggal: tetap arahkan ke tanggal pelaporannya.
                                    $stageScrollLeft = $scrollOffset(
                                        $stageScrollIndex ?? $row['target_index'] ?? $firstDatedStageIndex($row['stages'])
                                    );
                                @endphp
                                <div class="flex border-b border-gray-100 bg-gray-50/40 hover:bg-gray-50">
                                    <div class="sticky left-0 z-20 w-[26rem] shrink-0 border-r border-gray-200 bg-gray-50 px-3 py-2 shadow-[4px_0_8px_-6px_rgba(15,23,42,0.25)] {{ $stageScrollLeft !== null ? 'cursor-pointer' : '' }}"
                                         @if($stageScrollLeft !== null)
                                             @click="scrollToDate({{ $stageScrollLeft }})"
                                             title="Klik untuk melihat tanggal tahap di timeline"
                                         @endif>
                                        <div class="flex items-center gap-2 pl-7">
                                            {{-- Ikon status menggantikan nomor urut tahap. --}}
                                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center">
                                                <i class="bi {{ $stageIcon[$stage['status']][0] ?? 'bi-clock' }} text-[13px] {{ $stageIcon[$stage['status']][1] ?? 'text-gray-400' }}"></i>
                                            </span>

                                            <span class="min-w-0 flex-1 truncate text-[11px] font-semibold leading-snug text-gray-700" title="{{ $stage['stage_name'] }}">
                                                {{ $stage['stage_name'] }}
                                            </span>

                                            {{-- Nama tahap "Go Live" tidak perlu pill tambahan. --}}
                                            @if($stage['is_go_live'] && strcasecmp(trim($stage['stage_name']), 'Go Live') !== 0)
                                                <span class="inline-flex shrink-0 items-center rounded-full bg-sp-primary/10 px-1.5 py-0.5 text-[9px] font-bold text-sp-primary">
                                                    Go Live
                                                </span>
                                            @endif
                                            @if($stage['is_overdue'])
                                                <i class="bi bi-exclamation-triangle-fill shrink-0 text-[10px] text-red-500" title="Melewati rencana"></i>
                                            @endif

                                            <span class="ml-auto flex shrink-0 items-center gap-1.5">
                                                <span class="inline-flex shrink-0 items-center rounded-full border px-1.5 py-0.5 text-[9px] font-semibold {{ $stageBadge[$stage['status']] ?? 'bg-gray-100 text-gray-600 border-gray-200' }}">
                                                    {{ $stage['status_label'] }}
                                                </span>
                                                {{-- Tanggal dan label "Belum dijadwalkan" tidak ditampilkan di panel kiri. --}}
                                                @if($stage['schedule']['incomplete_range'] || $stage['schedule']['invalid_range'])
                                                    <i class="bi bi-exclamation-circle shrink-0 text-[10px] text-amber-600"
                                                       title="{{ $stage['schedule']['invalid_range'] ? 'Tanggal selesai sebelum tanggal mulai' : 'Rentang tanggal belum lengkap' }}"></i>
                                                @endif
                                            </span>
                                        </div>
                                    </div>

                                    <div class="relative min-h-10 shrink-0 self-stretch" style="{{ $gridStyle }}">
                                        @if($todayLeft !== null)
                                            <div class="pointer-events-none absolute inset-y-0 z-0 w-px bg-amber-400/80"
                                                 style="left: {{ $todayLeft }}px;"></div>
                                        @endif

                                        @if($stage['schedule']['visible'])
                                            @if($stage['schedule']['mode'] === 'range')
                                                @php
                                                    $barLeft = $stage['schedule']['start_index'] * $period['cell_width'];
                                                    $barWidth = $stage['schedule']['span'] * $period['cell_width'];
                                                    // Bar sempit (mis. zoom Tahun): label ditaruh di samping bar agar tetap terbaca.
                                                    $showBarLabel = $barWidth >= 88;
                                                @endphp
                                                @if($row['detail_url'])
                                                    <a href="{{ $row['detail_url'] }}"
                                                       class="group absolute top-1/2 z-10 -translate-y-1/2"
                                                       style="left: {{ $barLeft }}px; width: {{ $barWidth }}px;"
                                                       data-tooltip="{{ json_encode($stage['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}"
                                                       @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                       @mouseleave="hideTooltip()"
                                                       @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                       @blur="hideTooltip()"
                                                       aria-label="{{ $stage['stage_name'] }} · {{ $stage['status_label'] }} · {{ $stage['schedule']['start_label'] }} – {{ $stage['schedule']['end_label'] }}">
                                                        <span class="flex h-6 items-center overflow-hidden rounded-md border shadow-sm transition-all group-hover:brightness-105
                                                                    {{ $stageBar[$stage['status']] ?? 'bg-gray-400 border-gray-500' }}
                                                                    {{ $stage['is_overdue'] ? 'ring-2 ring-red-500 ring-offset-1' : '' }}
                                                                    {{ $stage['schedule']['clipped_start'] ? 'rounded-l-none border-l-0' : '' }}
                                                                    {{ $stage['schedule']['clipped_end'] ? 'rounded-r-none border-r-0' : '' }}">
                                                            @if($showBarLabel)
                                                                <span class="truncate px-2 text-[9px] font-bold uppercase tracking-wide text-white/95">
                                                                    {{ $stage['stage_name'] }}
                                                                </span>
                                                            @endif
                                                        </span>
                                                        @if(! $showBarLabel)
                                                            {{-- Label di luar bar agar tetap terbaca saat bar terlalu sempit. --}}
                                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold text-gray-600">
                                                                {{ $stage['stage_name'] }}
                                                            </span>
                                                        @endif
                                                    </a>
                                                @else
                                                    <span class="group absolute top-1/2 z-10 -translate-y-1/2"
                                                          style="left: {{ $barLeft }}px; width: {{ $barWidth }}px;"
                                                          data-tooltip="{{ json_encode($stage['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}"
                                                          @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                          @mouseleave="hideTooltip()"
                                                          aria-label="{{ $stage['stage_name'] }} · {{ $stage['status_label'] }} · {{ $stage['schedule']['start_label'] }} – {{ $stage['schedule']['end_label'] }}">
                                                        <span class="flex h-6 items-center overflow-hidden rounded-md border shadow-sm transition-all group-hover:brightness-105
                                                                    {{ $stageBar[$stage['status']] ?? 'bg-gray-400 border-gray-500' }}
                                                                    {{ $stage['is_overdue'] ? 'ring-2 ring-red-500 ring-offset-1' : '' }}
                                                                    {{ $stage['schedule']['clipped_start'] ? 'rounded-l-none border-l-0' : '' }}
                                                                    {{ $stage['schedule']['clipped_end'] ? 'rounded-r-none border-r-0' : '' }}">
                                                            @if($showBarLabel)
                                                                <span class="truncate px-2 text-[9px] font-bold uppercase tracking-wide text-white/95">
                                                                    {{ $stage['stage_name'] }}
                                                                </span>
                                                            @endif
                                                        </span>
                                                        @if(! $showBarLabel)
                                                            {{-- Label di luar bar agar tetap terbaca saat bar terlalu sempit. --}}
                                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold text-gray-600">
                                                                {{ $stage['stage_name'] }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                @endif
                                            @else
                                                @php
                                                    $markerLeft = $stage['schedule']['marker_index'] * $period['cell_width'];
                                                    $markerStyle = 'left: '.$markerLeft.'px; width: '.$period['cell_width'].'px;';
                                                    $showCellLabel = $period['cell_width'] >= 88;
                                                    // Kotak rounded dengan warna status yang sama seperti bar rentang.
                                                    $cellClass = $stageBar[$stage['status']] ?? 'bg-gray-400 border-gray-500';
                                                    $cellTextClass = $stageCellText[$stage['status']] ?? 'text-gray-700';
                                                @endphp
                                                @if($row['detail_url'])
                                                    <a href="{{ $row['detail_url'] }}"
                                                       class="group absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border shadow-sm transition-all hover:brightness-105
                                                                  {{ $cellClass }}
                                                                  {{ $stage['is_overdue'] ? 'ring-2 ring-red-500 ring-offset-1' : '' }}"
                                                       style="{{ $markerStyle }}"
                                                       data-tooltip="{{ json_encode($stage['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}"
                                                       @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                       @mouseleave="hideTooltip()"
                                                       @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                       @blur="hideTooltip()"
                                                       aria-label="{{ $stage['stage_name'] }} · {{ $stage['status_label'] }} · {{ $stage['schedule']['start_label'] }}">
                                                        @if($showCellLabel)
                                                            <span class="pointer-events-none truncate px-2 text-[9px] font-bold uppercase tracking-wide text-white/95">
                                                                {{ $stage['stage_name'] }}
                                                            </span>
                                                        @else
                                                            {{-- Sel milestone sempit (zoom Tahun): label ditaruh di samping sel. --}}
                                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold {{ $cellTextClass }}">
                                                                {{ $stage['stage_name'] }}
                                                            </span>
                                                        @endif
                                                    </a>
                                                @else
                                                    <span class="group absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border shadow-sm transition-all hover:brightness-105
                                                                 {{ $cellClass }}
                                                                 {{ $stage['is_overdue'] ? 'ring-2 ring-red-500 ring-offset-1' : '' }}"
                                                          tabindex="0"
                                                          style="{{ $markerStyle }}"
                                                          data-tooltip="{{ json_encode($stage['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}"
                                                          @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                          @mouseleave="hideTooltip()"
                                                          @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                          @blur="hideTooltip()"
                                                          aria-label="{{ $stage['stage_name'] }} · {{ $stage['status_label'] }} · {{ $stage['schedule']['start_label'] }}">
                                                        @if($showCellLabel)
                                                            <span class="pointer-events-none truncate px-2 text-[9px] font-bold uppercase tracking-wide text-white/95">
                                                                {{ $stage['stage_name'] }}
                                                            </span>
                                                        @else
                                                            {{-- Sel milestone sempit (zoom Tahun): label ditaruh di samping sel. --}}
                                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold {{ $cellTextClass }}">
                                                                {{ $stage['stage_name'] }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                @endif
                                            @endif
                                        @elseif($stage['schedule']['has_schedule'])
                                            <span class="absolute left-2 top-1/2 z-10 inline-flex -translate-y-1/2 items-center gap-1 rounded-full border border-gray-200 bg-white/90 px-2 py-0.5 text-[10px] font-medium text-gray-500 shadow-sm">
                                                <i class="bi bi-calendar-range"></i> Di luar periode
                                            </span>
                                        @else
                                            <span class="absolute left-2 top-1/2 z-10 inline-flex -translate-y-1/2 items-center gap-1 rounded-full border border-dashed border-gray-300 bg-white/80 px-2 py-0.5 text-[10px] font-medium italic text-gray-500">
                                                <i class="bi bi-calendar-x"></i> Jadwal belum ditentukan
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="flex border-b border-gray-100">
                    <div class="sticky left-0 z-20 w-[26rem] shrink-0 border-r border-gray-200 bg-white px-4 py-10 shadow-[4px_0_8px_-6px_rgba(15,23,42,0.25)]">
                        <div class="text-sm font-semibold text-gray-600">Belum ada pelaporan.</div>
                        <div class="mt-1 text-xs text-gray-400">Pelaporan yang sesuai filter akan tampil di sini.</div>
                    </div>
                    <div class="flex h-32 shrink-0 items-center px-4 text-xs text-gray-400" style="width: {{ $period['width'] }}px;">
                        Gantt Chart akan muncul setelah ada data pelaporan.
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Tooltip tunggal untuk seluruh bar dan marker. --}}
    <template x-teleport="body">
        <div x-show="tooltip.open"
             x-cloak
             class="pointer-events-none fixed z-[9999] w-72 rounded-lg border border-slate-700 bg-slate-900/95 px-3 py-2.5 text-white shadow-2xl"
             :style="'left: ' + tooltip.x + 'px; top: ' + tooltip.y + 'px;'"
             role="tooltip">
            <div class="text-xs font-bold" x-text="tooltip.data.stage"></div>
            <div class="mt-0.5 text-[10px] text-slate-300" x-text="tooltip.data.report"></div>

            <div class="mt-2 space-y-1 text-[11px]">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-400">Status</span>
                    <span class="font-semibold" x-text="tooltip.data.status"></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-400">Mulai</span>
                    <span class="font-semibold" x-text="tooltip.data.start"></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-400">Selesai</span>
                    <span class="font-semibold" x-text="tooltip.data.end"></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-400">Target Go Live</span>
                    <span class="font-semibold" x-text="tooltip.data.target"></span>
                </div>
            </div>

            <div x-show="tooltip.data.note" class="mt-2 border-t border-slate-700 pt-2">
                <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Catatan</div>
                <div class="mt-0.5 whitespace-pre-line text-[11px] text-slate-200" x-text="tooltip.data.note"></div>
            </div>

            <div x-show="tooltip.data.overdue" class="mt-2 flex items-center gap-1 text-[11px] font-semibold text-red-400">
                <i class="bi bi-exclamation-triangle-fill"></i> Melewati rencana
            </div>
        </div>
    </template>
</div>
