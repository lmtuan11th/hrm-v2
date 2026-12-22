<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceLegacyRoster;
use App\Service\AttendanceLegacyWorkday;
use App\Service\DutyEvidenceService;
use App\Service\OrgStructureHierarchyService;
use Cake\Database\Connection;
use Cake\Database\Query\SelectQuery;
use DateTimeImmutable;
use Generator;

final class AttendanceMissingLogsSource
{
    private readonly Connection $db;
    private readonly WorkdayReportAssignments $assignments;
    private readonly DutyEvidenceService $duties;
    private readonly AttendanceLegacyRoster $roster;

    /** Use one connection for the selection and supplemental evidence. */
    public function __construct(WorkHistoriesTable $histories, private readonly OrgStructureHierarchyService $tree)
    {
        $this->db = $histories->getConnection();
        $this->assignments = new WorkdayReportAssignments($histories);
        $this->duties = new DutyEvidenceService();
        $this->roster = new AttendanceLegacyRoster();
    }

    /** Only internal table and projection names are used here. */
    private function query(string $table, string $fields): SelectQuery
    {
        return $this->db->selectQuery()->from($table)->select(explode(' ', $fields))->where(Rules::active($table));
    }

    /** Keep one-to-many evidence separate from the shift result. */
    private function grouped(SelectQuery $query, string $key = 'employee_id', ?string $date = null): array
    {
        $result = [];
        $statement = $query->execute();
        while ($row = $statement->fetch('assoc')) {
            if ($date === null) {
                $result[$row[$key]][] = $row;
            } else {
                $result[$row[$key]][substr($row[$date], 0, 10)][] = $row;
            }
        }

        return $result;
    }

    /** Resolve approved obligations at employee-day level before selecting a specific shift. */
    public function days(array $filters, bool $gaps): Generator
    {
        if (!$this->assignments->validReferences($filters)) {
            throw new ApiProblemException('Giá trị lọc không còn hiệu lực.', 422);
        }
        $orgs = array_fill_keys($this->tree->getSelfAndDescendantIdsForMany($filters['org_structure_ids']), true);
        $from = $filters['date_from'];
        $to = $filters['date_to'];
        $start = $from . ' 00:00:00';
        $stop = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d H:i:s');
        $range = [];
        $last = new DateTimeImmutable($to);
        for ($d = new DateTimeImmutable($from); $d <= $last; $d = $d->modify('+1 day')) {
            $range[$d->format('Y-m-d')] = true;
        }
        $people = $this->query('employees', 'id code employee_name date_employment date_quit')
            ->where(['OR' => ['date_employment IS' => null, 'date_employment <' => $stop]])
            ->where(['OR' => ['date_quit IS' => null, 'date_quit >' => $start]])
            ->orderByAsc('code')->orderByAsc('id');
        if ($filters['employee_id']) {
            $people->where(['id' => $filters['employee_id']]);
        }
        $shifts = $this->query('shifts', 'id code shift_name time_start time_end break_time_start break_time_end'
            . ' before_hours after_hours')->execute()->fetchAll('assoc');
        $types = $this->query('leave_types', 'id code name')->execute()->fetchAll('assoc');
        $catalog = [
            'shifts' => array_column($shifts, null, 'id'),
            'types' => array_column($types, null, 'id'),
            'holidays' => $this->grouped($this->query('holidays', 'holiday_date')
                ->where(['holiday_date >=' => $start, 'holiday_date <' => $stop]), 'holiday_date'),
        ];
        $employees = $people->execute();
        $batch = [];
        while ($person = $employees->fetch('assoc')) {
            $batch[(int)$person['id']] = $person;
            if (count($batch) === 80) {
                yield from $this->batch($batch, $filters, $orgs, $catalog, $gaps ? $range : [], $start, $stop);
                $batch = [];
            }
        }
        if ($batch) {
            yield from $this->batch($batch, $filters, $orgs, $catalog, $gaps ? $range : [], $start, $stop);
        }
    }

