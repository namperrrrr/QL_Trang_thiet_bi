<?php
$fieldName = static fn (string $key): string => $lineIndex === null ? $key : "lines[{$lineIndex}][{$key}]";
$fieldId = static fn (string $key): string => ($lineIndex === null ? 'equipment-' : "line-{$lineIndex}-") . $key;
$fields = [
    ['key' => 'code', 'label' => 'Mã quản lý', 'limit' => 50, 'required' => true, 'class' => 'col-sm-4'],
    ['key' => 'name', 'label' => 'Tên thiết bị', 'limit' => 150, 'required' => true, 'class' => 'col-sm-8'],
    ['key' => 'brand', 'label' => 'Thương hiệu', 'limit' => 100, 'required' => false, 'class' => 'col-sm-4'],
    ['key' => 'model', 'label' => 'Model', 'limit' => 100, 'required' => false, 'class' => 'col-sm-4'],
    ['key' => 'serial', 'label' => 'Số serial', 'limit' => 100, 'required' => false, 'class' => 'col-sm-4'],
];
?>
<div class="row g-3">
    <?php foreach ($fields as $field): ?>
        <div class="<?= e($field['class']) ?>">
            <label class="form-label" for="<?= e($fieldId($field['key'])) ?>"><?= e($field['label']) ?></label>
            <input class="form-control" id="<?= e($fieldId($field['key'])) ?>" name="<?= e($fieldName($field['key'])) ?>"
                   maxlength="<?= e($field['limit']) ?>" value="<?= e($values[$field['key']] ?? '') ?>"
                   <?= $field['required'] ? 'required' : '' ?>>
        </div>
    <?php endforeach; ?>
    <?php foreach (['category' => ['Danh mục', $page['categories']], 'room' => ['Phòng học', $page['rooms']]] as $key => [$label, $options]): ?>
        <div class="col-sm-6">
            <label class="form-label" for="<?= e($fieldId($key)) ?>"><?= e($label) ?></label>
            <select class="form-select" id="<?= e($fieldId($key)) ?>" name="<?= e($fieldName($key)) ?>" required>
                <option value="">Chọn <?= e($key === 'category' ? 'danh mục' : 'phòng') ?></option>
                <?php foreach ($options as $option): ?>
                    <?php $chosen = ($values[$key] ?? null) === (int) $option['id']; ?>
                    <?php if ((int) $option['TrangThai'] === 1 || $chosen): ?>
                        <option value="<?= e($option['id']) ?>" <?= $chosen ? 'selected' : '' ?>>
                            <?= e($option['name']) ?><?= (int) $option['TrangThai'] === 0 ? ' · Ngừng sử dụng' : '' ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>
    <div class="col-sm-6">
        <label class="form-label" for="<?= e($fieldId('price')) ?>"><?= $lineIndex === null ? 'Nguyên giá (₫)' : 'Đơn giá (₫)' ?></label>
        <input class="form-control" id="<?= e($fieldId('price')) ?>" name="<?= e($fieldName('price')) ?>"
               type="number" min="0" max="9999999999999.99" step="0.01" value="<?= e($values['price'] ?? '') ?>"
               <?= $lineIndex === null ? '' : 'required data-line-price' ?>>
    </div>
    <div class="col-sm-6 align-self-end pb-sm-2">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="<?= e($fieldId('loanable')) ?>"
                   name="<?= e($fieldName('loanable')) ?>" value="1" <?= ($values['loanable'] ?? 0) === 1 ? 'checked' : '' ?>
                   <?= !empty($disableLending) ? 'disabled' : '' ?>>
            <label class="form-check-label" for="<?= e($fieldId('loanable')) ?>">Cho phép mượn</label>
        </div>
    </div>
    <div class="col-12">
        <label class="form-label" for="<?= e($fieldId('notes')) ?>">Ghi chú nội bộ</label>
        <textarea class="form-control" id="<?= e($fieldId('notes')) ?>" name="<?= e($fieldName('notes')) ?>"
                  maxlength="255" rows="2"><?= e($values['notes'] ?? '') ?></textarea>
    </div>
</div>
