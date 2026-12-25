<section class="surface p-4 w-100" style="max-width: 38rem" aria-labelledby="temporary-title">
    <h1 class="h4 fw-bold mb-3" id="temporary-title"><?= e($page['title']) ?></h1>
    <p>Mật khẩu tạm thời chỉ hiển thị trong lần này. Hãy chuyển riêng cho chủ tài khoản.</p>
    <dl class="mb-4">
        <dt>Tên đăng nhập</dt><dd class="text-break"><?= e($page['username']) ?></dd>
        <dt>Mật khẩu tạm thời</dt><dd><code class="text-break user-select-all" data-temporary-password><?= e($page['password']) ?></code></dd>
    </dl>
    <a class="btn btn-primary" href="<?= e(route_url($page['signedOut'] ? 'login' : 'users')) ?>">
        <?= $page['signedOut'] ? 'Về trang đăng nhập' : 'Về danh sách tài khoản' ?>
    </a>
</section>
