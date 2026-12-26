<?php
declare(strict_types=1);

namespace App\Service;

use App\Enum\MaritalStatus;
use App\Model\Table\CurrenciesTable;
use Cake\Database\Connection;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use InvalidArgumentException;

final class OptionService
{
    private const REFERENCE_FIELDS = [
        'countries' => ['name', null],
        'provinces' => ['name', 'country_id'],
        'districts' => ['name', 'province_id'],
        'wards' => ['name', 'district_id'],
        'nationalities' => ['nationality_name', null],
        'banks' => ['bank_name', null],
        'document_requests' => ['paper_type_name', null],
        'salary_ranks' => ['salary_rank_name', null],
        'salary_rank_details' => ['salary_rank_detail_name', 'salary_rank_id'],
        'work_histories' => ['code', 'employee_id'],
        'att_grade_types' => ['att_grade_name', null],
        'shifts' => ['shift_name', null],
        'leave_types' => ['name', null],
        'overtime_types' => ['overtime_type_name', null],
        'duty_types' => ['duty_type_name', null],
        'duty_policies' => ['policy_name', null],
        'companies' => ['company_name', null],
        'locations' => ['location_name', null],
    ];

    /** @return list<array{id: int, name: string}> */
    public static function getMaritalStatuses(): array
    {
        return MaritalStatus::options();
    }

    /**
     * Read reference options after the consumer has authorized the use case.
     * Provinces also support an unfiltered list for birthplace and similar fields.
     * Code and name, when supplied, are exact filters and may match several rows.
     * Historical filters can include and label archived options.
     *
     * @return list<array{id: int, name: ?string, code: ?string, parent_id: ?int}>
     */
    public static function getReferenceList(
        Connection $connection,
        string $type,
        ?int $parentId = null,
        ?string $code = null,
        ?string $name = null,
        bool $includeDeleted = false,
        bool $nullIsActive = true,
        bool $enabledOnly = false,
    ): array {
        [$labelField, $parentField] = self::referenceFields($type);
        if ($parentId !== null) {
            self::assertReferenceId($type, $parentId);
            if ($parentField === null) {
                throw new InvalidArgumentException('Danh mục không hỗ trợ lọc theo cha.');
            }
        } elseif ($parentField !== null && $type !== 'provinces') {
            return [];
        }

        $table = new Table(['table' => $type, 'alias' => $type, 'connection' => $connection]);
        $query = self::optionQuery($table, $labelField, $parentField, $parentId, $includeDeleted, $nullIsActive);
        if ($enabledOnly) {
            $query->where([$type . '.is_active' => 1]);
        }
        if ($code !== null) {
            $query->where([$type . '.code' => $code]);
        }
        if ($name !== null) {
            $query->where([$type . '.' . $labelField => $name]);
        }
        if ($includeDeleted) {
            $query->select(['is_deleted' => $type . '.is_deleted']);
        }

        return $query->all()->map(static function (array $row): array {
            if (!empty($row['is_deleted'])) {
                $label = $row['name'] ?: ($row['code'] ?: 'Bản ghi #' . $row['id']);
                $row['name'] = $label . ' (đã xóa)';
            }

            return self::normalizeOption($row);
        })->toList();
    }

    /**
     * The consumer may include a deleted option only for an ID already stored on
     * an authorized record. The result is for display and does not validate a new selection.
     *
     * @return array{id: int, name: ?string, code: ?string, parent_id: ?int}|null
     */
    public static function findReferenceOption(
        Connection $connection,
        string $type,
        ?int $id,
        bool $includeDeleted = false,
    ): ?array {
        [$labelField, $parentField] = self::referenceFields($type);
        if ($id === null) {
            return null;
        }
        self::assertReferenceId($type, $id);

        $table = new Table(['table' => $type, 'alias' => $type, 'connection' => $connection]);
        $row = self::optionQuery($table, $labelField, $parentField, null, $includeDeleted)
            ->where([$type . '.id' => $id])
            ->first();

        return $row === null ? null : self::normalizeOption($row);
    }

