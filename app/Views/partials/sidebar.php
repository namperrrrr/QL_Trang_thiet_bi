<?php
$modules = [
    ['icon' => 'bi-people', 'label' => 'Quản lý người dùng'],
    ['icon' => 'bi-box-seam', 'label' => 'Quản lý trang thiết bị'],
    ['icon' => 'bi-arrow-left-right', 'label' => 'Quản lý mượn trả'],
    ['icon' => 'bi-tools', 'label' => 'Bảo trì và sửa chữa'],
    ['icon' => 'bi-bar-chart-line', 'label' => 'Báo cáo và thống kê'],
];
?>
<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="app-sidebar" aria-labelledby="sidebar-title">
    <div class="sidebar-brand">
        <?php require $views . '/partials/brand.php'; ?>
        <button class="btn sidebar-close d-lg-none" type="button" data-bs-dismiss="offcanvas"
                data-bs-target="#app-sidebar" aria-label="Đóng menu">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    <nav class="sidebar-nav" aria-labelledby="sidebar-title">
        <h2 id="sidebar-title" class="visually-hidden">Điều hướng chính</h2>
        <a class="sidebar-link sidebar-link-current" href="<?= e(route_url('dashboard')) ?>" aria-current="page">
            <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i>
            <span>Bảng điều khiển</span>
        </a>

        <p class="sidebar-label">Nghiệp vụ</p>
        <ul class="list-unstyled mb-0">
            <?php foreach ($modules as $module): ?>
                <li>
                    <span class="sidebar-link sidebar-link-pending" role="link" aria-disabled="true">
                        <i class="bi <?= e($module['icon']) ?>" aria-hidden="true"></i>
                        <span><?= e($module['label']) ?></span>
                        <span class="visually-hidden"> (chưa triển khai)</span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</aside>
