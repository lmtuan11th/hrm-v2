<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use Cake\Core\Configure;
use Cake\Database\Driver\Mysql;
use Cake\Database\Exception\QueryException;
use Cake\Datasource\EntityInterface;
use Cake\Log\Log;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Closure;
use PDOException;

class CurrenciesTable extends Table
{
    public const MAX_ID = 4294967295;
    public const CODE_LENGTH = 32;
    public const NAME_LENGTH = 50;
    public const DESCRIPTION_LENGTH = 100;
    private const BASIC_SALARY_FIELDS = [
        'salary_currency_id' => true,
        'allowance_currency_id1' => true,
        'allowance_currency_id2' => true,
        'allowance_currency_id3' => true,
        'allowance_currency_id4' => true,
        'allowance_currency_id5' => true,
        'allowance_currency_id6' => true,
        'allowance_currency_id7' => true,
        'allowance_currency_id8' => true,
        'allowance_currency_id9' => true,
    ];

    public const CONTRACT_FIELDS = ['ins_sal_currency_id' => true] + self::BASIC_SALARY_FIELDS;

    private const REFERENCE_FIELDS = [
        'contracts' => self::CONTRACT_FIELDS,
        'appendix_contracts' => self::CONTRACT_FIELDS,
        'basic_salaries' => self::BASIC_SALARY_FIELDS,
        'insurance_salaries' => ['ins_sal_currency_id' => true],
        'employee_usual_allowances' => ['amount_currency_id' => true],
        'employee_unusual_allowances' => ['amount_currency_id' => true],
        'business_trip_costs' => ['currency_id' => true],
        'business_trip_employees' => ['currency_id' => true],
        'business_trips' => ['currency_id' => true],
        'candidates' => ['sal_current_currency_id' => true, 'sal_expect_currency_id' => true],
        'products' => ['currency_id' => true],
        'procedures' => ['unit_price_currency_id' => true],
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('currencies');
        $this->setDisplayField('currency_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        foreach (['code' => self::CODE_LENGTH, 'currency_name' => self::NAME_LENGTH, 'description' => self::DESCRIPTION_LENGTH] as $field => $length) {
            $validator->add($field, 'text', [
                'rule' => static fn(mixed $value): bool => is_string($value)
                    && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0"),
                'message' => 'Vui lòng nhập văn bản hợp lệ.',
            ])->maxLength($field, $length, 'Tối đa ' . $length . ' ký tự.');
        }

        return $validator
            ->requirePresence('code', 'create', 'Vui lòng nhập mã tiền tệ.')
            ->notEmptyString('code', 'Vui lòng nhập mã tiền tệ.')
            ->requirePresence('currency_name', 'create', 'Vui lòng nhập tên tiền tệ.')
            ->notEmptyString('currency_name', 'Vui lòng nhập tên tiền tệ.')
            ->allowEmptyString('description')
            ->add('is_default', 'flag', [
                'rule' => static fn(mixed $value): bool => in_array($value, [true, false, 0, 1, '0', '1'], true),
                'message' => 'Cờ mặc định không hợp lệ.',
            ])->notEmptyString('is_default', 'Vui lòng chọn trạng thái mặc định.');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $isUnique = $rules->isUnique(['code']);

        return $rules->add(
            static fn(EntityInterface $row, array $options): bool =>
                (!$row->isNew() && !$row->isDirty('code')) || $isUnique($row, $options),
            'uniqueCode',
            ['errorField' => 'code']
        );
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['Currencies.is_deleted' => 0, 'Currencies.is_deleted IS' => null]]);
    }

    public function findSearch(SelectQuery $query, string $keyword = ''): SelectQuery
    {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => ['Currencies.code LIKE' => $pattern, 'Currencies.currency_name LIKE' => $pattern]]);
        }

        return $query->orderBy(['Currencies.code' => 'ASC', 'Currencies.id' => 'ASC']);
    }

    public function isInstalled(): bool
    {
        return in_array($this->getTable(), $this->getConnection()->getSchemaCollection()->listTables(), true);
    }

    public function defaultManagementEnabled(): bool
    {
        return Configure::read('HRM.singleDefaultCurrency') === true;
    }

    public function lockSelection(SelectQuery $query): SelectQuery
    {
        $query->useWriteRole();
        if ($this->getConnection()->getDriver() instanceof Mysql) {
            $query->epilog('FOR UPDATE');
        }

        return $query;
    }

    public function isReferenced(int $id): bool
    {
        foreach ($this->referenceFields() as $table => $fields) {
            $row = $this->getConnection()->selectQuery()
                ->select(['id'])->from($table)->where(['OR' => array_fill_keys(array_keys($fields), $id)])
                ->useWriteRole()->limit(1)->execute()->fetch('assoc');
            if ($row !== false) {
                return true;
            }
        }

        return false;
    }

    public function nextUnreservedId(): int
    {
        $connection = $this->getConnection();
        $maxId = 0;
        foreach ([$this->getTable() => ['id' => true]] + $this->referenceFields() as $table => $fields) {
            $query = $connection->selectQuery()->from($table)->useWriteRole();
            foreach (array_keys($fields) as $field) {
                $query->select([$field => $query->func()->max($field)]);
            }
            foreach ($query->execute()->fetch('assoc') ?: [] as $value) {
                $maxId = max($maxId, (int)$value);
            }
        }
        if ($maxId >= self::MAX_ID) {
            throw new ApiProblemException('Danh mục đã hết ID tiền tệ an toàn để cấp mới.', 409);
        }

        // Keep orphaned legacy references available for their actual source currencies.
        return $maxId + 1;
    }

    public function transactionalWrite(Closure $callback): mixed
    {
        $connection = $this->getConnection();
        $driver = $connection->getDriver();
        if (!$driver instanceof Mysql) {
            return $connection->transactional($callback);
        }

        $lock = 'hrm_v2_currency_' . substr(hash('sha256', (string)($driver->config()['database'] ?? 'hrm')), 0, 32);
        $row = $connection->execute('SELECT GET_LOCK(:lock_name, 5) AS acquired', ['lock_name' => $lock])->fetch('assoc');
        if ((int)($row['acquired'] ?? 0) !== 1) {
            throw new ApiProblemException('Danh mục tiền tệ đang được cập nhật. Vui lòng thử lại.', 409);
        }

        try {
            return $connection->transactional($callback);
        } finally {
            try {
                $connection->execute('SELECT RELEASE_LOCK(:lock_name)', ['lock_name' => $lock]);
            } catch (QueryException | PDOException) {
                Log::warning('Không thể giải phóng khóa cập nhật danh mục tiền tệ.');
            }
        }
    }

    private function referenceFields(): array
    {
        $tables = $this->getConnection()->getSchemaCollection()->listTables();

        return array_intersect_key(self::REFERENCE_FIELDS, array_fill_keys($tables, true));
    }
}
