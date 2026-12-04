<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class OrgRostersTable extends Table
{
    public const SHIFT_FIELDS = [
        'mon_shift_id1', 'tue_shift_id1', 'wed_shift_id1', 'thu_shift_id1',
        'fri_shift_id1', 'sat_shift_id1', 'sun_shift_id1',
        'mon_shift_id2', 'tue_shift_id2', 'wed_shift_id2', 'thu_shift_id2',
        'fri_shift_id2', 'sat_shift_id2', 'sun_shift_id2',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('org_rosters');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('OrgStructures', ['foreignKey' => 'org_structure_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['OrgStructures' => 'org_structures'], 'OrgStructures.id = OrgRosters.org_structure_id')
            ->select([
                'org_structure_name' => 'OrgStructures.org_structure_name',
                'org_structure_code' => 'OrgStructures.code',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::integer($validator, 'org_structure_id', 1, Rules::MAX_UNSIGNED_ID, required: true);
        Rules::dateTime($validator, 'date_effective', true);
        foreach (['code' => 32, 'status' => 32, 'description' => 100] as $field => $length) {
            Rules::text($validator, $field, $length);
        }
        foreach (self::SHIFT_FIELDS as $field) {
            Rules::integer($validator, $field, 1, Rules::MAX_UNSIGNED_ID);
        }

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueActiveCode', 'Mã đã tồn tại trong danh mục.');
        Rules::references($rules, $this, ['org_structure_id' => 'org_structures'] + array_fill_keys(self::SHIFT_FIELDS, 'shifts'));
        Rules::uniqueActive(
            $rules,
            $this,
            ['org_structure_id', 'date_effective'],
            'uniqueOrgEffective',
            'Đơn vị đã có lịch tại cùng thời điểm hiệu lực.',
        );

        return $rules;
    }
}
