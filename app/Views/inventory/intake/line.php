<fieldset class="surface p-3 p-xl-4" data-intake-line>
    <legend class="float-none w-auto h6 fw-bold mb-2" data-intake-label>Thiết bị<?= is_int($lineIndex) ? ' ' . e($lineIndex + 1) : '' ?></legend>
    <?php require $views . '/inventory/partials/physical-fields.php'; ?>
    <button type="button" class="btn btn-sm btn-outline-secondary mt-3" data-remove-line>
        <i class="bi bi-x-lg" aria-hidden="true"></i> Bỏ dòng này
    </button>
</fieldset>
