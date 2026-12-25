<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;

class AttendanceItemsTable extends Table
{
    public const DATETIMES = [
        'attendance_date', 'first_time_in', 'last_time_out', 'break_time_start', 'break_time_end',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('attendance_items');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Attendances', ['foreignKey' => 'attendance_id']);
        $this->belongsTo('Shifts', ['foreignKey' => 'shift_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findForAttendance(SelectQuery $query, int $attendanceId): SelectQuery
    {
        return $query->find('visible')->where(['AttendanceItems.attendance_id' => $attendanceId]);
    }

    public function findForDisplay(SelectQuery $query, int $attendanceId): SelectQuery
    {
        $fields = [
            ...self::DATETIMES,
            'id', 'attendance_id', 'workday_type', 'shift_id', 'late_min', 'early_min', 'late_min_round',
            'early_min_round', 'work_hours', 'un_paid_leave_hours', 'paid_leave_hours', 'work_paid_hours',
            'night_shift_hours', 'weekend_hours', 'weekend_night_hours', 'holiday_hours', 'holiday_night_hours',
            'is_holiday', 'late_early_count', 'leave_type_id1', 'leave_type_id2', 'leave_type_id3', 'leave_hours1',
            'leave_hours2', 'leave_hours3', 'overtime_type_id1', 'overtime_type_id2', 'overtime_type_id3',
            'overtime_type_id4', 'overtime_hours1', 'overtime_hours2', 'overtime_hours3', 'overtime_hours4',
            'pregnancy_hours',
        ];

        if ($this->getSchema()->hasColumn('paid_work_day_formula_result')) {
            $fields[] = 'paid_work_day_formula_result';
        }

        return $query->find('forAttendance', attendanceId: $attendanceId)
            ->select(array_map($this->aliasField(...), $fields))
            ->select(['shift_name' => 'Shifts.shift_name'])
            ->leftJoinWith('Shifts')
            ->orderBy(['AttendanceItems.attendance_date' => 'ASC', 'AttendanceItems.id' => 'ASC'])
            ->enableHydration(false);
    }
}
