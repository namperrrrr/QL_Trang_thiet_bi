<div class="row">
    <div class="col-lg-8 col-xl-6">
        <h1 class="h3 fw-bold mb-4">Đổi mật khẩu</h1>
        <?php if ($page['forced']): ?>
            <div class="alert alert-warning" role="status">Bạn cần đổi mật khẩu tạm thời để tiếp tục sử dụng hệ thống.</div>
        <?php endif; ?>
        <section class="surface p-4">
            <?php require $views . '/partials/form-errors.php'; ?>
            <form method="post" action="<?= e(route_url('password')) ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="current-password">Mật khẩu hiện tại</label>
                    <input class="form-control" id="current-password" name="current_password" type="password"
                           autocomplete="current-password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new-password">Mật khẩu mới</label>
                    <input class="form-control" id="new-password" name="new_password" type="password" minlength="12"
                           autocomplete="new-password" aria-describedby="password-help" required>
                    <div class="form-text" id="password-help">Ít nhất 12 ký tự, tối đa 72 byte.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="confirm-password">Xác nhận mật khẩu mới</label>
                    <input class="form-control" id="confirm-password" name="confirm_password" type="password"
                           autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary" type="submit">Lưu mật khẩu</button>
                <?php if (!$page['forced']): ?>
                    <a class="btn btn-outline-secondary ms-2" href="<?= e(route_url('profile')) ?>">Quay lại</a>
                <?php endif; ?>
            </form>
        </section>
    </div>
</div>
