<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use App\Service\OrgStructureHierarchyService;
use DateTimeImmutable;
use Generator;

final class AttendanceLateEarlyReportService
{
    public const COLUMNS = [
        'number' => 'STT',
        'employee_code' => 'Mã NV',
        'employee_name' => 'Tên nhân viên',
        'org_structure_name' => 'Bộ phận',
        'position_name' => 'Chức vụ',
        'job_title_name' => 'Chức danh',
        'employee_type_name' => 'Loại nhân viên',
        'employee_group_name' => 'Nhóm nhân viên',
        'location_name' => 'Nơi làm việc',
        'work_date' => 'Ngày công',
        'shift_label' => 'Ca làm việc',
        'leave_code' => 'Loại nghỉ',
        'in_time' => 'Giờ vào',
        'out_time' => 'Giờ ra',
        'in_time_root' => 'Giờ vào gốc',
        'out_time_root' => 'Giờ ra gốc',
        'late_min' => 'Trễ trước làm tròn (phút)',
        'early_min' => 'Sớm trước làm tròn (phút)',
        'late_min_round' => 'Trễ sau làm tròn (phút)',
        'early_min_round' => 'Sớm sau làm tròn (phút)',
        'total_minutes' => 'Tổng phút',
        'classification_label' => 'Phân loại',
        'status_label' => 'Trạng thái',
    ];
    public const BASIS = ['original' => 'Trước làm tròn', 'rounded' => 'Sau làm tròn'];
    public const VIOLATIONS = [
        'any' => 'Có đi trễ hoặc về sớm',
        'all' => 'Tất cả',
        'late' => 'Có đi trễ',
        'early' => 'Có về sớm',
        'both' => 'Có cả đi trễ và về sớm',
        'none' => 'Không phát sinh phút trễ/sớm đã xác định',
        'review' => 'Chưa xác định hoặc cần đối soát',
    ];
    public const BANDS = [
        'under' => 'Dưới 2 giờ',
        'over' => 'Từ 2 giờ trở lên',
    ];
    public const MINUTES = ['late_min', 'early_min', 'late_min_round', 'early_min_round', 'total_minutes'];
    private const PAGE_SIZE = 50;
    private const EMPTY_TOTALS = [
        'days' => [],
        'late_count' => 0,
        'early_count' => 0,
        'late_minutes' => null,
        'early_minutes' => null,
        'review' => 0,
    ];

    /** The source is shared by the browser and both workbook sheets. */
    public function __construct(
        private readonly AttendanceLateEarlySource $source,
        private readonly OrgStructureHierarchyService $tree,
    ) {
    }

    /** Page null collects every filtered row and the employee breakdown for export. */
    public function build(array $filters, ?int $page): array
    {
        $this->validate($filters);
        $orgs = array_fill_keys($this->tree->getSelfAndDescendantIdsForMany($filters['org_structure_ids']), true);
        $offset = (($page ?? 1) - 1) * self::PAGE_SIZE;
        $byMinutes = in_array($filters['sort'], self::MINUTES, true);
        $rows = $scores = $people = $groups = [];
        $summary = self::EMPTY_TOTALS;
        $total = $issues = 0;
        $digest = hash_init('sha256');
        hash_update($digest, serialize($filters));
        foreach ($this->matching($filters, $orgs) as $row) {
            $total++;
            $issues += (int)($row['history_issue'] !== null);
            $key = $row['employee_id'];
            if ($row['late_minutes'] > 0 || $row['early_minutes'] > 0) {
                $people[$key] = true;
            }
            $this->add($summary, $row);
            hash_update($digest, serialize($row));
            if ($page === null) {
                if ($total > 7500) {
                    throw new ApiProblemException('Tối đa 7.500 dòng mỗi lần xuất. Hãy thu hẹp bộ lọc.', 422);
                }
                $group = $key . '/' . $row['org_structure_id'];
                $groups[$group] ??= [
                    'employee_code' => $row['employee_code'],
                    'employee_name' => $row['employee_name'],
                    'org_structure_name' => $row['org_structure_name'],
                ] + self::EMPTY_TOTALS;
                $this->add($groups[$group], $row);
                $rows[$row['id']] = $row;
            } elseif (!$byMinutes && $total > $offset && count($rows) < self::PAGE_SIZE) {
                $rows[] = $row;
            }
            if ($byMinutes) {
                // Unknown values stay last in both directions. Equal keys retain the source order.
                $score = $row[$filters['sort']];
                $scores[$row['id']] = $score === null ? INF : ($filters['direction'] === 'ASC' ? $score : -$score);
            }
        }
        if ($byMinutes) {
            asort($scores, SORT_NUMERIC);
            $ids = array_keys($scores);
            if ($page !== null) {
                $ids = array_slice($ids, $offset, self::PAGE_SIZE);
                foreach ($this->matching($filters, $orgs, $ids) as $row) {
                    $rows[$row['id']] = $row;
                }
                if (count($rows) !== count($ids)) {
                    throw new ApiProblemException('Dữ liệu đã thay đổi. Vui lòng tìm kiếm lại.', 409);
                }
            }
            $rows = array_replace(array_fill_keys($ids, null), $rows);
        }
        $rows = array_values($rows);
        foreach ($rows as $index => $row) {
            $rows[$index]['number'] = $offset + $index + 1;
        }
        $result = [
            'filters' => $filters,
            'basis_label' => self::BASIS[$filters['minute_basis']],
            'rows' => $rows,
            'summary' => ['employees' => count($people)] + $this->totals($summary),
            'pagination' => [
                'page' => $page ?? 1,
                'page_size' => $page === null ? $total : self::PAGE_SIZE,
                'pages' => $page === null ? 1 : (int)ceil($total / self::PAGE_SIZE),
                'total' => $total,
            ],
            'warnings' => $issues ? ["$issues dòng thiếu lịch sử công tác hoặc có nhiều lịch sử cùng hiệu lực."] : [],
            'version' => hash_final($digest),
        ];
        if ($page === null) {
            $result['groups'] = array_values(array_map($this->totals(...), $groups));
        }

        return $result;
    }

