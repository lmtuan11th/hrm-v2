<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\ContractType;
use App\Exception\ApiProblemException;
use Cake\ORM\Locator\LocatorInterface;
use DateTimeImmutable;

final class HrReportService
{
    private const PAGE_SIZE = 30;
    private const PERSON = ['employee_code' => 'Mã nhân viên', 'employee_name' => 'Họ tên'];
    private const JOB = ['org_structure_name' => 'Đơn vị', 'position_name' => 'Vị trí', 'job_title_name' => 'Chức danh'];
    private const GENDERS = ['Male' => 'Nam', 'Female' => 'Nữ', 'Other' => 'Khác'];
    private const DATES = ['dob', 'birthday', 'date_employment', 'date_end_probation', 'date_quit', 'day', 'date_start', 'date_signed', 'date_end', 'date_effective', 'date_expiry'];
    private const NUMBERS = ['number', 'days', 'remaining', 'age', 'years', 'months', 'duration_month', 'count', 'rate', 'rotation'];

    private readonly HrReportSource $source;
    private array $kpis = [];
    private array $summary = [];
    private array $chart = [];
    private array $totals = [];
    private array $warnings = [];

    public function __construct(LocatorInterface $tables, int $userId, private readonly string $report)
    {
        $this->source = new HrReportSource($tables, $userId);
    }

    public function options(): array
    {
        return $this->source->options($this->report);
    }

    public function employees(string $keyword): array
    {
        return $this->source->lookup($keyword);
    }

    public function report(HrReportFilters $filters, bool $export = false, bool $detail = false): array
    {
        $statistics = in_array($this->report, ['employee-movements', 'workforce-structure'], true);
        if ($detail && !$statistics) {
            throw new ApiProblemException('Báo cáo không có chỉ tiêu chi tiết.', 422);
        }
        $people = $this->source->people($filters, $this->report);
        $rows = match ($this->report) {
            'work-histories' => $this->histories($people, $filters),
            'employee-movements', 'workforce-structure' => $this->statistics($people, $filters, $detail),
            'resignations' => $this->resignations($people, $filters),
            'contract-expiry', 'probation-contract-expiry' => $this->expiry($people, $filters),
            default => $this->individual($people, $filters),
        };
        $fields = $detail ? [
            ...self::PERSON, ...self::JOB, 'location_name' => 'Địa điểm làm việc',
            ...($this->report === 'employee-movements' ? ['day' => 'Ngày', 'event' => 'Chỉ tiêu']
                : ['gender' => 'Giới tính', 'age' => 'Tuổi', 'group_name' => 'Thâm niên']),
        ] : $this->columns();
        $sort = $filters->sort ?: ($this->report === 'birthdays' ? 'birthday' : '');
        if ($sort !== '') {
            if (!isset($fields[$sort])) {
                throw new ApiProblemException('Cột sắp xếp không hợp lệ.', 422);
            }
            $factor = $filters->direction === 'asc' ? 1 : -1;
            usort($rows, static function (array $a, array $b) use ($sort, $factor): int {
                $left = $a[$sort] ?? null;
                $right = $b[$sort] ?? null;
                if ($left === null || $right === null) {
                    return ($left === null) <=> ($right === null);
                }

                return $factor * (is_string($left) ? strnatcasecmp($left, (string)$right) : $left <=> $right);
            });
        }
        $columns = [];
        $numbers = $this->report === 'employee-movements'
            ? [...self::NUMBERS, ...array_keys(HrReportStatistics::MOVEMENTS)] : self::NUMBERS;
        foreach (['number' => 'STT', ...$fields] as $key => $label) {
            $type = match (true) {
                in_array($key, self::DATES, true) => 'Date',
                in_array($key, $numbers, true) => 'Number',
                $key === 'state' => 'Status',
                default => 'Text',
            };
            $columns[$key] = compact('label', 'type');
        }
        $total = count($rows);
        $page = $export ? 1 : min($filters->page, max(1, (int)ceil($total / self::PAGE_SIZE)));
        $offset = ($page - 1) * self::PAGE_SIZE;
        if (!$export) {
            $rows = array_slice($rows, $offset, self::PAGE_SIZE);
        }
        foreach ($rows as $index => &$row) {
            $row['number'] = $offset + $index + 1;
            $row = array_intersect_key($row, $columns + ['employee_id' => true, 'contract_id' => true, 'drill' => true]);
        }
        unset($row);

        return [
            'rows' => $rows,
            'columns' => $columns,
            'total' => $total,
            'page' => $page,
            'page_size' => self::PAGE_SIZE,
            'kpis' => $this->kpis,
            'summary' => $this->summary,
            'chart' => $this->chart,
            'totals' => $this->totals,
            'warnings' => [...$this->source->warnings(), ...$this->warnings],
        ];
    }

