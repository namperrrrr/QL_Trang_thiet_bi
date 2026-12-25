<?php
use App\Models\Equipment;
use App\Support\LoanTime;

$editing = $page['id'] !== null;
$values = $page['values'];
$submitTo = $editing ? route_url('loan-edit', ['id' => $page['id']]) : route_url('loan-create');
?>
<div class="mb-4">
    <a class="small text-decoration-none" href="<?= e(route_url('loans')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Danh sách yêu cầu mượn</a>
    <h1 class="h3 fw-bold mt-2 mb-0"><?= e($page['title']) ?></h1>
</div>
<?php require $views . '/partials/form-errors.php'; ?>
<form method="post" action="<?= e($submitTo) ?>" data-loan-form data-picker-url="<?= e(route_url('loan-picker')) ?>"
      data-image-url="<?= e(route_url('equipment-image')) ?>">
    <?= csrf_field() ?>
    <section class="surface p-4 mb-4" aria-labelledby="loan-schedule-title">
        <h2 class="h5 fw-bold mb-3" id="loan-schedule-title">Thông tin mượn</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="loan-borrower">Người đăng ký</label>
                <input class="form-control" id="loan-borrower" value="<?= e($page['borrower']) ?>" readonly>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="loan-start">Mượn dự kiến</label>
                <input class="form-control" id="loan-start" name="start" type="datetime-local" min="<?= e($page['earliest']) ?>"
                       value="<?= e($values['startText'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="loan-end">Trả dự kiến</label>
                <input class="form-control" id="loan-end" name="end" type="datetime-local" min="<?= e($page['earliest']) ?>"
                       value="<?= e($values['endText'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="loan-purpose">Mục đích mượn</label>
                <textarea class="form-control" id="loan-purpose" name="purpose" maxlength="500" rows="3" required><?= e($values['purpose'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="loan-notes">Ghi chú</label>
                <textarea class="form-control" id="loan-notes" name="notes" maxlength="500" rows="3"><?= e($values['notes'] ?? '') ?></textarea>
            </div>
        </div>
        <p class="form-text mb-0 mt-3">Thời gian hiển thị theo giờ Việt Nam (UTC+7).</p>
    </section>
    <div class="row g-4">
        <div class="col-lg-7">
            <section class="surface p-3 p-xl-4 h-100" aria-labelledby="loan-picker-title">
                <h2 class="h5 fw-bold" id="loan-picker-title">Tìm thiết bị</h2>
                <label class="visually-hidden" for="loan-picker-search">Tên thiết bị hoặc mã quản lý</label>
                <div class="input-group mb-3">
                    <input class="form-control" id="loan-picker-search" type="search" maxlength="100"
                           placeholder="Tên thiết bị hoặc mã quản lý" data-picker-search>
                    <button class="btn btn-outline-primary" type="button" data-picker-submit>Tìm</button>
                </div>
                <p class="small text-secondary" data-picker-message role="status">Đang tải thiết bị…</p>
                <ul class="list-unstyled mb-0" data-picker-results></ul>
                <div class="justify-content-end gap-2 mt-3" data-picker-pages hidden>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-picker-prev>Trước</button>
                    <span class="small align-self-center" data-picker-page></span>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-picker-next>Sau</button>
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="surface p-3 p-xl-4" aria-labelledby="loan-selection-title">
                <h2 class="h5 fw-bold" id="loan-selection-title">Thiết bị đã chọn <span class="small text-secondary" data-selection-count>(<?= e(count($page['selected'])) ?>)</span></h2>
                <p class="small text-secondary" data-selection-empty <?= $page['selected'] === [] ? '' : 'hidden' ?>>Chưa chọn thiết bị.</p>
                <ul class="list-unstyled mb-0" data-selection>
                    <?php foreach ($page['selected'] as $device): ?>
                        <li class="loan-picker-row" data-selection-id="<?= e($device['MaThietBi']) ?>">
                            <div class="flex-grow-1">
                                <strong class="d-block text-break"><?= e($device['TenThietBi']) ?></strong>
                                <span class="small text-secondary"><?= e($device['MaQuanLy'] . ' · ' . $device['KyHieuPhong']) ?></span>
                                <?php if ($device['TinhTrang'] === Equipment::BORROWED && $device['TraDuKien'] !== null): ?>
                                    <span class="d-block small text-secondary">Dự kiến sẵn sàng sau <?= e(LoanTime::display($device['TraDuKien'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="devices[]" value="<?= e($device['MaThietBi']) ?>">
                            <button class="btn btn-sm btn-outline-secondary flex-shrink-0" type="button" data-remove-device>Bỏ chọn</button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <div class="mt-3 d-flex gap-2">
                <input type="hidden" name="complete" value="1">
                <button class="btn btn-primary" type="submit"><?= $editing ? 'Lưu thay đổi' : 'Gửi yêu cầu mượn' ?></button>
                <a class="btn btn-outline-secondary" href="<?= e($editing ? route_url('loan-show', ['id' => $page['id']]) : route_url('loans')) ?>">Quay lại</a>
            </div>
        </div>
    </div>
</form>
