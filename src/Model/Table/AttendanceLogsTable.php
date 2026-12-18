<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\AttendanceLog;
use App\Service\AttendanceConfigurationRules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class AttendanceLogsTable extends Table
{
    /** Use the existing log table for both Workdays and log management. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('attendance_logs');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
    }

    /** Validate manual and imported events using the same second precision. */
    public function validationDefault(Validator $validator): Validator
    {
        AttendanceConfigurationRules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        AttendanceConfigurationRules::text($validator, 'description', 100);
        AttendanceConfigurationRules::text($validator, 'log_type', 32, required: true);
        $validator->inList('log_type', ['In', 'Out'], 'Chọn giờ vào hoặc giờ ra.');
        $validator->requirePresence('time_log', 'create', 'Vui lòng nhập ngày giờ.')
            ->notEmptyString('time_log', 'Vui lòng nhập ngày giờ.')
            ->add('time_log', 'timestamp', [
                'rule' => static function (mixed $value): bool {
                    if (!is_string($value) || !preg_match('/\A[1-9]\d{3}-\d\d-\d\d \d\d:\d\d:\d\d\z/', $value)) {
                        return false;
                    }
                    $time = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);

                    return $time && $time->format('Y-m-d H:i:s') === $value;
                },
                'message' => 'Ngày giờ chấm công không hợp lệ.',
            ]);

        return $validator;
    }

    /** Hide soft-deleted events from CRUD reads. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(AttendanceConfigurationRules::active($this->getAlias()));
    }

    /** Project only the fields needed by the grid and detail dialog. */
    public function findForDisplay(SelectQuery $query): SelectQuery
    {
        return $query->find('visible')->select(array_map($this->aliasField(...), [
            'id', 'code', 'employee_id', 'time_log', 'log_type', 'card_code', 'machine_no', 'location',
            'description', 'miss_scan_reason_id', 'status_type', 'created_by', 'modified_by', 'created', 'modified',
        ]))->select([
            'employee_code' => 'Employees.code',
            'employee_name' => 'Employees.employee_name',
            'org_name' => 'Units.org_structure_name',
        ])->leftJoin(['Employees' => 'employees'], 'Employees.id = AttendanceLogs.employee_id')
            ->leftJoin(['Units' => 'org_structures'], 'Units.id = Employees.org_structure_id')
            ->where(AttendanceConfigurationRules::active('Employees'))->disableHydration();
    }

    /** Apply the current employee organization and location filters. */
    public function findFiltered(SelectQuery $query, array $filters): SelectQuery
    {
        $query->find('forDisplay');
        AttendanceConfigurationRules::filterDateRange(
            $query,
            'AttendanceLogs.time_log',
            $filters['date_from'],
            $filters['date_to'],
        );
        foreach (['employee_id', 'machine_no', 'log_type'] as $field) {
            if ($filters[$field] !== '') {
                $query->where(['AttendanceLogs.' . $field => $filters[$field]]);
            }
        }
        if ($filters['org_structure_ids']) {
            $query->where(['Employees.org_structure_id IN' => $filters['org_structure_ids']]);
        }
        if ($filters['location_id'] !== '') {
            $query->where(['Employees.location_id' => $filters['location_id']]);
        }
        if ($filters['keyword'] !== '') {
            $like = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => [
                'Employees.code LIKE' => $like,
                'Employees.employee_name LIKE' => $like,
                'AttendanceLogs.card_code LIKE' => $like,
            ]]);
        }
        if ($filters['origin'] !== '') {
            $query->where(match ($filters['origin']) {
                'manual' => ['AttendanceLogs.code LIKE' => 'MAN:%'],
                'machine' => ['AttendanceLogs.code LIKE' => 'SQL:%'],
                'legacy' => ['OR' => [
                    'AttendanceLogs.code IS' => null,
                    'NOT' => ['OR' => [
                        ['AttendanceLogs.code LIKE' => 'MAN:%'],
                        ['AttendanceLogs.code LIKE' => 'SQL:%'],
                    ]],
                ]],
                default => throw new ApiProblemException('Nguồn nhật ký không hợp lệ.', 422),
            });
        }

        return $query;
    }

    /** A punch after midnight may belong to the previous date. Never rewrite a calculated shift. */
    public function assertMutable(AttendanceLog $log): void
    {
        $day = $log->time_log->format('Y-m-d');
        $from = (new DateTimeImmutable($day))->modify('-1 day')->format('Y-m-d');
        $used = $this->getConnection()->selectQuery()->from(['a' => 'attendances'])
            ->innerJoin(['i' => 'attendance_items'], 'i.attendance_id = a.id')->select(['a.id'])
            ->where(AttendanceConfigurationRules::active('a'))->where(AttendanceConfigurationRules::active('i'))
            ->where([
                'a.employee_id' => $log->employee_id,
                'i.attendance_date >=' => $from . ' 00:00:00',
                'i.attendance_date <=' => $day . ' 23:59:59',
            ])->limit(1)->execute()->fetch('assoc');
        if ($used) {
            throw new ApiProblemException('Đã có bảng công ngày này hoặc ngày trước. Cần đối soát trước khi sửa.', 409);
        }
    }

    /** Preserve the time window used by Workday analysis. */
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
