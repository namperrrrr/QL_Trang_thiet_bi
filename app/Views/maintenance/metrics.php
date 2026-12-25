<div class="row g-2 mb-4">
    <?php foreach ($page['overview'] as $metric): ?>
        <div class="col-sm-6 col-xl">
            <div class="surface p-3 h-100">
                <p class="metric-label mb-2"><?= e($metric['label']) ?></p>
                <strong class="fs-5"><?= e($metric['count']) ?></strong>
            </div>
        </div>
    <?php endforeach; ?>
</div>
