<?php
$result = $page['results'];
$filters = $page['filters'];
$statistics = $page['statistics'];
$metrics = [
    ['label' => 'Tổng số tài khoản', 'count' => $statistics['total'], 'tone' => 'navy', 'icon' => 'bi-people'],
    ['label' => 'Đang hoạt động', 'count' => $statistics['active'], 'tone' => 'green', 'icon' => 'bi-person-check'],
    ['label' => 'Đã khóa', 'count' => $statistics['total'] - $statistics['active'], 'tone' => 'amber', 'icon' => 'bi-lock'],
];
$pageParams = array_filter($filters, static fn ($value): bool => $value !== null && $value !== '');
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h1 class="h3 fw-bold mb-0">Quản lý người dùng</h1>
    <a class="btn btn-primary" href="<?= e(route_url('user-create')) ?>">
        <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Thêm tài khoản
    </a>
</div>

<section class="row g-3 mb-4" aria-label="Thống kê tài khoản">
    <?php foreach ($metrics as $metric): ?>
        <div class="col-md-4">
            <div class="surface metric-card">
                <span class="metric-icon tone-<?= e($metric['tone']) ?>"><i class="bi <?= e($metric['icon']) ?>" aria-hidden="true"></i></span>
                <div>
                    <p class="metric-label"><?= e($metric['label']) ?></p>
                    <p class="metric-value"><?= e($metric['count']) ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<section class="surface p-3 p-xl-4" aria-labelledby="users-list-title">
    <h2 class="h5 fw-bold mb-3" id="users-list-title">Danh sách tài khoản</h2>
    <form class="row g-2 align-items-end mb-3" method="get" action="index.php">
        <input type="hidden" name="route" value="users">
        <div class="col-sm-6 col-xl">
            <label class="form-label" for="users-query">Tìm kiếm</label>
            <input class="form-control" id="users-query" name="q" type="search" maxlength="100"
                   placeholder="Họ tên, tên đăng nhập hoặc email" value="<?= e($filters['q']) ?>">
        </div>
        <div class="col-sm-6 col-xl-2">
            <label class="form-label" for="users-role">Vai trò</label>
            <select class="form-select" id="users-role" name="role">
                <option value="">Tất cả</option>
                <?php foreach ($page['roles'] as $role): ?>
                    <option value="<?= e($role['MaVaiTro']) ?>" <?= (int) $role['MaVaiTro'] === $filters['role'] ? 'selected' : '' ?>>
                        <?= e($role['TenVaiTro']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-xl-2">
            <label class="form-label" for="users-status">Trạng thái</label>
            <select class="form-select" id="users-status" name="status">
                <option value="">Tất cả</option>
                <option value="1" <?= $filters['status'] === 1 ? 'selected' : '' ?>>Đang hoạt động</option>
                <option value="0" <?= $filters['status'] === 0 ? 'selected' : '' ?>>Đã khóa</option>
            </select>
        </div>
        <div class="col-sm-6 col-xl-auto d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Áp dụng</button>
            <a class="btn btn-outline-secondary" href="<?= e(route_url('users')) ?>">
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Làm mới
            </a>
        </div>
    </form>

    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="users-list-title">
        <table class="table data-table users-table mb-0">
            <thead><tr>
                <th scope="col">Mã</th>
                <th scope="col">Họ và tên</th>
                <th scope="col">Tên đăng nhập</th>
                <th scope="col">Email</th>
                <th scope="col">Số điện thoại</th>
                <th scope="col">Tổ chuyên môn</th>
                <th scope="col">Vai trò</th>
                <th scope="col">Trạng thái</th>
                <th scope="col">Thao tác</th>
            </tr></thead>
            <tbody>
            <?php foreach ($result['rows'] as $row): ?>
                <?php $active = (int) $row['TrangThai'] === 1; ?>
                <tr>
                    <td><?= e($row['MaNguoiDung']) ?></td>
                    <th scope="row" class="text-break"><?= e($row['HoTen']) ?></th>
                    <td class="text-break"><?= e($row['TenDangNhap']) ?></td>
                    <td class="text-break"><?= e($row['Email'] ?? '—') ?></td>
                    <td><?= e($row['SoDienThoai'] ?? '—') ?></td>
                    <td class="text-break"><?= e($row['ToChuyenMon'] ?? '—') ?></td>
                    <td><?= e($row['TenVaiTro']) ?></td>
                    <td><span class="record-status <?= $active ? 'tone-green' : 'tone-amber' ?>"><?= $active ? 'Đang hoạt động' : 'Đã khóa' ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(route_url('user-edit', ['id' => $row['MaNguoiDung']])) ?>"
                               aria-label="Sửa tài khoản <?= e($row['TenDangNhap']) ?>" title="Sửa tài khoản">
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </a>
                            <form method="post" action="<?= e(route_url('user-status')) ?>" data-confirm
                                  data-action-label="<?= $active ? 'Khóa' : 'Mở khóa' ?> tài khoản" data-user="<?= e($row['TenDangNhap']) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($row['MaNguoiDung']) ?>">
                                <input type="hidden" name="status" value="<?= $active ? '0' : '1' ?>">
                                <button class="btn btn-sm btn-outline-secondary" type="submit"
                                        aria-label="<?= $active ? 'Khóa' : 'Mở khóa' ?> tài khoản <?= e($row['TenDangNhap']) ?>"
                                        title="<?= $active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>">
                                    <i class="bi <?= $active ? 'bi-lock' : 'bi-unlock' ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= e(route_url('user-reset')) ?>" data-confirm
                                  data-action-label="Đặt lại mật khẩu" data-user="<?= e($row['TenDangNhap']) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($row['MaNguoiDung']) ?>">
                                <button class="btn btn-sm btn-outline-secondary" type="submit"
                                        aria-label="Đặt lại mật khẩu cho <?= e($row['TenDangNhap']) ?>" title="Đặt lại mật khẩu">
                                    <i class="bi bi-key" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($result['rows'] === []): ?>
                <tr><td colspan="9" class="text-center text-secondary py-4">Không tìm thấy tài khoản phù hợp.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
        <p class="mb-0 small text-secondary"><?= e($result['total']) ?> tài khoản phù hợp</p>
        <?php if ($result['pages'] > 1): ?>
            <nav aria-label="Phân trang tài khoản">
                <ul class="pagination pagination-sm mb-0">
                    <?php if ($result['page'] > 1): ?>
                        <li class="page-item"><a class="page-link" href="<?= e(route_url('users', $pageParams + ['page' => $result['page'] - 1])) ?>">Trước</a></li>
                    <?php endif; ?>
                    <li class="page-item active"><span class="page-link" aria-current="page"><?= e($result['page']) ?> / <?= e($result['pages']) ?></span></li>
                    <?php if ($result['page'] < $result['pages']): ?>
                        <li class="page-item"><a class="page-link" href="<?= e(route_url('users', $pageParams + ['page' => $result['page'] + 1])) ?>">Sau</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</section>

<div class="modal fade" tabindex="-1" id="users-confirm" aria-labelledby="users-confirm-title">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="users-confirm-title">Xác nhận thao tác</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body"><p class="mb-0" data-confirm-summary></p></div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Hủy</button>
                <button class="btn btn-primary" type="button" data-confirm-submit>Xác nhận</button>
            </div>
        </div>
    </div>
</div>
