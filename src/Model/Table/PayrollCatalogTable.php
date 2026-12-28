<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OptionService;
use ArrayObject;
use Cake\Database\Driver\Mysql;
use Cake\Database\Exception\QueryException;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\Log\Log;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Closure;
use DateTimeInterface;
use PDOException;

/** Shared storage rules for payroll catalogs and effective-dated salary histories. */
abstract class PayrollCatalogTable extends Table
{
    public const MAX_ID = 4294967295;
    public const WRITE_FIELDS = [];
    protected const NAME_FIELD = null;
    protected const TEXT_FIELDS = [];
    protected const DECIMAL_FIELDS = [];
    protected const DOUBLE_FIELDS = [];
    protected const BOOLEAN_FIELDS = [];
    protected const DATE_FIELDS = [];
    protected const REQUIRED_DATES = [];
    protected const REFERENCES = [];
    protected const REQUIRED_REFERENCES = [];
    protected const READ_ONLY_FIELDS = [];
    protected const FILTER_FIELDS = [];
    protected const DEFAULT_SORT = 'id';
    protected const DEFAULT_DIRECTION = 'DESC';
    protected const CODE_SCOPE = ['code'];
    protected const NULLABLE_CODE_SCOPE = [];
    protected const USED_BY = [];
    protected const RANK_AUDIT = false;

    /** Preserve the timestamp names on the legacy rank tables. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->addBehavior('Timestamp', static::RANK_AUDIT ? [
            'events' => ['Model.beforeSave' => ['date_create' => 'new', 'date_update' => 'always']],
        ] : []);
    }

    /** Normalize whitespace without turning nullable zero values into empty fields. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        foreach (Rules::normalize($data->getArrayCopy()) as $field => $value) {
            $data[$field] = $value;
        }
    }

    /** Validate the concrete catalog's schema fields before marshalling. */
    public function validationDefault(Validator $validator): Validator
    {
        foreach (static::TEXT_FIELDS as $field => $length) {
            Rules::text($validator, $field, $length, required: $field === 'code' || $field === static::NAME_FIELD);
        }
        foreach (static::DECIMAL_FIELDS as $field) {
            $validator->add($field, 'decimal20_4', [
                'rule' => static fn(mixed $v): bool => (is_string($v) || is_int($v))
                    && preg_match('/\A-?0*\d{1,16}(?:\.\d{1,4})?\z/', (string)$v) === 1,
                'message' => 'Nhập tối đa 16 chữ số nguyên và 4 chữ số thập phân.',
            ])->allowEmptyString($field);
        }
        foreach (static::DOUBLE_FIELDS as $field) {
            $validator->add($field, 'finiteNumber', [
                'rule' => static fn(mixed $v): bool => is_numeric($v) && is_finite((float)$v),
                'message' => 'Vui lòng nhập số hữu hạn.',
            ])->allowEmptyString($field);
        }
        foreach (static::BOOLEAN_FIELDS as $field) {
            Rules::boolean($validator, $field);
        }
        foreach (static::DATE_FIELDS as $field) {
            Rules::dateTime($validator, $field, in_array($field, static::REQUIRED_DATES, true));
        }
        foreach (static::REFERENCES as $field => $definition) {
            $max = $field === 'employee_id' ? 2147483647 : self::MAX_ID;
            Rules::integer($validator, $field, 1, $max, in_array($field, static::REQUIRED_REFERENCES, true));
        }

        return $validator;
    }

    /** Enforce the scoped code and any newly selected references. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        if (static::CODE_SCOPE) {
            Rules::uniqueActive(
                $rules,
                $this,
                static::CODE_SCOPE,
                'uniqueCode',
                'Mã đã tồn tại trong phạm vi danh mục.',
                static::NULLABLE_CODE_SCOPE,
            );
        }
        foreach (static::REFERENCES as $field => [$alias]) {
            $rules->add(function (EntityInterface $row) use ($field, $alias): bool {
                $id = $row->get($field);
                if ($id === null || (!$row->isNew() && !$row->isDirty($field))) {
                    return true;
                }
                $target = $this->getAssociation($alias)->getTarget();
                $query = $target->find()->select([$target->aliasField('id')])
                    ->where([$target->aliasField('id') => $id] + Rules::active($target->getAlias()));

                return Rules::locked($query, $this->getConnection())->first() !== null;
            }, 'active_' . $field, [
                'errorField' => $field,
                'message' => 'Danh mục liên kết không tồn tại hoặc đã bị xóa.',
            ]);
        }

        return $rules;
    }

    /** Legacy NULL delete flags remain visible. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    /** Fields the controller may accept as search parameters. */
    public function queryFields(): array
    {
        return ['keyword', 'page', 'sort', 'direction', ...array_keys(static::FILTER_FIELDS)];
    }

