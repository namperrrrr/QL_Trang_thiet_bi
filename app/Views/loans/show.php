<?php
use App\Models\Equipment;
use App\Models\Loan;
use App\Support\LoanTime;

$request = $page['request'];
$status = $request['TrangThai'];
$id = (int) $request['MaPhieuMuon'];
$manager = $page['manager'];
$facts = [
    'Người mượn' => $request['NguoiMuon'],
    'Ngày đăng ký' => LoanTime::display($request['NgayDangKy']),
    'Mượn dự kiến' => LoanTime::display($request['ThoiGianMuon']),
    'Trả dự kiến' => LoanTime::display($request['ThoiGianTraDuKien']),
    'Mục đích mượn' => $request['MucDichMuon'],
    'Ghi chú' => $request['GhiChu'],
];
?>
<div class="mb-4">
    <a class="small text-decoration-none" href="<?= e(route_url('loans')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Danh sách yêu cầu mượn</a>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-2">
        <h1 class="h3 fw-bold text-break mb-0">Phiếu mượn <?= e($request['SoPhieuMuon']) ?></h1>
        <?php if (!$manager && $status === Loan::PENDING): ?>
            <a class="btn btn-primary" href="<?= e(route_url('loan-edit', ['id' => $id])) ?>">Sửa yêu cầu</a>
        <?php endif; ?>
    </div>
