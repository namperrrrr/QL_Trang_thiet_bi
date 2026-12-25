<div class="login-panel surface">
    <div class="login-identity">
        <?php require $views . '/partials/brand.php'; ?>
        <p>Hệ thống quản lý<br>trang thiết bị</p>
    </div>
    <section class="login-content" aria-labelledby="login-title">
        <h1 id="login-title">Đăng nhập</h1>
        <p class="login-note" id="login-note">
            Sử dụng tài khoản do nhà trường cấp.
        </p>
        <?php if ($page['error'] !== null): ?>
            <div class="alert alert-danger" role="alert"><?= e($page['error']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(route_url('login')) ?>" aria-describedby="login-note">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="username">Tên đăng nhập</label>
                <input class="form-control" id="username" name="username" type="text" placeholder="Nhập tên đăng nhập"
                       value="<?= e($page['username']) ?>" maxlength="50" required
                       autocomplete="username" autocapitalize="off" spellcheck="false">
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Mật khẩu</label>
                <div class="input-group">
                    <input class="form-control" id="password" name="password" type="password" placeholder="Nhập mật khẩu"
                           autocomplete="current-password" required>
                    <button type="button" class="btn password-toggle" aria-label="Hiện mật khẩu"
                            aria-controls="password" aria-pressed="false" data-password-toggle>
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <button class="btn btn-primary w-100 login-submit" type="submit">Đăng nhập</button>
        </form>
    </section>
</div>
