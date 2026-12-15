<?php $__env->startSection('title', 'Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <?php $__currentLoopData = $stats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                <div class="flex items-start justify-between">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide"><?php echo e($stat['label']); ?></div>
                        <div class="text-3xl font-bold text-sp-navy mt-1"><?php echo e(number_format($stat['value'], 0, ',', '.')); ?></div>
                        <div class="text-[11px] text-gray-400 mt-0.5"><?php echo e($stat['hint']); ?></div>
                    </div>
                    <div class="w-11 h-11 <?php echo e($stat['color']); ?> rounded-lg flex items-center justify-center text-white flex-shrink-0">
                        <i class="bi <?php echo e($stat['icon']); ?> text-lg"></i>
                    </div>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-sp-navy">Timeline Pelaporan &amp; Tindak Lanjut</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Gantt Chart jadwal pelaporan, tahapan tindak lanjut, dan target Go Live tahun <?php echo e($selectedYear); ?>.
                    <?php if($selectedUnitLabel): ?> Unit <?php echo e($selectedUnitLabel); ?>. <?php endif; ?>
                    <?php if($overdueCount > 0): ?>
                        <span class="text-red-600 font-semibold"><?php echo e($overdueCount); ?> approval melewati target Go Live.</span>
                    <?php endif; ?>
                </p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="gantt_zoom" value="<?php echo e($ganttZoom); ?>">
                <input type="hidden" name="gantt_date" value="<?php echo e($ganttPeriod['anchor']->toDateString()); ?>">
                <label for="dashboard-search" class="text-xs font-semibold text-gray-600">Cari</label>
                <div class="relative">
                    <i class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-gray-400"></i>
                    <input id="dashboard-search" type="search" name="q" value="<?php echo e($search); ?>"
                           placeholder="Keluhan, unit, pembuat…"
                           class="w-52 pl-7 pr-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                </div>
                <button type="submit"
                        class="inline-flex h-[34px] w-9 items-center justify-center text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"
                        title="Cari">
                    <i class="bi bi-search text-[12px]"></i>
                </button>
                <?php if($search): ?>
                    <a href="<?php echo e(route('dashboard', array_filter(['year' => $selectedYear, 'unit_id' => $selectedUnitId, 'gantt_zoom' => $ganttZoom, 'gantt_date' => $ganttPeriod['anchor']->toDateString()]))); ?>"
                       class="text-xs font-semibold text-gray-500 hover:text-sp-primary"
                       title="Hapus pencarian">
                        Reset
                    </a>
                <?php endif; ?>
                <label for="dashboard-unit" class="text-xs font-semibold text-gray-600">Unit</label>
                <select id="dashboard-unit" name="unit_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white max-w-[220px] focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                    <option value="">Semua Unit</option>
                    <?php if($selectedUnitId && !$units->contains(fn ($unit) => (int) $unit->id === $selectedUnitId)): ?>
                        <option value="<?php echo e($selectedUnitId); ?>" selected><?php echo e($selectedUnitLabel ?? 'Unit #'.$selectedUnitId); ?></option>
                    <?php endif; ?>
                    <?php $__currentLoopData = $units; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($unit->id); ?>" <?php if($selectedUnitId === (int) $unit->id): echo 'selected'; endif; ?>>
                            <?php echo e($unit->nama_unit); ?><?php echo e($unit->kode_unit ? ' ('.$unit->kode_unit.')' : ''); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <label for="dashboard-year" class="text-xs font-semibold text-gray-600">Tahun</label>
                <select id="dashboard-year" name="year" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                    <?php $__currentLoopData = $availableYears; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $year): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($year); ?>" <?php if($year === $selectedYear): echo 'selected'; endif; ?>><?php echo e($year); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <noscript>
                    <button type="submit" class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Terapkan</button>
                </noscript>
            </form>
        </div>

        <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => ['padding' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['padding' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
            <?php if (isset($component)) { $__componentOriginald5814afd07275eb7793bf8c681e11fcf = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald5814afd07275eb7793bf8c681e11fcf = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.gantt-chart','data' => ['period' => $ganttPeriod,'rows' => $ganttRows,'navigation' => $ganttNavigation,'zoom' => $ganttZoom]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('gantt-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['period' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($ganttPeriod),'rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($ganttRows),'navigation' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($ganttNavigation),'zoom' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($ganttZoom)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginald5814afd07275eb7793bf8c681e11fcf)): ?>
<?php $attributes = $__attributesOriginald5814afd07275eb7793bf8c681e11fcf; ?>
<?php unset($__attributesOriginald5814afd07275eb7793bf8c681e11fcf); ?>
<?php endif; ?>
<?php if (isset($__componentOriginald5814afd07275eb7793bf8c681e11fcf)): ?>
<?php $component = $__componentOriginald5814afd07275eb7793bf8c681e11fcf; ?>
<?php unset($__componentOriginald5814afd07275eb7793bf8c681e11fcf); ?>
<?php endif; ?>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
    </div>

    
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\programming\portal-pelaporan-simrs\resources\views/dashboard.blade.php ENDPATH**/ ?>