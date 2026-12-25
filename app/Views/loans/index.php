<?php
use App\Models\Loan;
use App\Support\LoanTime;

$filters = $page['filters'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h1 class="h3 fw-bold mb-0"><?= e($page['title']) ?></h1>
    <?php if ($page['teacher']): ?>
        <a class="btn btn-primary" href="<?= e(route_url('loan-create')) ?>">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Đăng ký mượn thiết bị
        </a>
    <?php endif; ?>
</div>
<section class="row g-3 mb-4" aria-label="Thống kê phiếu mượn">
    <?php foreach ($page['metrics'] as $metric): ?>
        <div class="col-6 col-xl-3">
            <div class="surface metric-card">
                <span class="metric-icon tone-<?= e($metric['tone']) ?>"><i class="bi <?= e($metric['icon']) ?>" aria-hidden="true"></i></span>
                <div><p class="metric-label"><?= e($metric['label']) ?></p><p class="metric-value"><?= e($metric['count']) ?></p></div>
            </div>
        </div>
    <?php endforeach; ?>
</section>
<section class="surface p-3 p-xl-4" aria-labelledby="loan-list-title">
    <h2 id="loan-list-title" class="visually-hidden"><?= e($page['title']) ?></h2>
    <?php require $views . '/partials/form-errors.php'; ?>
    <form class="row g-2 align-items-end mb-3" method="get" action="index.php">
        <input type="hidden" name="route" value="<?= e($page['nav']) ?>">
        <div class="col-md-6 col-xl">
            <label class="form-label" for="loan-search">Tìm kiếm</label>
            <input class="form-control" type="search" id="loan-search" name="q" maxlength="100"
                   placeholder="Mã phiếu, người mượn hoặc mã thiết bị" value="<?= e($filters['q']) ?>">
        </div>
        <?php if ($page['statuses'] !== []): ?>
            <div class="col-md-6 col-xl-2">
                <label class="form-label" for="loan-filter-status">Trạng thái</label>
                <select class="form-select" id="loan-filter-status" name="status">
                    <option value="">Tất cả</option>
                    <?php foreach ($page['statuses'] as $code => $status): ?>
                        <option value="<?= e($code) ?>" <?= $filters['status'] === $code ? 'selected' : '' ?>><?= e($status['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-sm-6 col-xl-2">
            <label class="form-label" for="loan-filter-from">Ngày mượn từ</label>
            <input class="form-control" type="date" id="loan-filter-from" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="col-sm-6 col-xl-2">
            <label class="form-label" for="loan-filter-to">Đến ngày</label>
            <input class="form-control" type="date" id="loan-filter-to" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Áp dụng</button>
            <a class="btn btn-outline-secondary" href="<?= e(route_url($page['nav'])) ?>">Làm mới</a>
        </div>
    </form>
    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="loan-list-title">
        <table class="table data-table inventory-table loan-table mb-0">
            <thead><tr>
                <th scope="col">Mã phiếu</th><th scope="col">Người mượn</th><th scope="col">Thiết bị</th>
                <th scope="col">Đăng ký</th><th scope="col">Mượn dự kiến</th><th scope="col">Trả dự kiến</th>
                <th scope="col">Trạng thái</th><th scope="col">Thao tác</th>
            </tr></thead>
            <tbody>
                <?php foreach ($page['result']['rows'] as $request): ?>
                    <?php $id = ['id' => $request['MaPhieuMuon']]; ?>
                    <tr>
                        <th scope="row"><?= e($request['SoPhieuMuon']) ?></th>
                        <td class="text-break"><?= e($request['NguoiMuon']) ?></td>
                        <td><?= e($request['SoLuong']) ?></td>
                        <td><?= e(LoanTime::display($request['NgayDangKy'])) ?></td>
                        <td><?= e(LoanTime::display($request['ThoiGianMuon'])) ?></td>
                        <td><?= e(LoanTime::display($request['ThoiGianTraDuKien'])) ?></td>
                        <td><?php require $views . '/loans/status.php'; ?></td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(route_url('loan-show', $id)) ?>">Chi tiết</a>
                                <?php if ($page['teacher'] && $request['TrangThai'] === Loan::PENDING): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(route_url('loan-edit', $id)) ?>">Sửa</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($page['result']['rows'] === []): ?>
                    <tr><td colspan="8" class="text-center text-secondary py-4">Không có phiếu mượn phù hợp.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php require $views . '/inventory/partials/pager.php'; ?>
</section>
