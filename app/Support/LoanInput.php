<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Equipment;
use App\Models\Loan;

final class LoanInput
{
    public static function request(array $source): array
    {
        $errors = [];
        $startText = AccountInput::text($source, 'start');
        $endText = AccountInput::text($source, 'end');
        $start = LoanTime::fromInput($startText);
        $end = LoanTime::fromInput($endText);
        if ($start === null || $end === null) {
            $errors[] = 'Cần nhập ngày giờ mượn và trả dự kiến hợp lệ.';
        } elseif ($start < LoanTime::now() || $end <= $start) {
            $errors[] = 'Thời gian mượn phải từ hiện tại và thời gian trả phải sau thời gian mượn.';
        }

        $ids = [];
        $raw = $source['devices'] ?? [];
        if (!is_array($raw) || $raw === []) {
            $errors[] = 'Vui lòng chọn ít nhất một thiết bị.';
        } else {
            foreach ($raw as $value) {
                $id = InventoryInput::id(['device' => $value], 'device');
                if ($id === null) {
                    $errors[] = 'Có mã thiết bị không hợp lệ.';
                    continue;
                }
                $ids[] = $id;
            }
            if (count($ids) !== count(array_unique($ids))) {
                $errors[] = 'Một thiết bị chỉ được chọn một lần trong phiếu.';
                $ids = array_values(array_unique($ids));
            }
        }
        if (($source['complete'] ?? '') !== '1') {
            $errors[] = 'Biểu mẫu chưa được gửi đầy đủ. Vui lòng tải lại và thử lại.';
        }

        return [
            [
                'start' => $start ?? '', 'end' => $end ?? '', 'startText' => $startText, 'endText' => $endText,
                'purpose' => self::text($source, 'purpose', 'Mục đích mượn', true, $errors),
                'notes' => self::text($source, 'notes', 'Ghi chú', false, $errors),
            ],
            $ids,
            $errors,
        ];
    }

    public static function reason(array $source, string $label, bool $required): array
    {
        $errors = [];
        $reason = self::text($source, 'reason', $label, $required, $errors);

        return [$reason, $errors];
    }

    public static function inspection(array $source, bool $returning): array
    {
        $values = [];
        $errors = [];
        $items = $source['items'] ?? null;
        if (!is_array($items) || $items === [] || ($source['complete'] ?? '') !== '1') {
            return [[], ['Biểu mẫu kiểm tra chưa được gửi đầy đủ. Vui lòng tải lại và thử lại.']];
        }

        foreach ($items as $key => $item) {
            $id = InventoryInput::id(['id' => $key], 'id');
            if ($id === null || (string) $id !== (string) $key || !is_array($item)) {
                $errors[] = 'Dòng kiểm tra thiết bị không hợp lệ.';
                continue;
            }
            $condition = $returning ? InventoryInput::choice($item, 'condition', Loan::RETURN_CONDITIONS) : '';
            if ($returning && $condition === '') {
                $errors[] = 'Vui lòng chọn tình trạng sau khi mượn cho từng thiết bị.';
            }
            $values[$id] = [
                'condition' => $condition,
                'note' => self::text($item, 'note', 'Ghi chú kiểm tra', $condition === Equipment::DAMAGED, $errors),
            ];
        }

        return [$values, array_values(array_unique($errors))];
    }

    private static function text(array $source, string $key, string $label, bool $required, array &$errors): ?string
    {
        $value = str_replace(["\r\n", "\r"], "\n", AccountInput::text($source, $key));
        if (!AccountInput::bounded(str_replace("\n", ' ', $value), 500) || (isset($source[$key]) && !is_string($source[$key]))) {
            $errors[] = $label . ' phải có tối đa 500 ký tự hợp lệ.';
        } elseif ($required && $value === '') {
            $errors[] = $label . ' là thông tin bắt buộc.';
        }

        return $value === '' ? null : $value;
    }
}
