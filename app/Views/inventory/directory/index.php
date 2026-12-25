<?php
$room = $page['room'];
$route = $page['nav'];
$types = App\Models\InventoryDirectory::ROOM_TYPES;
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
    <h1 class="h3 fw-bold mb-0"><?= e($page['title']) ?></h1>
    <a class="btn btn-primary" href="<?= e(route_url($route . '-form')) ?>">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= $room ? 'Thêm phòng' : 'Thêm danh mục' ?>
    </a>
</div>
<section class="surface p-3 p-xl-4" aria-labelledby="directory-title">
    <h2 class="visually-hidden" id="directory-title"><?= e($page['title']) ?></h2>
    <form class="row g-2 align-items-end mb-3" action="index.php" method="get">
        <input type="hidden" name="route" value="<?= e($route) ?>">
        <div class="col-sm-6">
            <label class="form-label" for="directory-search">Tìm kiếm</label>
            <input class="form-control" id="directory-search" name="q" type="search" maxlength="100"
                   value="<?= e($page['filters']['q']) ?>" placeholder="<?= $room ? 'Tên hoặc ký hiệu phòng' : 'Tên danh mục' ?>">
        </div>
        <?php if ($room): ?>
            <div class="col-sm-3">
                <label class="form-label" for="directory-type">Loại phòng</label>
                <select class="form-select" id="directory-type" name="type">
                    <option value="">Tất cả</option>
                    <?php foreach ($types as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $page['filters']['type'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-primary" type="submit">Áp dụng</button>
            <a class="btn btn-outline-secondary" href="<?= e(route_url($route)) ?>">Làm mới</a>
        </div>
    </form>
    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="directory-title">
        <table class="table data-table inventory-table mb-0">
            <thead><tr>
                <?php if ($room): ?><th scope="col">Ký hiệu</th><?php endif; ?>
                <th scope="col"><?= $room ? 'Tên phòng' : 'Tên danh mục' ?></th>
                <?php if ($room): ?><th scope="col">Loại phòng</th><th scope="col">Vị trí</th><?php endif; ?>
                <th scope="col"><?= $room ? 'Ghi chú' : 'Mô tả' ?></th>
                <th scope="col">Trạng thái</th><th scope="col">Thao tác</th>
            </tr></thead>
            <tbody>
                <?php foreach ($page['result']['rows'] as $row): ?>
                    <?php $active = (int) $row['TrangThai'] === 1; $id = $room ? $row['MaPhong'] : $row['MaLoai']; ?>
                    <tr>
                        <?php if ($room): ?><td><?= e($row['KyHieuPhong']) ?></td><?php endif; ?>
                        <th scope="row"><?= e($room ? $row['TenPhong'] : $row['TenLoai']) ?></th>
                        <?php if ($room): ?>
                            <td><?= e($types[$row['LoaiPhong']]) ?></td><td><?= e($row['ViTri'] ?? '—') ?></td>
                        <?php endif; ?>
                        <td><?= e(($room ? $row['GhiChu'] : $row['MoTa']) ?? '—') ?></td>
                        <td><span class="record-status <?= $active ? 'tone-green' : 'tone-gray' ?>"><?= $active ? 'Đang sử dụng' : 'Ngừng sử dụng' ?></span></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(route_url($route . '-form', ['id' => $id])) ?>">Sửa</a>
                                <form method="post" action="<?= e(route_url($route . '-status')) ?>"
                                      data-confirm="<?= $active ? 'Bạn muốn ngừng sử dụng bản ghi này?' : 'Bạn muốn kích hoạt lại bản ghi này?' ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($id) ?>">
                                    <input type="hidden" name="status" value="<?= $active ? '0' : '1' ?>">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit"><?= $active ? 'Ngừng sử dụng' : 'Kích hoạt lại' ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($page['result']['rows'] === []): ?>
                    <tr><td colspan="<?= $room ? 7 : 4 ?>" class="py-4 text-center text-secondary">Không có kết quả phù hợp.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php require $views . '/inventory/partials/pager.php'; ?>
</section>
