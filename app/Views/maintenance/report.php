<?php
use App\Models\Equipment;
use App\Support\AccountInput;
use App\Support\LoanTime;

$device = $page['device'];
?>
<h1 class="h3 fw-bold mb-4">Báo cáo hư hỏng</h1>
<?php require $views . '/partials/form-errors.php'; ?>
<div class="row g-4">
    <div class="col-xl-5">
        <section class="surface p-4">
            <h2 class="h5 fw-bold">Chọn thiết bị</h2>
            <form method="get" action="index.php" class="d-flex gap-2 my-3">
                <input type="hidden" name="route" value="maintenance-report">
                <input type="search" name="q" class="form-control" aria-label="Tìm thiết bị" placeholder="Mã hoặc tên thiết bị" value="<?= e($page['filters']['q']) ?>" maxlength="100">
                <button class="btn btn-outline-primary">Tìm</button>
            </form>
            <ul class="list-group list-group-flush">
                <?php foreach ($page['result']['rows'] as $item): ?>
                    <li class="list-group-item px-0 d-flex gap-2 justify-content-between align-items-center">
                        <span><?= e($item['TenThietBi']) ?><small class="d-block text-secondary"><?= e($item['MaQuanLy']) ?> · <?= e($item['TenPhong']) ?></small></span>
                        <?php if ($item['TinhTrang'] !== Equipment::STOPPED): ?>
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(route_url('maintenance-report', $page['filters'] + ['device' => $item['MaThietBi'], 'page' => $page['result']['page']])) ?>#bao-cao">Chọn</a>
                        <?php else: ?><small>Ngừng sử dụng</small><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php require $views . '/inventory/partials/pager.php'; ?>
        </section>
    </div>
    <div class="col-xl-7">
        <section class="surface p-4" id="bao-cao">
            <h2 class="h5 fw-bold">Thông tin báo cáo</h2>
            <?php if ($device === null): ?>
                <p class="text-secondary mb-0">Chọn thiết bị trong danh sách để ghi nhận hư hỏng.</p>
            <?php else: ?>
                <div class="d-flex flex-wrap align-items-center gap-3 my-3">
                    <?php if ($device['HinhAnh'] !== null): ?>
                        <img width="96" class="rounded" src="<?= e(route_url('equipment-image', ['id' => $device['MaThietBi']])) ?>" alt="<?= e($device['TenThietBi']) ?>">
                    <?php else: ?><span class="text-secondary"><i class="bi bi-image"></i> Chưa có ảnh</span><?php endif; ?>
                    <div><strong><?= e($device['MaQuanLy'] . ' · ' . $device['TenThietBi']) ?></strong><br>
                        <?= e($device['TenLoai'] . ' · ' . $device['TenPhong']) ?><br><?= e(Equipment::STATUSES[$device['TinhTrang']]['label']) ?>
                    </div>
                </div>
                <p>Người báo cáo <strong><?= e($currentUser['HoTen']) ?></strong><br>Thời gian hiện tại <?= e(LoanTime::display(LoanTime::now())) ?>. Hệ thống ghi thời điểm gửi.</p>
                <form method="post" action="<?= e(route_url('maintenance-report')) ?>" data-confirm="Gửi báo cáo hư hỏng cho cán bộ thiết bị?">
                    <?= csrf_field() ?><input type="hidden" name="device" value="<?= e($device['MaThietBi']) ?>">
                    <label class="d-block mb-3">Nội dung hư hỏng
                        <textarea class="form-control" name="damage" required maxlength="4000" rows="4"><?= e(AccountInput::text($_POST, 'damage')) ?></textarea>
                    </label>
                    <label class="d-block mb-3">Ghi chú
                        <textarea class="form-control" name="notes" maxlength="4000" rows="2"><?= e(AccountInput::text($_POST, 'notes')) ?></textarea>
                    </label>
                    <button class="btn btn-primary" <?= $device['TinhTrang'] === Equipment::STOPPED ? 'disabled' : '' ?>>Gửi báo cáo</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
