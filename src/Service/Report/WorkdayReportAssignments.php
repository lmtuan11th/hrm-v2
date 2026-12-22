<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules as Rules;

/** Shared assignment and tracking timelines for one batch of employees. */
final class WorkdayReportAssignments
{
    public const ASSIGNMENT = [
        'org_structure_id', 'position_id', 'job_title_id', 'location_id', 'employee_type_id', 'employee_group_id',
    ];
    private array $history = [];
    private array $methods = [];

    /** Use the history connection for reference validation and both timelines. */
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

    /** Load assignments before applying any organizational filter to avoid hiding overlaps. */
    public function load(array $ids, array $filters): void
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
        $this->history = $histories;
        $this->methods = $methods;
    }

    /** Organizational schedules are needed only for units represented in this batch. */
    public function units(): array
    {
        $ids = [];
        foreach ($this->history as $rows) {
            foreach ($rows as $row) {
                if ($row['org_structure_id']) {
                    $ids[(int)$row['org_structure_id']] = true;
                }
            }
        }

        return array_keys($ids);
    }

    /** Match the tracking method at midnight and the unique assignment for this work date. */
    public function forDay(int $id, string $day, bool $forRoster = false): array
    {
        $values = ['tracking' => null];
        foreach ($this->methods[$id] ?? [] as $method) {
            if ($method['date_effective'] <= $day . ' 00:00:00') {
                $values['tracking'] = $method['tracking_method_type'];
                break;
            }
        }

        return $values + $this->assignment($this->history[$id] ?? [], $day, $forRoster);
    }

    /** WorkHistoryService excludes the quit day and rejects ambiguous days before filtering. */
    private function assignment(array $histories, string $day, bool $forRoster): array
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

        if ($forRoster) {
            $values['date_effective'] = $match['date_effective'] ?? null;
        }

        return $values;
    }
}
