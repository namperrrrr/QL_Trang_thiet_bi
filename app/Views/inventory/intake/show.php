<?php
use App\Models\Intake;
use App\Support\InventoryPage;

$receipt = $page['receipt'];
$id = ['id' => $receipt['MaPhieuNhap']];
$status = Intake::STATUSES[$receipt['TrangThai']];
$facts = [
    'Ngày nhập' => $receipt['NgayNhap'], 'Nhà cung cấp' => $receipt['NhaCungCap'],
    'Nguồn kinh phí' => $receipt['NguonKinhPhi'], 'Người lập' => $receipt['NguoiLap'],
    'Thời điểm lập' => $receipt['NgayTao'], 'Thời điểm xác nhận' => $receipt['NgayXacNhan'],
    'Ghi chú' => $receipt['GhiChu'],
];
?>
<div class="mb-4">
    <a href="<?= e(route_url('intakes')) ?>" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Danh sách phiếu nhập</a>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-2">
        <h1 class="h3 fw-bold text-break mb-0">Phiếu nhập <?= e($receipt['SoPhieu']) ?></h1>
        <?php if ($receipt['TrangThai'] === Intake::DRAFT): ?>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="<?= e(route_url('intake-edit', $id)) ?>">Sửa bản nháp</a>
                <form method="post" action="<?= e(route_url('intake-cancel')) ?>" data-confirm="Bạn muốn hủy phiếu nhập nháp này?">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($receipt['MaPhieuNhap']) ?>">
                    <button class="btn btn-outline-danger" type="submit">Hủy phiếu</button>
                </form>
                <form method="post" action="<?= e(route_url('intake-confirm')) ?>" data-confirm="Xác nhận phiếu và tạo hồ sơ thiết bị? Phiếu đã xác nhận sẽ được chốt.">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($receipt['MaPhieuNhap']) ?>">
                    <button class="btn btn-primary" type="submit" <?= $page['lines'] === [] ? 'disabled' : '' ?>>Xác nhận nhập</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <section class="surface p-4 h-100" aria-label="Thông tin phiếu">
            <span class="record-status tone-<?= e($status['tone']) ?> mb-3"><?= e($status['label']) ?></span>
            <dl class="row mb-0">
                <?php foreach ($facts as $label => $value): ?>
                    <dt class="col-sm-4"><?= e($label) ?></dt><dd class="col-sm-8 text-break"><?= e($value ?? '—') ?></dd>
                <?php endforeach; ?>
            </dl>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="surface p-4 h-100" aria-label="Tổng hợp phiếu">
            <p class="metric-label">Số thiết bị</p>
            <p class="metric-value mb-3"><?= e($receipt['SoLuong']) ?></p>
            <p class="metric-label">Tổng giá trị</p>
            <p class="h4 fw-bold text-break mb-0"><?= e(InventoryPage::money($receipt['TongGiaTri'])) ?></p>
        </section>
    </div>
</div>
<section class="surface p-3 p-xl-4" aria-labelledby="intake-lines-title">
    <h2 class="h5 fw-bold mb-3" id="intake-lines-title">Thiết bị trong phiếu</h2>
    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="intake-lines-title">
        <table class="table data-table inventory-table mb-0">
            <thead><tr>
                <th scope="col">Mã quản lý</th><th scope="col">Tên thiết bị</th><th scope="col">Danh mục</th>
                <th scope="col">Phòng học</th><th scope="col">Thông tin thiết bị</th><th scope="col">Đơn giá</th>
                <th scope="col">Cho phép mượn</th><th scope="col">Ghi chú</th>
            </tr></thead>
            <tbody>
                <?php foreach ($page['lines'] as $line): ?>
                    <?php $identifiers = array_filter([$line['ThuongHieu'], $line['Model'], $line['SoSerial']], static fn ($item): bool => $item !== null); ?>
                    <tr>
                        <th scope="row" class="text-break">
                            <?php if ($line['MaThietBi'] === null): ?>
                                <?= e($line['MaQuanLy']) ?>
                            <?php else: ?>
                                <a href="<?= e(route_url('equipment-show', ['id' => $line['MaThietBi']])) ?>"><?= e($line['MaQuanLy']) ?></a>
                            <?php endif; ?>
                        </th>
                        <td class="text-break"><?= e($line['TenThietBi']) ?></td>
                        <td><?= e($line['TenLoai']) ?></td>
                        <td><?= e($line['KyHieuPhong'] . ' · ' . $line['TenPhong']) ?></td>
                        <td class="text-break"><?= e($identifiers === [] ? '—' : implode(' · ', $identifiers)) ?></td>
                        <td class="text-nowrap"><?= e(InventoryPage::money($line['DonGia'])) ?></td>
                        <td><?= (int) $line['ChoPhepMuon'] === 1 ? 'Có' : 'Không' ?></td>
                        <td class="text-break"><?= e($line['GhiChu'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($page['lines'] === []): ?>
                    <tr><td colspan="8" class="text-center text-secondary py-4">Phiếu chưa có dòng thiết bị.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
