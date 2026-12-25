<ul class="list-group list-group-flush">
    <?php foreach ($records as $record): ?>
        <?php $status = App\Models\Maintenance::STATUSES[$record['TrangThai']]; ?>
        <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <div>
                <a href="<?= e(route_url('maintenance-show', ['id' => $record['MaBaoTri']])) ?>"><?= e($record['SoPhieuBaoTri'] ?? $record['SoYeuCau']) ?></a>
                <div><?= e($record['TenThietBi']) ?> · <?= e(App\Support\LoanTime::display($record['NgayBaoCao'])) ?></div>
            </div>
            <span class="record-status tone-<?= e($status['tone']) ?>"><?= e($status['label']) ?></span>
        </li>
    <?php endforeach; ?>
</ul>
<?php if (!$records): ?><p class="text-secondary mb-0">Chưa có yêu cầu sửa chữa phù hợp.</p><?php endif; ?>
