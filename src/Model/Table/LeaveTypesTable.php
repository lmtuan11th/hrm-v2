<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class LeaveTypesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('leave_types');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('LeaveDays', ['foreignKey' => 'leave_type_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['LeaveTypes.is_deleted' => 0]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        foreach (['code' => 32, 'name' => 100] as $field => $length) {
            Rules::text($validator, $field, $length, required: true);
        }
        foreach (['leave_type' => 32, 'ins_doc_type' => 32, 'description' => 100] as $field => $length) {
            Rules::text($validator, $field, $length);
        }
        foreach (['max_per_time', 'max_per_year'] as $field) {
            Rules::decimal($validator, $field, 10);
        }
        foreach (['company_rate', 'insurance_rate'] as $field) {
            Rules::decimal($validator, $field, 5);
        }
        foreach (['remove_holiday', 'is_not_show_portal'] as $field) {
            Rules::boolean($validator, $field, nullable: false);
        }

        return $validator;
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();

        return Rules::hasActiveReference($connection, 'leave_days', ['leave_type_id'], $id)
            || Rules::hasActiveReference($connection, 'att_grade_types', AttGradeTypesTable::LEAVE_FIELDS, $id)
            || Rules::hasActiveReference($connection, 'workdays', ['leave_type_id'], $id)
            || Rules::hasActiveReference($connection, 'attendances', [
                'leave_type_id1', 'leave_type_id2', 'leave_type_id3', 'leave_type_id4', 'leave_type_id5', 'leave_type_id6',
            ], $id)
            || Rules::hasActiveReference($connection, 'attendance_items', ['leave_type_id1', 'leave_type_id2', 'leave_type_id3'], $id);
    }
}
