<?php
$dashboardActive = ($page['section'] ?? '') === 'dashboard';
$usersActive = ($page['section'] ?? '') === 'users';
$showUsers = $currentUser !== null && $currentUser['MaDinhDanh'] === App\Models\User::ADMIN
    && (int) $currentUser['BatBuocDoiMatKhau'] === 0;
$inventoryReady = $currentUser !== null && (int) $currentUser['BatBuocDoiMatKhau'] === 0;
$inventoryLinks = ['equipment' => 'Danh sách trang thiết bị'];
if (App\Core\Auth::canManageEquipment($currentUser)) {
    $inventoryLinks += ['categories' => 'Danh mục thiết bị', 'rooms' => 'Quản lý phòng học', 'intakes' => 'Nhập trang thiết bị'];
}
$loanLinks = App\Core\Auth::isTeacher($currentUser) ? ['loan-create' => 'Đăng ký mượn thiết bị'] : [];
$loanLinks += ['loans' => 'Danh sách yêu cầu mượn'];
if (App\Core\Auth::canManageEquipment($currentUser)) {
    $loanLinks += ['loans-active' => 'Thiết bị đang mượn', 'loans-overdue' => 'Thiết bị quá hạn'];
}
$loanLinks += ['loans-history' => 'Lịch sử mượn trả'];
$maintenanceLinks = ['maintenance-report' => 'Báo cáo hư hỏng', 'maintenance' => 'Danh sách yêu cầu sửa chữa'];
if (App\Core\Auth::canManageEquipment($currentUser)) {
    $maintenanceLinks += ['maintenance-tickets' => 'Quản lý phiếu bảo trì', 'maintenance-history' => 'Lịch sử bảo trì'];
}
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
        <a class="sidebar-link<?= $dashboardActive ? ' sidebar-link-current' : '' ?>" href="<?= e(route_url('dashboard')) ?>"
           <?= $dashboardActive ? 'aria-current="page"' : '' ?>>
            <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i>
            <span>Bảng điều khiển</span>
        </a>

        <p class="sidebar-label">Nghiệp vụ</p>
        <ul class="list-unstyled mb-0">
            <?php if ($showUsers): ?>
                <li>
                    <a class="sidebar-link<?= $usersActive ? ' sidebar-link-current' : '' ?>" href="<?= e(route_url('users')) ?>"
                       <?= $usersActive ? 'aria-current="page"' : '' ?>>
                        <i class="bi bi-people" aria-hidden="true"></i><span>Quản lý người dùng</span>
                    </a>
                </li>
            <?php endif; ?>
            <?php if ($inventoryReady): ?>
                <li>
                    <div class="sidebar-link">
                        <i class="bi bi-box-seam" aria-hidden="true"></i><span>Quản lý trang thiết bị</span>
                    </div>
                    <ul class="list-unstyled ms-3 mb-2">
                        <?php foreach ($inventoryLinks as $route => $label): ?>
                            <?php $activeInventoryLink = ($page['nav'] ?? '') === $route; ?>
                            <li>
                                <a class="sidebar-link py-1<?= $activeInventoryLink ? ' sidebar-link-current' : '' ?>"
                                   href="<?= e(route_url($route)) ?>" <?= $activeInventoryLink ? 'aria-current="page"' : '' ?>>
                                    <?= e($label) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php endif; ?>
            <?php if ($inventoryReady): ?>
                <li>
                    <div class="sidebar-link">
                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i><span>Quản lý mượn trả</span>
                    </div>
                    <ul class="list-unstyled ms-3 mb-2">
                        <?php foreach ($loanLinks as $route => $label): ?>
                            <?php $activeLoanLink = ($page['nav'] ?? '') === $route; ?>
                            <li>
                                <a class="sidebar-link py-1<?= $activeLoanLink ? ' sidebar-link-current' : '' ?>"
                                   href="<?= e(route_url($route)) ?>" <?= $activeLoanLink ? 'aria-current="page"' : '' ?>>
                                    <?= e($label) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php endif; ?>
            <?php if ($inventoryReady): ?>
                <li>
                    <div class="sidebar-link"><i class="bi bi-tools" aria-hidden="true"></i><span>Bảo trì và sửa chữa</span></div>
                    <ul class="list-unstyled ms-3 mb-2">
                        <?php foreach ($maintenanceLinks as $route => $label): ?>
                            <?php $active = ($page['nav'] ?? '') === $route; ?>
                            <li><a class="sidebar-link py-1<?= $active ? ' sidebar-link-current' : '' ?>"
                                   href="<?= e(route_url($route)) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php endif; ?>
            <?php if ($inventoryReady && App\Core\Auth::canManageEquipment($currentUser)): ?>
                <li>
                    <div class="sidebar-link"><i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Báo cáo và thống kê</span></div>
                    <ul class="list-unstyled ms-3 mb-2">
                        <?php foreach (App\Support\ReportFilters::TITLES as $type => $label): ?>
                            <?php $activeReport = ($page['section'] ?? '') === 'reports' && $page['type'] === $type; ?>
                            <li><a class="sidebar-link py-1<?= $activeReport ? ' sidebar-link-current' : '' ?>"
                                href="<?= e(route_url('reports', ['type' => $type])) ?>" <?= $activeReport ? 'aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
