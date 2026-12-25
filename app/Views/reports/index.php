<?php
use App\Support\ReportFilters;
use App\Support\ReportFormat;

$type = $page['type'];
$filters = $page['filters'];
$params = ['type' => $type] + $filters;
?>
<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
    <div><h1 class="h3 fw-bold"><?= e($page['title']) ?></h1>
        <?php if (isset($page['meta'])): ?><p class="text-secondary mb-0"><?= e($page['meta']['period']) ?> · <?= e($page['meta']['scope']) ?></p><?php endif; ?>
    </div>
    <?php if (isset($page['metrics'])): ?>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-primary" href="<?= e(route_url('report-xlsx', $params)) ?>"><i class="bi bi-file-earmark-excel"></i> Xuất Excel</a>
            <a class="btn btn-primary" href="<?= e(route_url('report-pdf', $params)) ?>"><i class="bi bi-file-earmark-pdf"></i> Xuất PDF</a>
            <a class="btn btn-outline-secondary" href="<?= e(route_url('report-print', $params)) ?>">Bản in</a>
        </div>
    <?php endif; ?>
</div>
<nav aria-label="Các báo cáo" class="d-flex gap-2 flex-wrap mb-3">
    <?php foreach (ReportFilters::TITLES as $key => $title): ?>
        <a class="btn btn-sm <?= $key === $type ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= e(route_url('reports', ['type' => $key])) ?>"
            <?= $key === $type ? 'aria-current="page"' : '' ?>><?= e($title) ?></a>
    <?php endforeach; ?>
</nav>
<section class="surface p-3 p-xl-4 mb-4" aria-label="Bộ lọc báo cáo">
    <?php require $views . '/partials/form-errors.php'; ?>
    <form method="get" action="index.php" class="row g-2 align-items-end">
        <input name="route" type="hidden" value="reports"><input name="type" type="hidden" value="<?= e($type) ?>">
        <?php if ($page['dateFilter']): ?>
            <?php foreach (['from' => 'Từ ngày', 'to' => 'Đến ngày', 'month' => 'Tháng', 'year' => 'Năm'] as $key => $label): ?>
                <label class="col-6 col-lg-3"><?= e($label) ?>
                    <?php if ($key === 'month'): ?>
                        <select class="form-select" name="month"><option value="">Cả năm</option>
                            <?php for ($month = 1; $month <= 12; $month++): ?>
                                <option value="<?= $month ?>" <?= (int) ($filters[$key] ?? 0) === $month ? 'selected' : '' ?>><?= $month ?></option>
                            <?php endfor; ?>
                        </select>
                    <?php elseif ($key === 'year'): ?>
                        <input class="form-control" type="number" min="1000" max="9998" name="year" value="<?= e($filters[$key] ?? '') ?>">
                    <?php else: ?>
                        <input class="form-control" type="date" name="<?= e($key) ?>" value="<?= e($filters[$key] ?? '') ?>">
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php foreach (['category' => 'Danh mục', 'room' => 'Phòng học', 'funding' => 'Nguồn kinh phí', 'status' => 'Trạng thái'] as $key => $label): ?>
            <?php if (!isset($page['options'][$key])) { continue; } ?>
            <label class="col-sm-6 col-lg-3"><?= e($label) ?>
                <select class="form-select" name="<?= e($key) ?>"><option value="">Tất cả</option>
                    <?php foreach ($page['options'][$key] as $value => $option): ?>
                        <option value="<?= e($value) ?>" <?= (string) $value === ($filters[$key] ?? null) ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endforeach; ?>
        <div class="col-auto d-flex gap-2"><button class="btn btn-primary">Áp dụng</button>
            <a class="btn btn-outline-secondary" href="<?= e(route_url('reports', ['type' => $type])) ?>">Làm mới</a></div>
    </form>
    <?php if ($page['dateFilter']): ?><p class="small text-secondary mt-2 mb-0">Chọn khoảng ngày hoặc tháng/năm.</p><?php endif; ?>
    <?php if (isset($page['meta'])): ?><p class="small text-secondary mt-2 mb-0"><?= e($page['meta']['note']) ?></p><?php endif; ?>
</section>
<?php if (!isset($page['metrics'])) { return; } ?>
<section class="row g-2 mb-4" aria-label="Số liệu tổng hợp">
    <?php foreach ($page['metrics'] as $label => $value): ?>
        <div class="col-6 col-lg-4 col-xl-3"><div class="surface p-3 h-100">
            <p class="metric-label mb-2"><?= e($label) ?></p><strong class="fs-5 text-break"><?= e(ReportFormat::metric($value)) ?></strong>
        </div></div>
    <?php endforeach; ?>
</section>
<?php require $views . '/reports/charts.php'; ?>
<?php foreach ($page['tables'] as $id => $table): ?>
    <section class="surface p-3 p-xl-4 mb-4" id="<?= e($id) ?>">
        <h2 class="h5 fw-bold mb-3"><?= e($table['title']) ?></h2>
        <div class="table-responsive" tabindex="0" aria-label="<?= e($table['title']) ?>">
            <table class="table data-table align-middle mb-0">
                <thead><tr><?php foreach ($table['columns'] as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach ($table['rows'] as $row): ?>
                    <tr><?php foreach ($table['columns'] as $key => $label): ?>
                        <td class="text-break<?= $type === 'overdue' && in_array($key, ['delay', 'status'], true) ? ' text-danger fw-semibold' : '' ?>"><?= e(ReportFormat::cell($type, $key, $row[$key])) ?></td>
                    <?php endforeach; ?></tr>
                <?php endforeach; ?>
                <?php if (!$table['rows']): ?><tr><td colspan="<?= count($table['columns']) ?>" class="text-center text-secondary py-4">Không có dữ liệu phù hợp.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mt-3">
            <small><?= e($table['total']) ?> dòng</small>
            <?php if ($table['pages'] > 1): ?>
                <?php $offsets = array_map(static fn (array $item): int => $item['page'], $page['tables']); ?>
                <nav class="d-flex align-items-center gap-2" aria-label="Phân trang <?= e($table['title']) ?>">
                    <?php if ($table['page'] > 1): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(route_url('reports', $params + ['p' => array_replace($offsets, [$id => $table['page'] - 1])])) ?>#<?= e($id) ?>">Trước</a>
                    <?php endif; ?>
                    <span><?= e($table['page']) ?> / <?= e($table['pages']) ?></span>
                    <?php if ($table['page'] < $table['pages']): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(route_url('reports', $params + ['p' => array_replace($offsets, [$id => $table['page'] + 1])])) ?>#<?= e($id) ?>">Sau</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </section>
<?php endforeach; ?>
