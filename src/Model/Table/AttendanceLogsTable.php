<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;

class AttendanceLogsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('attendance_logs');
        $this->setPrimaryKey('id');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
    }

    public function findForAnalysis(SelectQuery $query, array $employeeIds, string $start, string $stop): SelectQuery
    {
        return $query
            ->select(['employee_id', 'time_log', 'log_type'])
            ->where(AttendanceConfigurationRules::active($this->getAlias()))
            ->where([
                'AttendanceLogs.employee_id IN' => $employeeIds,
                'AttendanceLogs.time_log >=' => $start,
                'AttendanceLogs.time_log <' => $stop,
            ]);
    }
}
