<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\AttendanceMissingLogStatus as Status;
use App\Exception\ApiProblemException;
use App\Service\DutyFields;
use DateTimeImmutable;
use Generator;

final class AttendanceMissingLogsReportService
{
    public const MAX_DAYS = 93;
    public const FLAGS = ['include_not_analyzed', 'include_pending', 'include_not_required'];
    public const COLUMNS = [
        'number' => 'STT',
        'employee_code' => 'Mã NV',
        'employee_name' => 'Họ và tên',
        'org_structure_name' => 'Bộ phận',
        'position_name' => 'Chức vụ',
        'job_title_name' => 'Chức danh',
        'location_name' => 'Nơi làm việc',
        'work_date' => 'Ngày công',
        'shift_label' => 'Ca làm việc',
        'shift_start' => 'Bắt đầu ca',
        'shift_end' => 'Kết thúc ca',
        'in_time' => 'Giờ vào',
        'out_time' => 'Giờ ra',
        'in_time_root' => 'Giờ vào gốc',
        'out_time_root' => 'Giờ ra gốc',
        'leave_code' => 'Loại nghỉ',
        'status_label' => 'Trạng thái',
        'missing_count' => 'Lượt thiếu',
        'note' => 'Ghi chú',
    ];
    private const PAGE_SIZE = 50;
    private const EMPTY_SUMMARY = [
        'days' => [],
        'missing_in' => 0,
        'missing_out' => 0,
        'missing_both' => 0,
        'missing_count' => 0,
        'review' => 0,
        'not_analyzed' => 0,
    ];
    private readonly AttendanceMissingLogClassifier $classifier;

    /** Use the same reference time for every shift, even across midnight. */
    public function __construct(
        private readonly AttendanceMissingLogsSource $source,
        private readonly DateTimeImmutable $now = new DateTimeImmutable(),
    ) {
        $this->classifier = new AttendanceMissingLogClassifier($this->now);
    }

    /** Search and export share the same full selection and counters. */
    public function build(array $filters, ?int $page): array
    {
        $this->validate($filters);
        $offset = (($page ?? 1) - 1) * self::PAGE_SIZE;
        $summary = self::EMPTY_SUMMARY;
        $people = $groups = $rows = [];
        $count = $issues = 0;
        $digest = hash_init('sha256');
        hash_update($digest, serialize($filters));
        foreach ($this->matching($filters) as [$row, $context]) {
            $row['number'] = ++$count;
            $issues += (int)($row['history_issue'] !== null);
            $id = $row['employee_id'];
            if ($row['missing_count']) {
                $people[$id] = true;
            }
            $this->add($summary, $row);
            hash_update($digest, serialize($row));
            if ($page === null) {
                if ($count > 9000) {
                    throw new ApiProblemException('Tối đa 9.000 dòng mỗi lần xuất. Hãy thu hẹp bộ lọc.', 422);
                }
                $key = $id . '/' . $context['assignment']['org_structure_id'];
                $groups[$key] ??= [
                    'number' => count($groups) + 1,
                    'employee_code' => $row['employee_code'],
                    'employee_name' => $row['employee_name'],
                    'org_structure_name' => $row['org_structure_name'],
                ] + self::EMPTY_SUMMARY;
                $this->add($groups[$key], $row);
            }
            if ($page === null || ($count > $offset && count($rows) < self::PAGE_SIZE)) {
                $rows[] = $row;
            }
        }
        $summary['employees'] = count($people);
        $result = [
            'filters' => $filters,
            'rows' => $rows,
            'summary' => $this->finish($summary),
            'pagination' => [
                'page' => $page ?? 1,
                'page_size' => $page === null ? $count : self::PAGE_SIZE,
                'pages' => $page === null ? 1 : (int)ceil($count / self::PAGE_SIZE),
                'total' => $count,
            ],
            'warnings' => $issues ? ["$issues dòng có lịch sử công tác thiếu hoặc chồng lấn."] : [],
            'version' => hash_final($digest),
            'as_of' => $this->now->format('Y-m-d H:i:s'),
        ];
        if ($page === null) {
            $result['groups'] = array_values(array_map($this->finish(...), $groups));
        }

        return $result;
    }