    private function columns(): array
    {
        return match ($this->report) {
            'employee-movements' => ['org_structure_name' => 'Đơn vị', ...HrReportStatistics::MOVEMENTS],
            'workforce-structure' => HrReportStatistics::STRUCTURE,
            'work-histories' => [
                ...self::PERSON, 'date_effective' => 'Ngày hiệu lực', 'date_expiry' => 'Ngày hết hiệu lực',
                'old_org_structure_name' => 'Đơn vị trước', 'org_structure_name' => 'Đơn vị sau',
                'old_position_name' => 'Vị trí trước', 'position_name' => 'Vị trí sau',
                'old_job_title_name' => 'Chức danh trước', 'job_title_name' => 'Chức danh sau',
                'rotation' => 'Mã điều chuyển', 'change' => 'Loại thay đổi', 'note' => 'Ghi chú',
            ],
            'resignations' => [
                ...self::PERSON, ...self::JOB, 'date_employment' => 'Ngày vào làm', 'date_quit' => 'Ngày nghỉ việc',
                'duration' => 'Tổng thời gian công tác', 'reason' => 'Lý do nghỉ việc',
                'termination_type' => 'Hình thức nghỉ việc', 'note' => 'Ghi chú',
            ],
            'probation-contract-expiry', 'contract-expiry' => [
                ...self::PERSON, 'org_structure_name' => 'Đơn vị', 'position_name' => 'Vị trí',
                'contract_no' => 'Số hợp đồng', 'contract_type_name' => 'Loại hợp đồng',
                'date_signed' => 'Ngày ký', 'date_start' => 'Ngày bắt đầu', 'date_end' => 'Ngày hết hạn',
                ...($this->report === 'contract-expiry' ? ['duration_month' => 'Thời hạn (tháng)'] : []),
                'remaining' => 'Số ngày còn lại', 'state' => 'Trạng thái hết hạn', 'status' => 'Trạng thái hợp đồng',
                'next' => 'Hợp đồng tiếp theo',
                ...($this->report === 'contract-expiry' ? ['appendix' => 'Phụ lục hiệu lực'] : []),
            ],
            'probation' => [
                ...self::PERSON, 'location_name' => 'Địa điểm làm việc', ...self::JOB,
                'date_employment' => 'Ngày vào làm', 'date_end_probation' => 'Kết thúc thử việc',
                'days' => 'Số ngày đã qua', 'remaining' => 'Số ngày còn lại',
                'direct_supervisor_name' => 'Quản lý trực tiếp', 'state' => 'Trạng thái thử việc',
            ],
            'birthdays' => [
                ...self::PERSON, 'gender' => 'Giới tính', 'dob' => 'Ngày sinh', 'birthday' => 'Sinh nhật trong năm',
                'age' => 'Tuổi trong năm', ...self::JOB, 'remaining' => 'Số ngày đến sinh nhật', 'state' => 'Trạng thái',
            ],
            'seniority' => [
                ...self::PERSON, ...self::JOB, 'date_employment' => 'Ngày vào làm',
                'date_end_probation' => 'Kết thúc thử việc', 'day' => 'Ngày tính thâm niên',
                'years' => 'Số năm công tác', 'months' => 'Tổng số tháng', 'duration' => 'Tổng thời gian công tác',
                'group_name' => 'Nhóm thâm niên',
            ],
        };
    }

