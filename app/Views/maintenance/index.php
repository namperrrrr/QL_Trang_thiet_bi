<?php
use App\Models\Maintenance;
use App\Support\InventoryPage;
use App\Support\LoanTime;

$filters = $page['filters'];
$work = $page['nav'] !== 'maintenance';
?>
<div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-4">
    <h1 class="h3 fw-bold mb-0"><?= e($page['title']) ?></h1>
    <a class="btn btn-primary" href="<?= e(route_url('maintenance-report')) ?>"><i class="bi bi-plus-lg"></i> Báo cáo hư hỏng</a>
</div>
<?php require $views . '/maintenance/metrics.php'; ?>
<section class="surface p-3 p-xl-4">
    <?php require $views . '/partials/form-errors.php'; ?>
    <form class="row align-items-end g-2 mb-4" method="get" action="index.php">
        <input type="hidden" name="route" value="<?= e($page['nav']) ?>">
        <?php if ($filters['device'] !== null): ?>
            <input type="hidden" name="device" value="<?= e($filters['device']) ?>">
        <?php endif; ?>
        <label class="col-md-6 col-xl">Tìm kiếm
            <input class="form-control" type="search" name="q" placeholder="Mã phiếu, thiết bị, người báo cáo" maxlength="100" value="<?= e($filters['q']) ?>">
        </label>
        <label class="col-sm-6 col-xl-2">Trạng thái
            <select class="form-select" name="status"><option value="">Tất cả</option>
                <?php foreach ($page['statuses'] as $code => $status): ?>
                    <option value="<?= e($code) ?>" <?= $filters['status'] === $code ? 'selected' : '' ?>><?= e($status['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="col-sm-6 col-xl-2">Phòng học
            <select class="form-select" name="room"><option value="">Tất cả</option>
                <?php foreach ($page['rooms'] as $room): ?>
                    <option value="<?= e($room['id']) ?>" <?= $filters['room'] === (int) $room['id'] ? 'selected' : '' ?>><?= e($room['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php foreach (['from' => 'Báo cáo từ ngày', 'to' => 'Đến ngày'] as $key => $label): ?>
            <label class="col-sm-6 col-xl-2"><?= e($label) ?><input class="form-control" type="date" name="<?= e($key) ?>" value="<?= e($filters[$key]) ?>"></label>
        <?php endforeach; ?>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-primary">Áp dụng</button><a class="btn btn-outline-secondary" href="<?= e(route_url($page['nav'])) ?>">Làm mới</a>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table data-table align-middle">
            <thead><tr>
                <th>Yêu cầu / thiết bị</th><th>Người báo cáo / phòng</th><th>Nội dung hư hỏng</th><th>Ngày báo cáo</th>
                <?php if ($work): ?><th>Phiếu / phụ trách</th><th>Thời gian sửa</th><th>Đơn vị / chi phí</th><th>Tiến độ / kết quả</th><?php endif; ?>
                <th>Trạng thái</th><th>Thao tác</th>
            </tr></thead>
            <tbody>
            <?php foreach ($page['result']['rows'] as $row): ?>
                <?php $status = Maintenance::STATUSES[$row['TrangThai']]; ?>
                <tr>
                    <td><strong><?= e($row['SoYeuCau']) ?></strong><br><?= e($row['MaQuanLy'] . ' · ' . $row['TenThietBi']) ?></td>
                    <td><?= e($row['NguoiBaoCao']) ?><br><?= e($row['TenPhong']) ?></td>
                    <td class="text-break"><?= e($row['NoiDungHuHong']) ?></td><td><?= e(LoanTime::display($row['NgayBaoCao'])) ?></td>
                    <?php if ($work): ?>
                        <td><?= e($row['SoPhieuBaoTri'] ?? '—') ?><br><?= e($row['NguoiXuLy'] ?? '—') ?></td>
                        <td><?= e(LoanTime::display($row['NgayBatDauSua'])) ?><br><?= e(LoanTime::display($row['NgayHoanThanh'])) ?></td>
                        <td><?= e($row['DonViSuaChua'] ?? '—') ?><br><?= e($row['ChiPhi'] === null ? 'Chưa xác định' : InventoryPage::money($row['ChiPhi'])) ?></td>
                        <td class="text-break"><?= e($row['KetQuaSuaChua'] ?? $row['NoiDungXuLy'] ?? '—') ?></td>
                    <?php endif; ?>
                    <td><span class="record-status tone-<?= e($status['tone']) ?>"><?= e($status['label']) ?></span></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="<?= e(route_url('maintenance-show', ['id' => $row['MaBaoTri']])) ?>">Chi tiết</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$page['result']['rows']): ?><tr><td colspan="<?= $work ? 10 : 6 ?>" class="text-center text-secondary py-4">Không có yêu cầu phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php require $views . '/inventory/partials/pager.php'; ?>
</section>