</div>
<?php require $views . '/partials/form-errors.php'; ?>
<?php if ($status === Loan::APPROVED): ?>
    <?php foreach ($page['lines'] as $line): ?>
        <?php if ($line['ChoBaoTri'] || in_array($line['TinhTrang'], [Equipment::DAMAGED, Equipment::REPAIRING, Equipment::STOPPED], true)): ?>
            <p class="alert alert-warning">Thiết bị <?= e($line['MaQuanLy']) ?> chưa đủ điều kiện bàn giao. Lịch mượn vẫn đang được giữ.</p>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <section class="surface p-4 h-100" aria-labelledby="loan-info-title">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0" id="loan-info-title">Thông tin mượn</h2>
                <?php require $views . '/loans/status.php'; ?>
            </div>
            <dl class="row mb-0">
                <?php foreach ($facts as $label => $value): ?>
                    <dt class="col-sm-4"><?= e($label) ?></dt><dd class="col-sm-8 loan-note"><?= e($value ?? '—') ?></dd>
                <?php endforeach; ?>
            </dl>
            <?php if ($manager && (int) $request['TaiKhoanHoatDong'] !== 1): ?>
                <p class="alert alert-warning mb-0 mt-2">Tài khoản người mượn hiện đã bị khóa.</p>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="surface p-4 h-100" aria-labelledby="loan-activity-title">
            <h2 class="h5 fw-bold mb-3" id="loan-activity-title">Lịch sử xử lý</h2>
            <ul class="list-unstyled mb-0">
                <li class="loan-timeline-event"><strong>Đăng ký</strong><br><?= e($request['NguoiMuon'] . ' · ' . LoanTime::display($request['NgayDangKy'])) ?></li>
                <?php foreach ([
                    [$request['LyDoTuChoi'] === null ? 'Đã duyệt' : 'Từ chối', 'NguoiXuLy', 'ThoiGianXuLy', 'LyDoTuChoi'],
                    ['Bàn giao', 'NguoiBanGiao', 'ThoiGianBanGiao', null],
                    ['Nhận trả', 'NguoiNhanTra', 'ThoiGianTraThucTe', null],
                    ['Hủy phiếu', 'NguoiHuy', 'ThoiGianHuy', 'LyDoHuy'],
                ] as [$label, $actorField, $timeField, $reasonField]): ?>
                    <?php if ($request[$timeField] !== null): ?>
                        <li class="loan-timeline-event">
                            <strong><?= e($label) ?></strong><br><?= e($request[$actorField] . ' · ' . LoanTime::display($request[$timeField])) ?>
                            <?php if ($reasonField !== null && $request[$reasonField] !== null): ?>
                                <p class="loan-note mb-0 mt-1"><?= e($request[$reasonField]) ?></p>
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>
<section class="surface p-3 p-xl-4 mb-4" aria-labelledby="loan-items-title">
    <h2 class="h5 fw-bold mb-3" id="loan-items-title">Thiết bị trong phiếu</h2>
    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="loan-items-title">
        <table class="table data-table inventory-table mb-0">
            <thead><tr>
                <th scope="col">Mã quản lý</th><th scope="col">Tên thiết bị</th><th scope="col">Phòng</th>
                <th scope="col">Trước mượn</th><th scope="col">Ghi chú bàn giao</th>
                <th scope="col">Sau mượn</th><th scope="col">Ghi chú trả</th>
            </tr></thead>
            <tbody>
                <?php foreach ($page['lines'] as $line): ?>
                    <tr>
                        <th scope="row"><a href="<?= e(route_url('equipment-show', ['id' => $line['MaThietBi']])) ?>"><?= e($line['MaQuanLy']) ?></a></th>
                        <td class="text-break"><?= e($line['TenThietBi']) ?></td>
                        <td><?= e($line['KyHieuPhong']) ?></td>
                        <td><?= e(Equipment::STATUSES[$line['TinhTrangTruocMuon']]['label'] ?? '—') ?></td>
                        <td class="loan-note"><?= e($line['GhiChuBanGiao'] ?? '—') ?></td>
                        <td><?= e(Loan::RETURN_CONDITIONS[$line['TinhTrangSauMuon']] ?? '—') ?></td>
                        <td class="loan-note"><?= e($line['GhiChuTra'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($manager && $status === Loan::PENDING): ?>
    <section class="surface p-4 mb-4" aria-labelledby="loan-decision-title">
        <h2 class="h5 fw-bold mb-3" id="loan-decision-title">Xử lý yêu cầu</h2>
        <div class="row g-4">
            <form class="col-md-5" method="post" action="<?= e(route_url('loan-approve')) ?>" data-loan-confirm="Duyệt và giữ lịch cho tất cả thiết bị trong phiếu?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
                <button class="btn btn-primary" type="submit">Phê duyệt</button>
            </form>
            <form class="col-md-7" method="post" action="<?= e(route_url('loan-reject')) ?>">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
                <label class="form-label" for="loan-reject-reason">Lý do từ chối</label>
                <textarea class="form-control mb-2" id="loan-reject-reason" name="reason" rows="2" maxlength="500" required></textarea>
                <button class="btn btn-outline-danger" type="submit">Từ chối yêu cầu</button>
            </form>
        </div>
    </section>
<?php endif; ?>
<?php if ($manager && $status === Loan::APPROVED && ($page['now'] < $request['ThoiGianMuon'] || $page['now'] >= $due)): ?>
    <p class="alert alert-warning">
        <?= $page['now'] < $request['ThoiGianMuon'] ? 'Có thể bàn giao từ ' . e(LoanTime::display($request['ThoiGianMuon'])) . '.' : 'Phiếu đã hết thời gian bàn giao.' ?>
    </p>
<?php elseif ($manager && in_array($status, [Loan::APPROVED, Loan::HANDED], true)): ?>
    <?php require $views . '/loans/inspection.php'; ?>
<?php endif; ?>
<?php if (in_array($status, [Loan::PENDING, Loan::APPROVED], true)): ?>
    <section class="surface p-4" aria-labelledby="loan-cancel-title">
        <h2 class="h5 fw-bold mb-3" id="loan-cancel-title">Hủy yêu cầu</h2>
        <form method="post" action="<?= e(route_url('loan-cancel')) ?>" data-loan-confirm="Bạn muốn hủy yêu cầu mượn này?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
            <label class="form-label" for="loan-cancel-reason">Lý do hủy<?= $manager ? '' : ' (không bắt buộc)' ?></label>
            <textarea class="form-control mb-2" id="loan-cancel-reason" name="reason" rows="2" maxlength="500" <?= $manager ? 'required' : '' ?>></textarea>
            <button class="btn btn-outline-danger" type="submit">Hủy yêu cầu mượn</button>
        </form>
    </section>
<?php endif; ?>
