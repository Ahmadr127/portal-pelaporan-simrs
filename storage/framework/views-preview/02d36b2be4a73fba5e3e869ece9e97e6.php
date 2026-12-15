<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'period',
    'rows',
    'navigation',
    'zoom',
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'period',
    'rows',
    'navigation',
    'zoom',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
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
?>

<div x-data="ganttChart()" class="relative">
    
    <div class="border-b border-gray-100 bg-gray-50/70">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-2.5 sm:flex-nowrap">
            <div class="flex shrink-0 items-center gap-1.5">
                <a href="<?php echo e($navigation['prev']); ?>"
                   class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 hover:text-sp-primary"
                   title="Periode sebelumnya">
                    <i class="bi bi-chevron-left text-[11px]"></i>
                </a>
                <a href="<?php echo e($navigation['today']); ?>"
                   class="inline-flex h-7 items-center rounded-md border border-gray-300 bg-white px-2.5 text-[11px] font-semibold text-gray-600 hover:bg-gray-50 hover:text-sp-primary">
                    Hari Ini
                </a>
                <a href="<?php echo e($navigation['next']); ?>"
                   class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-300 bg-white text-gray-600 hover:bg-gray-50 hover:text-sp-primary"
                   title="Periode berikutnya">
                    <i class="bi bi-chevron-right text-[11px]"></i>
                </a>
            </div>

            <div class="min-w-0 flex-1 truncate text-center text-[11px] font-semibold text-gray-500">
                <?php if($zoom === 'year'): ?>
                    <?php echo e($period['label']); ?> · <?php echo e($period['day_count']); ?> hari
                <?php elseif($zoom === 'week'): ?>
                    <?php echo e($period['start']->format('d/m/Y')); ?> – <?php echo e($period['end']->format('d/m/Y')); ?> · <?php echo e($period['day_count']); ?> hari
                <?php else: ?>
                    
                    <?php echo e($period['day_count']); ?> hari
                <?php endif; ?>
            </div>

            <div class="inline-flex shrink-0 rounded-lg border border-gray-200 bg-white p-0.5 shadow-sm">
                <?php $__currentLoopData = ['year' => 'Tahun', 'month' => 'Bulan', 'week' => 'Minggu']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e($navigation[$key]); ?>"
                       class="rounded-md px-2.5 py-1 text-[11px] font-semibold transition-colors <?php echo e($zoom === $key ? 'bg-sp-primary text-white shadow-sm' : 'text-gray-500 hover:text-sp-primary'); ?>">
                        <?php echo e($label); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </div>

    <div class="relative max-h-[70vh] overflow-auto" data-gantt-scroller x-ref="ganttScroller">
        <div class="min-w-max">
            
            <div class="sticky top-0 z-30 flex border-b border-gray-200 bg-white">
                <div class="sticky left-0 z-40 flex w-[26rem] shrink-0 flex-col justify-center border-r border-gray-200 bg-white px-4 py-2 shadow-[4px_0_8px_-6px_rgba(15,23,42,0.25)]" data-gantt-left-panel>
                    <span class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Pelaporan / Tahap</span>
                </div>

                <div class="shrink-0 self-center bg-white" style="width: <?php echo e($period['width']); ?>px;">
                    <div class="grid" style="grid-template-columns: repeat(<?php echo e($period['day_count']); ?>, <?php echo e($period['cell_width']); ?>px);">
                        <?php $__currentLoopData = $period['segments']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $segment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="flex h-7 items-center justify-center border-r border-b border-gray-100 bg-gray-50/70 px-1 text-center text-[10px] font-bold text-sp-navy"
                                 style="grid-column: span <?php echo e($segment['span']); ?>;">
                                <?php echo e($segment['label']); ?>

                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>

                    
                    <div class="grid" style="grid-template-columns: repeat(<?php echo e($period['day_count']); ?>, <?php echo e($period['cell_width']); ?>px);">
                        <?php $__currentLoopData = $period['days']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $day): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="flex h-8 flex-col items-center justify-center text-[9px] leading-tight
                                        <?php echo e($day['is_weekend'] ? 'bg-gray-50/80 text-gray-400' : 'text-gray-500'); ?>

                                        <?php echo e($day['is_today'] ? 'bg-amber-50 font-bold text-amber-700' : ''); ?>"
                                 style="<?php echo e($cellLineStyle); ?>">
                                <?php if($zoom === 'week'): ?>
                                    <span class="font-semibold"><?php echo e($day['weekday']); ?></span>
                                    <span><?php echo e($day['day']); ?></span>
                                <?php else: ?>
                                    <span><?php echo e($day['day']); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>

            <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $rowScrollLeft = $scrollOffset($row['target_index'] ?? $firstDatedStageIndex($row['stages']));
                ?>
                <div x-data="{ open: true }" class="gantt-group">
                    
                    <div class="flex border-b border-gray-100 bg-white hover:bg-gray-50/60">
                        <div class="sticky left-0 z-20 w-[26rem] shrink-0 border-r border-gray-200 bg-white px-3 py-2.5 shadow-[4px_0_8px_-6px_rgba(15,23,42,0.25)] <?php echo e($rowScrollLeft !== null ? 'cursor-pointer' : ''); ?>"
                             <?php if($rowScrollLeft !== null): ?>
                                 @click="scrollToDate(<?php echo e($rowScrollLeft); ?>)"
                                 title="Klik untuk melihat tanggal di timeline"
                             <?php endif; ?>>
                            <div class="flex items-start gap-2">
                                <?php if($row['stage_count'] > 0): ?>
                                    <button type="button"
                                            @click.stop="open = !open"
                                            :aria-expanded="open.toString()"
                                            class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded border border-gray-200 bg-white text-gray-500 transition-colors hover:border-sp-primary hover:text-sp-primary"
                                            title="Buka/tutup tahapan">
                                        <i class="bi bi-chevron-down text-[10px] transition-transform" :class="open ? '' : '-rotate-90'"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center text-gray-300" title="Belum ada tahapan">
                                        <i class="bi bi-dash"></i>
                                    </span>
                                <?php endif; ?>

                                <div class="min-w-0 flex-1">
                                    
                                    <?php if($row['detail_url']): ?>
                                        <a href="<?php echo e($row['detail_url']); ?>"
                                           @click.stop
                                           class="line-clamp-2 text-[13px] font-bold leading-snug text-sp-navy hover:text-sp-primary hover:underline"
                                           title="<?php echo e($row['title']); ?>">
                                            <?php echo e($row['title']); ?>

                                        </a>
                                    <?php else: ?>
                                        <span class="line-clamp-2 text-[13px] font-bold leading-snug text-sp-navy" title="<?php echo e($row['title']); ?>">
                                            <?php echo e($row['title']); ?>

                                        </span>
                                    <?php endif; ?>

                                    
                                    <div class="mt-1.5 flex min-w-0 items-center justify-end gap-x-2 text-[10px] leading-snug">
                                        <span class="inline-flex min-w-0 items-center gap-1 text-gray-400">
                                            <i class="bi bi-building text-[9px]"></i>
                                            <span class="truncate"><?php echo e($row['unit']); ?></span>
                                        </span>

                                        <span class="inline-flex max-w-full shrink-0 items-center gap-1.5 rounded-full bg-gray-50 py-0.5 pl-0.5 pr-2 text-gray-600 ring-1 ring-gray-200/70">
                                            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-sp-primary/10 text-[8px] font-bold uppercase leading-none text-sp-primary">
                                                <?php echo e(mb_substr(trim($row['creator']) !== '' ? $row['creator'] : '—', 0, 1)); ?>

                                            </span>
                                            <span class="truncate font-medium"><?php echo e($row['creator']); ?></span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="relative min-h-16 shrink-0 self-stretch" style="<?php echo e($gridStyle); ?>">
                            <?php if($todayLeft !== null): ?>
                                <div class="pointer-events-none absolute inset-y-0 z-0 w-px bg-amber-400/80"
                                     style="left: <?php echo e($todayLeft); ?>px;"
                                     title="Hari ini"></div>
                            <?php endif; ?>

                            
                            <?php if($row['target_index'] !== null): ?>
                                <?php
                                    $targetLeft = $row['target_index'] * $period['cell_width'];
                                    $targetCellStyle = 'left: '.$targetLeft.'px; width: '.$period['cell_width'].'px;';
                                    $showTargetLabel = $period['cell_width'] >= 88;
                                ?>
                                <?php if($row['detail_url']): ?>
                                    <a href="<?php echo e($row['detail_url']); ?>"
                                       class="group absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border border-dashed border-sp-primary bg-sp-primary/15 transition-colors hover:bg-sp-primary/25"
                                       style="<?php echo e($targetCellStyle); ?>"
                                       data-tooltip="<?php echo e(json_encode($row['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                       @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                       @mouseleave="hideTooltip()"
                                       @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                       @blur="hideTooltip()"
                                       aria-label="Target Go Live: <?php echo e($row['target_date']); ?>">
                                        <?php if($showTargetLabel): ?>
                                            <span class="pointer-events-none truncate px-1 text-[9px] font-bold leading-tight text-sp-primary">
                                                <?php echo e($row['target_date']); ?>

                                            </span>
                                        <?php else: ?>
                                            
                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold text-sp-primary">
                                                <?php echo e($row['target_date']); ?>

                                            </span>
                                        <?php endif; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="group absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border border-dashed border-sp-primary bg-sp-primary/15 transition-colors hover:bg-sp-primary/25"
                                          tabindex="0"
                                          style="<?php echo e($targetCellStyle); ?>"
                                          data-tooltip="<?php echo e(json_encode($row['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                          @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                          @mouseleave="hideTooltip()"
                                          @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                          @blur="hideTooltip()"
                                          aria-label="Target Go Live: <?php echo e($row['target_date']); ?>">
                                        <?php if($showTargetLabel): ?>
                                            <span class="pointer-events-none truncate px-1 text-[9px] font-bold leading-tight text-sp-primary">
                                                <?php echo e($row['target_date']); ?>

                                            </span>
                                        <?php else: ?>
                                            
                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold text-sp-primary">
                                                <?php echo e($row['target_date']); ?>

                                            </span>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    
                    <?php if($row['stage_count'] > 0): ?>
                        <div x-show="open">
                            <?php $__currentLoopData = $row['stages']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stage): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $stageScrollIndex = $stage['schedule']['visible']
                                        ? ($stage['schedule']['start_index'] ?? $stage['schedule']['marker_index'])
                                        : null;
                                    // Tahap tanpa tanggal: tetap arahkan ke tanggal pelaporannya.
                                    $stageScrollLeft = $scrollOffset(
                                        $stageScrollIndex ?? $row['target_index'] ?? $firstDatedStageIndex($row['stages'])
                                    );
                                ?>
                                <div class="flex border-b border-gray-100 bg-gray-50/40 hover:bg-gray-50">
                                    <div class="sticky left-0 z-20 w-[26rem] shrink-0 border-r border-gray-200 bg-gray-50 px-3 py-2 shadow-[4px_0_8px_-6px_rgba(15,23,42,0.25)] <?php echo e($stageScrollLeft !== null ? 'cursor-pointer' : ''); ?>"
                                         <?php if($stageScrollLeft !== null): ?>
                                             @click="scrollToDate(<?php echo e($stageScrollLeft); ?>)"
                                             title="Klik untuk melihat tanggal tahap di timeline"
                                         <?php endif; ?>>
                                        <div class="flex items-center gap-2 pl-7">
                                            
                                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center">
                                                <i class="bi <?php echo e($stageIcon[$stage['status']][0] ?? 'bi-clock'); ?> text-[13px] <?php echo e($stageIcon[$stage['status']][1] ?? 'text-gray-400'); ?>"></i>
                                            </span>

                                            <span class="min-w-0 flex-1 truncate text-[11px] font-semibold leading-snug text-gray-700" title="<?php echo e($stage['stage_name']); ?>">
                                                <?php echo e($stage['stage_name']); ?>

                                            </span>

                                            
                                            <?php if($stage['is_go_live'] && strcasecmp(trim($stage['stage_name']), 'Go Live') !== 0): ?>
                                                <span class="inline-flex shrink-0 items-center rounded-full bg-sp-primary/10 px-1.5 py-0.5 text-[9px] font-bold text-sp-primary">
                                                    Go Live
                                                </span>
                                            <?php endif; ?>
                                            <?php if($stage['is_overdue']): ?>
                                                <i class="bi bi-exclamation-triangle-fill shrink-0 text-[10px] text-red-500" title="Melewati rencana"></i>
                                            <?php endif; ?>

                                            <span class="ml-auto flex shrink-0 items-center gap-1.5">
                                                <span class="inline-flex shrink-0 items-center rounded-full border px-1.5 py-0.5 text-[9px] font-semibold <?php echo e($stageBadge[$stage['status']] ?? 'bg-gray-100 text-gray-600 border-gray-200'); ?>">
                                                    <?php echo e($stage['status_label']); ?>

                                                </span>
                                                
                                                <?php if($stage['schedule']['incomplete_range'] || $stage['schedule']['invalid_range']): ?>
                                                    <i class="bi bi-exclamation-circle shrink-0 text-[10px] text-amber-600"
                                                       title="<?php echo e($stage['schedule']['invalid_range'] ? 'Tanggal selesai sebelum tanggal mulai' : 'Rentang tanggal belum lengkap'); ?>"></i>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="relative min-h-10 shrink-0 self-stretch" style="<?php echo e($gridStyle); ?>">
                                        <?php if($todayLeft !== null): ?>
                                            <div class="pointer-events-none absolute inset-y-0 z-0 w-px bg-amber-400/80"
                                                 style="left: <?php echo e($todayLeft); ?>px;"></div>
                                        <?php endif; ?>

                                        <?php if($stage['schedule']['visible']): ?>
                                            <?php if($stage['schedule']['mode'] === 'range'): ?>
                                                <?php
                                                    $barLeft = $stage['schedule']['start_index'] * $period['cell_width'];
                                                    $barWidth = $stage['schedule']['span'] * $period['cell_width'];
                                                    // Bar sempit (mis. zoom Tahun): label ditaruh di samping bar agar tetap terbaca.
                                                    $showBarLabel = $barWidth >= 88;
                                                ?>
                                                <?php if($row['detail_url']): ?>
                                                    <a href="<?php echo e($row['detail_url']); ?>"
                                                       class="group absolute top-1/2 z-10 -translate-y-1/2"
                                                       style="left: <?php echo e($barLeft); ?>px; width: <?php echo e($barWidth); ?>px;"
                                                       data-tooltip="<?php echo e(json_encode($stage['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                                       @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                       @mouseleave="hideTooltip()"
                                                       @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                       @blur="hideTooltip()"
                                                       aria-label="<?php echo e($stage['stage_name']); ?> · <?php echo e($stage['status_label']); ?> · <?php echo e($stage['schedule']['start_label']); ?> – <?php echo e($stage['schedule']['end_label']); ?>">
                                                        <span class="flex h-6 items-center overflow-hidden rounded-md border shadow-sm transition-all group-hover:brightness-105
                                                                    <?php echo e($stageBar[$stage['status']] ?? 'bg-gray-400 border-gray-500'); ?>

                                                                    <?php echo e($stage['is_overdue'] ? 'ring-2 ring-red-500 ring-offset-1' : ''); ?>

                                                                    <?php echo e($stage['schedule']['clipped_start'] ? 'rounded-l-none border-l-0' : ''); ?>

                                                                    <?php echo e($stage['schedule']['clipped_end'] ? 'rounded-r-none border-r-0' : ''); ?>">
                                                            <?php if($showBarLabel): ?>
                                                                <span class="truncate px-2 text-[9px] font-bold uppercase tracking-wide text-white/95">
                                                                    <?php echo e($stage['stage_name']); ?>

                                                                </span>
                                                            <?php endif; ?>
                                                        </span>
                                                        <?php if(! $showBarLabel): ?>
                                                            
                                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold text-gray-600">
                                                                <?php echo e($stage['stage_name']); ?>

                                                            </span>
                                                        <?php endif; ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="group absolute top-1/2 z-10 -translate-y-1/2"
                                                          style="left: <?php echo e($barLeft); ?>px; width: <?php echo e($barWidth); ?>px;"
                                                          data-tooltip="<?php echo e(json_encode($stage['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                                          @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                          @mouseleave="hideTooltip()"
                                                          aria-label="<?php echo e($stage['stage_name']); ?> · <?php echo e($stage['status_label']); ?> · <?php echo e($stage['schedule']['start_label']); ?> – <?php echo e($stage['schedule']['end_label']); ?>">
                                                        <span class="flex h-6 items-center overflow-hidden rounded-md border shadow-sm transition-all group-hover:brightness-105
                                                                    <?php echo e($stageBar[$stage['status']] ?? 'bg-gray-400 border-gray-500'); ?>

                                                                    <?php echo e($stage['is_overdue'] ? 'ring-2 ring-red-500 ring-offset-1' : ''); ?>

                                                                    <?php echo e($stage['schedule']['clipped_start'] ? 'rounded-l-none border-l-0' : ''); ?>

                                                                    <?php echo e($stage['schedule']['clipped_end'] ? 'rounded-r-none border-r-0' : ''); ?>">
                                                            <?php if($showBarLabel): ?>
                                                                <span class="truncate px-2 text-[9px] font-bold uppercase tracking-wide text-white/95">
                                                                    <?php echo e($stage['stage_name']); ?>

                                                                </span>
                                                            <?php endif; ?>
                                                        </span>
                                                        <?php if(! $showBarLabel): ?>
                                                            
                                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold text-gray-600">
                                                                <?php echo e($stage['stage_name']); ?>

                                                            </span>
                                                        <?php endif; ?>
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <?php
                                                    $markerLeft = $stage['schedule']['marker_index'] * $period['cell_width'];
                                                    $markerStyle = 'left: '.$markerLeft.'px; width: '.$period['cell_width'].'px;';
                                                    $showCellLabel = $period['cell_width'] >= 88;
                                                    // Kotak rounded dengan warna status yang sama seperti bar rentang.
                                                    $cellClass = $stageBar[$stage['status']] ?? 'bg-gray-400 border-gray-500';
                                                    $cellTextClass = $stageCellText[$stage['status']] ?? 'text-gray-700';
                                                ?>
                                                <?php if($row['detail_url']): ?>
                                                    <a href="<?php echo e($row['detail_url']); ?>"
                                                       class="group absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border shadow-sm transition-all hover:brightness-105
                                                                  <?php echo e($cellClass); ?>

                                                                  <?php echo e($stage['is_overdue'] ? 'ring-2 ring-red-500 ring-offset-1' : ''); ?>"
                                                       style="<?php echo e($markerStyle); ?>"
                                                       data-tooltip="<?php echo e(json_encode($stage['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                                       @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                       @mouseleave="hideTooltip()"
                                                       @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                       @blur="hideTooltip()"
                                                       aria-label="<?php echo e($stage['stage_name']); ?> · <?php echo e($stage['status_label']); ?> · <?php echo e($stage['schedule']['start_label']); ?>">
                                                        <?php if($showCellLabel): ?>
                                                            <span class="pointer-events-none truncate px-2 text-[9px] font-bold uppercase tracking-wide text-white/95">
                                                                <?php echo e($stage['stage_name']); ?>

                                                            </span>
                                                        <?php else: ?>
                                                            
                                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold <?php echo e($cellTextClass); ?>">
                                                                <?php echo e($stage['stage_name']); ?>

                                                            </span>
                                                        <?php endif; ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="group absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border shadow-sm transition-all hover:brightness-105
                                                                 <?php echo e($cellClass); ?>

                                                                 <?php echo e($stage['is_overdue'] ? 'ring-2 ring-red-500 ring-offset-1' : ''); ?>"
                                                          tabindex="0"
                                                          style="<?php echo e($markerStyle); ?>"
                                                          data-tooltip="<?php echo e(json_encode($stage['tooltip'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                                          @mouseenter="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                          @mouseleave="hideTooltip()"
                                                          @focus="showTooltip($event, JSON.parse($el.dataset.tooltip))"
                                                          @blur="hideTooltip()"
                                                          aria-label="<?php echo e($stage['stage_name']); ?> · <?php echo e($stage['status_label']); ?> · <?php echo e($stage['schedule']['start_label']); ?>">
                                                        <?php if($showCellLabel): ?>
                                                            <span class="pointer-events-none truncate px-2 text-[9px] font-bold uppercase tracking-wide text-white/95">
                                                                <?php echo e($stage['stage_name']); ?>

                                                            </span>
                                                        <?php else: ?>
                                                            
                                                            <span class="pointer-events-none absolute left-full top-1/2 ml-1 -translate-y-1/2 whitespace-nowrap text-[9px] font-semibold <?php echo e($cellTextClass); ?>">
                                                                <?php echo e($stage['stage_name']); ?>

                                                            </span>
                                                        <?php endif; ?>
                                                    </span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php elseif($stage['schedule']['has_schedule']): ?>
                                            <span class="absolute left-2 top-1/2 z-10 inline-flex -translate-y-1/2 items-center gap-1 rounded-full border border-gray-200 bg-white/90 px-2 py-0.5 text-[10px] font-medium text-gray-500 shadow-sm">
                                                <i class="bi bi-calendar-range"></i> Di luar periode
                                            </span>
                                        <?php else: ?>
                                            <span class="absolute left-2 top-1/2 z-10 inline-flex -translate-y-1/2 items-center gap-1 rounded-full border border-dashed border-gray-300 bg-white/80 px-2 py-0.5 text-[10px] font-medium italic text-gray-500">
                                                <i class="bi bi-calendar-x"></i> Jadwal belum ditentukan
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="flex border-b border-gray-100">
                    <div class="sticky left-0 z-20 w-[26rem] shrink-0 border-r border-gray-200 bg-white px-4 py-10 shadow-[4px_0_8px_-6px_rgba(15,23,42,0.25)]">
                        <div class="text-sm font-semibold text-gray-600">Belum ada pelaporan.</div>
                        <div class="mt-1 text-xs text-gray-400">Pelaporan yang sesuai filter akan tampil di sini.</div>
                    </div>
                    <div class="flex h-32 shrink-0 items-center px-4 text-xs text-gray-400" style="width: <?php echo e($period['width']); ?>px;">
                        Gantt Chart akan muncul setelah ada data pelaporan.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    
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
<?php /**PATH C:\programming\portal-pelaporan-simrs\resources\views/components/gantt-chart.blade.php ENDPATH**/ ?>