    private function statistics(array $people, HrReportFilters $filters, bool $detail): array
    {
        $statistics = new HrReportStatistics($this->source, $filters);
        $rows = $statistics->calculate($people, $this->report === 'employee-movements', $detail);
        if (!$detail && $this->report === 'workforce-structure') {
            $this->chart = array_values(array_filter($rows, static fn(array $row): bool => $row['dimension'] === 'Giới tính'));
        }
        $this->kpis = $statistics->kpis;
        $this->totals = $statistics->totals;
        $this->warnings = $statistics->warnings;

        return $rows;
    }

    private function histories(array $people, HrReportFilters $filters): array
    {
        $rows = [];
        $values = $filters->values;
        foreach ($people as $person) {
            $previous = [];
            foreach ($this->source->histories($person['id']) as $history) {
                $before = $previous;
                $previous = $history;
                $date = $history['date_effective'];
                if (!self::inRange($date, $values) || !$this->source->matches($history, $values)
                    || (isset($values['rotation']) && (string)$history['job_rotation_type'] !== $values['rotation'])
                ) {
                    continue;
                }
                $current = $this->source->at($person['id'], $date);
                $row = self::person($person, $history) + $history;
                $row['rotation'] = $history['job_rotation_type'];
                $row['note'] = $history['description'];
                $changes = [];
                if (!$current || !$this->source->allowed($before)
                    || ($before && (!$before['date_expiry'] || $before['date_expiry'] >= $date)
                        && (!$before['date_quit'] || $before['date_quit'] > $date))
                ) {
                    $before = [];
                }
                foreach (['org_structure' => 'Đơn vị', 'position' => 'Vị trí', 'job_title' => 'Chức danh'] as $key => $label) {
                    $row['old_' . $key . '_name'] = $before[$key . '_name'] ?? null;
                    if ($before && $before[$key . '_id'] !== $history[$key . '_id']) {
                        $changes[] = $label;
                    }
                }
                $row['change'] = $changes ? implode(', ', $changes) : null;
                $rows[] = $row;
            }
        }
        $this->kpis = ['Số mốc công tác' => count($rows), 'Số nhân viên' => count(array_unique(array_column($rows, 'employee_id')))];

        return $rows;
    }

    private function resignations(array $people, HrReportFilters $filters): array
    {
        $reasons = $this->source->reasons();
        $rows = [];
        foreach ($people as $person) {
            $quit = $person['date_quit'];
            if (!$quit) {
                continue;
            }
            $assignment = $this->source->at($person['id'], $quit, true);
            if (!$this->source->matches($assignment, $filters->values)) {
                continue;
            }
            $reason = $person['reason_resign_id'] ?? $assignment['reason_resign_id'] ?? null;
            if (isset($filters->values['reason_resign_id']) && (int)$reason !== (int)$filters->values['reason_resign_id']) {
                continue;
            }
            $row = self::person($person, $assignment);
            $row['reason'] = $reasons[$reason] ?? null;
            $row['termination_type'] = $person['termination_type'];
            $row['note'] = $person['other_reason_resign'] ?? $assignment['other_reason_resign'] ?? null;
            if ($person['date_employment'] && $person['date_employment'] <= $quit) {
                $row += self::tenure($person['date_employment'], $quit);
            }
            $rows[] = $row;
            $unit = $row['org_structure_name'] ?? 'Chưa xác định';
            $month = substr($quit, 5, 2) . '/' . substr($quit, 0, 4);
            $group = $row['group_name'] ?? 'Chưa xác định';
            foreach (['Đơn vị' => $unit, 'Tháng nghỉ' => $month, 'Thâm niên' => $group] as $key => $label) {
                $this->summary[$key][$label] = ($this->summary[$key][$label] ?? 0) + 1;
            }
        }
        $this->kpis = ['Tổng nhân viên nghỉ việc' => count($rows)];

        return $rows;
    }

