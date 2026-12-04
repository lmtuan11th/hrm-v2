<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class AttendancesTable extends Table
{
    public const MANUAL_FIELDS = [
        'code', 'employee_id', 'attendance_month', 'std_work_day', 'real_work_day', 'paid_work_day', 'description',
    ];

    private const LIST_FIELDS = [
        'id', 'code', 'employee_id', 'attendance_month', 'work_history_id', 'std_work_day', 'real_work_day',
        'paid_work_day', 'paid_leave_hours', 'un_paid_leave_hours', 'late_hours', 'early_hours', 'late_early_count',
        'description',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('attendances');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('WorkHistories', ['foreignKey' => 'work_history_id']);
        $this->hasMany('AttendanceItems', ['foreignKey' => 'attendance_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32);
        Rules::text($validator, 'description', 100);
        Rules::integer($validator, 'employee_id', 1, 2147483647, true);
        Rules::dateTime($validator, 'attendance_month', true);
        foreach (['std_work_day', 'real_work_day', 'paid_work_day'] as $field) {
            Rules::decimal($validator, $field, 10, signed: false);
        }

        return $validator;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findForDisplay(SelectQuery $query, bool $detail = false): SelectQuery
    {
        $fields = self::LIST_FIELDS;
        if ($detail) {
            array_push(
                $fields,
                'night_shift_hours', 'weekend_hours', 'weekend_night_hours', 'holiday_hours', 'holiday_night_hours',
                'sick_day_taken', 'sick_day_remain', 'anl_day_available', 'anl_day_addin', 'anl_day_using',
                'anl_day_remain'
            );
            for ($slot = 1; $slot <= 8; $slot++) {
                if ($slot <= 6) {
                    array_push($fields, 'leave_type_id' . $slot, 'leave_hours' . $slot);
                }
                array_push($fields, 'overtime_type_id' . $slot, 'overtime_hours' . $slot);
            }
        }

        return $query->find('visible')->select(array_map($this->aliasField(...), $fields))
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
                'org_structure_name' => 'OrgStructures.org_structure_name',
            ])
            ->leftJoinWith('Employees')
            ->leftJoin(['WorkHistories' => 'work_histories'], ['WorkHistories.id = Attendances.work_history_id'])
            ->leftJoin(['OrgStructures' => 'org_structures'], ['OrgStructures.id = WorkHistories.org_structure_id'])
            ->enableHydration(false);
    }

    public function findInMonth(SelectQuery $query, DateTimeImmutable $month): SelectQuery
    {
        return $query->where([
            'Attendances.attendance_month >=' => $month->format('Y-m-d 00:00:00'),
            'Attendances.attendance_month <' => $month->modify('+1 month')->format('Y-m-d 00:00:00'),
        ]);
    }

    public function hasDutySnapshots(int $id): bool
    {
        // A V1 manual delete leaves these references behind. Preserve them until recalculation is approved.
        return $this->getConnection()->selectQuery()->from('duty_daily_adjustments')->select('id')
            ->useWriteRole()->where(['attendance_id' => $id, 'is_deleted' => 0])
            ->limit(1)->execute()->fetch() !== false;
    }
}
