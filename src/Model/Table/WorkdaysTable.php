<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;

class WorkdaysTable extends Table
{
    public const DATE_FIELDS = ['work_date', 'in_time', 'out_time', 'in_time_root', 'out_time_root'];

    private const DISPLAY_FIELDS = [
        'id', 'employee_id', 'work_date', 'shift_id', 'status', 'workday_type', 'data_type',
        'in_time', 'out_time', 'in_time_root', 'out_time_root', 'late_min', 'early_min', 'late_min_round',
        'early_min_round', 'work_hours', 'pregnancy_hours', 'weekend_hours', 'weekend_night_hours',
        'holiday_hours', 'holiday_night_hours', 'leave_type_id',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('workdays');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id', 'joinType' => 'LEFT']);
        $this->belongsTo('Shifts', ['foreignKey' => 'shift_id', 'joinType' => 'LEFT']);
        $this->belongsTo('LeaveTypes', ['foreignKey' => 'leave_type_id', 'joinType' => 'LEFT']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(AttendanceConfigurationRules::active($this->getAlias()));
    }

    public function findForDisplay(SelectQuery $query): SelectQuery
    {
        return $query->find('visible')->select(array_map($this->aliasField(...), self::DISPLAY_FIELDS))
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
                'shift_name' => 'Shifts.shift_name',
                'leave_name' => 'LeaveTypes.name',
            ])
            ->leftJoinWith('Employees')
            ->leftJoinWith('Shifts')
            ->leftJoinWith('LeaveTypes');
    }

    public function findManual(SelectQuery $query, array $employeeIds, string $start, string $stop): SelectQuery
    {
        return $query->find('visible')
            ->select(['employee_id', 'work_date', 'status'])
            ->where([
                'Workdays.employee_id IN' => $employeeIds,
                'Workdays.work_date >=' => $start,
                'Workdays.work_date <' => $stop,
                'Workdays.status' => 'Manual',
            ]);
    }
}
