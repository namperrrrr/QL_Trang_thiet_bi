<?php
use App\Models\Equipment;

$filters = $page['filters'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h1 class="h3 fw-bold mb-0">Danh sách trang thiết bị</h1>
    <?php if ($page['manageable']): ?>
        <a class="btn btn-primary" href="<?= e(route_url('equipment-create')) ?>">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Đăng ký thiết bị hiện có
        </a>
    <?php endif; ?>
</div>
<?php require $views . '/inventory/partials/metrics.php'; ?>
<section class="surface p-3 p-xl-4" aria-labelledby="equipment-list-title">
    <h2 class="visually-hidden" id="equipment-list-title">Danh sách thiết bị</h2>
    <form class="row g-2 align-items-end mb-3" method="get" action="index.php">
        <input type="hidden" name="route" value="equipment">
        <div class="col-md-6 col-xl">
            <label class="form-label" for="equipment-search">Tìm kiếm</label>
            <input class="form-control" id="equipment-search" type="search" name="q" maxlength="100"
                   value="<?= e($filters['q']) ?>" placeholder="Tên, mã, thương hiệu hoặc số serial">
        </div>
        <?php foreach (['category' => ['Danh mục', $page['categories']], 'room' => ['Phòng học', $page['rooms']]] as $key => [$label, $options]): ?>
            <div class="col-sm-6 col-xl-2">
                <label class="form-label" for="equipment-filter-<?= e($key) ?>"><?= e($label) ?></label>
                <select class="form-select" id="equipment-filter-<?= e($key) ?>" name="<?= e($key) ?>">
                    <option value="">Tất cả</option>
                    <?php foreach ($options as $option): ?>
                        <option value="<?= e($option['id']) ?>" <?= $filters[$key] === (int) $option['id'] ? 'selected' : '' ?>><?= e($option['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endforeach; ?>
        <div class="col-sm-6 col-xl-2">
            <label class="form-label" for="equipment-filter-status">Tình trạng</label>
            <select class="form-select" id="equipment-filter-status" name="status">
                <option value="">Tất cả</option>
                <?php foreach (Equipment::STATUSES as $code => $status): ?>
                    <option value="<?= e($code) ?>" <?= $filters['status'] === $code ? 'selected' : '' ?>><?= e($status['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-xl-auto d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Áp dụng</button>
            <a class="btn btn-outline-secondary" href="<?= e(route_url('equipment')) ?>">Làm mới</a>
        </div>
    </form>
    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="equipment-list-title">
        <table class="table data-table inventory-table equipment-table mb-0">
            <thead><tr>
                <th scope="col">Hình ảnh</th><th scope="col">Mã quản lý</th><th scope="col">Tên thiết bị</th>
                <th scope="col">Danh mục</th><th scope="col">Phòng học</th><th scope="col">Tình trạng</th><th scope="col">Thao tác</th>
            </tr></thead>
            <tbody>
                <?php foreach ($page['result']['rows'] as $row): ?>
                    <?php $status = Equipment::STATUSES[$row['TinhTrang']]; $id = ['id' => $row['MaThietBi']]; ?>
                    <tr>
                        <td>
                            <?php if ($row['HinhAnh'] !== null): ?>
                                <img class="inventory-thumb" src="<?= e(route_url('equipment-image', $id)) ?>" loading="lazy"
                                     alt="<?= e($row['TenThietBi']) ?>" width="44" height="44">
                            <?php else: ?>
                                <span class="inventory-thumb inventory-placeholder"><i class="bi bi-box-seam" aria-hidden="true"></i><span class="visually-hidden">Chưa có hình ảnh</span></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-break"><?= e($row['MaQuanLy']) ?></td>
                        <th scope="row" class="text-break"><?= e($row['TenThietBi']) ?></th>
                        <td><?= e($row['TenLoai']) ?></td>
                        <td><?= e($row['KyHieuPhong'] . ' · ' . $row['TenPhong']) ?></td>
                        <td><span class="record-status tone-<?= e($status['tone']) ?>"><?= e($status['label']) ?></span></td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(route_url('equipment-show', $id)) ?>">Chi tiết</a>
                                <?php if ($page['manageable']): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(route_url('equipment-edit', $id)) ?>">Sửa</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($page['result']['rows'] === []): ?>
                    <tr><td colspan="7" class="py-4 text-center text-secondary">Không có thiết bị phù hợp.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php require $views . '/inventory/partials/pager.php'; ?>
</section>