    /** Validate the complete filter contract before opening the date range query. */
    private function validate(array $filters): void
    {
        $from = new DateTimeImmutable($filters['date_from']);
        $to = new DateTimeImmutable($filters['date_to']);
        if ($from > $to || $from->diff($to)->days >= 31) {
            throw new ApiProblemException('Kiểm tra thứ tự ngày và giới hạn 31 ngày.', 422);
        }
        if (
            !isset(self::BASIS[$filters['minute_basis']], self::VIOLATIONS[$filters['violation_type']])
            || ($filters['band'] !== '' && !isset(self::BANDS[$filters['band']]))
            || !in_array($filters['status'], ['', 'Manual', 'Machine'], true)
            || !in_array($filters['direction'], ['ASC', 'DESC'], true)
            || (!isset(AttendanceLateEarlySource::ORDER[$filters['sort']])
                && !in_array($filters['sort'], self::MINUTES, true))
        ) {
            throw new ApiProblemException('Bộ lọc hoặc thứ tự sắp xếp không hợp lệ.', 422);
        }
        if (!$this->source->validReferences($filters)) {
            throw new ApiProblemException('Giá trị lọc không còn hiệu lực.', 422);
        }
    }

    /** Filter only after identifying a unique assignment and resolving the selected minute basis. */
    private function matching(array $filters, array $orgs, ?array $ids = null): Generator
    {
        foreach ($this->source->rows($filters, $ids) as $row) {
            if ($filters['org_structure_ids'] && !isset($orgs[$row['org_structure_id']])) {
                continue;
            }
            foreach (AttendanceLateEarlySource::ASSIGNMENT as $key) {
                if (!empty($filters[$key]) && $row[$key] !== $filters[$key]) {
                    continue 2;
                }
            }
            $row = $this->classify($row, $filters['minute_basis']);
            if ($filters['band'] !== '' && $filters['band'] !== $row['classification']) {
                continue;
            }
            $late = $row['late_minutes'] > 0;
            $early = $row['early_minutes'] > 0;
            $matches = match ($filters['violation_type']) {
                'all' => true,
                'any' => $late || $early,
                'late' => $late,
                'early' => $early,
                'both' => $late && $early,
                'none' => $row['classification'] === 'none',
                'review' => $row['classification'] === 'review',
            };
            if ($matches) {
                yield $row;
            }
        }
    }

    /** Normalize a persisted DECIMAL(10,2) into hundredths without applying a rounding formula. */
    private function units(mixed $minutes): ?int
    {
        if ($minutes === null || !preg_match('/\A(\d+)(?:\.(\d{1,2}))?\z/', (string)$minutes, $parts)) {
            return null;
        }

        return (int)$parts[1] * 100 + (int)str_pad($parts[2] ?? '', 2, '0');
    }

