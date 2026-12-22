<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;
use Cake\Datasource\Locator\LocatorInterface;
use DateTimeImmutable;
use RuntimeException;

/** Read the minimum source fields for annual leave calculation. */
final class LeaveBudgetSource
{
    private readonly Connection $db;

    /** All reads and writes must use the same datasource. */
    public function __construct(private readonly LocatorInterface $tables)
    {
        $this->db = $tables->get('LeaveBudgets')->getConnection();
    }

    /** Load one batch with the same annual grade cutoff and source ordering. */
    public function contexts(int $year, array $ids, string $cutoff, bool $lockReferences = false): array
    {
        $from = sprintf('%04d-01-01 00:00:00', $year);
        $to = sprintf('%04d-01-01 00:00:00', $year + 1);
        $overnight = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d H:i:s');
        $types = $this->catalog('AttGradeTypes', 'id annual_leave_on_year annual_leave_formula');
        $shiftFields = 'id time_start time_end break_time_start break_time_end work_hours paid_hours';
        $shifts = $this->catalog('Shifts', $shiftFields);
        $employees = array_column($this->rows('Employees', 'id code employee_name annual_leave_days '
            . 'date_employment date_quit date_end_probation', ['id IN' => $ids]), null, 'id');
        $byEmployee = ['employee_id IN' => $ids];
        $grades = $this->group($this->rows(
            'AttGrades',
            'id employee_id date_effective att_grade_type_id',
            $byEmployee + ['date_effective <=' => $cutoff],
            order: ['date_effective' => 'DESC', 'id' => 'DESC'],
        ));
        $histories = $this->group($this->rows(
            'WorkHistories',
            'id employee_id date_effective date_expiry date_quit org_structure_id job_title_id position_id',
            $byEmployee + ['date_effective <' => $to],
        ));
        $orgIds = $positionIds = $titleIds = [];
        foreach ($histories as $rows) {
            foreach ($rows as $history) {
                if ($history['org_structure_id']) {
                    $orgIds[$history['org_structure_id']] = true;
                }
                if ($history['position_id']) {
                    $positionIds[$history['position_id']] = true;
                }
                if ($history['job_title_id']) {
                    $titleIds[$history['job_title_id']] = true;
                }
            }
        }
        $positions = $positionIds ? array_column($this->rows(
            'Positions',
            'id code annual_leave_days',
            ['id IN' => array_keys($positionIds)],
            false,
            lock: $lockReferences,
        ), null, 'id') : [];
        $titles = $titleIds ? array_column($this->rows(
            'JobTitles',
            'id code annual_leave_days',
            ['id IN' => array_keys($titleIds)],
            false,
            lock: $lockReferences,
        ), null, 'id') : [];
        $personalFields = $orgFields = '';
        foreach (['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $day) {
            $personalFields .= " {$day}_shift_id";
            $orgFields .= " {$day}_shift_id1 {$day}_shift_id2";
        }
        $rosters = $this->group($this->rows(
            'Rosters',
            'id employee_id date_start date_end roster_type' . $personalFields,
            $byEmployee + ['date_start <' => $to, 'OR' => ['date_end IS' => null, 'date_end >=' => $from]],
        ));
        $orgRosters = $orgIds ? $this->group($this->rows(
            'OrgRosters',
            'id org_structure_id date_effective' . $orgFields,
            ['org_structure_id IN' => array_keys($orgIds), 'date_effective <' => $to],
        ), 'org_structure_id') : [];
        $annualTypes = array_column($this->rows('LeaveTypes', 'id', ['leave_type' => 'AnnualLeave'], false), 'id');
        $leaves = $annualTypes ? $this->group($this->rows(
            'LeaveDays',
            'id employee_id date_start date_end duration_type',
            $byEmployee + [
                'leave_type_id IN' => $annualTypes, 'status' => 'Approved',
                'date_start <' => $overnight, 'date_end >=' => $from,
            ],
        )) : [];
        $holidays = [];
        $holidayRange = ['holiday_date >=' => $from, 'holiday_date <' => $to];
        foreach ($this->rows('Holidays', 'holiday_date', $holidayRange) as $row) {
            $holidays[substr($row['holiday_date'], 0, 10)] = true;
        }
        $headers = $this->group($this->rows(
            'LeaveBudgets',
            'id employee_id addin_last_year expire_last_year description is_deleted',
            $byEmployee + ['year_budget' => $year, 'leave_type' => 'AnnualLeave'],
            false,
        ));
        $contexts = [];
        foreach ($employees as $id => $employee) {
            $gradeId = $grades[$id][0]['att_grade_type_id'] ?? null;
            $grade = $types[$gradeId] ?? null;
            $history = $histories[$id] ?? [];
            $units = [];
            foreach ($history as $row) {
                $unit = $row['org_structure_id'];
                if (isset($orgRosters[$unit])) {
                    $units[$unit] = $orgRosters[$unit];
                }
            }
            $contexts[$id] = [
                'employee' => $employee,
                'grade' => $grade,
                'has_annual_types' => (bool)$annualTypes,
                'histories' => $history,
                'positions' => $positions,
                'job_titles' => $titles,
                'rosters' => $rosters[$id] ?? [],
                'org_rosters' => array_merge([], ...array_values($units)),
                'shifts' => $shifts,
                'leaves' => $leaves[$id] ?? [],
                'holiday_dates' => $holidays,
                'header' => $headers[$id][0] ?? [],
            ];
        }

        return $contexts;
    }

    /** All SQL field names are constants defined at call sites. */
    private function rows(
        string $alias,
        string $fields,
        array $conditions,
        bool $active = true,
        array $order = ['id' => 'ASC'],
        bool $lock = false,
    ): array {
        $table = $this->tables->get($alias);
        if ($table->getConnection() !== $this->db) {
            throw new RuntimeException('Các nguồn phép năm phải cùng datasource.');
        }
        $query = $table->find()->select(explode(' ', $fields))->where($conditions)
            ->orderBy($order)->disableHydration()->disableResultsCasting()->useWriteRole();
        if ($active) {
            $query->where(AttendanceConfigurationRules::active($alias));
        }
        if ($lock) {
            AttendanceConfigurationRules::locked($query, $this->db);
        }

        return $query->all()->toArray();
    }

    /** Archived job titles and positions can still provide historical entitlements. */
    private function catalog(string $alias, string $fields, bool $active = true): array
    {
        return array_column($this->rows($alias, $fields, [], $active), null, 'id');
    }

    /** Group source rows without multiplying orders through joins. */
    private function group(array $rows, string $key = 'employee_id'): array
    {
        $result = [];
        foreach ($rows as $row) {
            $result[$row[$key]][] = $row;
        }

        return $result;
    }
}
