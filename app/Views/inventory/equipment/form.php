<?php
use App\Models\Equipment;

$device = $page['device'];
$editing = $device !== null;
$values = $page['values'];
$lineIndex = null;
$disableLending = $editing && $device['TinhTrang'] === Equipment::STOPPED;
$action = $editing ? route_url('equipment-edit', ['id' => $device['MaThietBi']]) : route_url('equipment-create');
?>
<div class="mb-4">
    <a href="<?= e(route_url('equipment')) ?>" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Danh sách trang thiết bị</a>
    <h1 class="h3 mt-2 fw-bold"><?= e($page['title']) ?></h1>
    <?php if (!$editing): ?>
        <p class="text-secondary mb-0">Dành cho thiết bị nhà trường đã sở hữu. Thiết bị mới được ghi nhận qua <a href="<?= e(route_url('intakes')) ?>">phiếu nhập</a>.</p>
    <?php endif; ?>
</div>
<section class="surface p-4 inventory-form">
    <?php require $views . '/partials/form-errors.php'; ?>
    <?php if (!in_array(1, array_map('intval', array_column($page['rooms'], 'TrangThai')), true) && !$editing): ?>
        <div class="alert alert-info">Cần có <a href="<?= e(route_url('rooms-form')) ?>">phòng đang sử dụng</a> để đăng ký thiết bị.</div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= e($action) ?>">
        <?= csrf_field() ?>
        <?php require $views . '/inventory/partials/physical-fields.php'; ?>
        <div class="row g-3 my-1">
            <div class="col-sm-4">
                <label class="form-label" for="equipment-date">Ngày nhập</label>
                <input class="form-control" type="date" id="equipment-date" name="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($values['date'] ?? '') ?>">
            </div>
            <div class="col-sm-4">
                <label class="form-label" for="equipment-funding">Nguồn kinh phí</label>
                <input class="form-control" id="equipment-funding" name="funding" maxlength="150" value="<?= e($values['funding'] ?? '') ?>">
            </div>
            <div class="col-sm-4">
                <label class="form-label" for="equipment-status">Tình trạng</label>
                <?php if ($editing && !in_array($device['TinhTrang'], Equipment::MANUAL_STATUSES, true)): ?>
                    <input class="form-control" id="equipment-status" value="<?= e(Equipment::STATUSES[$device['TinhTrang']]['label']) ?>" readonly>
                <?php else: ?>
                    <select class="form-select" id="equipment-status" name="status" required>
                        <?php foreach (Equipment::MANUAL_STATUSES as $status): ?>
                            <option value="<?= e($status) ?>" <?= ($values['status'] ?? '') === $status ? 'selected' : '' ?>>
                                <?= e(Equipment::STATUSES[$status]['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
        </div>
        <div class="mt-3 mb-4">
            <label class="form-label" for="equipment-image">Hình ảnh</label>
            <input class="form-control" type="file" id="equipment-image" name="image"
                   accept="image/jpeg,image/png,image/webp" aria-describedby="equipment-image-help">
            <div class="form-text" id="equipment-image-help">Ảnh JPG, PNG hoặc WebP, tối đa 2 MB và 4096 × 4096 pixel.</div>
        </div>
        <button class="btn btn-primary" type="submit">Lưu hồ sơ</button>
        <a class="btn btn-outline-secondary ms-2" href="<?= e($editing ? route_url('equipment-show', ['id' => $device['MaThietBi']]) : route_url('equipment')) ?>">Hủy</a>
    </form>
</section>
