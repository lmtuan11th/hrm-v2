<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OrgStructureHierarchyService;
use DateTimeImmutable;

final class AttendanceInOutReportService
{
    public const STATUSES = [
        'valid' => 'Hợp lệ',
        'manual' => 'Chỉnh sửa thủ công',
        'missing_in' => 'Thiếu giờ vào',
        'missing_out' => 'Thiếu giờ ra',
        'missing_both' => 'Thiếu log',
        'outside' => 'Chấm công ngoài lịch',
        'exempt' => 'Không yêu cầu vào/ra',
        'review' => 'Cần đối soát',
    ];
    private const DAYS = [
        'Workday' => 'Ngày làm việc',
        'Holiday' => 'Ngày lễ',
        'Weekend' => 'Nghỉ theo lịch',
    ];
    private const PAGE_SIZE = 50;
    private const EXPORT_LIMIT = 10000;

    /** Resolve historical assignments and hierarchical selections on the report datasource. */
    public function __construct(
        private readonly WorkHistoriesTable $histories,
        private readonly OrgStructureHierarchyService $tree,
    ) {
    }

    /** Page null materializes the complete export within a hard limit. */
    public function build(array $filters, ?int $page = null): array
    {
        $this->validate($filters);
        $orgs = array_fill_keys($this->tree->getSelfAndDescendantIdsForMany($filters['org_structure_ids']), true);
        $summary = ['employees' => 0, 'rows' => 0, 'work_hours' => null, 'valid' => 0, 'missing' => 0, 'manual' => 0];
        $offset = (($page ?? 1) - 1) * self::PAGE_SIZE;
        $rows = $people = $issues = [];
        $hundredths = null;
        $digest = hash_init('sha256');
        $source = new AttendanceInOutSource($this->histories);
        foreach ($source->rows($filters) as $row) {
            if (
                ($filters['attended_only'] && !$row['attended'])
                || ($filters['org_structure_ids'] && !isset($orgs[$row['org_structure_id']]))
                || ($filters['job_title_id'] && $row['job_title_id'] !== $filters['job_title_id'])
                || ($filters['position_id'] && $row['position_id'] !== $filters['position_id'])
                || ($filters['location_id'] && $row['location_id'] !== $filters['location_id'])
            ) {
                continue;
            }
            $status = $this->status($row);
            if ($filters['attendance_status'] !== '' && $filters['attendance_status'] !== $status) {
                continue;
            }
            $row['attendance_status'] = $status;
            $row['status_label'] = self::STATUSES[$status];
            $row['day_label'] = self::DAYS[$row['workday_type']] ?? null;
            if ($row['workday_type'] === 'Workday' && $row['leave_type_id']) {
                $row['day_label'] = 'Ngày làm việc có nghỉ';
            }
            $row['number'] = ++$summary['rows'];
            $people[$row['employee_id']] = true;
            if ($row['work_hours'] !== null) {
                $hundredths = ($hundredths ?? 0) + (int)round($row['work_hours'] * 100);
            }
            $summary['valid'] += (int)($status === 'valid');
            $summary['manual'] += (int)($status === 'manual');
            $summary['missing'] += (int)str_starts_with($status, 'missing_');
            if ($row['history_issue']) {
                $key = $row['history_issue'];
                $issues[$key] = ($issues[$key] ?? 0) + 1;
            }
            hash_update($digest, serialize($row));
            if ($page === null && $row['number'] > self::EXPORT_LIMIT) {
                throw new ApiProblemException('Tối đa 10.000 dòng mỗi lần xuất. Hãy thu hẹp bộ lọc.', 422);
            }
            if ($page === null || ($row['number'] > $offset && count($rows) < self::PAGE_SIZE)) {
                $rows[] = $row;
            }
        }
        $summary['employees'] = count($people);
        $summary['work_hours'] = $hundredths === null ? null : $hundredths / 100;
        $warnings = [];
        if (isset($issues['gap'])) {
            $warnings[] = $issues['gap'] . ' dòng thiếu lịch sử công tác có hiệu lực.';
        }
        if (isset($issues['overlap'])) {
            $warnings[] = $issues['overlap'] . ' dòng có lịch sử công tác chồng lấn. Cần đối soát.';
        }

        return [
            'filters' => $filters,
            'rows' => $rows,
            'summary' => $summary,
            'pagination' => [
                'page' => $page ?? 1,
                'page_size' => $page === null ? $summary['rows'] : self::PAGE_SIZE,
                'pages' => $page === null ? 1 : (int)ceil($summary['rows'] / self::PAGE_SIZE),
                'total' => $summary['rows'],
            ],
            'warnings' => $warnings,
            'version' => hash_final($digest),
        ];
    }

    /** Reject invalid filters before reading the workdays for the period. */
    private function validate(array $filters): void
    {
        $from = new DateTimeImmutable($filters['date_from']);
        $to = new DateTimeImmutable($filters['date_to']);
        if ($from > $to || $from->diff($to)->days >= 31) {
            throw new ApiProblemException('Từ ngày phải trước hoặc bằng đến ngày. Chọn tối đa 31 ngày.', 422);
        }
        if (
            !isset(AttendanceInOutSource::SORTS[$filters['sort']])
            || !in_array($filters['direction'], ['ASC', 'DESC'], true)
            || !in_array($filters['attended_only'], [0, 1], true)
            || ($filters['attendance_status'] !== '' && !isset(self::STATUSES[$filters['attendance_status']]))
        ) {
            throw new ApiProblemException('Bộ lọc hoặc thứ tự sắp xếp không hợp lệ.', 422);
        }
        foreach (['org_structure_id', 'employee_id', 'job_title_id', 'position_id', 'location_id'] as $field) {
            $ids = $field === 'org_structure_id' ? $filters['org_structure_ids'] : array_filter([$filters[$field]]);
            if (!$ids) {
                continue;
            }
            [$table] = WorkHistoriesTable::REFERENCES[$field];
            $query = $this->histories->getConnection()->selectQuery()->from($table)->select('id')
                ->where(Rules::active($table))->where(['id IN' => $ids]);
            if (count($query->execute()->fetchAll('assoc')) !== count($ids)) {
                throw new ApiProblemException('Giá trị lọc không còn hiệu lực.', 422);
            }
        }
    }

    /** Manual corrections may retain an earlier machine classification. Never infer absence. */
    private function status(array $row): string
    {
        if ($row['status'] === 'Manual') {
            return 'manual';
        }
        if ($row['data_type'] === 'Extraordinary') {
            return 'outside';
        }
        if ($row['no_in_out']) {
            return 'exempt';
        }
        if ($row['data_type'] === 'Valid') {
            return 'valid';
        }
        if ($row['workday_type'] === 'Workday' && !$row['leave_type_id']) {
            return match ($row['data_type']) {
                'MissIn' => 'missing_in',
                'MissOut' => 'missing_out',
                'MissInOut' => 'missing_both',
                null, '' => match (true) {
                    !$row['in_time'] && !$row['out_time'] => 'missing_both',
                    !$row['in_time'] => 'missing_in',
                    !$row['out_time'] => 'missing_out',
                    default => 'review',
                },
                default => 'review',
            };
        }

        return !$row['in_time'] && !$row['out_time'] && (
            $row['leave_type_id'] || in_array($row['workday_type'], ['Holiday', 'Weekend'], true)
        ) ? 'exempt' : 'review';
    }
}
