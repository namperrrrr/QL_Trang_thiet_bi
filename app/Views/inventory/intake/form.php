<?php
$editing = $page['id'] !== null;
$action = $editing ? route_url('intake-edit', ['id' => $page['id']]) : route_url('intake-create');
$values = $page['values'];
?>
<div class="mb-4">
    <a href="<?= e(route_url('intakes')) ?>" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Danh sách phiếu nhập</a>
    <h1 class="h3 mt-2 fw-bold"><?= e($page['title']) ?></h1>
</div>
<?php require $views . '/partials/form-errors.php'; ?>
<form method="post" action="<?= e($action) ?>" data-intake-form>
    <?= csrf_field() ?>
    <section class="surface p-4 mb-4" aria-labelledby="intake-info-title">
        <h2 class="h5 fw-bold mb-3" id="intake-info-title">Thông tin phiếu</h2>
        <div class="row g-3">
            <div class="col-sm-6 col-xl-3">
                <label class="form-label" for="receipt-number">Số phiếu</label>
                <input class="form-control" id="receipt-number" name="number" maxlength="50" value="<?= e($values['number'] ?? '') ?>" required>
            </div>
            <div class="col-sm-6 col-xl-3">
                <label class="form-label" for="receipt-date">Ngày nhập</label>
                <input class="form-control" id="receipt-date" name="date" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($values['date'] ?? '') ?>" required>
            </div>
            <div class="col-sm-6 col-xl-3">
                <label class="form-label" for="receipt-supplier">Nhà cung cấp</label>
                <input class="form-control" id="receipt-supplier" name="supplier" maxlength="150" value="<?= e($values['supplier'] ?? '') ?>" required>
            </div>
            <div class="col-sm-6 col-xl-3">
                <label class="form-label" for="receipt-funding">Nguồn kinh phí</label>
                <input class="form-control" id="receipt-funding" name="funding" maxlength="150" value="<?= e($values['funding'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="receipt-notes">Ghi chú phiếu</label>
                <textarea class="form-control" id="receipt-notes" name="notes" maxlength="255" rows="2"><?= e($values['notes'] ?? '') ?></textarea>
            </div>
        </div>
    </section>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Thiết bị trong phiếu</h2>
            <p class="small text-secondary mb-0">Mỗi dòng dành cho một thiết bị vật lý có mã quản lý riêng.</p>
        </div>
        <button type="button" class="btn btn-outline-primary" data-add-line><i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm thiết bị</button>
    </div>
    <?php if (!in_array(1, array_map('intval', array_column($page['rooms'], 'TrangThai')), true)): ?>
        <div class="alert alert-info">Cần có <a href="<?= e(route_url('rooms-form')) ?>">phòng đang sử dụng</a> để thêm thiết bị vào phiếu.</div>
    <?php endif; ?>
    <div class="d-grid gap-3" data-intake-lines>
        <?php foreach ($page['rows'] as $lineIndex => $values): ?>
            <?php require $views . '/inventory/intake/line.php'; ?>
        <?php endforeach; ?>
    </div>
    <p class="text-secondary mt-3" data-intake-empty <?= $page['rows'] === [] ? '' : 'hidden' ?>>Phiếu chưa có dòng thiết bị.</p>
    <div class="surface p-3 mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span data-line-count><?= e(count($page['rows'])) ?> thiết bị</span>
        <strong data-line-total aria-label="Tổng giá trị phiếu">0 ₫</strong>
    </div>
    <template data-line-template>
        <?php $lineIndex = '__ROW__'; $values = []; require $views . '/inventory/intake/line.php'; ?>
    </template>
    <input type="hidden" name="complete" value="1">
    <div class="mt-4">
        <button class="btn btn-primary" type="submit">Lưu bản nháp</button>
        <a class="btn btn-outline-secondary ms-2" href="<?= e($editing ? route_url('intake-show', ['id' => $page['id']]) : route_url('intakes')) ?>">Quay lại</a>
    </div>
</form>
