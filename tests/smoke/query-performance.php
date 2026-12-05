<?php
declare(strict_types=1);

use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use App\Service\PermissionService;
use App\Test\Support\WorkdayFixture as Fixture;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\ConnectionManager;
use Psr\Log\AbstractLogger;

$size = filter_var($argv[1] ?? null, FILTER_VALIDATE_INT);
if (PHP_SAPI !== 'cli' || !in_array($size, [100, 500, 1000, 10000], true)) {
    fwrite(STDERR, "Usage: php tests/smoke/query-performance.php 100|500|1000|10000\n");
    exit(2);
}
require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__) . '/Support/WorkdayFixture.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
if (ConnectionManager::configured() !== []) {
    throw new RuntimeException('No configured datasource is allowed in this benchmark.');
}
[$db, $tables] = Fixture::environment();
if (!$db->getDriver() instanceof Sqlite || $db->getDriver()->config()['database'] !== ':memory:') {
    throw new RuntimeException('This benchmark requires private SQLite memory.');
}

$db->execute('CREATE TABLE ethnics (
    id INTEGER PRIMARY KEY, code TEXT, name TEXT, order_no INTEGER, description TEXT,
    created DATETIME, modified DATETIME, is_deleted BOOLEAN
)');
$tables->setConfig('Ethnics', ['connection' => $db]);
$employees = min($size, 1000);
for ($id = 1; $id <= $size; $id++) {
    $db->insert('ethnics', [
        'id' => $id, 'code' => 'ETH-' . $id, 'name' => 'Synthetic category ' . $id,
        'is_deleted' => 0, 'order_no' => $id,
    ]);
    if ($id > $employees) {
        continue;
    }
    Fixture::employee($db, $id, ['org_structure_id' => $id, 'is_deleted' => 0], org: $id);
    $db->insert('org_structures', [
        'id' => $id, 'parent_id' => $id === 1 ? null : intdiv($id, 2),
        'org_structure_name' => 'Synthetic unit ' . $id, 'is_deleted' => 0,
    ]);
    foreach (['2025-01-01', '2025-06-01'] as $date) {
        $db->insert('work_histories', [
            'employee_id' => $id, 'org_structure_id' => $id, 'date_effective' => "$date 00:00:00",
        ]);
    }
}
$menu = require CONFIG . 'menu.php';
$permissionCodes = [];
array_walk_recursive($menu, static function (mixed $value, string|int $key) use (&$permissionCodes): void {
    if ($key === 'permission' && is_string($value)) {
        $permissionCodes[$value] = true;
    }
});
$permissions = array_keys($permissionCodes);
$db->insert('users', ['id' => 1, 'is_active' => 1]);
$db->insert('roles', ['id' => 1, 'code' => 'PERF_FIXTURE', 'is_active' => 1]);
$db->insert('user_roles', ['user_id' => 1, 'role_id' => 1]);
foreach ($permissions as $index => $permission) {
    $db->insert('permissions', ['id' => $index + 1, 'code' => $permission]);
    $db->insert('role_permissions', ['role_id' => 1, 'permission_id' => $index + 1]);
}

$logger = new class extends AbstractLogger {
    public array $fingerprints = [];
    public float $ms = 0.0;

    public function log($level, string|Stringable $message, array $context = []): void
    {
        $query = $context['query']->jsonSerialize();
        $key = hash('sha256', serialize([$query['query'], $query['params']]));
        $this->fingerprints[$key] = ($this->fingerprints[$key] ?? 0) + 1;
        $this->ms += $query['took'];
    }
};
$db->getDriver()->setLogger($logger);
$employeeTable = $tables->get('Employees');
$hierarchy = new OrgStructureHierarchyService($tables->get('OrgStructures'));
$authorization = (new PermissionService())->setTableLocator($tables);

$operations = [
    'ethnics_list' => static fn(): array => $tables->get('Ethnics')->find('search', filters: ['keyword' => 'Synthetic'])
        ->select(['id', 'code', 'name', 'order_no', 'description', 'created', 'modified'])->enableHydration(false)->toArray(),
    'employees_page' => static function () use ($employeeTable): array {
        $query = $employeeTable->find('visible');
        $total = $query->count();
        $rows = $query->select(['id', 'code', 'employee_name', 'date_employment', 'org_structure_id'])
            ->orderBy(['date_employment' => 'DESC', 'id' => 'DESC'])->limit(50)->enableHydration(false)->toArray();

        return ['total' => $total, 'rows' => $rows];
    },
    'employee_lookup' => static fn(): array => OptionService::searchEmployees($employeeTable, 'mẫu'),
    'organization_descendants' => static fn(): array => $hierarchy->getSelfAndDescendantIds(1),
    'employee_histories' => static fn(): array => $tables->get('WorkHistories')->find()
        ->where(['employee_id IN' => range(1, min(100, $employees))])
        ->enableHydration(false)->toArray(),
    'menu_permissions' => static fn(): array => array_map(
        static fn(string $permission): bool => $authorization->hasPermission(1, $permission),
        $permissions,
    ),
];
$results = [];
foreach ($operations as $name => $operation) {
    foreach (['cold', 'warm', 'warm'] as $pass) {
        $logger->fingerprints = [];
        $logger->ms = 0.0;
        memory_reset_peak_usage();
        $start = hrtime(true);
        $rows = $operation();
        $wall = (hrtime(true) - $start) / 1e6;
        $peak = memory_get_peak_usage();
        $queries = array_sum($logger->fingerprints);
        $results[$name][] = [
            'pass' => $pass, 'records' => count($rows['rows'] ?? $rows),
            'sql_statements' => $queries, 'repeated_sql_with_params' => $queries - count($logger->fingerprints),
            'wall_ms' => round($wall, 3), 'sql_ms' => round($logger->ms, 3),
            'php_ms' => round($wall - $logger->ms, 3), 'peak_bytes' => $peak,
            'response_bytes' => strlen(json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
        ];
        unset($rows);
    }
}

$plans = [];
foreach ([
    'staff_order' => 'SELECT id FROM employees WHERE is_deleted = 0 ORDER BY date_employment DESC, id DESC LIMIT 50',
    'histories_by_employee' => 'SELECT id FROM work_histories WHERE employee_id IN (1, 2, 3)',
    'log_window' => 'SELECT id FROM attendance_logs WHERE employee_id IN (1, 2, 3)
        AND time_log >= \'2025-12-01\' AND time_log < \'2026-01-02\'',
    'workday_window' => 'SELECT id FROM workdays WHERE employee_id IN (1, 2, 3)
        AND work_date >= \'2025-12-01\' AND work_date < \'2026-01-01\'',
] as $name => $sql) {
    $plans[$name] = array_column($db->execute('EXPLAIN QUERY PLAN ' . $sql)->fetchAll('assoc'), 'detail');
}
echo json_encode(
    ['catalog_rows' => $size, 'employees' => $employees, 'permission_calls' => count($permissions), 'results' => $results, 'plans' => $plans],
    JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT,
), PHP_EOL;
