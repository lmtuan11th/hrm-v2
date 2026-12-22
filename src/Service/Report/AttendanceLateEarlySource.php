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
    public const ASSIGNMENT = WorkdayReportAssignments::ASSIGNMENT;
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
        return (new WorkdayReportAssignments($this->histories))->validReferences($filters);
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

    /** Load both timelines once per batch, independent of the number of shifts. */
    private function resolve(array $batch, array $filters): Generator
    {
        $assignments = new WorkdayReportAssignments($this->histories);
        $assignments->load(array_values(array_unique(array_column($batch, 'employee_id'))), $filters);
        foreach ($batch as $row) {
            $row['employee_id'] = (int)$row['employee_id'];
            $row['id'] = (int)$row['id'];
            $row['work_date'] = substr($row['work_date'], 0, 10);
            yield $row + $assignments->forDay($row['employee_id'], $row['work_date']);
        }
    }
}
