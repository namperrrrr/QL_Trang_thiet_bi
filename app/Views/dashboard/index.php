<?php
$sample = $page['sample'];
$activity = $sample['activity'];
$statuses = $sample['statuses'];
$statusChart = [
    'labels' => array_column($statuses, 'label'),
    'counts' => array_column($statuses, 'count'),
    'colors' => array_column($statuses, 'color'),
];
$metrics = [
    ['label' => 'Tổng thiết bị', 'count' => $sample['total'], 'tone' => 'navy', 'icon' => 'bi-box-seam'],
    ...$statuses,
];
?>
<section class="dashboard-hero" aria-labelledby="dashboard-title">
    <div>
        <p class="hero-school">Trường THPT Tân Trào</p>
        <h1 id="dashboard-title">Bảng điều khiển</h1>
        <p class="hero-description">Theo dõi tình trạng thiết bị và hoạt động mượn trả.</p>
    </div>
    <span class="sample-badge"><i class="bi bi-info-circle" aria-hidden="true"></i> Dữ liệu mẫu</span>
</section>

<section aria-labelledby="metrics-title">
    <h2 id="metrics-title" class="visually-hidden">Chỉ số thiết bị mẫu</h2>
    <div class="row g-3 g-xl-4">
        <?php foreach ($metrics as $metric): ?>
            <div class="col-6 col-xl-3">
                <div class="surface metric-card">
                    <span class="metric-icon tone-<?= e($metric['tone']) ?>">
                        <i class="bi <?= e($metric['icon']) ?>" aria-hidden="true"></i>
                    </span>
                    <div>
                        <p class="metric-label"><?= e($metric['label']) ?></p>
                        <p class="metric-value"><?= e($metric['count']) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<div class="row g-3 g-xl-4 charts-row">
    <div class="col-lg-7">
        <section class="surface chart-card h-100" aria-labelledby="activity-title">
            <div class="section-heading">
                <div>
                    <h2 id="activity-title">Hoạt động mượn trả</h2>
                    <p>Lượt mượn và trả theo tháng đầu năm 2026</p>
                </div>
                <span class="section-icon tone-blue"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
            </div>
            <div class="chart-legend activity-legend" aria-hidden="true">
                <span><span class="legend-dot legend-borrowed"></span> Mượn</span>
                <span><span class="legend-dot legend-returned"></span> Trả</span>
            </div>
            <div class="activity-plot" data-plot>
                <canvas id="activity-chart" aria-hidden="true"
                        data-chart="<?= e(json_encode($activity, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"></canvas>
                <p class="chart-fallback" data-chart-fallback>Biểu đồ chưa hiển thị. Số liệu có trong bảng bên dưới.</p>
            </div>
            <details class="chart-details">
                <summary>Xem số liệu theo tháng</summary>
                <table class="table table-sm data-table mb-0">
                    <caption class="visually-hidden">Lượt mượn và trả theo tháng, dữ liệu mẫu</caption>
                    <thead><tr><th scope="col">Tháng</th><th scope="col">Mượn</th><th scope="col">Trả</th></tr></thead>
                    <tbody>
                        <?php foreach ($activity['months'] as $index => $month): ?>
                            <tr>
                                <th scope="row"><?= e($month) ?></th>
                                <td><?= e($activity['borrowed'][$index]) ?></td>
                                <td><?= e($activity['returned'][$index]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="surface chart-card h-100" aria-labelledby="status-title">
            <div class="section-heading">
                <div>
                    <h2 id="status-title">Tình trạng thiết bị</h2>
                    <p>Số lượng thiết bị theo trạng thái</p>
                </div>
                <span class="section-icon tone-blue"><i class="bi bi-pie-chart" aria-hidden="true"></i></span>
            </div>
            <div class="status-plot" data-plot>
                <canvas id="status-chart" aria-hidden="true"
                        data-chart="<?= e(json_encode($statusChart, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"></canvas>
                <div class="status-total">
                    <strong><?= e($sample['total']) ?></strong>
                    <span>Tổng thiết bị</span>
                </div>
            </div>
            <ul class="list-unstyled status-legend mb-0">
                <?php foreach ($statuses as $status): ?>
                    <li>
                        <span><span class="legend-dot legend-<?= e($status['tone']) ?>" aria-hidden="true"></span> <?= e($status['label']) ?></span>
                        <strong><?= e($status['count']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>

<section class="surface recent-card" aria-labelledby="recent-title">
    <div class="section-heading">
        <div>
            <h2 id="recent-title">Mượn trả gần đây</h2>
            <p>Phiếu mượn minh họa trong tháng 6/2026</p>
        </div>
        <span class="section-icon tone-blue"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
    </div>
    <div class="table-responsive" tabindex="0" role="region" aria-label="Bảng phiếu mượn mẫu">
        <table class="table data-table mb-0">
            <caption class="visually-hidden">Danh sách phiếu mượn, dữ liệu mẫu</caption>
            <thead>
                <tr>
                    <th scope="col">Mã phiếu</th>
                    <th scope="col">Thiết bị</th>
                    <th scope="col">Tổ chuyên môn</th>
                    <th scope="col">Ngày mượn</th>
                    <th scope="col">Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sample['recent'] as $record): ?>
                    <tr>
                        <th scope="row"><?= e($record['code']) ?></th>
                        <td><?= e($record['equipment']) ?></td>
                        <td><?= e($record['group']) ?></td>
                        <td><?= e($record['date']) ?></td>
                        <td><span class="record-status tone-<?= e($record['tone']) ?>"><?= e($record['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
