<header class="app-header">
    <div class="app-header-inner">
        <div class="app-header-context">
            <button class="btn menu-toggle d-lg-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#app-sidebar" aria-controls="app-sidebar" aria-label="Mở menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <div class="header-location">
                <i class="bi bi-house-door" aria-hidden="true"></i>
                <span><?= e(($page['section'] ?? '') === 'dashboard' ? 'Tổng quan' : $page['title']) ?></span>
            </div>
        </div>
        <?php if ($currentUser !== null): ?>
            <div class="dropdown">
                <button class="btn header-login dropdown-toggle" type="button" data-bs-toggle="dropdown"
                        aria-expanded="false" aria-label="Tài khoản <?= e($currentUser['HoTen']) ?>">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span><?= e($currentUser['TenVaiTro']) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text fw-semibold text-wrap"><?= e($currentUser['HoTen']) ?></span></li>
                    <?php if ((int) $currentUser['BatBuocDoiMatKhau'] === 0): ?>
                        <li><a class="dropdown-item" href="<?= e(route_url('profile')) ?>">Thông tin cá nhân</a></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item" href="<?= e(route_url('password')) ?>">Đổi mật khẩu</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="<?= e(route_url('logout')) ?>">
                            <?= csrf_field() ?>
                            <button class="dropdown-item" type="submit">Đăng xuất</button>
                        </form>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</header>
