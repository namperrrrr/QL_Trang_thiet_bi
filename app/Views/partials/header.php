<header class="app-header">
    <div class="app-header-inner">
        <div class="app-header-context">
            <button class="btn menu-toggle d-lg-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#app-sidebar" aria-controls="app-sidebar" aria-label="Mở menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <div class="header-location"><i class="bi bi-house-door" aria-hidden="true"></i><span>Tổng quan</span></div>
        </div>
        <a class="btn header-login" href="<?= e(route_url('login')) ?>">
            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Đăng nhập
        </a>
    </div>
</header>
