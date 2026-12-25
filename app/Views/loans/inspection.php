<?php
$returning = $status === App\Models\Loan::HANDED;
$operation = $returning ? 'Xác nhận trả' : 'Xác nhận bàn giao';
?>
<section class="surface p-4 mb-4" aria-labelledby="loan-inspection-title">
    <h2 class="h5 fw-bold mb-3" id="loan-inspection-title"><?= e($operation) ?> toàn bộ thiết bị</h2>
    <form method="post" action="<?= e(route_url($returning ? 'loan-return' : 'loan-handover')) ?>"
          data-loan-confirm="<?= e($operation) ?> toàn bộ thiết bị trong phiếu?">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
        <div class="d-grid gap-3 mb-3">
            <?php foreach ($page['lines'] as $line): ?>
                <?php $deviceId = (int) $line['MaThietBi']; $values = $page['inspection'][$deviceId] ?? []; ?>
                <fieldset class="border rounded p-3">
                    <legend class="float-none w-auto h6 fw-bold"><?= e($line['MaQuanLy'] . ' · ' . $line['TenThietBi']) ?></legend>
                    <div class="row g-3">
                        <?php if ($returning): ?>
                            <div class="col-md-4">
                                <label class="form-label" for="loan-condition-<?= e($deviceId) ?>">Tình trạng khi trả</label>
                                <select class="form-select" id="loan-condition-<?= e($deviceId) ?>" name="items[<?= e($deviceId) ?>][condition]" data-loan-condition required>
                                    <option value="">Chọn tình trạng</option>
                                    <?php foreach (App\Models\Loan::RETURN_CONDITIONS as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= ($values['condition'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <div class="col-md-4">
                                <p class="mb-1 small text-secondary">Tình trạng hiện tại</p>
                                <p class="fw-semibold mb-0"><?= e(App\Models\Equipment::STATUSES[$line['TinhTrang']]['label']) ?></p>
                            </div>
                        <?php endif; ?>
                        <div class="col-md-8">
                            <label class="form-label" for="loan-note-<?= e($deviceId) ?>">
                                <?= $returning ? 'Ghi chú trả (bắt buộc khi hư hỏng)' : 'Ghi chú bàn giao' ?>
                            </label>
                            <textarea class="form-control" id="loan-note-<?= e($deviceId) ?>" name="items[<?= e($deviceId) ?>][note]"
                                      maxlength="500" rows="2" data-loan-inspection-note><?= e($values['note'] ?? '') ?></textarea>
                        </div>
                    </div>
                </fieldset>
            <?php endforeach; ?>
        </div>
        <input type="hidden" name="complete" value="1">
        <button class="btn btn-primary" type="submit"><?= e($operation) ?></button>
    </form>
</section>
