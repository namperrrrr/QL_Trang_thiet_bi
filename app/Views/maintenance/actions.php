<?php
use App\Models\Equipment;
use App\Models\Maintenance;
use App\Support\AccountInput;

$forms = match ($row['TrangThai']) {
    Maintenance::PENDING => ['accept' => 'Tiếp nhận yêu cầu', 'reject' => 'Từ chối yêu cầu'],
    Maintenance::ACCEPTED => ['start' => 'Lập phiếu và bắt đầu sửa chữa'],
    Maintenance::REPAIR => ['progress' => 'Cập nhật tiến độ', 'finish' => 'Xác nhận kết quả sửa chữa'],
    default => [],
};
?>
<?php if ($row['TrangThai'] === Maintenance::PENDING && $row['TinhTrang'] === Equipment::BORROWED): ?>
    <p class="alert alert-warning">Thiết bị đang được mượn. Chờ xác nhận trả trước khi tiếp nhận.</p>
<?php endif; ?>
<?php foreach ($forms as $action => $label): ?>
    <?php $value = static fn (string $key, ?string $default = null): string =>
        ($_POST && ($_GET['route'] ?? '') === 'maintenance-' . $action) ? AccountInput::text($_POST, $key) : ($default ?? ''); ?>
    <form class="surface p-4 mb-3" method="post" action="<?= e(route_url('maintenance-' . $action)) ?>" data-confirm="<?= e($label) ?>?">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($row['MaBaoTri']) ?>">
        <h2 class="h5 fw-bold mb-3"><?= e($label) ?></h2>
        <?php if ($action === 'reject'): ?>
            <label class="d-block mb-3">Lý do từ chối<textarea class="form-control" name="reason" maxlength="4000" required><?= e($value('reason')) ?></textarea></label>
        <?php endif; ?>
        <?php if ($action === 'start'): ?>
            <p>Số phiếu bảo trì được cấp khi lưu. Người phụ trách <strong><?= e($row['NguoiXuLy']) ?></strong>.</p>
        <?php endif; ?>
        <?php if (in_array($action, ['start', 'progress'], true)): ?>
            <label class="d-block mb-3">Đơn vị sửa chữa<input class="form-control" name="vendor" maxlength="150" required value="<?= e($value('vendor', $row['DonViSuaChua'])) ?>"></label>
            <label class="d-block mb-3">Ghi chú kỹ thuật<textarea class="form-control" name="technical" maxlength="4000"><?= e($value('technical', $row['GhiChuKyThuat'])) ?></textarea></label>
        <?php endif; ?>
        <?php if ($action === 'progress'): ?>
            <label class="d-block mb-3">Tiến độ gửi người báo cáo<textarea class="form-control" name="progress" maxlength="4000"><?= e($value('progress', $row['NoiDungXuLy'])) ?></textarea></label>
            <label class="d-block mb-3">Kết quả kiểm tra thiết bị<textarea class="form-control" name="inspection" maxlength="4000"><?= e($value('inspection', $row['KetQuaKiemTra'])) ?></textarea></label>
        <?php endif; ?>
        <?php if (in_array($action, ['start', 'progress', 'finish'], true)): ?>
            <label class="d-block mb-3">Chi phí (VNĐ)<input class="form-control" type="number" min="0" max="9999999999999.99" step="0.01" name="cost" placeholder="Chưa xác định" value="<?= e($value('cost', $row['ChiPhi'])) ?>"></label>
        <?php endif; ?>
        <?php if (in_array($action, ['start', 'finish'], true)): ?>
            <label class="d-block mb-3"><?= $action === 'start' ? 'Ngày bắt đầu sửa' : 'Ngày hoàn thành' ?>
                <input class="form-control" type="datetime-local" step="1" name="time" value="<?= e($value('time')) ?>">
                <small class="text-secondary">Để trống để lấy thời điểm xác nhận.</small>
            </label>
        <?php endif; ?>
        <?php if ($action === 'finish'): ?>
            <label class="d-block mb-3">Kết luận kiểm tra<select class="form-select" name="outcome" required>
                <option value="">Chọn kết luận</option>
                <option value="HOAN_THANH" <?= $value('outcome') === Maintenance::DONE ? 'selected' : '' ?>>Đã kiểm tra, đủ điều kiện sử dụng</option>
                <option value="KHONG_THE_SUA" <?= $value('outcome') === Maintenance::FAILED ? 'selected' : '' ?>>Không thể sửa chữa</option>
            </select></label>
            <label class="d-block mb-3">Kết quả sửa chữa hoặc nguyên nhân<textarea class="form-control" name="result" maxlength="4000" required><?= e($value('result')) ?></textarea></label>
        <?php endif; ?>
        <button class="btn <?= $action === 'reject' ? 'btn-outline-danger' : 'btn-primary' ?>"
            <?= $action === 'accept' && $row['TinhTrang'] === Equipment::BORROWED ? 'disabled' : '' ?>><?= e($label) ?></button>
    </form>
<?php endforeach; ?>
