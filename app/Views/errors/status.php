<section class="surface error-card" aria-labelledby="error-title">
    <p class="error-code"><?= e($page['status']) ?></p>
    <h1 id="error-title"><?= e($page['title']) ?></h1>
    <p><?= e($page['message']) ?></p>
    <a class="btn btn-primary" href="<?= e(route_url('dashboard')) ?>">Về bảng điều khiển</a>
</section>
