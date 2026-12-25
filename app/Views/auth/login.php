<div class="login-panel surface">
    <div class="login-identity">
        <?php require $views . '/partials/brand.php'; ?>
        <p>Hệ thống quản lý<br>trang thiết bị</p>
    </div>
    <section class="login-content" aria-labelledby="login-title">
        <h1 id="login-title">Đăng nhập</h1>
        <p class="login-note" id="login-note">
            Đây là giao diện xem trước. Vui lòng chỉ dùng thông tin mẫu.
        </p>

        <form method="post" action="<?= e(route_url('login')) ?>" autocomplete="off" aria-describedby="login-note">
            <div class="mb-3">
                <label class="form-label" for="username">Tên đăng nhập</label>
                <input class="form-control" id="username" type="text" placeholder="Nhập tên đăng nhập"
                       autocomplete="off" autocapitalize="off" spellcheck="false">
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Mật khẩu</label>
                <div class="input-group">
                    <input class="form-control" id="password" type="password" placeholder="Nhập mật khẩu" autocomplete="off">
                    <button type="button" class="btn password-toggle" aria-label="Hiện mật khẩu"
                            aria-controls="password" aria-pressed="false" data-password-toggle>
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <button class="btn btn-primary w-100 login-submit" type="submit" disabled>Đăng nhập</button>
        </form>
        <a class="back-link" href="<?= e(route_url('dashboard')) ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Về bảng điều khiển
        </a>
    </section>
</div>