    private function expiry(array $people, HrReportFilters $filters): array
    {
        $values = $filters->values;
        $type = HrReportSource::type($this->report)->value;
        $counts = array_fill_keys(HrReportFilters::EXPIRY, 0);
        $signed = 0;
        $missing = 0;
        $rows = [];
        foreach ($this->source->contracts($people, $filters->day, $this->report) as $id => $contracts) {
            foreach ($contracts as $contract) {
                if ($contract['type'] !== $type || $contract['date_start'] > $filters->day
                    || !$this->source->matches($contract['assignment'], $values)
                    || (isset($values['contract_status']) && $values['contract_status'] !== (string)$contract['status'])
                    || (isset($values['contract_type_id']) && (int)$values['contract_type_id'] !== (int)$contract['contract_type_id'])
                ) {
                    continue;
                }
                $end = $contract['date_end'];
                if (!$end) {
                    $missing++;
                    continue;
                }
                if (!self::inRange($end, $values, 'end_')) {
                    continue;
                }
                $remaining = self::days($filters->day, $end);
                $warning = $values['warning'] ?? $contract['warning'] ?? 30;
                $state = match (true) {
                    $remaining < 0 => 'expired',
                    $remaining === 0 => 'today',
                    $remaining <= $warning => 'soon',
                    default => 'valid',
                };
                $next = self::successor($contract, $contracts);
                if ((isset($values['state']) && $values['state'] !== $state)
                    || (isset($values['next']) && $values['next'] !== ($next ? 'yes' : 'no'))
                ) {
                    continue;
                }
                $row = self::person($people[$id], $contract['assignment']) + $contract;
                $row['contract_id'] = $contract['id'];
                $row['remaining'] = $remaining;
                $row['state'] = HrReportFilters::EXPIRY[$state];
                $row['next'] = $next ? 'Đã ký' . ($next['contract_no'] ? ' · ' . $next['contract_no'] : '') : 'Chưa xác định';
                $row['appendix'] = implode(', ', $contract['appendices'] ?? []) ?: null;
                $rows[] = $row;
                $counts[$row['state']]++;
                $signed += (int)($next !== null);
            }
        }
        if ($missing) {
            $this->warnings[] = $missing . ' hợp đồng thiếu ngày kết thúc, chưa xác định được hạn.';
        }
        $this->kpis = ['Tổng hợp đồng' => count($rows), ...$counts, 'Đã có hợp đồng tiếp theo' => $signed];

        return $rows;
    }

    private static function successor(array $current, array $contracts): ?array
    {
        foreach ($contracts as $candidate) {
            if ($candidate['date_signed'] && $candidate['date_start'] > $current['date_start']
                && in_array($candidate['type'], [ContractType::FixedTerm->value, ContractType::Indefinite->value], true)
            ) {
                return $candidate;
            }
        }

        return null;
    }

