<?php
use App\Models\Intake;
use App\Support\InventoryPage;
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h1 class="h3 fw-bold mb-0">Nhập trang thiết bị</h1>
    <a href="<?= e(route_url('intake-create')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tạo phiếu nhập</a>
</div>
<section class="surface p-3 p-xl-4" aria-labelledby="intake-list-title">
    <h2 class="visually-hidden" id="intake-list-title">Danh sách phiếu nhập</h2>
    <form class="row g-2 align-items-end mb-3" method="get" action="index.php">
        <input type="hidden" name="route" value="intakes">
        <div class="col-sm-6">
            <label class="form-label" for="intake-search">Tìm kiếm</label>
            <input class="form-control" type="search" id="intake-search" name="q" maxlength="100"
                   placeholder="Số phiếu hoặc nhà cung cấp" value="<?= e($page['filters']['q']) ?>">
        </div>
        <div class="col-sm-3">
            <label class="form-label" for="filter-intake-date">Ngày nhập</label>
            <input class="form-control" type="date" id="filter-intake-date" name="date" value="<?= e($page['filters']['date']) ?>">
        </div>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Áp dụng</button>
            <a class="btn btn-outline-secondary" href="<?= e(route_url('intakes')) ?>">Làm mới</a>
        </div>
    </form>
    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="intake-list-title">
        <table class="table data-table inventory-table mb-0">
            <thead><tr>
                <th scope="col">Số phiếu</th><th scope="col">Ngày nhập</th><th scope="col">Nhà cung cấp</th>
                <th scope="col">Thiết bị</th><th scope="col">Tổng giá trị</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th>
            </tr></thead>
            <tbody>
                <?php foreach ($page['result']['rows'] as $receipt): ?>
                    <?php $status = Intake::STATUSES[$receipt['TrangThai']]; $id = ['id' => $receipt['MaPhieuNhap']]; ?>
                    <tr>
                        <th scope="row" class="text-break"><?= e($receipt['SoPhieu']) ?></th>
                        <td><?= e($receipt['NgayNhap']) ?></td>
                        <td class="text-break"><?= e($receipt['NhaCungCap']) ?></td>
                        <td><?= e($receipt['SoLuong']) ?></td>
                        <td class="text-nowrap"><?= e(InventoryPage::money($receipt['TongGiaTri'])) ?></td>
                        <td><span class="record-status tone-<?= e($status['tone']) ?>"><?= e($status['label']) ?></span></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(route_url('intake-show', $id)) ?>">Chi tiết</a>
                                <?php if ($receipt['TrangThai'] === Intake::DRAFT): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(route_url('intake-edit', $id)) ?>">Sửa</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($page['result']['rows'] === []): ?>
                    <tr><td colspan="7" class="py-4 text-center text-secondary">Không có phiếu nhập phù hợp.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php require $views . '/inventory/partials/pager.php'; ?>
</section>
