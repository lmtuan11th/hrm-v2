<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use DateTimeImmutable;
use Generator;

/** One scalar projection per saved Workday. Only primary-key joins on the main query. */
final class AttendanceInOutSource
{
    public const SORTS = [
        'employee_code' => 'e.code',
        'employee_name' => 'e.employee_name',
        'work_date' => 'w.work_date',
        'in_time' => 'w.in_time',
        'out_time' => 'w.out_time',
        'work_hours' => 'w.work_hours',
        'shift_code' => 's.code',
    ];
    private const ASSIGNMENT = ['org_structure_id', 'position_id', 'job_title_id', 'location_id'];

    /** Use the same connection for history finders and scalar report queries. */
    public function __construct(private readonly WorkHistoriesTable $histories)
    {
    }

    /** Stream batches in a deterministic order across pages and downloads. */
    public function rows(array $filters): Generator
    {
        $end = new DateTimeImmutable($filters['date_to']);
        $order = [self::SORTS[$filters['sort']] => $filters['direction']] + [
            'e.code' => 'ASC',
            'e.id' => 'ASC',
            'w.work_date' => 'ASC',
            'w.in_time' => 'ASC',
            'w.id' => 'ASC',
        ];
        $query = $this->histories->getConnection()->selectQuery()
            ->from(['w' => 'workdays'])
            ->innerJoin(['e' => 'employees'], 'e.id = w.employee_id')
            ->leftJoin(['s' => 'shifts'], ['s.id = w.shift_id', Rules::active('s')])
            ->leftJoin(['l' => 'leave_types'], ['l.id = w.leave_type_id', Rules::active('l')])
            ->select([
                'w.id', 'w.employee_id', 'w.work_date', 'w.workday_type', 'w.data_type', 'w.status',
                'w.in_time', 'w.out_time', 'w.in_time_root', 'w.out_time_root', 'w.work_hours',
                'w.leave_type_id', 'w.shift_id', 'e.employee_name',
                'employee_code' => 'e.code',
                'shift_code' => 's.code',
                'shift_name' => 's.shift_name',
                'shift_hours' => 's.work_hours',
                'leave_code' => 'l.code',
                'leave_name' => 'l.name',
            ])
            ->where(Rules::active('w'))->where(Rules::active('e'))
            ->where([
                'w.work_date >=' => $filters['date_from'] . ' 00:00:00',
                'w.work_date <' => $end->modify('+1 day')->format('Y-m-d H:i:s'),
            ])->orderBy($order);
        if ($filters['employee_id']) {
            $query->where(['w.employee_id' => $filters['employee_id']]);
        }
        if ($filters['attended_only']) {
            $query->where(['OR' => ['w.in_time_root IS NOT' => null, 'w.out_time_root IS NOT' => null]]);
        }
        $statement = $query->execute();
        $batch = [];
        while ($row = $statement->fetch('assoc')) {
            $batch[] = $row;
            if (count($batch) === 500) {
                yield from $this->resolve($batch, $filters);
                $batch = [];
            }
        }
        if ($batch) {
            yield from $this->resolve($batch, $filters);
        }
    }

    /** Load both timelines once per batch, independent of the number of shifts. */
    private function resolve(array $batch, array $filters): Generator
    {
        $ids = array_values(array_unique(array_column($batch, 'employee_id')));
        $histories = $this->assignments($ids, $filters);
        $grades = $this->grades($ids, $filters['date_to']);
        foreach ($batch as $row) {
            $id = (int)$row['employee_id'];
            $day = substr($row['work_date'], 0, 10);
            $row['work_date'] = $day;
            $row['employee_id'] = $id;
            $row['id'] = (int)$row['id'];
            foreach (['work_hours', 'shift_hours'] as $field) {
                $row[$field] = $row[$field] === null ? null : (float)$row[$field];
            }
            $row['no_in_out'] = false;
            foreach ($grades[$id] ?? [] as $grade) {
                if ($grade['date_effective'] <= $day . ' 00:00:00') {
                    $row['no_in_out'] = $grade['tracking_method_type'] === 'NoInOut';
                    break;
                }
            }
            // NoInOut writes scheduled times even to root fields. WDeposit fills only processed fields.
            $row['attended'] = !$row['no_in_out'] && ($row['in_time_root'] || $row['out_time_root']);
            unset($row['in_time_root'], $row['out_time_root']);
            yield $row + $this->onDay($histories[$id] ?? [], $day);
        }
    }

    /** Reuse the Work Histories finder and the four verified catalog mappings. */
    private function assignments(array $ids, array $filters): array
    {
        $query = $this->histories->find('visible')->find(
            'intersecting',
            employeeId: $ids,
            from: $filters['date_from'],
            to: $filters['date_to'],
        )->select(['employee_id', 'date_effective', 'date_expiry', 'date_quit'])
            ->disableHydration()->disableResultsCasting();
        foreach (self::ASSIGNMENT as $key) {
            [$table, $label] = WorkHistoriesTable::REFERENCES[$key];
            $query->leftJoin([$table => $table], ["$table.id = WorkHistories.$key", Rules::active($table)])
                ->select(["WorkHistories.$key", $label => "$table.$label"]);
        }
        $assignments = [];
        foreach ($query as $history) {
            $assignments[$history['employee_id']][] = $history;
        }

        return $assignments;
    }

    /** Same day boundaries and ambiguity rule as WorkHistoryService::getActiveHistory(). */
    private function onDay(array $rows, string $day): array
    {
        $match = null;
        $issue = 'gap';
        foreach ($rows as $row) {
            if (
                $row['date_effective'] > $day . ' 23:59:59'
                || ($row['date_expiry'] && $row['date_expiry'] < $day . ' 00:00:00')
                || ($row['date_quit'] && $row['date_quit'] <= $day . ' 23:59:59')
            ) {
                continue;
            }
            if ($match !== null) {
                $match = null;
                $issue = 'overlap';
                break;
            }
            $match = $row;
            $issue = null;
        }
        $result = ['history_issue' => $issue];
        foreach (self::ASSIGNMENT as $key) {
            [, $label] = WorkHistoriesTable::REFERENCES[$key];
            $result[$key] = isset($match[$key]) ? (int)$match[$key] : null;
            $result[$label] = $match[$label] ?? null;
        }

        return $result;
    }

    /** Match WorkdayAnalysisService::gradeOnDay at midnight, including grades before the period. */
    private function grades(array $ids, string $to): array
    {
        $rows = $this->histories->getConnection()->selectQuery()->from(['g' => 'att_grades'])
            ->innerJoin(['t' => 'att_grade_types'], 't.id = g.att_grade_type_id')
            ->select(['g.employee_id', 'g.date_effective', 't.tracking_method_type'])
            ->where(Rules::active('g'))->where(Rules::active('t'))
            ->where(['g.employee_id IN' => $ids, 'g.date_effective <=' => $to . ' 00:00:00'])
            ->orderByDesc('g.date_effective')->orderByDesc('g.id')->execute();
        $grades = [];
        while ($row = $rows->fetch('assoc')) {
            $grades[$row['employee_id']][] = $row;
        }

        return $grades;
    }
}