    /** Read the saved rows, eligibility windows and duty workflow once per employee batch. */
    private function batch(
        array $people,
        array $filters,
        array $orgs,
        array $catalog,
        array $range,
        string $start,
        string $stop,
    ): Generator {
        $ids = array_keys($people);
        $byEmployee = ['employee_id IN' => $ids];
        $from = $filters['date_from'];
        $to = $filters['date_to'];
        $work = $this->grouped(
            $this->query('workdays', 'id employee_id work_date shift_id workday_type status data_type'
                . ' in_time out_time in_time_root out_time_root work_hours leave_type_id')
                ->where($byEmployee + ['work_date >=' => $start, 'work_date <' => $stop])
                ->orderByAsc('work_date')->orderByAsc('shift_id')->orderByAsc('id'),
            'employee_id',
            'work_date',
        );
        $duties = $this->duties->load($this->db, $ids, $from, $to);
        if (!$work && !$duties && !$range) {
            return;
        }
        $this->assignments->load($ids, $filters);
        $leaveFields = 'employee_id date_start date_end leave_type_id duration_type';
        $leaves = $this->grouped($this->query('leave_days', $leaveFields)
            ->where($byEmployee + ['date_start <' => $stop, 'date_end >=' => $start, 'status' => 'Approved'])
            ->orderByAsc('id'));
        $trips = $this->grouped($this->query('business_trips', 'employee_id date_start_actual date_end_actual')
            ->where($byEmployee + ['date_start_actual <' => $stop, 'date_end_actual >=' => $start])
            ->where(['status' => 'Approved'])
            ->orderByAsc('id'));
        $maternity = $this->grouped($this->query('maternities', 'employee_id date_start date_end date_end_real')
            ->where($byEmployee + ['date_start <' => $stop])
            ->where(['OR' => ['date_end >=' => $start, 'date_end_real >=' => $start]]));
        [$personal, $units] = $range || $duties ? $this->schedules($ids, $start, $stop) : [[], []];
        $calendar = new AttendanceLegacyWorkday();
        foreach ($people as $id => $person) {
            $saved = $work[$id] ?? [];
            $context = $duties[$id] ?? [];
            $dates = $range + $saved;
            $evidence = $saved;
            foreach ($context['duties'] ?? [] as $turn) {
                $date = $turn['duty_date'];
                if ($turn['status'] === 'Approved' && $date >= $from && $date <= $to) {
                    $dates[$date] = true;
                    if ($this->assignments->forDay($id, $date)['tracking'] === 'NoInOut') {
                        unset($evidence[$date]);
                    }
                }
            }
            $dutyDays = $this->duties->period($context, $from, $to, $evidence);
            ksort($dates);
            foreach ($dates as $day => $_) {
                if ($calendar->notEmployed($person, $day)) {
                    continue;
                }
                $assignment = $this->assignments->forDay($id, $day, true);
                if ($filters['org_structure_ids'] && !isset($orgs[$assignment['org_structure_id']])) {
                    continue;
                }
                foreach (WorkdayReportAssignments::ASSIGNMENT as $field) {
                    if (!empty($filters[$field]) && $filters[$field] !== $assignment[$field]) {
                        continue 2;
                    }
                }
                $duty = $dutyDays[$day] ?? [];
                foreach ($duty['rests'] ?? [] as $i => $rest) {
                    $source = $context['duties'][$rest['employee_duty_id']] ?? [];
                    $duty['rests'][$i]['policy'] = $source;
                }
                $holiday = isset($catalog['holidays'][$day . ' 00:00:00']);
                $shifts = [];
                foreach ($saved[$day] ?? [] as $record) {
                    $shifts[(int)$record['shift_id']][] = $record;
                }
                if (!$shifts) {
                    $rosters = $personal[$id] ?? [];
                    $unit = $units[$assignment['org_structure_id']] ?? [];
                    $planned = $this->roster->getShifts($day, $rosters, [$assignment], $unit);
                    foreach ($planned as $shiftId) {
                        $shifts[$shiftId] = [];
                    }
                    if (!$planned && ($holiday || $duty || $this->knownOff($day, $rosters, $unit, $assignment))) {
                        $shifts[0] = [];
                    }
                }
                $dailyLeave = $calendar->onDate($leaves[$id] ?? [], $day, 'date_start', 'date_end');
                $dailyTrips = $calendar->onDate($trips[$id] ?? [], $day, 'date_start_actual', 'date_end_actual');
                $onMaternity = $calendar->onDate($maternity[$id] ?? [], $day, 'date_start', 'date_end')
                    || $calendar->onDate($maternity[$id] ?? [], $day, 'date_start', 'date_end_real');
                foreach ($shifts as $shiftId => $records) {
                    if ($filters['shift_id'] && $shiftId !== $filters['shift_id']) {
                        continue;
                    }
                    yield [
                        'person' => ['employee_id' => $id, 'employee_code' => $person['code'],
                            'employee_name' => $person['employee_name']],
                        'day' => $day,
                        'assignment' => $assignment,
                        'shift_id' => $shiftId,
                        'shift' => $catalog['shifts'][$shiftId] ?? null,
                        'records' => $records,
                        'holiday' => $holiday,
                        'leaves' => $dailyLeave,
                        'types' => $catalog['types'],
                        'trips' => $dailyTrips,
                        'maternity' => $onMaternity,
                        'duty' => $duty,
                        'first_shift' => array_key_first($shifts) === $shiftId,
                        'shift_ids' => array_keys($shifts),
                    ];
                }
            }
        }
    }