    /** Validate the active filter first, then narrow to a single authorized employee and day. */
    public function detail(array $filters, int $employee, string $date, int $shift): array
    {
        $this->validate($filters);
        $absent = new ApiProblemException('Không tìm thấy ca trong phạm vi báo cáo.', 404);
        if (
            $date < $filters['date_from'] || $date > $filters['date_to']
            || ($filters['employee_id'] && $filters['employee_id'] !== $employee)
            || ($filters['shift_id'] && $filters['shift_id'] !== $shift)
        ) {
            throw $absent;
        }
        $filters['employee_id'] = $employee;
        $filters['date_from'] = $filters['date_to'] = $date;
        foreach ($this->matching($filters) as [$row, $context, $times, $due]) {
            if ($row['shift_id'] !== $shift) {
                continue;
            }
            $logs = $times ? $this->source->logs($employee, $times['low'], $times['high']) : null;
            $records = [];
            foreach ($context['records'] as $record) {
                $records[] = [
                    'source' => match ($record['status']) {
                        'Manual' => 'Chỉnh sửa thủ công',
                        'Machine' => 'Phân tích từ máy',
                        default => 'Chưa rõ nguồn',
                    },
                    'day_type' => DutyFields::LABELS['day_type'][$record['workday_type']] ?? null,
                    'data_type' => $record['data_type'],
                    'in_time' => $record['in_time'],
                    'out_time' => $record['out_time'],
                    'in_time_root' => $record['in_time_root'],
                    'out_time_root' => $record['out_time_root'],
                    'work_hours' => $record['work_hours'],
                ];
            }

            return [
                'row' => $row,
                'records' => $records,
                'logs' => $logs,
                'window_from' => $times['low'] ?? null,
                'window_to' => $times['high'] ?? null,
                'required_from' => $due['start'] ?? null,
                'required_to' => $due['end'] ?? null,
            ];
        }

        throw $absent;
    }

    /** An explicit status selection supersedes the optional default-list inclusions. */
    private function matching(array $filters): Generator
    {
        $status = $filters['status'];
        $gaps = in_array($status, ['all', 'NotAnalyzed', 'Pending', 'NotRequired'], true)
            || ($status === '' && array_filter(array_intersect_key($filters, array_flip(self::FLAGS))));
        foreach ($this->source->days($filters, $gaps) as $context) {
            [$row, $times, $due] = $this->classifier->classify($context);
            if ($filters['review'] !== '' && (int)$filters['review'] !== (int)$row['review']) {
                continue;
            }
            if (
                $filters['adjustment'] !== ''
                && !in_array($filters['adjustment'], array_column($context['records'], 'status'), true)
            ) {
                continue;
            }
            $matches = match ($status) {
                'all' => true,
                '' => $row['missing_count'] || $row['review']
                    || ($filters['include_pending'] && $row['status'] === 'Pending')
                    || ($filters['include_not_analyzed'] && $row['status'] === 'NotAnalyzed')
                    || ($filters['include_not_required'] && $row['status'] === 'NotRequired')
                    || ($filters['adjustment'] === 'Manual' && $row['manual']),
                default => $status === $row['status'],
            };
            if ($matches) {
                yield [$row, $context, $times, $due];
            }
        }
    }

    /** Reject invalid selections before reading report data. */
    private function validate(array $filters): void
    {
        $from = new DateTimeImmutable($filters['date_from']);
        $to = new DateTimeImmutable($filters['date_to']);
        if ($from > $to || $from->diff($to)->days >= self::MAX_DAYS) {
            throw new ApiProblemException('Kiểm tra thứ tự ngày và giới hạn ' . self::MAX_DAYS . ' ngày.', 422);
        }
        if (
            (!in_array($filters['status'], ['', 'all'], true) && !Status::tryFrom($filters['status']))
            || !in_array($filters['review'], ['', '0', '1'], true)
            || !in_array($filters['adjustment'], ['', 'Machine', 'Manual'], true)
        ) {
            throw new ApiProblemException('Bộ lọc thiếu chấm công không hợp lệ.', 422);
        }
    }

    /** MissingBoth is a separate shift bucket with two missing punches. */
    private function add(array &$totals, array $row): void
    {
        if ($row['missing_count']) {
            $totals['days'][$row['employee_id'] . '/' . $row['work_date']] = true;
            $field = match ($row['status']) {
                'MissingIn' => 'missing_in',
                'MissingOut' => 'missing_out',
                'MissingBoth' => 'missing_both',
            };
            $totals[$field]++;
            $totals['missing_count'] += $row['missing_count'];
        }
        $totals['review'] += (int)$row['review'];
        $totals['not_analyzed'] += (int)($row['status'] === 'NotAnalyzed');
    }

    /** Keep distinct employee-day keys internal. */
    private function finish(array $totals): array
    {
        $totals['days'] = count($totals['days']);

        return $totals;
    }
}
