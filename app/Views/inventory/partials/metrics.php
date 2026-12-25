<section class="row g-3 mb-4 inventory-metrics" aria-label="Chỉ số thiết bị">
    <?php foreach ($page['metrics'] as $metric): ?>
        <div class="col-6 col-md-4 col-xxl-2">
            <div class="surface metric-card">
                <span class="metric-icon tone-<?= e($metric['tone']) ?>"><i class="bi <?= e($metric['icon']) ?>" aria-hidden="true"></i></span>
                <div>
                    <p class="metric-label"><?= e($metric['label']) ?></p>
                    <p class="metric-value"><?= e($metric['count']) ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>
