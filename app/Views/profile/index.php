<?php $member = $page['member']; ?>
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <h1 class="h3 fw-bold mb-0">Thông tin cá nhân</h1>
    <a class="btn header-login" href="<?= e(route_url('password')) ?>">
        <i class="bi bi-key" aria-hidden="true"></i> Đổi mật khẩu
    </a>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <section class="surface p-4" aria-labelledby="profile-name">
            <?php if (App\Support\Avatar::locate($member['AnhDaiDien']) !== null): ?>
                <img class="rounded-circle object-fit-cover border mb-3" src="<?= e(route_url('avatar')) ?>"
                     width="80" height="80" alt="Ảnh đại diện">
            <?php else: ?>
                <i class="bi bi-person-circle fs-1 text-primary" aria-hidden="true"></i>
            <?php endif; ?>
            <h2 class="h5 fw-bold text-break" id="profile-name"><?= e($member['HoTen']) ?></h2>
            <dl class="mb-0">
                <dt>Tên đăng nhập</dt><dd class="text-break"><?= e($member['TenDangNhap']) ?></dd>
                <dt>Vai trò</dt><dd><?= e($member['TenVaiTro']) ?></dd>
                <dt>Tổ chuyên môn</dt><dd><?= e($member['ToChuyenMon'] ?? '—') ?></dd>
                <dt>Trạng thái</dt><dd class="mb-0"><span class="record-status tone-green">Đang hoạt động</span></dd>
            </dl>
        </section>
    </div>
    <div class="col-lg-8">
        <section class="surface p-4" aria-labelledby="profile-edit">
            <h2 class="h5 fw-bold mb-3" id="profile-edit">Cập nhật hồ sơ</h2>
            <?php require $views . '/partials/form-errors.php'; ?>
            <form method="post" enctype="multipart/form-data" action="<?= e(route_url('profile')) ?>">
                <?= csrf_field() ?>
                <?php require $views . '/partials/account-contact-fields.php'; ?>
                <div class="mb-4">
                    <label class="form-label" for="avatar-upload">Ảnh đại diện</label>
                    <input class="form-control" id="avatar-upload" name="avatar" type="file"
                           accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help">
                    <div class="form-text" id="avatar-help">JPG, PNG hoặc WebP, tối đa 2 MB và 4096 × 4096 pixel.</div>
                </div>
                <button class="btn btn-primary" type="submit">Lưu thông tin</button>
            </form>
        </section>
    </div>
</div>