    /** Search code/name or description and apply the module-specific filters. */
    public function findFiltered(SelectQuery $query, array $filters): SelectQuery
    {
        $query->find('visible');
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        if ($filters['keyword'] !== '') {
            $this->applyKeyword($query, '%' . addcslashes($filters['keyword'], '%_\\') . '%');
        }
        foreach (static::FILTER_FIELDS as $field => $type) {
            $value = $filters[$field];
            if ($value === '' || $type === 'date') {
                continue;
            }
            if (
                $type === 'reference' && !filter_var($value, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => self::MAX_ID],
                ])
            ) {
                throw new ApiProblemException('Danh mục lọc không hợp lệ.', 422);
            }
            if ($type === 'boolean' && !in_array($value, ['0', '1', 'null'], true)) {
                throw new ApiProblemException('Giá trị lọc không hợp lệ.', 422);
            }
            if ($type === 'boolean' && $value === 'null') {
                $query->where([$this->aliasField($field) . ' IS' => null]);
            } else {
                $query->where([$this->aliasField($field) => $value]);
            }
        }
        if (static::DATE_FIELDS) {
            $this->applyDateFilters($query, $filters['date_from'], $filters['date_to']);
        }

        return $query;
    }

    /** Filter point-in-time histories by their effective date. */
    protected function applyDateFilters(SelectQuery $query, string $from, string $to): void
    {
        Rules::filterDateRange($query, $this->aliasField('date_effective'), $from, $to);
    }

    /** Apply the keyword only to searchable fields, never to numeric pay values. */
    protected function applyKeyword(SelectQuery $query, string $pattern): void
    {
        $query->where(['OR' => [
            $this->aliasField('code') . ' LIKE' => $pattern,
            $this->aliasField(static::NAME_FIELD ?? 'description') . ' LIKE' => $pattern,
        ]]);
    }

    /** Server paging and whitelisted sort. Labels join archived records by stored ID. */
    public function page(array $filters): array
    {
        if (
            $filters['page'] !== '' && !filter_var($filters['page'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_ID],
            ])
        ) {
            throw new ApiProblemException('Trang không hợp lệ.', 422);
        }
        $query = $this->find('filtered', filters: $filters);
        $total = $query->count();
        $size = 50;
        $page = min(max(1, (int)$filters['page']), max(1, (int)ceil($total / $size)));
        $rows = $this->orderedList($query, $filters)
            ->limit($size)->offset(($page - 1) * $size)->disableHydration()
            ->all()->map($this->formatRow(...))->toList();

        return ['data' => $rows, 'total' => $total, 'page' => $page, 'page_size' => $size];
    }

    /** Export all matching rows with the same projection and sort as the grid. */
    public function exportRows(array $filters): array
    {
        $query = $this->find('filtered', filters: $filters);
        $rows = $this->orderedList($query, $filters)->limit(5001)->disableHydration()
            ->all()->map($this->formatRow(...))->toList();
        if (count($rows) > 5000) {
            throw new ApiProblemException('Vui lòng thu hẹp bộ lọc để xuất tối đa 5.000 dòng.', 422);
        }

        return $rows;
    }

    /** Allow a history page to omit detail-only columns from its list. */
    protected function listFields(): array
    {
        return ['id', ...array_keys(static::WRITE_FIELDS), ...static::READ_ONLY_FIELDS];
    }

    /** Extra whitelisted sort fields for joined employee and organization names. */
    protected function extraSorts(): array
    {
        return [];
    }

    /** Use the same filtered projection for paging and export. */
    private function orderedList(SelectQuery $query, array $filters): SelectQuery
    {
        $sorts = $this->extraSorts();
        foreach ($this->listFields() as $field) {
            $sorts[$field] = $this->aliasField($field);
        }
        $this->projection($query, true);
        foreach (static::REFERENCES as $field => [$alias, $label]) {
            if (isset($sorts[$field])) {
                $sorts[$field . '_label'] = 'Ref' . $alias . '.' . $label;
            }
        }
        $sort = $filters['sort'] === '' ? static::DEFAULT_SORT : $filters['sort'];
        $direction = $filters['direction'] === '' ? static::DEFAULT_DIRECTION : strtoupper($filters['direction']);
        if (!isset($sorts[$sort]) || !in_array($direction, ['ASC', 'DESC'], true)) {
            throw new ApiProblemException('Thứ tự sắp xếp không hợp lệ.', 422);
        }

        $order = [$sorts[$sort] => $direction] + [$this->aliasField(static::DEFAULT_SORT) => static::DEFAULT_DIRECTION];
        if (static::DEFAULT_SORT !== 'id') {
            $order += [$this->aliasField('code') => 'ASC'];
        }

        return $query->orderBy($order + [$this->aliasField('id') => 'DESC']);
    }

    /** Read one visible record, including detail-only fields and historical labels. */
    public function viewRecord(int $id): array
    {
        $query = $this->find('visible')->where([$this->aliasField('id') => $id]);
        $row = $this->projection($query)->disableHydration()->first();
        if ($row === null) {
            throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        }

        return $this->formatRow($row);
    }

    /** Active options only; the record projection supplies any retained historical label. */
    public function referenceOptions(): array
    {
        $options = [];
        foreach (static::REFERENCES as $field => [$alias, $label]) {
            $options[$field] = OptionService::getList($this->getAssociation($alias)->getTarget(), $label);
        }

        return $options;
    }

    /** Join reference labels without excluding a previously archived target. */
    protected function projection(SelectQuery $query, bool $list = false): SelectQuery
    {
        $fields = $list ? $this->listFields() :
            ['id', ...array_keys(static::WRITE_FIELDS), ...static::READ_ONLY_FIELDS];
        $query->select(array_map($this->aliasField(...), $fields));
        foreach (static::REFERENCES as $field => [$alias, $label]) {
            if (!in_array($field, $fields, true)) {
                continue;
            }
            $target = $this->getAssociation($alias)->getTarget();
            $join = 'Ref' . $alias;
            $query->leftJoin([$join => $target->getTable()], $join . '.id = ' . $this->aliasField($field))
                ->select([
                    $field . '_label' => $join . '.' . $label,
                    $field . '_code' => $join . '.code',
                    $field . '_deleted' => $join . '.is_deleted',
                ]);
        }

        return $query;
    }

    /** Preserve DECIMAL strings, nullable flags and DATETIME seconds on the wire. */
    protected function formatRow(array $row): array
    {
        foreach (static::DATE_FIELDS as $field) {
            if ($row[$field] instanceof DateTimeInterface) {
                $row[$field] = $row[$field]->format('Y-m-d H:i:s');
            }
        }
        foreach (static::DECIMAL_FIELDS as $field) {
            if (isset($row[$field])) {
                $row[$field] = (string)$row[$field];
            }
        }
        $stored = [];
        foreach (static::REFERENCES as $field => $definition) {
            if (!array_key_exists($field, $row)) {
                continue;
            }
            $label = $field . '_label';
            if ($row[$field] !== null) {
                $row[$label] = $row[$label] ?: ($row[$field . '_code'] ?: 'ID #' . $row[$field]);
                if ($row[$field . '_deleted']) {
                    $row[$label] .= ' (đã xóa)';
                }
            }
            $stored[$field] = $row[$label];
            unset($row[$field . '_code'], $row[$field . '_deleted']);
        }
        if ($stored) {
            $row['stored_labels'] = $stored;
        }

        return $row;
    }

    /** The actor for VARCHAR audit columns is the authenticated username. */
    public function applyLegacyAudit(EntityInterface $row, string $actor): void
    {
        if ($actor === '' || mb_strlen($actor) > 32) {
            throw new ApiProblemException('Tên tài khoản không phù hợp với cột kiểm toán.', 422);
        }
        $row->set(static::RANK_AUDIT ? 'user_update' : 'modified_by', $actor);
        if ($row->isNew()) {
            $row->set(static::RANK_AUDIT ? 'user_create' : 'created_by', $actor);
            $row->set('is_deleted', false);
        }
    }

    /** Validate and persist one catalog record within a serialized transaction. */
    public function saveCatalog(array $input, ?int $id, Closure $audit): EntityInterface
    {
        return $this->write(function () use ($input, $id, $audit): EntityInterface {
            $row = $id === null ? $this->newEmptyEntity() : $this->lockedRecord($id);
            $this->patchEntity($row, $input, ['fields' => array_keys(static::WRITE_FIELDS), 'associated' => []]);
            if ($row->hasErrors()) {
                return $row;
            }
            $this->guardUpdate($row);
            if ($row->hasErrors()) {
                return $row;
            }
            $audit($row);
            if (!$this->save($row, ['atomic' => false, 'associated' => []]) && !$row->hasErrors()) {
                $row->setError('code', ['save' => 'Không thể lưu bản ghi.']);
            }

            return $row;
        });
    }

    /** Check references under lock before soft deletion; legacy field errors do not block deletion. */
    public function deleteCatalog(int $id, Closure $audit): EntityInterface
    {
        return $this->write(function () use ($id, $audit): EntityInterface {
            $row = $this->lockedRecord($id);
            if ($this->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa danh mục đang được sử dụng.', 409);
            }
            $this->guardDelete($row);
            $row->set('is_deleted', true);
            $audit($row);
            if (
                !$this->save($row, ['atomic' => false, 'associated' => [], 'checkRules' => false])
                && !$row->hasErrors()
            ) {
                $row->setError('code', ['save' => 'Không thể xóa bản ghi.']);
            }

            return $row;
        });
    }

    /** Allow a concrete catalog to guard edits to historical parent relationships. */
    protected function guardUpdate(EntityInterface $row): void
    {
    }

    /** Check the business context of an existing history before soft deletion. */
    protected function guardDelete(EntityInterface $row): void
    {
    }

    /** Check known sources after locking the parent; consumer writes lock the same catalog row. */
    public function isReferenced(int $id, bool $includeDeleted = false): bool
    {
        $db = $this->getConnection();
        $available = $db->getSchemaCollection()->listTables();
        foreach (static::USED_BY as $table => $column) {
            if (!in_array($table, $available, true)) {
                continue;
            }
            $query = $db->selectQuery()->from($table)->select(['id'])->useWriteRole()
                ->where([$column => $id])->limit(1);
            if (!$includeDeleted) {
                $query->where(Rules::active($table));
            }
            if ($query->execute()->fetch('assoc') !== false) {
                return true;
            }
        }

        return false;
    }

    /** Load the record on the write connection before editing or deleting it. */
    private function lockedRecord(int $id): EntityInterface
    {
        $query = $this->find('visible')->where([$this->aliasField('id') => $id]);

        return Rules::locked($query, $this->getConnection())->first()
            ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
    }

    /** One payroll-specific lock protects non-unique code indexes and parent/child writers. */
    protected function write(Closure $callback): mixed
    {
        $db = $this->getConnection();
        $driver = $db->getDriver();
        if (!$driver instanceof Mysql) {
            return $db->transactional($callback);
        }
        $schema = (string)($driver->config()['database'] ?? 'hrm');
        $lock = 'hrm_v2_payroll_catalog_' . substr(hash('sha256', $schema), 0, 32);
        $row = $db->execute('SELECT GET_LOCK(:name, 5) AS acquired', ['name' => $lock])->fetch('assoc');
        if ((int)($row['acquired'] ?? 0) !== 1) {
            throw new ApiProblemException('Danh mục lương đang được cập nhật. Vui lòng thử lại.', 409);
        }
        try {
            return $db->transactional($callback);
        } finally {
            try {
                $db->execute('SELECT RELEASE_LOCK(:name)', ['name' => $lock]);
            } catch (QueryException | PDOException) {
                Log::warning('Không thể giải phóng khóa danh mục lương.');
            }
        }
    }
}