    /** Only a completed analyseLateEarly pass gives NULL the meaning of no positive minutes. */
    private function classify(array $row, string $basis): array
    {
        $manual = $row['status'] === 'Manual';
        $row['shift_label'] = $row['shift_code'] ?? $row['shift_name'];
        $complete = $row['in_time'] && $row['out_time'];
        $roots = $row['in_time_root'] && $row['out_time_root'];
        $missing = !$manual && in_array($row['data_type'], ['MissIn', 'MissOut', 'MissInOut'], true);
        $exempt = in_array($row['workday_type'], ['Weekend', 'Holiday'], true)
            || $row['tracking'] === 'NoInOut' || ($row['leave_type_id'] && !$complete && !$missing);
        $eligible = !$exempt && !$missing && $complete && $row['workday_type'] === 'Workday'
            && in_array($row['tracking'], [null, '', 'InOut'], true);
        $analysed = $eligible && $row['status'] === 'Machine' && $row['shift_id']
            && ($roots || $row['late_min'] !== null || $row['early_min'] !== null);
        $values = [];
        foreach (['late_min', 'early_min'] as $field) {
            $rounded = $field . '_round';
            $original = $this->units($row[$field]);
            $after = $this->units($row[$rounded]);
            if ($analysed && $row[$field] === null) {
                $original = 0;
                if ($row[$rounded] === null) {
                    $after = 0;
                }
            }
            $values[$field] = $original;
            $values[$rounded] = $after;
            $row[$field] = $original === null ? null : $original / 100;
            $row[$rounded] = $after === null ? null : $after / 100;
        }
        $suffix = $basis === 'rounded' ? '_round' : '';
        $late = $eligible ? $values['late_min' . $suffix] : null;
        $early = $eligible ? $values['early_min' . $suffix] : null;
        $total = $late !== null && $early !== null ? $late + $early : null;
        $row['late_minutes'] = $late === null ? null : $late / 100;
        $row['early_minutes'] = $early === null ? null : $early / 100;
        $row['total_minutes'] = $total === null ? null : $total / 100;
        $row['classification'] = match (true) {
            $exempt => 'exempt',
            $total === null => 'review',
            $total === 0 => 'none',
            $total < 12000 => 'under',
            default => 'over',
        };
        $labels = self::BANDS + [
            'exempt' => 'Không áp dụng',
            'review' => 'Cần đối soát',
            'none' => 'Không phát sinh',
        ];
        $row['classification_label'] = $labels[$row['classification']];
        $row['status_label'] = match (true) {
            $manual => 'Chỉnh sửa thủ công',
            $row['workday_type'] === 'Holiday' => 'Ngày lễ',
            $row['workday_type'] === 'Weekend' => 'Nghỉ theo lịch',
            $row['tracking'] === 'NoInOut' => 'Không yêu cầu vào/ra',
            $exempt => 'Có loại nghỉ',
            !$row['in_time'] && !$row['out_time'] => 'Thiếu giờ vào và ra',
            !$row['in_time'] => 'Thiếu giờ vào',
            !$row['out_time'] => 'Thiếu giờ ra',
            $missing => 'Thiếu mốc chấm công',
            $row['data_type'] === 'Extraordinary' => 'Chấm công ngoài lịch',
            $row['status'] === 'Machine' => 'Máy',
            default => 'Chưa xác định',
        };
        unset($row['tracking']);

        return $row;
    }

    /** Count each positive side once per shift, each employee-day only once across shifts. */
    private function add(array &$summary, array $row): void
    {
        foreach (['late', 'early'] as $side) {
            $key = $side . '_minutes';
            if ($row[$key] === null) {
                continue;
            }
            $summary[$key] = ($summary[$key] ?? 0) + $this->units($row[$key]);
            if ($row[$key] > 0) {
                $summary[$side . '_count']++;
                $summary['days'][$row['employee_id'] . '/' . $row['work_date']] = true;
            }
        }
        $summary['review'] += (int)($row['classification'] === 'review');
    }

    /** Unknown components do not contribute to totals. Keep an entirely unknown measure blank. */
    private function totals(array $summary): array
    {
        $summary['days'] = count($summary['days']);
        $summary['total_minutes'] = $summary['late_minutes'] === null && $summary['early_minutes'] === null
            ? null : ($summary['late_minutes'] ?? 0) + ($summary['early_minutes'] ?? 0);
        foreach (['late_minutes', 'early_minutes', 'total_minutes'] as $key) {
            if ($summary[$key] !== null) {
                $summary[$key] /= 100;
            }
        }

        return $summary;
    }
}
