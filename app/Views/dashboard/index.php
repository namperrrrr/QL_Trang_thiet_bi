<?php
use App\Models\Equipment;

$metrics = $page['metrics'];
$categories = $page['categories'];
$total = $metrics[0]['count'];
$statuses = array_slice($metrics, 1);
$statusChart = [
    'labels' => array_column($statuses, 'label'),
    'counts' => array_column($statuses, 'count'),
    'colors' => array_column($statuses, 'color'),
];
$categoryChart = ['labels' => array_column($categories, 'TenLoai'), 'counts' => array_column($categories, 'n')];
?>
<section class="dashboard-hero" aria-labelledby="dashboard-title">
    <div>
        <p class="hero-school">Trường THPT Tân Trào</p>
        <h1 id="dashboard-title">Bảng điều khiển</h1>
        <p class="hero-description">Theo dõi tình trạng trang thiết bị của nhà trường.</p>
    </div>
    <a class="btn btn-light btn-sm flex-shrink-0" href="<?= e(route_url('equipment')) ?>">Xem thiết bị</a>
</section>

<?php require $views . '/inventory/partials/metrics.php'; ?>

<div class="row g-3 g-xl-4 charts-row">
    <div class="col-lg-7">
        <section class="surface chart-card h-100" aria-labelledby="category-title">
            <div class="section-heading">
                <div>
                    <h2 id="category-title">Thiết bị theo danh mục</h2>
                    <p>Tối đa 8 danh mục có nhiều thiết bị nhất</p>
                </div>
                <span class="section-icon tone-blue"><i class="bi bi-bar-chart-line" aria-hidden="true"></i></span>
            </div>
            <?php if ($categories === []): ?>
                <p class="text-secondary my-4">Chưa có thiết bị để tổng hợp theo danh mục.</p>
            <?php else: ?>
                <div class="activity-plot mt-3" data-plot>
                    <canvas id="category-chart" aria-hidden="true"
                            data-chart="<?= e(json_encode($categoryChart, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"></canvas>
                    <p class="chart-fallback" data-chart-fallback>Biểu đồ chưa hiển thị. Xem số liệu trong bảng bên dưới.</p>
                </div>
                <details class="chart-details">
                    <summary>Xem số liệu theo danh mục</summary>
                    <table class="table table-sm data-table mb-0">
                        <caption class="visually-hidden">Số lượng thiết bị theo danh mục</caption>
                        <thead><tr><th scope="col">Danh mục</th><th scope="col">Thiết bị</th></tr></thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                                <tr><th scope="row"><?= e($category['TenLoai']) ?></th><td><?= e($category['n']) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
            <?php endif; ?>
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
                <?php if ($total > 0): ?>
                    <canvas id="status-chart" aria-hidden="true"
                            data-chart="<?= e(json_encode($statusChart, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"></canvas>
                <?php endif; ?>
                <div class="status-total"><strong><?= e($total) ?></strong><span>Tổng thiết bị</span></div>
            </div>
            <ul class="list-unstyled status-legend mb-0">
                <?php foreach ($statuses as $status): ?>
                    <li>
                        <span><span class="legend-dot" style="background-color: <?= e($status['color']) ?>" aria-hidden="true"></span> <?= e($status['label']) ?></span>
                        <strong><?= e($status['count']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>

<section class="surface recent-card" aria-labelledby="recent-title">
    <div class="section-heading">
        <h2 id="recent-title">Hồ sơ thiết bị mới ghi nhận</h2>
        <span class="section-icon tone-blue"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
    </div>
    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="recent-title">
        <table class="table data-table mb-0">
            <thead><tr>
                <th scope="col">Mã quản lý</th><th scope="col">Thiết bị</th><th scope="col">Danh mục</th>
                <th scope="col">Phòng học</th><th scope="col">Tình trạng</th>
            </tr></thead>
            <tbody>
                <?php foreach ($page['recent'] as $record): ?>
                    <?php $status = Equipment::STATUSES[$record['TinhTrang']]; ?>
                    <tr>
                        <th scope="row">
                            <a href="<?= e(route_url('equipment-show', ['id' => $record['MaThietBi']])) ?>"><?= e($record['MaQuanLy']) ?></a>
                        </th>
                        <td><?= e($record['TenThietBi']) ?></td>
                        <td><?= e($record['TenLoai']) ?></td>
                        <td><?= e($record['KyHieuPhong']) ?></td>
                        <td><span class="record-status tone-<?= e($status['tone']) ?>"><?= e($status['label']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($page['recent'] === []): ?>
                    <tr><td colspan="5" class="text-center text-secondary py-4">Chưa có hồ sơ thiết bị.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="surface p-4 mt-4">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Bảo trì và sửa chữa</h2>
        <a href="<?= e(route_url('maintenance')) ?>">Xem danh sách</a>
    </div>
    <?php require $views . '/maintenance/metrics.php'; ?>
    <h3 class="h6 fw-bold">Yêu cầu sửa chữa gần đây</h3>
    <?php $records = $page['maintenanceRecent']; require $views . '/maintenance/summary.php'; ?>
</section>
