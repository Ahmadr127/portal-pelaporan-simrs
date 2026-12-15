<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'title' => null,
    'subtitle' => null,
    'actions' => null,
    'footer' => null,
    'padding' => true,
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
    'title' => null,
    'subtitle' => null,
    'actions' => null,
    'footer' => null,
    'padding' => true,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div <?php echo e($attributes->merge(['class' => 'bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden'])); ?>>
    <?php if($title || !empty($actions)): ?>
        <div class="flex flex-col gap-2 px-4 py-3 border-b border-gray-100 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <?php if($title): ?>
                    <h5 class="font-bold text-sp-navy"><?php echo e($title); ?></h5>
                <?php endif; ?>
                <?php if($subtitle): ?>
                    <p class="text-xs text-gray-500 mt-0.5"><?php echo e($subtitle); ?></p>
                <?php endif; ?>
            </div>
            <?php if(!empty($actions)): ?>
                <div class="flex flex-wrap items-center gap-2 sm:flex-shrink-0 sm:justify-end"><?php echo e($actions); ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div <?php if($padding): ?> class="p-4" <?php endif; ?>>
        <?php echo e($slot); ?>

    </div>

    <?php if(!empty($footer)): ?>
        <div class="px-4 py-3 border-t border-gray-100"><?php echo e($footer); ?></div>
    <?php endif; ?>
</div>
<?php /**PATH C:\programming\portal-pelaporan-simrs\resources\views/components/card.blade.php ENDPATH**/ ?>