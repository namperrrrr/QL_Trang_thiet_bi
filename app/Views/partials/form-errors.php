<?php if (($page['errors'] ?? []) !== []): ?>
    <div class="alert alert-danger" role="alert">
        <p class="fw-semibold mb-1">Vui lòng kiểm tra lại thông tin.</p>
        <ul class="mb-0">
            <?php foreach ($page['errors'] as $validationError): ?>
                <li><?= e($validationError) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
