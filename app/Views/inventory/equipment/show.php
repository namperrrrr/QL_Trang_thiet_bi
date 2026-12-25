<?php
use App\Models\Equipment;
use App\Support\InventoryPage;

$device = $page['device'];
$id = ['id' => $device['MaThietBi']];
$status = Equipment::STATUSES[$device['TinhTrang']];
$facts = [
    'Danh mục' => $device['TenLoai'],
    'Phòng học' => $device['KyHieuPhong'] . ' · ' . $device['TenPhong'],
    'Thương hiệu' => $device['ThuongHieu'],
    'Model' => $device['Model'],
    'Số serial' => $device['SoSerial'],
    'Cho phép mượn' => (int) $device['ChoPhepMuon'] === 1 ? 'Có' : 'Không',
];
?>
<div class="mb-4">
    <a href="<?= e(route_url('equipment')) ?>" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Danh sách trang thiết bị</a>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-2">
        <h1 class="h3 fw-bold mb-0 text-break"><?= e($device['TenThietBi']) ?></h1>
        <?php if ($page['manageable']): ?>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn btn-primary" href="<?= e(route_url('equipment-edit', $id)) ?>">Sửa hồ sơ</a>
                <?php if (in_array($device['TinhTrang'], Equipment::MANUAL_STATUSES, true)): ?>
                    <form method="post" action="<?= e(route_url('equipment-stop')) ?>" data-confirm="Bạn muốn ngừng sử dụng thiết bị này?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= e($device['MaThietBi']) ?>">
                        <button class="btn btn-outline-danger" type="submit">Ngừng sử dụng</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php elseif (App\Core\Auth::isTeacher($currentUser) && (int) $device['ChoPhepMuon'] === 1
            && in_array($device['TinhTrang'], [Equipment::READY, Equipment::BORROWED], true)): ?>
            <a class="btn btn-primary" href="<?= e(route_url('loan-create', ['device' => $device['MaThietBi']])) ?>">Đăng ký mượn</a>
        <?php endif; ?>
    </div>
</div>
<article class="surface p-4">
    <div class="row g-4">
        <div class="col-md-4 col-xl-3">
            <?php if ($device['HinhAnh'] !== null): ?>
                <img class="inventory-device-image" src="<?= e(route_url('equipment-image', $id)) ?>" alt="<?= e($device['TenThietBi']) ?>">
            <?php else: ?>
                <div class="inventory-device-image inventory-placeholder">
                    <i class="bi bi-box-seam fs-2" aria-hidden="true"></i><span class="visually-hidden">Chưa có hình ảnh</span>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <span class="fw-semibold text-break"><?= e($device['MaQuanLy']) ?></span>
                <span class="record-status tone-<?= e($status['tone']) ?>"><?= e($status['label']) ?></span>
            </div>
            <dl class="row mb-0">
                <?php foreach ($facts as $label => $value): ?>
                    <dt class="col-sm-5 col-xl-4"><?= e($label) ?></dt><dd class="col-sm-7 col-xl-8 text-break"><?= e($value ?? '—') ?></dd>
                <?php endforeach; ?>
            </dl>
        </div>
    </div>
    <?php if ($page['manageable']): ?>
        <hr class="my-4">
        <h2 class="h5 fw-bold mb-3">Thông tin nội bộ</h2>
        <dl class="row mb-0">
            <dt class="col-sm-4">Ngày nhập</dt><dd class="col-sm-8"><?= e($device['NgayNhap'] ?? '—') ?></dd>
            <dt class="col-sm-4">Nguyên giá</dt><dd class="col-sm-8"><?= e(InventoryPage::money($device['NguyenGia'])) ?></dd>
            <dt class="col-sm-4">Nguồn kinh phí</dt><dd class="col-sm-8 text-break"><?= e($device['NguonKinhPhi'] ?? '—') ?></dd>
            <dt class="col-sm-4">Ghi chú nội bộ</dt><dd class="col-sm-8 text-break"><?= e($device['GhiChu'] ?? '—') ?></dd>
        </dl>
    <?php endif; ?>
</article>
<?php if ($device['TinhTrang'] !== Equipment::STOPPED): ?>
    <a class="btn btn-outline-primary mt-3" href="<?= e(route_url('maintenance-report', ['device' => $device['MaThietBi']])) ?>">Báo cáo hư hỏng</a>
<?php endif; ?>
<?php if ($page['manageable']): ?>
    <section class="surface p-4 mt-4">
        <div class="d-flex justify-content-between gap-3 flex-wrap mb-3">
            <h2 class="h5 fw-bold">Lịch sử bảo trì</h2>
            <a href="<?= e(route_url('maintenance-history', ['device' => $device['MaThietBi']])) ?>">Xem tất cả (<?= e($page['history']['total']) ?>)</a>
        </div>
        <?php $records = $page['history']['rows']; require $views . '/maintenance/summary.php'; ?>
    </section>
<?php endif; ?>
