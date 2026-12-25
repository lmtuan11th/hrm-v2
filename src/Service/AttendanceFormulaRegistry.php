<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;

final class AttendanceFormulaRegistry
{
    public const DAILY = 'paid_work_day_formula';
    public const RESULT = 'paid_work_day_formula_result';
    public const LENGTHS = [
        'std_work_day' => 1000,
        'late_min_formular' => 300,
        'early_min_formular' => 300,
        'night_shift_formular' => 300,
        'annual_leave_formula' => 1000,
        self::DAILY => 500,
    ];

    /** Return the distinct references in order of appearance. */
    public function validate(string $field, string $expression): array
    {
        $group = $this->group($field);
        if (strlen($expression) > self::LENGTHS[$field]) {
            throw new RuntimeException('Công thức vượt quá ' . self::LENGTHS[$field] . ' ký tự.');
        }
        $parser = new AttendanceLegacyFormula(arithmeticOnly: $field === 'annual_leave_formula');
        $names = $parser->validate($expression, array_column($group['variables'], 'example', 'name'));
        if ($names === []) {
            $this->evaluate($field, $expression, []);
        }

        return $names;
    }

    /** Run a trial with exactly the values requested by the expression. */
    public function test(string $field, string $expression, array $values): array
    {
        $names = $this->validate($field, $expression);
        $group = $this->group($field);
        $definitions = array_column($group['variables'], null, 'name');
        if (array_diff(array_keys($values), $names)) {
            throw new RuntimeException('Chỉ nhập các biến có trong công thức.');
        }
        foreach ($names as $name) {
            $value = $values[$name] ?? null;
            if (!is_numeric($value) || !is_finite((float)$value)) {
                throw new RuntimeException("Cần nhập số hữu hạn cho biến $name.");
            }
            if ($definitions[$name]['type'] === 'flag' && !in_array((float)$value, [0.0, 1.0], true)) {
                throw new RuntimeException("Biến $name chỉ nhận 0 hoặc 1.");
            }
        }

        return [
            'variables' => $names,
            'values' => $values,
            'result' => $this->evaluate($field, $expression, $values),
            'unit' => $group['unit'],
        ];
    }

    /** Use the same numeric rules as the corresponding calculation. */
    public function evaluate(string $field, string $expression, array $values): float
    {
        if ($field === 'annual_leave_formula') {
            return (new LeaveBudgetFormula())->evaluate($expression, $values);
        }
        $result = (new AttendanceLegacyFormula())->evaluate($expression, $values);
        if ($field === self::DAILY) {
            if ($result < 0 || $result >= 9999.9999995) {
                throw new RuntimeException('Công hưởng lương phải từ 0 đến 9.999,999999 công.');
            }

            return round($result, 6);
        }

        return $result;
    }

    /** Build the editor catalog and evaluate the sample results. */
    public function metadata(): array
    {
        $groups = [];
        foreach (self::LENGTHS as $field => $length) {
            $group = $this->group($field);
            $group['maxLength'] = $length;
            $group['functions'] = $field === 'annual_leave_formula' ? [] : $this->functions();
            $examples = array_column($group['variables'], 'example', 'name');
            $group['samples'] = [];
            foreach ($group['examples'] as $expression => $label) {
                $names = $this->validate($field, $expression);
                $values = array_intersect_key($examples, array_flip($names));
                $group['samples'][] = [
                    'name' => $label,
                    'description' => $group['scope'],
                    'expression' => $expression,
                    'result' => $this->test($field, $expression, $values)['result'],
                ];
            }
            unset($group['examples']);
            $groups[$field] = $group;
        }

        return $groups;
    }

