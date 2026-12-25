<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\InventoryDirectory;
use App\Models\Report;
use App\Support\InventoryInput;
use App\Support\LoanTime;
use App\Support\ReportExport;
use App\Support\ReportFilters;
use DomainException;
use Throwable;

final class ReportController
{
    public const NOTES = [
        'equipment' => 'Hiện trạng tại lúc xem. Nguyên giá là giá trị ghi nhận ban đầu, chưa trừ khấu hao.',
        'intakes' => 'Kỳ nhập tính theo ngày nhập của phiếu đã xác nhận. Danh mục lấy từ dòng nhập. Khi lọc theo danh mục, chỉ cộng các thiết bị thuộc danh mục đó.',
        'loans' => 'Số phiếu tính theo ngày đăng ký và trạng thái hiện tại. Lượt thiết bị tính theo giờ bàn giao hoặc trả thực tế. Phiếu trả muộn tính theo giờ trả thực tế. Danh mục và phòng lấy theo hồ sơ hiện tại.',
        'overdue' => 'Tại lúc xem, phiếu đã bàn giao, chưa trả, và đã qua hạn trả dự kiến. Phòng và danh mục lấy theo hồ sơ hiện tại.',
        'maintenance' => 'Yêu cầu và số lần lập phiếu tính theo ngày báo cáo. Chi phí chỉ tính hồ sơ đã kết thúc, theo ngày kết thúc. Phòng và danh mục lấy theo hồ sơ hiện tại.',
        'costs' => 'Chi phí tính theo ngày kết thúc của phiếu hoàn thành hoặc không thể sửa. Hồ sơ thiếu ngày kết thúc được liệt kê riêng cho mọi kỳ. Phòng và danh mục lấy theo hồ sơ hiện tại.',
    ];

    public static function show(): void
    {
        self::handle('html');
    }

    public static function handle(string $output): void
    {
        $type = $_GET['type'] ?? 'equipment';
        if (!is_string($type) || !isset(ReportFilters::TITLES[$type])) {
            View::error(404, 'Không tìm thấy báo cáo', 'Vui lòng chọn loại báo cáo từ menu.');
            return;
        }
        $fields = ReportFilters::fields($type);
        $options = [];
        $filters = [];
        try {
            $options = self::options($fields, $type);
            $filters = ReportFilters::read($type, $_GET);
            $filterLabels = [];
            $names = ['category' => 'Danh mục', 'room' => 'Phòng', 'funding' => 'Nguồn kinh phí', 'status' => 'Trạng thái'];
            foreach ($names as $key => $label) {
                if (!isset($filters[$key])) {
                    continue;
                }
                $value = $filters[$key];
                if (!isset($options[$key][$value])) {
                    unset($filters[$key]);
                    throw new DomainException($label . ' đã chọn không tồn tại.');
                }
                $filterLabels[] = $label . ' · ' . ($options[$key][$value] ?? $value);
            }
            $pages = [];
            foreach (is_array($_GET['p'] ?? null) ? $_GET['p'] : [] as $key => $value) {
                $pages[$key] = InventoryInput::id(['page' => $value], 'page') ?? 1;
            }
            $export = in_array($output, ['xlsx', 'pdf', 'print'], true);
            if ($output === 'xlsx' && !ReportExport::available('xlsx')) {
                View::error(503, 'Chưa thể xuất Excel', 'Cần cài PhpSpreadsheet và bật các extension PHP trong hướng dẫn Laragon.');
                return;
            }
            $report = Report::data($type, $filters, $pages, $export);
            if ($output === 'charts') {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode($report['charts'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                return;
            }
            $title = ReportFilters::TITLES[$type];
            $meta = [
                'title' => $title, 'type' => $type, 'time' => LoanTime::now(), 'person' => Auth::current()['HoTen'],
                'period' => in_array($type, ['equipment', 'overdue'], true) ? 'Hiện trạng tại thời điểm xem' : ReportFilters::period($filters),
                'scope' => $filterLabels === [] ? 'Toàn trường' : implode(' · ', $filterLabels), 'note' => self::NOTES[$type],
            ];
            if ($export) {
                ReportExport::send($output, $meta, $report);
                return;
            }
            self::render($type, $options, $filters, ['meta' => $meta] + $report);
        } catch (DomainException $error) {
            if ($output !== 'html') {
                View::error(422, 'Bộ lọc không hợp lệ', $error->getMessage());
                return;
            }
            http_response_code(422);
            self::render($type, $options, $filters, ['errors' => [$error->getMessage()]]);
        } catch (Throwable $error) {
            error_log('Báo cáo Tân Trào: ' . get_class($error) . ' tại ' . $error->getFile() . ':' . $error->getLine());
            View::error(500, 'Không thể lập báo cáo', 'Vui lòng thử lại. Nếu lỗi còn xảy ra, báo cho quản trị viên.');
        }
    }

    private static function options(array $fields, string $type): array
    {
        $options = [];
        if (in_array('category', $fields, true)) {
            $options['category'] = array_column(InventoryDirectory::options(false), 'name', 'id');
        }
        if (in_array('room', $fields, true)) {
            $options['room'] = array_column(InventoryDirectory::options(true), 'name', 'id');
        }
        if (in_array('funding', $fields, true)) {
            $funding = Report::funding();
            $options['funding'] = array_combine($funding, $funding);
        }
        if (in_array('status', $fields, true)) {
            $options['status'] = array_map(static fn (array $status): string => $status['label'], ReportFilters::statuses($type));
        }
        return $options;
    }

    private static function render(string $type, array $options, array $filters, array $data): void
    {
        View::render('reports/index', ['title' => ReportFilters::TITLES[$type], 'type' => $type, 'section' => 'reports',
            'layout' => 'dashboard', 'options' => $options, 'filters' => $filters, 'dateFilter' => in_array('from', ReportFilters::fields($type), true)] + $data);
    }
}
