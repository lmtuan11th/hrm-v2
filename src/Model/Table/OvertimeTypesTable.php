<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Enum\OvertimePaymentType;
use App\Enum\OvertimeType;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/** Reference catalog used by the four overtime slots. */
class OvertimeTypesTable extends Table
{
    /** Reuse the existing overtime catalog and audit timestamps. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('overtime_types');
        $this->setDisplayField('overtime_type_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    /** Match the active options exposed by OvertimesController. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OvertimeTypes.is_deleted' => 0]);
    }

    /** Filter catalog fields without losing the literal value zero. */
    public function findFiltered(SelectQuery $query, array $filters): SelectQuery
    {
        $query->find('visible');
        if ($filters['keyword'] !== '') {
            $like = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => [
                'OvertimeTypes.code LIKE' => $like,
                'OvertimeTypes.overtime_type_name LIKE' => $like,
            ]]);
        }
        foreach (['overtime_type', 'payment_type'] as $field) {
            if ($filters[$field] !== '') {
                $query->where([$this->aliasField($field) => $filters[$field]]);
            }
        }

        return $query;
    }

    /** Rates use four fractional digits, unlike registered overtime hours. */
    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32, required: true);
        Rules::text($validator, 'overtime_type_name', 100, required: true);
        $validator->allowEmptyString('overtime_type')
            ->inList('overtime_type', OvertimeType::values(), 'Phân loại tăng ca không hợp lệ.');
        $validator->allowEmptyString('payment_type')
            ->inList('payment_type', OvertimePaymentType::values(), 'Hình thức thanh toán không hợp lệ.');
        Rules::text($validator, 'description', 100);
        foreach (['overtime_rate', 'cash_rate', 'compensatory_rate', 'tax_rate'] as $field) {
            $validator->allowEmptyString($field)->add($field, 'rate', [
                'rule' => static fn(mixed $v): bool => (is_string($v) || is_int($v) || is_float($v))
                    && preg_match('/\A\d{1,6}(?:\.\d{1,4})?\z/', (string)$v) === 1,
                'message' => 'Nhập số từ 0 đến 999999.9999, tối đa 4 chữ số sau dấu chấm.',
            ]);
        }

        return $validator;
    }

    /** The database has a non-unique code index. Writers must hold Rules::write(). */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueCode', 'Mã loại tăng ca đã tồn tại.');

        return $rules;
    }

    /** An overtime type can appear in any of the input or result slots. */
    public function isReferenced(int $id): bool
    {
        foreach (['overtimes' => 4, 'attendance_items' => 4, 'attendances' => 8] as $table => $size) {
            $columns = array_map(static fn(int $n): string => 'overtime_type_id' . $n, range(1, $size));
            if (Rules::hasActiveReference($this->getConnection(), $table, $columns, $id)) {
                return true;
            }
        }

        return false;
    }
}