    /** Personal overrides and alternating organizational weeks use AttendanceLegacyRoster. */
    private function schedules(array $ids, string $start, string $stop): array
    {
        $personal = $units = '';
        foreach (['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $day) {
            $personal .= " {$day}_shift_id";
            $units .= " {$day}_shift_id1 {$day}_shift_id2";
        }
        $rosters = $this->grouped($this->query('rosters', 'employee_id date_start date_end roster_type' . $personal)
            ->where(['employee_id IN' => $ids, 'date_start <' => $stop])
            ->where(['OR' => ['date_end IS' => null, 'date_end >=' => $start]]));
        $orgs = $this->assignments->units();
        $orgRosters = $orgs ? $this->grouped(
            $this->query('org_rosters', 'org_structure_id date_effective' . $units)
                ->where(['org_structure_id IN' => $orgs, 'date_effective <' => $stop]),
            'org_structure_id',
        ) : [];

        return [$rosters, $orgRosters];
    }

    /** An empty roster lookup alone cannot establish a scheduled day off. */
    private function knownOff(string $day, array $rosters, array $unit, array $assignment): bool
    {
        $midnight = $day . ' 00:00:00';
        $hasPersonal = false;
        foreach ($rosters as $row) {
            if ($row['date_start'] <= $midnight && (!$row['date_end'] || $row['date_end'] >= $midnight)) {
                if ($row['roster_type'] === 'Off') {
                    return true;
                }
                $hasPersonal = true;
            }
        }
        if ($hasPersonal) {
            return false;
        }
        foreach ($unit as $row) {
            if ($assignment['date_effective'] <= $midnight && $row['date_effective'] <= $midnight) {
                return true;
            }
        }

        return false;
    }

    /** Read at most 100 nearby event times only after an authorized detail row was found. */
    public function logs(int $employeeId, string $from, string $to): array
    {
        $logs = $this->query('attendance_logs', 'time_log log_type')
            ->where(['employee_id' => $employeeId, 'time_log >=' => $from, 'time_log <=' => $to])
            ->orderByAsc('time_log')->orderByAsc('id')->limit(101)->execute()->fetchAll('assoc');

        return ['items' => array_slice($logs, 0, 100), 'truncated' => count($logs) > 100];
    }
}
