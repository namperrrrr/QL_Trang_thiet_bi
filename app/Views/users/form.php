<?php
$editing = $page['id'] !== null;
$action = $editing ? route_url('user-edit', ['id' => $page['id']]) : route_url('user-create');
?>
<div class="mb-4">
    <a class="small text-decoration-none" href="<?= e(route_url('users')) ?>">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Danh sách tài khoản
    </a>
    <h1 class="h3 fw-bold mt-2 mb-0"><?= e($page['title']) ?></h1>
</div>
<div class="surface p-4 users-form">
    <?php require $views . '/partials/form-errors.php'; ?>
    <form method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?>
        <?php require $views . '/partials/account-contact-fields.php'; ?>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label" for="account-username">Tên đăng nhập</label>
                <input class="form-control" id="account-username" name="username" minlength="3" maxlength="50"
                       value="<?= e($page['values']['username'] ?? '') ?>" autocomplete="off" autocapitalize="off"
                       spellcheck="false" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="account-role">Vai trò</label>
                <select class="form-select" name="role" id="account-role" required>
                    <option value="">Chọn vai trò</option>
                    <?php foreach ($page['roles'] as $role): ?>
                        <option value="<?= e($role['MaVaiTro']) ?>"
                                <?= (int) $role['MaVaiTro'] === ($page['values']['role'] ?? null) ? 'selected' : '' ?>>
                            <?= e($role['TenVaiTro']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="account-group">Tổ chuyên môn</label>
            <input class="form-control" id="account-group" name="group" maxlength="100"
                   value="<?= e($page['values']['group'] ?? '') ?>">
        </div>
        <?php if (!$editing): ?>
            <p class="form-text mb-3">Hệ thống sẽ tạo mật khẩu tạm thời sau khi thêm tài khoản.</p>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= $editing ? 'Lưu thay đổi' : 'Thêm tài khoản' ?></button>
        <a class="btn btn-outline-secondary ms-2" href="<?= e(route_url('users')) ?>">Hủy</a>
    </form>
</div>
