<?php
use App\Models\Equipment;
use App\Models\Maintenance;
use App\Support\InventoryPage;
use App\Support\LoanTime;

$row = $page['row'];
$status = Maintenance::STATUSES[$row['TrangThai']];
$facts = [
    'Người báo cáo' => $row['NguoiBaoCao'], 'Phòng học' => $row['TenPhong'],
    'Tình trạng thiết bị' => Equipment::STATUSES[$row['TinhTrang']]['label'],
    'Nguồn phát sinh' => $row['NguonBaoCao'] === 'TRA_MUON' ? 'Kiểm tra khi trả thiết bị' : 'Báo cáo trực tiếp',
    'Ghi chú báo cáo' => $row['GhiChu'], 'Thời gian báo cáo' => LoanTime::display($row['NgayBaoCao']),
    'Người xử lý' => $row['NguoiXuLy'], 'Tiếp nhận' => LoanTime::display($row['NgayTiepNhan']),
    'Phiếu bảo trì' => $row['SoPhieuBaoTri'], 'Bắt đầu sửa' => LoanTime::display($row['NgayBatDauSua']),
    'Tiến độ xử lý' => $row['NoiDungXuLy'], 'Kết thúc sửa chữa' => LoanTime::display($row['NgayHoanThanh']), 'Kết quả' => $row['KetQuaSuaChua'],
    'Lý do từ chối' => $row['LyDoTuChoi'], 'Cập nhật lần cuối' => LoanTime::display($row['NgayCapNhat']),
];
if ($page['manager'] && $row['SoPhieuBaoTri'] !== null) {
    $facts += ['Đơn vị sửa chữa' => $row['DonViSuaChua'],
        'Chi phí' => $row['ChiPhi'] === null ? 'Chưa xác định' : InventoryPage::money($row['ChiPhi']),
        'Ghi chú kỹ thuật' => $row['GhiChuKyThuat'],
        'Kết quả kiểm tra' => $row['KetQuaKiemTra'], 'Người xác nhận' => $row['NguoiXacNhan']];
}
?>
<a class="small" href="<?= e(route_url('maintenance')) ?>">← Danh sách yêu cầu sửa chữa</a>
<div class="d-flex align-items-center flex-wrap gap-3 my-3">
    <h1 class="h3 fw-bold mb-0"><?= e($row['SoYeuCau']) ?></h1>
    <span class="record-status tone-<?= e($status['tone']) ?>"><?= e($status['label']) ?></span>
</div>
<?php require $views . '/partials/form-errors.php'; ?>
<section class="surface p-4 mb-3">
    <h2 class="h5 fw-bold"><a href="<?= e(route_url('equipment-show', ['id' => $row['MaThietBi']])) ?>"><?= e($row['MaQuanLy'] . ' · ' . $row['TenThietBi']) ?></a></h2>
    <p class="text-break"><?= nl2br(e($row['NoiDungHuHong'])) ?></p>
    <dl class="row mb-0">
        <?php foreach ($facts as $label => $value): ?>
            <?php if ($value !== null && $value !== '—'): ?>
                <dt class="col-sm-4"><?= e($label) ?></dt><dd class="col-sm-8 text-break"><?= nl2br(e($value)) ?></dd>
            <?php endif; ?>
        <?php endforeach; ?>
    </dl>
    <?php if ($page['manager'] && $row['SoPhieuMuon'] !== null): ?>
        <hr><h3 class="h6 fw-bold">Biên bản trả thiết bị</h3>
        <a href="<?= e(route_url('loan-show', ['id' => $row['MaPhieuMuon']])) ?>"><?= e($row['SoPhieuMuon']) ?></a>
        · <?= e($row['NguoiNhanTra']) ?> · <?= e(LoanTime::display($row['ThoiGianTraThucTe'])) ?>
        <p class="text-break"><?= e($row['GhiChuTra']) ?></p>
    <?php endif; ?>
</section>
<?php if ($page['manager']): ?>
    <?php require $views . '/maintenance/actions.php'; ?>
<?php endif; ?>