    /** Describe the allowed context and scope for one configuration field. */
    private function group(string $field): array
    {
        [$name, $description, $scope, $unit, $variables, $examples] = match ($field) {
            'std_work_day' => [
                'Công chuẩn',
                'Số công chuẩn của kỳ chấm công.',
                'Lễ trùng ngày nghỉ có thể bị trừ hai lần. Phân bổ trực theo Subtraction cần công thức tuyến tính.',
                'công',
                [
                    'CountDay' => ['Tổng ngày', 'Tính cả ngày đầu và cuối kỳ.', 'ngày', 30],
                    'CountSat' => ['Thứ Bảy', 'Số thứ Bảy trong kỳ.', 'ngày', 4],
                    'CountSun' => ['Chủ nhật', 'Số Chủ nhật trong kỳ.', 'ngày', 4],
                    'CountHoliday' => ['Ngày lễ', 'Số bản ghi lễ trong kỳ, kể cả lễ trùng ngày nghỉ.', 'ngày', 1],
                ],
                [
                    'CountDay - CountSat - CountSun' => 'Làm từ thứ Hai đến thứ Sáu',
                    'CountDay - CountSun' => 'Làm từ thứ Hai đến thứ Bảy',
                    'CountDay - CountSun - CountHoliday' => 'Trừ Chủ nhật và ngày lễ',
                ],
            ],
            'late_min_formular' => [
                'Đi trễ', 'Xử lý số phút đi trễ.', 'Phân tích ngày công trước khi tính giờ hưởng lương.', 'phút',
                ['LateMin' => ['Đi trễ', 'Số phút trễ trước khi xử lý công thức.', 'phút', 25]],
                [
                    'IF(LateMin <= 5, 0, LateMin)' => 'Cho phép trễ tối đa 5 phút',
                    'MAX(0, LateMin - 5)' => 'Chỉ tính phần vượt 5 phút',
                    'CEIL(LateMin / 15) * 15' => 'Làm tròn lên mỗi 15 phút',
                ],
            ],
            'early_min_formular' => [
                'Về sớm', 'Xử lý số phút về sớm.', 'Phân tích ngày công trước khi tính giờ hưởng lương.', 'phút',
                ['EarlyMin' => ['Về sớm', 'Số phút sớm trước khi xử lý công thức.', 'phút', 15]],
                [
                    'IF(EarlyMin <= 5, 0, EarlyMin)' => 'Cho phép về sớm tối đa 5 phút',
                    'MAX(0, EarlyMin - 10)' => 'Chỉ tính phần vượt 10 phút',
                ],
            ],
            'night_shift_formular' => [
                'Giờ đêm', 'Xử lý thời lượng làm đêm.', 'Khi tính giờ đêm theo ca.', 'phút',
                ['NightShiftMin' => ['Làm đêm', 'Thời lượng làm đêm trước khi làm tròn.', 'phút', 90]],
                ['NightShiftMin' => 'Giữ nguyên phút làm đêm'],
            ],
            'annual_leave_formula' => [
                'Phép năm', 'Hạn mức phép năm tại thời điểm phân tích.',
                'Chỉ hỗ trợ số học và biến số. Không dùng hàm, so sánh hoặc logic.', 'ngày phép',
                [
                    'Year' => ['Năm', 'Năm phân tích.', 'năm', 2026],
                    'MonthNumber' => ['Tháng', 'Tháng đang xét.', 'tháng', 6],
                    'Budget' => ['Định mức', 'Hạn mức cơ sở của tháng đang xét.', 'ngày phép', 12],
                    'AccruedBudget' => ['Lũy kế', 'Hạn mức cơ sở tính đến hết tháng đang xét.', 'ngày phép', 6],
                    'DaySeniority' => ['Ngày lẻ', 'Số ngày lẻ của thâm niên.', 'ngày', 5],
                    'MonthSeniority' => ['Thâm niên', 'Số tháng tròn của thâm niên.', 'tháng', 24],
                    'IsQuit' => ['Nghỉ việc', 'Đã nghỉ đến cuối tháng.', '0/1', 0],
                    'IsHire' => ['Vào làm', 'Vào làm trong tháng.', '0/1', 0],
                    'IsProbation' => ['Thử việc', 'Ngày hết thử việc từ đầu tháng trở đi.', '0/1', 0],
                ],
                ['[Budget]' => 'Giữ định mức cơ sở'],
            ],
            self::DAILY => [
                'Công thức công hưởng lương theo ngày',
                'Công làm việc trước điều chỉnh trực. Mẫu giảm công chỉ áp dụng khi được chọn và lưu.',
                'Chỉ Addition, một ca InOut đủ giờ vào/ra. Giữ công gốc cho ngày nghỉ, lễ, phép, trực, ra trực, '
                    . 'công tác, thai sản, thiếu log, nhiều ca và NoInOut. Subtraction giữ nguyên.',
                'công',
                [
                    'LateMinRaw' => ['Trễ gốc', 'Phút đi trễ trước xử lý.', 'phút', 25],
                    'EarlyMinRaw' => ['Sớm gốc', 'Phút về sớm trước xử lý.', 'phút', 0],
                    'LateMin' => ['Trễ', 'Phút trễ sau xử lý.', 'phút', 25],
                    'EarlyMin' => ['Sớm', 'Phút sớm sau xử lý.', 'phút', 0],
                    'LateEarlyMin' => ['Tổng trễ sớm', 'Tổng phút trễ và sớm sau xử lý.', 'phút', 25],
                    'ShiftHours' => ['Giờ ca', 'Giờ làm việc theo ca.', 'giờ', 8],
                    'ShiftPaidHours' => ['Giờ hưởng lương ca', 'Mặc định theo giờ ca khi chưa khai báo.', 'giờ', 8],
                    'WorkHours' => ['Giờ làm', 'Giờ làm việc đã tính.', 'giờ', 7.5833333],
                    'WorkPaidHours' => ['Giờ hưởng lương', 'Giờ hưởng lương gốc trước công thức.', 'giờ', 7.5833333],
                    'PaidLeaveHours' => ['Nghỉ có lương', 'Giờ nghỉ có lương, bằng 0 trong phạm vi áp dụng.', 'giờ', 0],
                    'UnpaidLeaveHours' => ['Nghỉ không lương', 'Giờ nghỉ không lương, bằng 0 khi áp dụng.', 'giờ', 0],
                    'BasePaidDays' => ['Công gốc', 'WorkPaidHours chia cho ShiftPaidHours.', 'công', 0.9479167],
                    'HasTimeIn' => ['Có giờ vào', 'Có giờ vào đã phân tích.', '0/1', 1],
                    'HasTimeOut' => ['Có giờ ra', 'Có giờ ra đã phân tích.', '0/1', 1],
                    'HasFullInOut' => ['Đủ vào/ra', 'Có cả giờ vào và giờ ra.', '0/1', 1],
                    'IsWorkday' => ['Ngày làm việc', 'Loại ngày là Workday.', '0/1', 1],
                    'IsWeekend' => ['Ngày nghỉ', 'Ngày nghỉ theo lịch.', '0/1', 0],
                    'IsHoliday' => ['Ngày lễ', 'Ngày lễ theo lịch.', '0/1', 0],
                ],
                [
                    'BasePaidDays' => 'Giữ công gốc',
                    'IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)' => 'Trễ hoặc sớm thì mất công làm việc',
                    'IF(LateEarlyMin > 30, 0, BasePaidDays)' => 'Mất công khi tổng vượt 30 phút',
                    'IF(LateEarlyMin > 30, BasePaidDays / 2, BasePaidDays)' => 'Giảm nửa công khi tổng vượt 30 phút',
                    'ROUND(BasePaidDays, 2)' => 'Làm tròn công đến hai chữ số',
                ],
            ],
            default => throw new RuntimeException('Nhóm công thức không được hỗ trợ.'),
        };
        $definitions = [];
        foreach ($variables as $variable => [$label, $meaning, $measure, $example]) {
            $definitions[] = [
                'name' => $variable,
                'label' => $label,
                'description' => $meaning,
                'type' => $measure === '0/1' ? 'flag' : 'number',
                'unit' => $measure,
                'example' => $example,
            ];
        }

        return [
            'code' => $field,
            'name' => $name,
            'description' => $description,
            'scope' => $scope,
            'unit' => $unit,
            'variables' => $definitions,
            'examples' => $examples,
        ];
    }

