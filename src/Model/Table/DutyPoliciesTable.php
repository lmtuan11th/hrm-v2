<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\DutyPolicy;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class DutyPoliciesTable extends Table
{
    public const FORMATS = [
        'date_effective' => 'Y-m-d',
        'created' => 'Y-m-d H:i:s',
        'modified' => 'Y-m-d H:i:s',
        'morning_start' => 'H:i:s',
        'morning_end' => 'H:i:s',
        'afternoon_start' => 'H:i:s',
        'afternoon_end' => 'H:i:s',
        'night_start' => 'H:i:s',
        'night_end' => 'H:i:s',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('duty_policies');
        $this->setPrimaryKey('id');
        $this->setDisplayField('policy_name');
        $this->addBehavior('Timestamp');
        $this->belongsTo('OrgStructures', ['foreignKey' => 'org_structure_id', 'joinType' => 'LEFT']);
        $this->belongsTo('AttGradeTypes', ['foreignKey' => 'att_grade_type_id', 'joinType' => 'LEFT']);
    }

    public function supportsLogPolicy(): bool
    {
        return $this->getSchema()->hasColumn('requires_attendance_log');
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['OrgStructures' => 'org_structures'], 'OrgStructures.id = DutyPolicies.org_structure_id')
            ->leftJoin(['AttGradeTypes' => 'att_grade_types'], 'AttGradeTypes.id = DutyPolicies.att_grade_type_id')
            ->select([
                'organization_name' => 'OrgStructures.org_structure_name',
                'organization_code' => 'OrgStructures.code',
                'grade_name' => 'AttGradeTypes.att_grade_name',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32, required: true);
        Rules::text($validator, 'policy_name', 100, required: true);
        Rules::integer($validator, 'org_structure_id', 1, Rules::MAX_UNSIGNED_ID);
        Rules::integer($validator, 'att_grade_type_id', 1, Rules::MAX_UNSIGNED_ID);
        DutyFields::date($validator, 'date_effective');
        Rules::boolean($validator, 'is_active', nullable: false);
        DutyFields::time($validator, 'morning_start');
        DutyFields::time($validator, 'morning_end');
        DutyFields::time($validator, 'afternoon_start');
        DutyFields::time($validator, 'afternoon_end');
        DutyFields::time($validator, 'night_start');
        DutyFields::time($validator, 'night_end');
        Rules::boolean($validator, 'night_end_next_day', nullable: false);
        Rules::boolean($validator, 'requires_attendance_log', nullable: false);
        Rules::boolean($validator, 'auto_suggest_rest', nullable: false);
        Rules::integer($validator, 'default_rest_type', 0, 3);
        Rules::text($validator, 'overtime_handling', 32, required: true);
        $validator->inList('overtime_handling', ['SEPARATE'], 'Giá trị xử lý tăng ca không hợp lệ.');
        Rules::text($validator, 'description', 500);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::references($rules, $this, [
            'org_structure_id' => 'org_structures',
            'att_grade_type_id' => 'att_grade_types',
        ]);
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueCode', 'Mã chính sách đã tồn tại.', activeOnly: false);
        Rules::uniqueActive(
            $rules, $this, ['org_structure_id', 'att_grade_type_id', 'date_effective'],
            'uniqueScopeDate', 'Đã có chính sách cùng phạm vi và ngày hiệu lực.',
            nullableFields: ['org_structure_id', 'att_grade_type_id'],
        );
        foreach (['morning', 'afternoon', 'night'] as $part) {
            $rules->add(static function (DutyPolicy $row) use ($part): bool {
                $times = DutyFields::format([
                    'from' => $row->get($part . '_start'),
                    'to' => $row->get($part . '_end'),
                ], ['from' => 'H:i:s', 'to' => 'H:i:s']);
                ['from' => $from, 'to' => $to] = $times;

                return ($from === null && $to === null) || ($from !== null && $to !== null
                    && ($from < $to || ($part === 'night' && $row->get('night_end_next_day'))));
            }, $part . 'TimePair', [
                'errorField' => $part . '_end',
                'message' => 'Nhập đủ cặp giờ và kết thúc sau bắt đầu, trừ ca đêm qua ngày.',
            ]);
        }

        return $rules;
    }

    public function usedByDuties(int $id): bool
    {
        return Rules::hasActiveReference($this->getConnection(), 'employee_duties', ['duty_policy_id'], $id);
    }

    public function usedByRules(int $id): bool
    {
        return Rules::hasActiveReference($this->getConnection(), 'duty_credit_rules', ['duty_policy_id'], $id);
    }
}
