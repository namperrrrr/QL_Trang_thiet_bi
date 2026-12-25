<?php
$result = $page['result'];
$queryParams = array_filter($page['filters'], static fn (mixed $value): bool => $value !== null && $value !== '');
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
    <p class="mb-0 small text-secondary"><?= e($result['total']) ?> kết quả</p>
    <?php if ($result['pages'] > 1): ?>
        <nav aria-label="Phân trang">
            <ul class="pagination pagination-sm mb-0">
                <?php if ($result['page'] > 1): ?>
                    <li class="page-item"><a class="page-link" href="<?= e(route_url($page['nav'], $queryParams + ['page' => $result['page'] - 1])) ?>">Trước</a></li>
                <?php endif; ?>
                <li class="page-item active"><span class="page-link" aria-current="page"><?= e($result['page']) ?> / <?= e($result['pages']) ?></span></li>
                <?php if ($result['page'] < $result['pages']): ?>
                    <li class="page-item"><a class="page-link" href="<?= e(route_url($page['nav'], $queryParams + ['page' => $result['page'] + 1])) ?>">Sau</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
