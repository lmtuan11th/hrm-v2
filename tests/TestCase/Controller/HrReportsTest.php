<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Psr\Log\AbstractLogger;
use Stringable;

final class HrReportsTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $job = 'org_structure_id INTEGER, position_id INTEGER, job_title_id INTEGER, location_id INTEGER, '
            . 'employee_type_id INTEGER, employee_group_id INTEGER, direct_supervisor_id INTEGER, is_deleted BOOLEAN';
        $resign = 'reason_resign_id INTEGER, other_reason_resign TEXT';
        foreach ([
            'contract_types' => 'id INTEGER PRIMARY KEY, contract_type TEXT, contract_type_name TEXT, '
                . 'duration_month INTEGER, day_expire_warning INTEGER, is_deleted BOOLEAN',
            'contracts' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, contract_type_id INTEGER, contract_no TEXT, '
                . 'date_signed DATETIME, date_start DATETIME, date_end DATETIME, status TEXT, is_deleted BOOLEAN',
            'app_contract_types' => 'id INTEGER PRIMARY KEY, app_contract_type TEXT, is_deleted BOOLEAN',
            'appendix_contracts' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, contract_id INTEGER, '
                . 'appendix_contract_type_id INTEGER, date_effect DATETIME, date_end DATETIME, is_deleted BOOLEAN',
            'employees' => "id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, gender TEXT, dob DATE, "
                . "date_employment DATETIME, date_quit DATETIME, date_end_probation DATE, termination_type TEXT, $resign, $job",
            'work_histories' => "id INTEGER PRIMARY KEY, employee_id INTEGER, date_effective DATETIME, "
                . "date_expiry DATETIME, date_quit DATETIME, job_rotation_type INTEGER, description TEXT, $resign, $job",
            'org_structures' => 'id INTEGER PRIMARY KEY, code TEXT, org_structure_name TEXT, parent_id INTEGER, '
                . 'order_number INTEGER, date_start DATETIME, date_end DATETIME, is_deleted BOOLEAN',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN, employee_id INTEGER, password TEXT',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
        ] as $table => $schema) {
            $this->db->execute("CREATE TABLE $table ($schema)");
        }
        foreach (['position', 'job_title', 'location', 'employee_type', 'employee_group', 'reason_resign'] as $key) {
            $this->db->execute("CREATE TABLE {$key}s (id INTEGER PRIMARY KEY, code TEXT, {$key}_name TEXT, is_deleted BOOLEAN)");
        }
        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach (['Employees', 'OrgStructures', 'Users', 'UserRoles', 'UserPermissions', 'Permissions', 'WorkHistories',
            'Contracts', 'ContractTypes', 'AppendixContracts', 'AppContractTypes'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->configApplication(HrReportTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->db->insert('users', ['id' => 19, 'is_active' => 1, 'employee_id' => 1, 'password' => 'fixture']);
        $this->db->insert('roles', ['id' => 1, 'code' => 'ADMIN', 'is_active' => 1]);
        foreach ([10 => 'Trung tâm', 11 => 'Phòng A', 20 => 'Phòng B'] as $id => $unit) {
            $this->db->insert('org_structures', [
                'id' => $id, 'org_structure_name' => $unit, 'parent_id' => $id === 11 ? 10 : null, 'is_deleted' => 0,
            ]);
        }
        $this->employee(1, 10, '2024-01-01', '2025-03-01');
        $this->employee(2, 11, '2025-01-01', '2025-02-28');
        $this->employee(3, 20, '2024-01-01', '2025-02-01');
        $this->employee(4, 11, '2020-01-01', null, '2025-02-10');
        $this->employee(5, 11, '2025-03-01', '2025-04-01');
        $this->db->update('employees', ['dob' => '2000-02-29'], ['id' => 2]);
    }

    private function employee(int $id, int $unit, string $hire, ?string $end, ?string $quit = null): void
    {
        $this->db->insert('employees', [
            'id' => $id, 'code' => sprintf('%04d', $id), 'employee_name' => 'Nguyễn ' . $id,
            'org_structure_id' => $unit, 'date_employment' => $hire, 'date_end_probation' => $end,
            'date_quit' => $quit, 'is_deleted' => 0,
        ]);
        $this->db->insert('work_histories', [
            'employee_id' => $id, 'org_structure_id' => $unit, 'date_effective' => $hire, 'date_quit' => $quit,
        ]);
    }

    private function grant(string ...$codes): void
    {
        foreach ($codes as $code) {
            $this->db->insert('permissions', ['code' => $code]);
            $id = $this->db->selectQuery()->from('permissions')->select(['id'])->where(['code' => $code])
                ->execute()->fetch('assoc')['id'];
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    private function admin(): void
    {
        $this->db->insert('user_roles', ['user_id' => 19, 'role_id' => 1]);
    }

    private function read(string $url): array
    {
        $this->get('/reports/' . $url);
        $this->assertResponseOk();

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    public function testProbationAndScope(): void
    {
        $this->grant('reports.probation.export');
        foreach (['', '/data', '/options', '/employees', '/export', '/detail'] as $path) {
            $this->get('/reports/probation' . $path);
            $this->assertResponseCode(403);
        }
        $this->grant('reports.probation.view');
        $data = $this->read('probation/data?day=2025-02-28');
        self::assertSame([1, 2], array_column($data['rows'], 'employee_id'));
        self::assertSame([1, 0], array_column($data['rows'], 'remaining'));
        self::assertSame(1, $data['kpis']['Đến hạn hoặc quá hạn']);
        self::assertSame(0, $this->read('probation/data?org_structure_id=20')['total']);
        self::assertSame(1, $this->read('probation/data?day=2025-02-28&org_structure_id=11&state=due')['total']);
        self::assertSame([], $this->read('probation/employees?keyword=0003'));
        $this->get('/reports/probation/data?day=2025-02-30');
        $this->assertResponseCode(422);
    }

    public function testBirthdayAndSeniority(): void
    {
        $this->admin();
        $data = $this->read('birthdays/data?month=2&year=2025');
        self::assertSame(['2025-02-28'], array_column($data['rows'], 'birthday'));
        self::assertSame('2024-02-29', $this->read('birthdays/data?month=2&year=2024')['rows'][0]['birthday']);
        $data = $this->read('seniority/data?day=2025-02-28&work=quit');
        self::assertSame('2025-02-10', $data['rows'][0]['day']);
        self::assertSame(61, $data['rows'][0]['months']);
        self::assertSame(0, $this->read('seniority/data?day=2025-02-28&work=quit&max_months=60')['total']);
        $this->db->insert('work_histories', ['employee_id' => 1, 'date_effective' => '2025-01-01']);
        $data = $this->read('seniority/data?day=2025-02-28&employee_id=1');
        self::assertSame(1, $data['total']);
        self::assertNull($data['rows'][0]['org_structure_name']);
        self::assertNotEmpty($data['warnings']);
    }

    public function testExcelUsesFullScopedRowsAndTextCodes(): void
    {
        $this->grant('reports.probation.view', 'reports.probation.export');
        for ($id = 6; $id <= 40; $id++) {
            $this->employee($id, 11, '2025-01-01', '2025-03-01');
        }
        $this->db->update('employees', ['employee_name' => '=2+2'], ['id' => 1]);
        $params = '?day=2025-02-28&page=2&sort=employee_code&direction=asc';
        $data = $this->read('probation/data' . $params);
        self::assertSame(37, $data['total']);
        self::assertCount(7, $data['rows']);
        $this->get('/reports/probation/export' . $params);
        $this->assertResponseOk();
        $file = tempnam(TMP, 'hr-xlsx');
        try {
            ob_start();
            $this->_response->getBody()->getContents();
            file_put_contents($file, ob_get_clean());
            $book = IOFactory::load($file);
            $sheet = $book->getActiveSheet();
            self::assertSame(41, $sheet->getHighestRow());
            self::assertSame('0001', $sheet->getCell('B5')->getValue());
            self::assertSame('s', $sheet->getCell('C5')->getDataType());
            self::assertSame('dd/mm/yyyy', $sheet->getStyle('H5')->getNumberFormat()->getFormatCode());
            self::assertSame($data['rows'][0]['employee_code'], $sheet->getCell('B35')->getValue());
            $book->disconnectWorksheets();
        } finally {
            unlink($file);
        }
    }

    private function contracts(): void
    {
        foreach ([1 => 'Probation', 2 => 'FixedTerm', 3 => 'Indefinite'] as $id => $type) {
            $this->db->insert('contract_types', [
                'id' => $id, 'contract_type' => $type, 'contract_type_name' => $type,
                'duration_month' => 12, 'day_expire_warning' => $id === 2 ? 5 : null,
            ]);
        }
        foreach ([1 => '2025-02-28', 2 => '2025-03-04', 3 => '2025-02-20', 4 => null, 5 => '2025-03-15',
            6 => '2025-03-27', 7 => null, 8 => '2025-03-01'] as $id => $end
        ) {
            $this->db->insert('contracts', [
                'id' => $id, 'employee_id' => $id === 8 ? 3 : ($id === 4 ? 1 : 2), 'contract_no' => 'HD' . $id,
                'contract_type_id' => match ($id) { 4 => 3, 6 => 1, default => 2 },
                'date_signed' => '2025-01-01', 'date_start' => $id === 4 ? '2025-03-01' : '2025-01-01',
                'date_end' => $end, 'is_deleted' => 0, 'status' => '0',
            ]);
        }
        $this->db->update('contracts', ['employee_id' => 1], ['id' => 1]);
        $this->db->insert('app_contract_types', ['id' => 1, 'app_contract_type' => 'Extend']);
        $this->db->insert('appendix_contracts', [
            'contract_id' => 1, 'employee_id' => 1, 'appendix_contract_type_id' => 1,
            'date_effect' => '2025-02-20', 'date_end' => '2025-12-31', 'is_deleted' => 0,
        ]);
    }

    public function testExpiryAndSuccessors(): void
    {
        $this->contracts();
        $this->grant('reports.contract_expiry.view', 'reports.probation_contract_expiry.view');
        $path = 'contract-expiry/data?day=2025-02-28&contract_status=0';
        $data = $this->read($path);
        self::assertSame([1, 2, 3, 5], array_column($data['rows'], 'contract_id'));
        self::assertSame([0, 4, -8, 15], array_column($data['rows'], 'remaining'));
        self::assertSame('Gia hạn hợp đồng', $data['rows'][0]['appendix']);
        self::assertSame('Đã ký · HD4', $data['rows'][0]['next']);
        self::assertSame(1, $data['kpis']['Đã quá hạn']);
        self::assertSame(1, $data['kpis']['Sắp hết hạn']);
        self::assertSame(1, $data['kpis']['Hết hạn hôm nay']);
        self::assertSame(1, $this->read($path . '&next=yes')['total']);
        self::assertSame(0, $this->read($path . '&state=soon&warning=0')['total']);
        self::assertSame(2, $this->read($path . '&state=soon&warning=30')['total']);
        self::assertNotEmpty($data['warnings']);
        $data = $this->read('probation-contract-expiry/data?day=2025-02-28');
        self::assertSame([6], array_column($data['rows'], 'contract_id'));
        self::assertSame('Sắp hết hạn', $data['rows'][0]['state']);
        $this->get('/reports/contract-expiry/export');
        $this->assertResponseCode(403);
    }

    public function testResignationWithHistoricalAssignment(): void
    {
        $this->admin();
        $this->db->insert('reason_resigns', ['id' => 1, 'reason_resign_name' => 'Cá nhân']);
        $this->db->update('employees', ['org_structure_id' => 20, 'date_quit' => '2025-02-10 15:00:00'], ['id' => 4]);
        $this->db->update('work_histories', ['reason_resign_id' => 1], ['employee_id' => 4]);
        $data = $this->read('resignations/data?from=2025-02-10&to=2025-02-10&reason_resign_id=1');
        self::assertSame(1, $data['total']);
        self::assertSame('Phòng A', $data['rows'][0]['org_structure_name']);
        self::assertSame('Cá nhân', $data['rows'][0]['reason']);
        self::assertSame(1, $data['summary']['Tháng nghỉ']['02/2025']);
    }

    public function testMovementsAndDrillDown(): void
    {
        $this->admin();
        $this->db->update('work_histories', ['date_expiry' => '2025-02-14', 'org_structure_id' => 20], ['employee_id' => 2]);
        $this->db->insert('work_histories', [
            'employee_id' => 2, 'date_effective' => '2025-02-15', 'org_structure_id' => 11, 'job_rotation_type' => 0,
        ]);
        $path = '?from=2025-02-01&to=2025-02-28';
        $data = $this->read('employee-movements/data' . $path);
        $total = $data['totals'][0];
        self::assertSame([4, 0, 1, 1, 1, 3], array_values(array_intersect_key($total, array_flip([
            'opening', 'hired', 'quit', 'incoming', 'outgoing', 'closing',
        ]))));
        self::assertSame(28.57, $total['rate']);
        $units = array_column($data['rows'], null, 'drill');
        self::assertSame(1, $units['unit:11']['incoming']);
        self::assertSame(1, $units['unit:20']['outgoing']);
        $detail = $this->read('employee-movements/detail' . $path . '&drill=unit:11&metric=incoming');
        self::assertSame([2], array_column($detail['rows'], 'employee_id'));
        $history = $this->read('work-histories/data' . $path . '&rotation=0');
        self::assertSame('Phòng B', $history['rows'][0]['old_org_structure_name']);
        self::assertSame('Phòng A', $history['rows'][0]['org_structure_name']);
        self::assertSame('Đơn vị', $history['rows'][0]['change']);
        $this->get('/reports/employee-movements/detail' . $path . '&drill=unit:99&metric=closing');
        $this->assertResponseCode(422);
    }

    public function testStructureAndScope(): void
    {
        $this->grant('reports.workforce_structure.view');
        $path = '?day=2025-02-28';
        $data = $this->read('workforce-structure/data' . $path);
        self::assertSame(2, $data['totals'][0]['count']);
        self::assertCount(8, array_unique(array_column($data['rows'], 'dimension')));
        $detail = $this->read('workforce-structure/detail' . $path . '&drill=org_structure:11&metric=count');
        self::assertSame([2], array_column($detail['rows'], 'employee_id'));
        $this->get('/reports/workforce-structure/detail' . $path . '&drill=org_structure:20&metric=count');
        $this->assertResponseCode(422);
        $this->get('/reports/employee-movements/data');
        $this->assertResponseCode(403);
    }

    public function testReportQueriesDoNotGrowWithEmployeeCount(): void
    {
        $this->admin();
        $this->contracts();
        $logger = new class extends AbstractLogger {
            public int $queries = 0;

            public function log($level, string|Stringable $message, array $context = []): void
            {
                if (preg_match('/FROM (employees|work_histories|contracts|appendix_contracts)\b/i', (string)$message)) {
                    $this->queries++;
                }
            }
        };
        $this->db->getDriver()->setLogger($logger);
        $this->db->getDriver()->enableQueryLogging();
        foreach (['probation', 'contract-expiry', 'employee-movements', 'workforce-structure'] as $report) {
            $path = $report . '/data?day=2025-02-28&from=2025-02-01&to=2025-02-28';
            $logger->queries = 0;
            $this->read($path . '&employee_id=1');
            $initial = $logger->queries;
            self::assertGreaterThan(0, $initial);
            for ($id = 6; $id <= 105; $id++) {
                $this->employee($id, 11, '2025-01-01', '2025-03-01');
            }
            $logger->queries = 0;
            $this->read($path);
            self::assertSame($initial, $logger->queries, $report);
            $this->db->delete('work_histories', ['employee_id >' => 5]);
            $this->db->delete('employees', ['id >' => 5]);
        }
    }

    public function testAllExportRowsMatchTheReport(): void
    {
        $this->admin();
        $this->contracts();
        $menu = require CONFIG . 'hr_reports_menu.php';
        foreach ($menu['children'] as $item) {
            $report = $item['url']['report'];
            $params = '?day=2025-02-28&from=2025-01-01&to=2025-02-28&month=2&year=2025';
            $data = $this->read($report . '/data' . $params);
            self::assertGreaterThan(0, $data['total'], $report);
            $this->get('/reports/' . $report . '/export' . $params);
            $this->assertResponseOk();
            $file = tempnam(TMP, 'hr-xlsx');
            try {
                ob_start();
                $this->_response->getBody()->getContents();
                file_put_contents($file, ob_get_clean());
                $book = IOFactory::load($file);
                $sheet = $book->getActiveSheet();
                self::assertSame(4 + $data['total'] + count($data['totals']), $sheet->getHighestRow(), $report);
            $summary = $book->getSheetByName('Tổng hợp');
            self::assertSame(array_values($data['kpis']), array_column($summary->rangeToArray(
                'B4:C' . (3 + count($data['kpis'])), null, false, false,
            ), 1));
                foreach ($data['rows'] as $index => $row) {
                    $column = 0;
                    foreach ($data['columns'] as $field => $meta) {
                        $cell = $sheet->getCell([++$column, $index + 5]);
                        $expected = $row[$field] ?? null;
                        if ($meta['type'] === 'Date' && $expected !== null) {
                            $expected = implode('/', array_reverse(explode('-', $expected)));
                            self::assertSame($expected, $cell->getFormattedValue());
                        } else {
                            self::assertSame((string)$expected, (string)$cell->getValue(), "$report $field");
                        }
                    }
                }
                $book->disconnectWorksheets();
            } finally {
                unlink($file);
            }
        }
    }

    public function testScreensAndOptions(): void
    {
        $this->admin();
        foreach (['probation', 'birthdays', 'seniority', 'resignations', 'contract-expiry', 'probation-contract-expiry',
            'employee-movements', 'workforce-structure', 'work-histories'] as $report) {
            $this->get('/reports/' . $report);
            $this->assertResponseOk();
            $this->assertResponseContains('hrReportConfig');
            self::assertCount(3, $this->read($report . '/options')['org_structure_id']);
        }
    }
}

final class HrReportTestApplication extends Application
{
    public function __construct(string $configDir, private readonly TableLocator $tables)
    {
        parent::__construct($configDir);
    }

    public function bootstrap(): void
    {
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization');
        FactoryLocator::add('Table', $this->tables);
    }
}
