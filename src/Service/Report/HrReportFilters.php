<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;

final class HrReportFilters
{
    public const GROUPS = ['Dưới 1 năm', '1 đến dưới 3 năm', '3 đến dưới 5 năm', '5 đến dưới 10 năm', 'Từ 10 năm'];
    public const PROBATION = ['active' => 'Đang thử việc', 'soon' => 'Sắp kết thúc', 'due' => 'Đến hạn hoặc quá hạn'];
    public const EXPIRY = [
        'valid' => 'Còn hiệu lực',
        'soon' => 'Sắp hết hạn',
        'today' => 'Hết hạn hôm nay',
        'expired' => 'Đã quá hạn',
    ];
    public const WORK = ['working' => 'Đang làm việc', 'quit' => 'Đã nghỉ việc', 'all' => 'Tất cả'];
    public const REFERENCES = [
        'location_id' => 'Địa điểm làm việc',
        'position_id' => 'Vị trí công việc',
        'job_title_id' => 'Chức danh',
        'employee_group_id' => 'Nhóm nhân viên',
        'employee_type_id' => 'Loại nhân viên',
    ];

    public readonly array $values;
    public readonly string $day;
    public readonly int $page;
    public readonly string $sort;
    public readonly string $direction;
    public readonly string $drill;
    public readonly string $metric;

    public static function fields(string $report): array
    {
        $fields = match ($report) {
            'employee-movements', 'work-histories' => [
                'from' => [$report === 'work-histories' ? 'Hiệu lực từ ngày' : 'Từ ngày', 'date', null],
                'to' => [$report === 'work-histories' ? 'Hiệu lực đến ngày' : 'Đến ngày', 'date', null],
            ],
            'workforce-structure' => ['day' => ['Ngày báo cáo', 'date', null]],
            'resignations' => [
                'from' => ['Nghỉ việc từ ngày', 'date', null],
                'to' => ['Nghỉ việc đến ngày', 'date', null],
                'reason_resign_id' => ['Lý do nghỉ việc', 'reference', 'reason_resign_id'],
            ],
            'probation-contract-expiry', 'contract-expiry' => [
                'day' => ['Ngày báo cáo', 'date', null],
                'end_from' => ['Hết hạn từ ngày', 'date', null],
                'end_to' => ['Hết hạn đến ngày', 'date', null],
                'warning' => ['Số ngày cảnh báo', 'integer', 4],
                'state' => ['Trạng thái hết hạn', 'enum', self::EXPIRY],
                'contract_status' => ['Trạng thái hợp đồng', 'reference', 'contract_status'],
            ],
            'birthdays' => [
                'month' => ['Tháng sinh nhật', 'enum', array_combine(range(1, 12), range(1, 12))],
                'year' => ['Năm báo cáo', 'integer', 4],
            ],
            'probation' => [
                'day' => ['Ngày báo cáo', 'date', null],
                'start_from' => ['Vào làm từ ngày', 'date', null],
                'start_to' => ['Vào làm đến ngày', 'date', null],
                'end_from' => ['Kết thúc thử việc từ ngày', 'date', null],
                'end_to' => ['Kết thúc thử việc đến ngày', 'date', null],
                'state' => ['Trạng thái thử việc', 'enum', self::PROBATION],
            ],
            'seniority' => [
                'day' => ['Ngày tính thâm niên', 'date', null],
                'min_months' => ['Từ số tháng công tác', 'integer', 4],
                'max_months' => ['Đến số tháng công tác', 'integer', 4],
                'group' => ['Nhóm thâm niên', 'enum', self::GROUPS],
            ],
        };
        if ($report === 'work-histories') {
            $fields['rotation'] = ['Mã loại điều chuyển', 'integer', 10];
        }
        if ($report === 'contract-expiry') {
            $fields['contract_type_id'] = ['Loại hợp đồng', 'reference', 'contract_type_id'];
            $fields['next'] = ['Hợp đồng tiếp theo', 'enum', ['yes' => 'Đã ký', 'no' => 'Chưa xác định']];
        }
        if (in_array($report, ['birthdays', 'seniority'], true)) {
            $fields['work'] = ['Trạng thái làm việc', 'enum', self::WORK];
        }
        foreach (self::REFERENCES as $id => $label) {
            $fields[$id] = [$label, 'reference', $id];
        }
        $fields['org_structure_id'] = ['Đơn vị', 'tree', null];
        if (!in_array($report, ['employee-movements', 'workforce-structure'], true)) {
            $fields['employee_id'] = ['Nhân viên', 'employee', null];
        }

        return $fields;
    }

    public static function defaults(string $report): array
    {
        return match ($report) {
            'employee-movements', 'work-histories', 'resignations' => ['from' => date('Y-m-01'), 'to' => date('Y-m-d')],
            'birthdays' => ['month' => date('n'), 'year' => date('Y'), 'work' => 'working'],
            'seniority' => ['day' => date('Y-m-d'), 'work' => 'working'],
            default => ['day' => date('Y-m-d')],
        };
    }

    public function __construct(string $report, array $input)
    {
        $values = self::defaults($report);
        foreach (self::fields($report) as $key => [$label, $kind, $choices]) {
            $value = self::text($input, $key);
            if ($value === '') {
                continue;
            }
            $valid = match ($kind) {
                'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
                    && checkdate((int)substr($value, 5, 2), (int)substr($value, 8), (int)$value),
                'enum' => array_key_exists($value, $choices),
                'integer' => ctype_digit($value) && strlen($value) <= $choices,
                'reference' => $key === 'contract_status' || self::positive($value),
                default => self::positive($value),
            };
            if (!$valid) {
                throw new ApiProblemException($label . ' không hợp lệ.', 422);
            }
            $values[$key] = $value;
        }
        foreach (['start_from' => 'start_to', 'end_from' => 'end_to', 'min_months' => 'max_months', 'from' => 'to'] as $from => $to) {
            if (isset($values[$from], $values[$to]) && $values[$from] > $values[$to]) {
                throw new ApiProblemException('Giá trị bắt đầu phải trước hoặc bằng giá trị kết thúc.', 422);
            }
        }
        if (isset($values['year']) && (int)$values['year'] < 1000) {
            throw new ApiProblemException('Năm báo cáo không hợp lệ.', 422);
        }
        $this->values = $values;
        $this->day = $values['day'] ?? $values['to'] ?? date('Y-m-d');
        $page = self::text($input, 'page');
        $page = $page === '' ? '1' : $page;
        $this->sort = self::text($input, 'sort');
        $this->direction = strtolower(self::text($input, 'direction') ?: 'asc');
        if (!self::positive($page) || !in_array($this->direction, ['asc', 'desc'], true)) {
            throw new ApiProblemException('Phân trang hoặc sắp xếp không hợp lệ.', 422);
        }
        $this->page = (int)$page;
        $this->drill = self::text($input, 'drill');
        $this->metric = self::text($input, 'metric');
    }

    private static function positive(string $value): bool
    {
        return ctype_digit($value) && strlen($value) <= 10 && (int)$value > 0;
    }

    private static function text(array $input, string $key): string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value) || mb_strlen($value) > 100) {
            throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 422);
        }

        return trim($value);
    }

    public function period(): string
    {
        if (isset($this->values['month'])) {
            return sprintf('Tháng %02d/%d', $this->values['month'], $this->values['year']);
        }
        $format = static fn(string $day): string => implode('/', array_reverse(explode('-', $day)));

        return isset($this->values['from']) ? $format($this->values['from']) . ' – ' . $format($this->day)
            : 'Ngày báo cáo ' . $format($this->day);
    }
}
