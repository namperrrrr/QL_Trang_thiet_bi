<?php $values = $page['values']; $room = $page['room']; $route = $page['nav']; ?>
<div class="mb-4">
    <a href="<?= e(route_url($route)) ?>" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về danh sách</a>
    <h1 class="h3 mt-2 fw-bold"><?= e($page['title']) ?></h1>
</div>
<section class="surface p-4 inventory-form">
    <?php require $views . '/partials/form-errors.php'; ?>
    <form method="post" action="<?= e(route_url($route . '-form', $page['id'] === null ? [] : ['id' => $page['id']])) ?>">
        <?= csrf_field() ?>
        <div class="row g-3 mb-3">
            <div class="<?= $room ? 'col-sm-8' : 'col-12' ?>">
                <label class="form-label" for="directory-name"><?= $room ? 'Tên phòng' : 'Tên danh mục' ?></label>
                <input class="form-control" id="directory-name" name="name" maxlength="100" value="<?= e($values['name'] ?? '') ?>" required>
            </div>
            <?php if ($room): ?>
                <div class="col-sm-4">
                    <label class="form-label" for="directory-code">Ký hiệu phòng</label>
                    <input class="form-control" id="directory-code" name="code" maxlength="30" value="<?= e($values['code'] ?? '') ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="directory-type">Loại phòng</label>
                    <select class="form-select" id="directory-type" name="type" required>
                        <option value="">Chọn loại phòng</option>
                        <?php foreach (App\Models\InventoryDirectory::ROOM_TYPES as $code => $name): ?>
                            <option value="<?= e($code) ?>" <?= ($values['type'] ?? '') === $code ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="directory-location">Vị trí</label>
                    <input class="form-control" id="directory-location" name="location" maxlength="150" value="<?= e($values['location'] ?? '') ?>">
                </div>
            <?php endif; ?>
        </div>
        <div class="mb-4">
            <label class="form-label" for="directory-notes"><?= $room ? 'Ghi chú' : 'Mô tả' ?></label>
            <textarea class="form-control" id="directory-notes" name="notes" maxlength="255" rows="3"><?= e($values['notes'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Lưu thông tin</button>
        <a href="<?= e(route_url($route)) ?>" class="btn btn-outline-secondary ms-2">Hủy</a>
    </form>
</section>
