<?php
$badge = App\Models\Loan::STATUSES[$request['TrangThai']];
$due = $request['ThoiGianTraDuKien'];
$overdue = $request['TrangThai'] === App\Models\Loan::HANDED && $page['now'] > $due;
$expired = $request['TrangThai'] === App\Models\Loan::APPROVED && $page['now'] >= $due;
$late = $request['TrangThai'] === App\Models\Loan::RETURNED && $request['ThoiGianTraThucTe'] > $due;
?>
<span class="record-status tone-<?= e($badge['tone']) ?>"><?= e($badge['label']) ?></span>
<?php if ($overdue): ?>
    <span class="record-status tone-red">Quá hạn <?= e(App\Support\LoanTime::delay($due, $page['now'])) ?></span>
<?php elseif ($expired): ?>
    <span class="record-status tone-amber">Hết thời gian bàn giao</span>
<?php elseif ($late): ?>
    <span class="record-status tone-amber">Trả muộn <?= e(App\Support\LoanTime::delay($due, $request['ThoiGianTraThucTe'])) ?></span>
<?php endif; ?>