    private function individual(array $people, HrReportFilters $filters): array
    {
        $values = $filters->values;
        $day = $filters->day;
        $rows = [];
        $counts = array_fill_keys(HrReportFilters::PROBATION, 0);
        foreach ($people as $person) {
            $hire = $person['date_employment'];
            $quit = $person['date_quit'];
            if ($hire === null || $hire > $day || ($quit !== null && $quit < $hire)) {
                continue;
            }
            $left = $quit !== null && $quit <= $day;
            $work = $values['work'] ?? 'working';
            if (($work === 'working' && $left) || ($work === 'quit' && !$left)) {
                continue;
            }
            $at = $left ? $quit : $day;
            $assignment = $this->source->at($person['id'], $at, $left);
            if (!$this->source->matches($assignment, $values)) {
                continue;
            }
            $row = self::person($person, $assignment);
            if ($this->report === 'probation') {
                $end = $person['date_end_probation'];
                if ($end < $hire || !self::inRange($hire, $values, 'start_') || !self::inRange($end, $values, 'end_')) {
                    continue;
                }
                $remaining = self::days($day, $end);
                $state = $remaining <= 0 ? 'due' : ($remaining <= 7 ? 'soon' : 'active');
                if (isset($values['state']) && $values['state'] !== $state) {
                    continue;
                }
                $row['days'] = self::days($hire, $day);
                $row['remaining'] = $remaining;
                $row['state'] = HrReportFilters::PROBATION[$state];
                $counts[$row['state']]++;
            } elseif ($this->report === 'birthdays') {
                $dob = $person['dob'];
                $year = (int)$values['year'];
                if (!$dob || (int)substr($dob, 5, 2) !== (int)$values['month'] || (int)$dob > $year || $dob > $day) {
                    continue;
                }
                $birthday = sprintf('%04d%s', $year, substr($dob, 4));
                if (str_ends_with($birthday, '-02-29') && !checkdate(2, 29, $year)) {
                    $birthday = $year . '-02-28';
                }
                $remaining = self::days($day, $birthday);
                $row['birthday'] = $birthday;
                $row['age'] = $year - (int)$dob;
                $row['remaining'] = $remaining;
                $row['state'] = match (true) {
                    $remaining < 0 => 'Đã qua sinh nhật',
                    $remaining === 0 => 'Sinh nhật hôm nay',
                    $remaining <= 7 => 'Sắp đến sinh nhật',
                    default => 'Chưa đến sinh nhật',
                };
            } else {
                $row += self::tenure($hire, $at);
                if ($row['months'] < ($values['min_months'] ?? 0) || $row['months'] > ($values['max_months'] ?? PHP_INT_MAX)
                    || (isset($values['group']) && $row['group_name'] !== HrReportFilters::GROUPS[$values['group']])
                ) {
                    continue;
                }
            }
            $rows[] = $row;
        }
        $this->kpis = ['Tổng nhân viên' => count($rows)];
        if ($this->report === 'probation') {
            $this->kpis += $counts;
        }

        return $rows;
    }

    public static function person(array $person, array $assignment): array
    {
        return [
            'employee_id' => $person['id'],
            'employee_code' => $person['code'],
            'employee_name' => $person['employee_name'],
            'gender' => self::GENDERS[$person['gender']] ?? null,
            'dob' => $person['dob'],
            'date_employment' => $person['date_employment'],
            'date_end_probation' => $person['date_end_probation'],
            'date_quit' => $person['date_quit'],
            'org_structure_name' => $assignment['org_structure_name'] ?? null,
            'location_name' => $assignment['location_name'] ?? null,
            'position_name' => $assignment['position_name'] ?? null,
            'job_title_name' => $assignment['job_title_name'] ?? null,
            'direct_supervisor_name' => $assignment['direct_supervisor_name'] ?? null,
        ];
    }

    private static function inRange(string $date, array $values, string $prefix = ''): bool
    {
        return $date >= ($values[$prefix . 'from'] ?? $date) && $date <= ($values[$prefix . 'to'] ?? $date);
    }

    public static function days(string $from, string $to): int
    {
        return (int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->format('%r%a');
    }

    public static function tenure(string $hire, string $day): array
    {
        $diff = (new DateTimeImmutable($hire))->diff(new DateTimeImmutable($day));
        $months = $diff->y * 12 + $diff->m;
        $group = match (true) {
            $months < 12 => 0,
            $months < 36 => 1,
            $months < 60 => 2,
            $months < 120 => 3,
            default => 4,
        };

        return [
            'day' => $day,
            'years' => $diff->y,
            'months' => $months,
            'duration' => $diff->format('%y năm %m tháng %d ngày'),
            'group_name' => HrReportFilters::GROUPS[$group],
        ];
    }
}
