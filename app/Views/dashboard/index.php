<?php
use App\Models\Loan;
use App\Support\LoanTime;
use App\Support\ReportFormat;

$manager = $page['manager'];
$links = $manager ? [
    'Tổng thiết bị đã đăng ký' => route_url('reports', ['type' => 'equipment']),
    'Sẵn sàng' => route_url('reports', ['type' => 'equipment', 'status' => 'SAN_SANG']),
    'Hư hỏng' => route_url('reports', ['type' => 'equipment', 'status' => 'HU_HONG']),
    'Đang sửa chữa' => route_url('reports', ['type' => 'equipment', 'status' => 'DANG_SUA_CHUA']),
    'Yêu cầu mượn chờ duyệt' => route_url('loans', ['status' => Loan::PENDING]),
    'Thiết bị đang quá hạn' => route_url('reports', ['type' => 'overdue']),
    'Yêu cầu sửa chữa chờ tiếp nhận' => route_url('maintenance', ['status' => 'CHO_TIEP_NHAN']),
] : ['Yêu cầu mượn của tôi' => route_url('loans'), 'Báo hỏng của tôi' => route_url('maintenance')];
?>
<section class="dashboard-hero" aria-labelledby="dashboard-title">
    <div>
        <p class="hero-school">Trường THPT Tân Trào</p>
        <h1 id="dashboard-title"><?= $manager ? 'Bảng điều khiển' : 'Bảng điều khiển cá nhân' ?></h1>
        <p class="hero-description"><?= $manager ? 'Kỳ biểu đồ và chi phí · ' . e($page['period']) : 'Theo dõi phiếu mượn và yêu cầu sửa chữa của bạn.' ?></p>
    </div>
    <a class="btn btn-light btn-sm flex-shrink-0" href="<?= e(route_url('equipment')) ?>">Tra cứu thiết bị</a>
</section>
<section class="row g-3 mb-4" aria-label="Số liệu tổng hợp">
    <?php foreach ($page['metrics'] as $label => $value): ?>
        <div class="col-6 col-lg-4 col-xl-3">
            <div class="surface p-3 h-100">
                <?php if (isset($links[$label])): ?>
                    <a class="metric-label d-block mb-2" href="<?= e($links[$label]) ?>"><?= e($label) ?></a>
                <?php else: ?>
                    <p class="metric-label mb-2"><?= e($label) ?></p>
                <?php endif; ?>
                <p class="metric-value text-break"><?= e(ReportFormat::metric($value)) ?></p>
            </div>
        </div>
    <?php endforeach; ?>
</section>
<?php if ($manager): ?>
    <p class="small text-secondary">Sẵn sàng là tình trạng vật lý. Bàn giao còn phụ thuộc quyền mượn, lịch đã duyệt và yêu cầu báo hỏng đang xử lý.</p>
    <?php require $views . '/reports/charts.php'; ?>
<?php endif; ?>
<div class="row g-3 mb-4">
    <div class="col-xl-6"><section class="surface p-4 h-100">
        <div class="d-flex justify-content-between gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0">Yêu cầu mượn mới nhất</h2><a href="<?= e(route_url('loans')) ?>">Xem danh sách</a>
        </div>
        <div class="table-responsive"><table class="table data-table mb-0">
            <thead><tr><th>Số phiếu</th><?php if ($manager): ?><th>Người mượn</th><?php endif; ?><th>Đăng ký</th><th>Trạng thái</th></tr></thead>
            <tbody>
            <?php foreach ($page['loanRecent'] as $row): ?>
                <tr><td><a href="<?= e(route_url('loan-show', ['id' => $row['MaPhieuMuon']])) ?>"><?= e($row['SoPhieuMuon']) ?></a></td>
                    <?php if ($manager): ?><td><?= e($row['HoTen']) ?></td><?php endif; ?>
                    <td><?= e(LoanTime::display($row['NgayDangKy'])) ?></td><td><?= e(Loan::STATUSES[$row['TrangThai']]['label']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$page['loanRecent']): ?><tr><td colspan="<?= $manager ? 4 : 3 ?>" class="text-secondary">Chưa có yêu cầu mượn.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section></div>
    <div class="col-xl-6"><section class="surface p-4 h-100">
        <div class="d-flex justify-content-between gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0"><?= $manager ? 'Thiết bị đang mượn quá hạn' : 'Thiết bị tôi đang mượn' ?></h2>
            <a href="<?= e($manager ? route_url('reports', ['type' => 'overdue']) : route_url('loans', ['status' => Loan::HANDED])) ?>"><?= $manager ? 'Xem báo cáo' : 'Xem danh sách' ?></a>
        </div>
        <div class="table-responsive"><table class="table data-table mb-0">
            <thead><tr><th>Thiết bị</th><?php if ($manager): ?><th>Người mượn</th><?php endif; ?><th>Hạn trả</th><th>Phiếu</th></tr></thead>
            <tbody>
            <?php foreach ($page['loanItems'] as $row): ?>
                <tr><td><?= e($row['MaQuanLy'] . ' · ' . $row['TenThietBi']) ?></td>
                    <?php if ($manager): ?><td><?= e($row['HoTen']) ?></td><?php endif; ?>
                    <td class="<?= $row['ThoiGianTraDuKien'] < $page['now'] ? 'text-danger fw-semibold' : '' ?>"><?= e(LoanTime::display($row['ThoiGianTraDuKien'])) ?></td>
                    <td><a href="<?= e(route_url('loan-show', ['id' => $row['MaPhieuMuon']])) ?>"><?= e($row['SoPhieuMuon']) ?></a></td></tr>
            <?php endforeach; ?>
            <?php if (!$page['loanItems']): ?><tr><td colspan="<?= $manager ? 4 : 3 ?>" class="text-secondary">Không có thiết bị trong danh sách.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section></div>
</div>
<section class="surface p-4">
    <div class="d-flex justify-content-between gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Yêu cầu sửa chữa gần đây</h2>
        <a href="<?= e(route_url('maintenance')) ?>">Xem danh sách</a>
    </div>
    <?php $records = $page['maintenanceRecent']; require $views . '/maintenance/summary.php'; ?>
</section>
