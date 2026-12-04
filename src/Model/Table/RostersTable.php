<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class RostersTable extends Table
{
    public const SHIFT_FIELDS = [
        'mon_shift_id', 'tue_shift_id', 'wed_shift_id', 'thu_shift_id',
        'fri_shift_id', 'sat_shift_id', 'sun_shift_id',
    ];

    public const TYPES = [
        'Daily' => 'Lịch thường',
        'Switch' => 'Đổi ca',
        'Off' => 'Không phân ca',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('rosters');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = Rosters.employee_id')
            ->select([
                'employee_name' => 'Employees.employee_name',
                'employee_code' => 'Employees.code',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        Rules::dateTime($validator, 'date_start', true);
        Rules::dateTime($validator, 'date_end', true);
        foreach (['code' => 32, 'status' => 32, 'description' => 100] as $field => $length) {
            Rules::text($validator, $field, $length);
        }
        foreach (self::SHIFT_FIELDS as $field) {
            Rules::integer($validator, $field, 1, Rules::MAX_UNSIGNED_ID);
        }
        $validator->requirePresence('roster_type', 'create', 'Vui lòng chọn loại lịch.')
            ->notEmptyString('roster_type', 'Vui lòng chọn loại lịch.')
            ->inList('roster_type', array_keys(self::TYPES), 'Loại lịch không hợp lệ.');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueActiveCode', 'Mã đã tồn tại trong danh mục.');
        Rules::references($rules, $this, ['employee_id' => 'employees'] + array_fill_keys(self::SHIFT_FIELDS, 'shifts'));
        $rules->add(static function (EntityInterface $row): bool {
            if (!$row->isNew() && !$row->isDirty('date_start') && !$row->isDirty('date_end')) {
                return true;
            }
            $start = $row->get('date_start');
            $end = $row->get('date_end');

            return $start === null || $end === null || $start <= $end;
        }, 'dateRange', ['errorField' => 'date_end', 'message' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.']);
        Rules::uniqueActive(
            $rules,
            $this,
            ['employee_id', 'roster_type', 'date_start', 'date_end'],
            'uniqueRosterInterval',
            'Nhân viên đã có lịch cùng loại và cùng khoảng thời gian.',
            nullableFields: ['date_end'],
        );

        return $rules;
    }
}
