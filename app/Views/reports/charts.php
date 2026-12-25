<div class="row g-3 mb-4">
    <?php foreach ($page['charts'] as $chart): ?>
        <div class="col-lg-6">
            <section class="surface p-3 p-xl-4 h-100">
                <h2 class="h5 fw-bold"><?= e($chart['title']) ?></h2>
                <p class="small text-secondary mb-2">Đơn vị · <?= e($chart['unit']) ?><?= $chart['type'] === 'bar' && $chart['unit'] !== 'VNĐ' ? ' · Tối đa 15 nhóm' : '' ?></p>
                <?php if ($chart['labels'] !== [] && ($chart['type'] !== 'doughnut' || array_sum($chart['series'][0]['data']) > 0)): ?>
                    <div class="report-plot" data-plot>
                        <canvas role="img" aria-label="<?= e($chart['title']) ?>"
                            data-report-chart="<?= e(json_encode($chart, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"></canvas>
                        <p class="small text-secondary" data-chart-fallback>Không hiển thị được biểu đồ. Các số liệu có trong bảng báo cáo.</p>
                    </div>
                <?php else: ?>
                    <p class="text-secondary mb-0">Chưa có dữ liệu trong phạm vi đã chọn.</p>
                <?php endif; ?>
            </section>
        </div>
    <?php endforeach; ?>
</div>
