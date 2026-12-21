<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use DateTimeImmutable;
use Generator;

/** Read only stored Workdays, with the same historical boundaries as the in/out report. */
final class AttendanceLateEarlySource
{
    public const ASSIGNMENT = [
        'org_structure_id', 'position_id', 'job_title_id', 'location_id', 'employee_type_id', 'employee_group_id',
    ];
    public const ORDER = [
        'employee_code' => 'e.code',
        'employee_name' => 'e.employee_name',
        'work_date' => 'w.work_date',
    ];

    /** All projections share the history finder's connection. */
    public function __construct(private readonly WorkHistoriesTable $histories)
    {
    }

    /** Resolve only the catalog IDs selected by this report. */
    public function validReferences(array $filters): bool
    {
        foreach (['employee_id', 'shift_id', ...self::ASSIGNMENT] as $field) {
            $ids = $field === 'org_structure_id' ? $filters['org_structure_ids'] : array_filter([$filters[$field]]);
            if (!$ids) {
                continue;
            }
            $table = $field === 'shift_id' ? 'shifts' : WorkHistoriesTable::REFERENCES[$field][0];
            $query = $this->histories->getConnection()->selectQuery()->from($table)->select('id')
                ->where(Rules::active($table))->where(['id IN' => $ids]);
            if (count($query->execute()->fetchAll('assoc')) !== count($ids)) {
                return false;
            }
        }

        return true;
    }

    /** Primary key joins only. For a computed sort the second pass loads at most one page by ID. */
    public function rows(array $filters, ?array $ids = null): Generator
    {
        if ($ids === []) {
            return;
        }
        $order = isset(self::ORDER[$filters['sort']])
            ? [self::ORDER[$filters['sort']] => $filters['direction']] : [];
        $stop = (new DateTimeImmutable($filters['date_to']))->modify('+1 day');
        $query = $this->histories->getConnection()->selectQuery()
            ->from(['w' => 'workdays'])
            ->innerJoin(['e' => 'employees'], 'e.id = w.employee_id')
            ->leftJoin(['s' => 'shifts'], ['s.id = w.shift_id', Rules::active('s')])
            ->leftJoin(['l' => 'leave_types'], ['l.id = w.leave_type_id', Rules::active('l')])
            ->select([
                'w.id', 'w.employee_id', 'w.work_date', 'w.status', 'w.workday_type', 'w.data_type',
                'w.in_time', 'w.out_time', 'w.in_time_root', 'w.out_time_root', 'w.shift_id', 'w.leave_type_id',
                'w.late_min', 'w.early_min', 'w.late_min_round', 'w.early_min_round',
                'employee_code' => 'e.code',
                'e.employee_name',
                'shift_code' => 's.code',
                's.shift_name',
                'leave_code' => 'l.code',
                'leave_name' => 'l.name',
            ])
            ->where(Rules::active('w'))->where(Rules::active('e'))
            ->where([
                'w.work_date >=' => $filters['date_from'] . ' 00:00:00',
                'w.work_date <' => $stop->format('Y-m-d H:i:s'),
            ])
            ->orderBy($order + [
                'e.code' => 'ASC',
                'e.id' => 'ASC',
                'w.work_date' => 'ASC',
                'w.in_time' => 'ASC',
                'w.id' => 'ASC',
            ]);
        foreach (['employee_id', 'shift_id', 'status'] as $key) {
            if ($filters[$key]) {
                $query->where(["w.$key" => $filters[$key]]);
            }
        }
        if ($ids !== null) {
            $query->where(['w.id IN' => $ids]);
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

    /** Fetch the intersecting assignments and tracking methods once per batch of shifts. */
    private function resolve(array $batch, array $filters): Generator
    {
        $ids = array_values(array_unique(array_column($batch, 'employee_id')));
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
        $histories = $methods = [];
        foreach ($query as $history) {
            $histories[$history['employee_id']][] = $history;
        }
        $grades = $this->histories->getConnection()->selectQuery()->from(['g' => 'att_grades'])
            ->innerJoin(['t' => 'att_grade_types'], 't.id = g.att_grade_type_id')
            ->select(['g.employee_id', 'g.date_effective', 't.tracking_method_type'])
            ->where(Rules::active('g'))->where(Rules::active('t'))
            ->where(['g.employee_id IN' => $ids, 'g.date_effective <=' => $filters['date_to'] . ' 00:00:00'])
            ->orderByDesc('g.date_effective')->orderByDesc('g.id')->execute();
        while ($grade = $grades->fetch('assoc')) {
            $methods[$grade['employee_id']][] = $grade;
        }
        foreach ($batch as $row) {
            $id = (int)$row['employee_id'];
            $day = substr($row['work_date'], 0, 10);
            $row['employee_id'] = $id;
            $row['id'] = (int)$row['id'];
            $row['work_date'] = $day;
            $row['tracking'] = null;
            foreach ($methods[$id] ?? [] as $method) {
                if ($method['date_effective'] <= $day . ' 00:00:00') {
                    $row['tracking'] = $method['tracking_method_type'];
                    break;
                }
            }
            yield $row + $this->assignment($histories[$id] ?? [], $day);
        }
    }

    /** WorkHistoryService excludes the quit day and rejects ambiguous days before filtering. */
    private function assignment(array $histories, string $day): array
    {
        $matches = array_filter($histories, static function (array $h) use ($day): bool {
            return $h['date_effective'] <= $day . ' 23:59:59'
                && (!$h['date_expiry'] || $h['date_expiry'] >= $day . ' 00:00:00')
                && (!$h['date_quit'] || $h['date_quit'] > $day . ' 23:59:59');
        });
        $match = count($matches) === 1 ? reset($matches) : null;
        $values = ['history_issue' => $match ? null : ($matches ? 'overlap' : 'gap')];
        foreach (self::ASSIGNMENT as $field) {
            [, $label] = WorkHistoriesTable::REFERENCES[$field];
            $values[$field] = isset($match[$field]) ? (int)$match[$field] : null;
            $values[$label] = $match[$label] ?? null;
        }

        return $values;
    }
}
