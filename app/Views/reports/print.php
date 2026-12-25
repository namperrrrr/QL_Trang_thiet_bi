<?php use App\Support\LoanTime; use App\Support\ReportFormat; ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title><?= e($meta['title']) ?></title>
    <style>
        @page { size: A4 <?= $landscape ? 'landscape' : 'portrait' ?>; margin: 12mm 10mm 13mm; }
        body { font: 9pt "DejaVu Sans", Arial, sans-serif; color: #153052; }
        h1 { font-size: 17pt; margin: 0 0 7pt; } h2 { font-size: 11pt; margin: 11pt 0 4pt; page-break-after: avoid; }
        p { margin: 4pt 0; } table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 8pt; }
        thead { display: table-header-group; } tr { page-break-inside: avoid; }
        th, td { border: 1px solid #b8c5d7; padding: 3pt; text-align: left; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
        th { background: #e7eefb; } .summary td:first-child { width: 60%; }
        .signature { text-align: center; width: 42%; margin: 14pt 0 0 58%; page-break-inside: avoid; }
        .sign-space { height: 40pt; } .print-tip { margin-bottom: 12pt; }
        @media print { .print-tip { display: none; } }
    </style>
</head>
<body>
    <?php if (!$pdf): ?><p class="print-tip">Bản in A4. Dùng Ctrl+P và chọn Lưu dưới dạng PDF.</p><?php endif; ?>
    <p><strong>Trường THPT Tân Trào</strong></p>
    <h1><?= e($meta['title']) ?></h1>
    <p>Kỳ thống kê · <?= e($meta['period']) ?></p>
    <p>Phạm vi · <?= e($meta['scope']) ?></p>
    <p>Ngày lập · <?= e(LoanTime::display($meta['time'])) ?> | Người lập · <?= e($meta['person']) ?></p>
    <p><?= e($meta['note']) ?></p>
    <h2>Số liệu tổng hợp</h2>
    <table class="summary"><tbody>
        <?php foreach ($report['metrics'] as $label => $value): ?>
            <tr><td><?= e($label) ?></td><td><?= e(ReportFormat::metric($value)) ?></td></tr>
        <?php endforeach; ?>
    </tbody></table>
    <?php foreach ($report['tables'] as $table): ?>
        <?php
        $longColumns = array_intersect_key($table['columns'], ['damage' => true, 'result' => true]);
        $columns = array_diff_key($table['columns'], $longColumns);
        ?>
        <h2><?= e($table['title']) ?></h2>
        <table>
            <thead><tr><?php foreach ($columns as $label): ?><th><?= e($label) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($table['rows'] as $row): ?>
                <?php
                // Dompdf keeps a row together. Break long cell contents into continuation rows.
                $chunks = [];
                foreach ($columns as $key => $label) {
                    $value = preg_replace('/\s+/u', ' ', ReportFormat::cell($meta['type'], $key, $row[$key]));
                    preg_match_all('/.{1,100}(?:\b|$)|.{1,100}/u', $value, $matches);
                    $chunks[] = $matches[0];
                }
                ?>
                <?php for ($part = 0, $total = max(array_map('count', $chunks)); $part < $total; $part++): ?>
                    <tr><?php foreach ($chunks as $cell): ?><td><?= e(trim($cell[$part] ?? '')) ?></td><?php endforeach; ?></tr>
                <?php endfor; ?>
                <?php foreach ($longColumns as $key => $label): ?>
                    <?php
                    if ($row[$key] === null || $row[$key] === '') { continue; }
                    $value = preg_replace('/\s+/u', ' ', (string) $row[$key]);
                    preg_match_all('/.{1,500}(?:\b|$)|.{1,500}/u', $value, $detail);
                    ?>
                    <?php foreach ($detail[0] as $i => $piece): ?>
                        <tr><td colspan="<?= count($columns) ?>"><strong><?= e($row['code'] ?? $row['request']) ?> · <?= e($label) ?><?= $i > 0 ? ' (tiếp)' : '' ?></strong>
                            <br><?= e(trim($piece)) ?></td></tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <?php if ($table['rows'] === []): ?><tr><td colspan="<?= count($columns) ?>">Không có dữ liệu phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
    <div class="signature"><strong>Người lập báo cáo</strong><br><em>(Ký và ghi rõ họ tên)</em><div class="sign-space"></div><?= e($meta['person']) ?></div>
</body>
</html>
