<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\BusinessTrip;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\EmployeeAddressValidator;
use App\Service\OptionService;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class BusinessTripsTable extends Table
{
    use AttendanceInputQueriesTrait;

    public const WRITE_FIELDS = BusinessTrip::WRITE_FIELDS;
    public const DETAIL_FIELDS = [
        'code',
        'employee_id',
        'business_trip_name',
        'business_type',
        'proposed_by',
        'country_id',
        'province_id',
        'district_id',
        'ward_id',
        'address',
        'inviter',
        'date_from_plan',
        'date_end_plan',
        'date_start_actual',
        'date_end_actual',
        'total_business_cost',
        'currency_id',
        'is_required_visa',
        'date_issued',
        'date_expiry',
        'is_send_mail',
        'next_approve_by',
        'feedback_comment',
        'reject_comment',
        'description',
        'status',
        'current_approve_by',
    ];
    public const LIST_FIELDS = [
        'code',
        'employee_id',
        'business_trip_name',
        'date_from_plan',
        'date_end_plan',
        'date_start_actual',
        'date_end_actual',
        'address',
        'current_approve_by',
        'status',
        'description',
    ];
    public const PEOPLE = [
        'employee_id' => 'employee',
        'proposed_by' => 'proposer',
        'current_approve_by' => 'current_approver',
        'next_approve_by' => 'next_approver',
    ];
    public const DATES = [
        'date_from_plan',
        'date_end_plan',
        'date_start_actual',
        'date_end_actual',
        'date_issued',
        'date_expiry',
    ];
    public const APPROVED = 'Approved';
    public const PAIRS = [
        ['date_from_plan', 'date_end_plan'],
        ['date_start_actual', 'date_end_actual'],
        ['date_issued', 'date_expiry'],
    ];

    /** Keep nullable legacy links visible. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('business_trips');
        $this->setDisplayField('business_trip_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id', 'joinType' => 'LEFT']);
        $this->belongsTo('Currencies', ['foreignKey' => 'currency_id', 'joinType' => 'LEFT']);
        $references = [
            'Proposers' => 'proposed_by',
            'CurrentApprovers' => 'current_approve_by',
            'NextApprovers' => 'next_approve_by',
        ];
        foreach ($references as $alias => $key) {
            $this->belongsTo($alias, ['className' => 'Employees', 'foreignKey' => $key, 'joinType' => 'LEFT']);
        }
    }

    /** Calendar boundaries used consistently for overlap checks and filters. */
    public function windowColumns(): array
    {
        return [
            'COALESCE(BusinessTrips.date_start_actual, BusinessTrips.date_from_plan)',
            'COALESCE(BusinessTrips.date_end_actual, BusinessTrips.date_end_plan)',
        ];
    }

    /** Enforce column sizes without assigning legacy defaults to nullable flags. */
    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32);
        Rules::text($validator, 'description', 100);
        Rules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        Rules::text($validator, 'business_trip_name', 100);
        Rules::text($validator, 'business_type', 32);
        Rules::text($validator, 'inviter', 100);
        Rules::text($validator, 'address', 200);
        Rules::text($validator, 'feedback_comment', 500);
        Rules::text($validator, 'reject_comment', 500);
        Rules::boolean($validator, 'is_required_visa');
        Rules::boolean($validator, 'is_send_mail');
        Rules::decimal($validator, 'total_business_cost', 18);
        foreach (self::DATES as $field) {
            Rules::dateTime($validator, $field, false);
        }
        foreach (['proposed_by', 'next_approve_by', 'country_id', 'province_id', 'district_id', 'ward_id'] as $field) {
            Rules::integer($validator, $field, 1, 2147483647);
        }
        Rules::integer($validator, 'currency_id', 1, Rules::MAX_UNSIGNED_ID);

        return $validator;
    }

    /** Validate only newly assigned references, retaining historical IDs. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::references($rules, $this, [
            'employee_id' => 'employees',
            'proposed_by' => 'employees',
            'current_approve_by' => 'employees',
            'next_approve_by' => 'employees',
            'currency_id' => 'currencies',
        ]);

        return $rules;
    }

    /** Plans are allowed before approval. Only an actual interval is consumed by Workday. */
    public function validateTrip(BusinessTrip $row): void
    {
        foreach (array_slice(self::PAIRS, 0, 2) as [$start, $end]) {
            if (($row->get($start) === null) !== ($row->get($end) === null)) {
                $row->setError($row->get($start) === null ? $start : $end, ['Cần đủ thời điểm bắt đầu và kết thúc.']);
            }
        }
        $approved = strcasecmp(trim((string)$row->status), self::APPROVED) === 0;
        if ($row->date_start_actual === null && ($row->date_from_plan === null || $approved)) {
            $row->setError('date_start_actual', ['Cần khoảng công tác, khi đã duyệt phải có ngày thực tế.']);
        }
        $levels = EmployeeAddressValidator::LEVELS;
        $changed = false;
        foreach ($levels as $level => [$table, $parent]) {
            $field = $level . '_id';
            $changed = $changed || $row->isDirty($field);
            if (!$changed || $row->get($field) === null) {
                continue;
            }
            $query = $this->getConnection()->selectQuery()->from($table)->select('id')
                ->useWriteRole()->where(Rules::active($table))->where(['id' => $row->get($field)]);
            if ($parent !== null) {
                $query->where([$parent => (int)$row->get($parent)]);
            }
            if (!$query->execute()->fetch('assoc') || ($parent !== null && !$row->get($parent))) {
                $row->setError($field, ['Địa chỉ không còn hiệu lực hoặc không thuộc cấp trên.']);
            }
        }
    }

    /** The only confirmed approval marker is Approved. Preserve unknown historical states. */
    public function approveTrip(BusinessTrip $row, int $userId): void
    {
        if (trim((string)$row->status) !== '') {
            throw new ApiProblemException('Trạng thái hiện tại không cho phép duyệt.', 409);
        }
        if (
            !$row->employee_id || !$row->date_start_actual || !$row->date_end_actual
            || $row->date_end_actual < $row->date_start_actual
        ) {
            throw new ApiProblemException('Cần nhân viên và khoảng thời gian thực tế hợp lệ trước khi duyệt.', 422);
        }
        $db = $this->getConnection();
        $actor = $db->selectQuery()->from('users')->select('employee_id')->useWriteRole()
            ->where(['id' => $userId, 'is_active' => 1])->execute()->fetch('assoc');
        if (
            empty($actor['employee_id'])
            || !Rules::hasActiveReference($db, 'employees', ['id'], (int)$actor['employee_id'])
        ) {
            throw new ApiProblemException('Tài khoản duyệt chưa liên kết với nhân viên.', 422);
        }
        $row->set('current_approve_by', (int)$actor['employee_id']);
        $row->set('status', self::APPROVED);
        $this->validateTrip($row);
    }

    /** A blocking conflict should not disclose private leave or maternity information. */
    public function checkAbsences(BusinessTrip $row, string $from, string $to): void
    {
        foreach (['leave_days', 'maternities'] as $table) {
            $query = $this->getConnection()->selectQuery()->from($table)->select('id')
                ->useWriteRole()->where(Rules::active($table))
                ->where(['employee_id' => $row->employee_id, 'date_start <=' => $to . ' 23:59:59']);
            $ends = ['date_end >=' => $from . ' 00:00:00'];
            if ($table === 'leave_days') {
                $query->where(['status' => 'Approved']);
            } else {
                $ends['date_end_real >='] = $from . ' 00:00:00';
            }
            if ($query->where(['OR' => $ends])->limit(1)->execute()->fetch('assoc')) {
                throw new ApiProblemException('Công tác trùng lịch nghỉ của nhân viên. Vui lòng đối soát.', 409);
            }
        }
    }

    /** Do not orphan trip participants or itemized expenses. */
    public function hasDependents(int $id): bool
    {
        foreach (['business_trip_employees', 'business_trip_costs'] as $table) {
            if (Rules::hasActiveReference($this->getConnection(), $table, ['business_trip_id'], $id)) {
                return true;
            }
        }

        return false;
    }

    /** Country and currency IDs are never inferred from defaults. */
    public function formOptions(): array
    {
        return [
            'countries' => OptionService::getReferenceList($this->getConnection(), 'countries'),
            'currencies' => OptionService::getList($this->getAssociation('Currencies')->getTarget(), 'currency_name'),
        ];
    }

    /** Historical IDs may point to archived options. */
    public function storedLabels(array $row): array
    {
        $labels = [];
        foreach (EmployeeAddressValidator::LEVELS as $level => [$type]) {
            $field = $level . '_id';
            $id = (int)$row[$field];
            if ($id > 0 && $id <= 2147483647) {
                $option = OptionService::findReferenceOption($this->getConnection(), $type, $id, includeDeleted: true);
                $labels[$field] = $option['name'] ?? null;
            }
        }
        if ($row['currency_id']) {
            $currency = $this->getConnection()->selectQuery()->from('currencies')->select('currency_name')
                ->where(['id' => $row['currency_id']])->execute()->fetch('assoc');
            $labels['currency_id'] = $currency['currency_name'] ?? null;
        }

        return $labels;
    }
}
