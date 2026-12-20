<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\DutyType;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class DutyTypesTable extends Table
{
    public const FORMATS = [
        'created' => 'Y-m-d H:i:s',
        'modified' => 'Y-m-d H:i:s',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('duty_types');
        $this->setPrimaryKey('id');
        $this->setDisplayField('duty_type_name');
        $this->addBehavior('Timestamp');

    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32, required: true);
        $validator->add('code', 'reportCode', [
            'rule' => static fn(mixed $code): bool => is_string($code)
                && preg_match('/\A[\p{L}\p{N}][\p{L}\p{M}\p{N}_.-]*\z/u', $code) === 1,
            'message' => 'Bắt đầu bằng chữ hoặc số. Chỉ dùng chữ, số, dấu chấm, gạch ngang và gạch dưới.',
        ]);
        Rules::text($validator, 'duty_type_name', 100, required: true);
        Rules::integer($validator, 'legacy_value', 1, 7, required: true);
        Rules::boolean($validator, 'is_active', nullable: false);
        Rules::text($validator, 'description', 255);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueCode', 'Mã loại trực đã tồn tại.', activeOnly: false);
        Rules::uniqueActive($rules, $this, ['legacy_value'], 'uniqueLegacy', 'Tổ hợp buổi trực đã tồn tại.', activeOnly: false);

        return $rules;
    }

    public function beforeSave(EventInterface $event, DutyType $row): void
    {
        if ($row->isNew() || $row->isDirty('legacy_value')) {
            $row->set('period_mask', DutyFields::LEGACY_MASKS[(int)$row->get('legacy_value')]);
        }
    }

    public function usedByDuties(int $id): bool
    {
        return Rules::hasActiveReference($this->getConnection(), 'employee_duties', ['duty_type_id'], $id);
    }
}