    /** Describe the parser whitelist for the editor. */
    private function functions(): array
    {
        $functions = [];
        foreach (AttendanceLegacyFormula::FUNCTIONS as $name => $arity) {
            [$syntax, $description, $example] = match ($name) {
                'IF' => ['IF(điều kiện, đúng, sai)', 'Chỉ tính nhánh được chọn.', 'IF(1 > 0, 1, 0)'],
                'MIN' => ['MIN(a, b, ...)', 'Giá trị nhỏ nhất.', 'MIN(8, 10)'],
                'MAX' => ['MAX(a, b, ...)', 'Giá trị lớn nhất.', 'MAX(0, 5 - 10)'],
                'ROUND' => ['ROUND(số, độ chính xác)', 'Làm tròn từ -15 đến 15 chữ số.', 'ROUND(0.9479167, 2)'],
                'CEIL' => ['CEIL(số)', 'Làm tròn lên số nguyên.', 'CEIL(25 / 15)'],
                'FLOOR' => ['FLOOR(số)', 'Làm tròn xuống số nguyên.', 'FLOOR(25 / 15)'],
                'ABS' => ['ABS(số)', 'Giá trị tuyệt đối.', 'ABS(-10)'],
            };
            $functions[] = compact('name', 'syntax', 'description', 'example');
        }

        return $functions;
    }
}