    /**
     * Resolve distinct IDs already stored on a record authorized by the consumer.
     *
     * @param array<array-key, int|null> $storedIds
     * @return array<int, array{id: int, name: ?string, code: ?string, parent_id: ?int}>
     */
    public static function getStoredReferenceOptions(Connection $connection, string $type, array $storedIds): array
    {
        [$labelField, $parentField] = self::referenceFields($type);
        $ids = array_values(array_unique(array_filter($storedIds, static fn(?int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $table = new Table(['table' => $type, 'alias' => $type, 'connection' => $connection]);
        return self::optionQuery($table, $labelField, $parentField, null, includeDeleted: true)
            ->where([$type . '.id IN' => $ids])
            ->all()
            ->map(self::normalizeOption(...))
            ->indexBy('id')
            ->toArray();
    }

    /**
     * The consumer supplies a verified table and projection after checking its own permission.
     *
     * @return list<array{id: int, name: ?string, code: ?string, parent_id: ?int}>
     */
    public static function getList(
        Table $table,
        string $labelField,
        ?string $parentField = null,
        ?int $parentId = null,
    ): array {
        return self::optionQuery($table, $labelField, $parentField, $parentId)
            ->all()
            ->map(self::normalizeOption(...))
            ->toList();
    }

    /** Currency options are authorized by the contract or appendix consumer. */
    public static function getCurrencyOptions(CurrenciesTable $table): array
    {
        $available = $table->isInstalled();
        $rows = $available
            ? $table->find('visible')->select(['id', 'code', 'currency_name', 'is_default'])
                ->orderBy(['Currencies.code' => 'ASC', 'Currencies.id' => 'ASC'])->enableHydration(false)->toArray()
            : [];
        $defaults = array_values(array_filter($rows, static fn(array $row): bool => (bool)$row['is_default']));

        return [
            'available' => $available,
            'items' => $rows,
            'default_id' => $table->defaultManagementEnabled() && count($defaults) === 1 ? $defaults[0]['id'] : null,
        ];
    }

    /** Resolve only IDs already present in an authorized record, including archived currency rows. */
    public static function getStoredCurrencies(CurrenciesTable $table, array $record): array
    {
        $ids = array_values(array_filter(array_intersect_key($record, CurrenciesTable::CONTRACT_FIELDS)));
        if ($ids === [] || !$table->isInstalled()) {
            return [];
        }

        return $table->find()->select(['id', 'code', 'currency_name'])
            ->where(['Currencies.id IN' => array_unique($ids)])->enableHydration(false)->toArray();
    }

    /** Only call after authorizing the consumer of the employee lookup. */
    public static function searchEmployees(Table $employees, string $keyword, ?array $organizationIds = null): array
    {
        $alias = $employees->getAlias();
        $query = self::optionQuery($employees, 'employee_name', null, null);
        if ($organizationIds !== null) {
            if ($organizationIds === []) {
                return [];
            }
            $query->where([$alias . '.org_structure_id IN' => $organizationIds]);
        }
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [$alias . '.code LIKE' => $pattern, $alias . '.employee_name LIKE' => $pattern]]);
        }

        return $query->limit(30)->all()->map(self::normalizeOption(...))->toList();
    }

    private static function optionQuery(
        Table $table,
        string $labelField,
        ?string $parentField,
        ?int $parentId,
        bool $includeDeleted = false,
        bool $nullIsActive = true,
    ): SelectQuery {
        $alias = $table->getAlias();
        $label = $alias . '.' . $labelField;
        $query = $table->find()
            ->select(['id' => $alias . '.id', 'name' => $label, 'code' => $alias . '.code'])
            ->orderBy([$label => 'ASC', $alias . '.id' => 'ASC'])
            ->enableHydration(false);
        if (!$includeDeleted) {
            $query->where($nullIsActive ? AttendanceConfigurationRules::active($alias) : [$alias . '.is_deleted' => 0]);
        }
        if ($parentField !== null) {
            $parent = $alias . '.' . $parentField;
            $query->select(['parent_id' => $parent]);
            if ($parentId !== null) {
                $query->where([$parent => $parentId]);
            }
        }

        return $query;
    }

    /** @return array{id: int, name: ?string, code: ?string, parent_id: ?int} */
    private static function normalizeOption(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'code' => $row['code'],
            'parent_id' => isset($row['parent_id']) ? (int)$row['parent_id'] : null,
        ];
    }

    /** @return array{string, ?string} */
    private static function referenceFields(string $type): array
    {
        if (!isset(self::REFERENCE_FIELDS[$type])) {
            throw new InvalidArgumentException('Danh mục tham chiếu chưa được hỗ trợ.');
        }

        return self::REFERENCE_FIELDS[$type];
    }

    private static function assertReferenceId(string $type, int $id): void
    {
        $max = in_array($type, ['countries', 'provinces', 'districts', 'wards'], true)
            ? 2147483647
            : 4294967295;
        if ($id < 1 || $id > $max) {
            throw new InvalidArgumentException('ID danh mục tham chiếu không hợp lệ.');
        }
    }
}
