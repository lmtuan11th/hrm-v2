<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\Payroll\PayrollAllowanceResolver;
use App\Service\Payroll\PayrollSalaryResolver;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use UnexpectedValueException;

final class PayrollSetupTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private TableLocator $tables;
    private const BASIC = ['employee_id' => 2, 'date_effective' => '2027-01-01', 'basic_salary' => '15000000'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $this->tables = new TableLocator();
        AttendanceFixture::createSchema($this->db, [
            'users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions',
        ]);
        $prefix = 'id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT, ';
        $audit = ', description TEXT, created_by INTEGER, modified_by INTEGER, created DATETIME, modified DATETIME, '
            . 'is_deleted BOOLEAN NOT NULL DEFAULT 0';
        $history = $prefix . 'employee_id INTEGER, date_effective DATETIME, ';
        $slots = array_map(static fn(int $i): string => "allowance_value$i TEXT, allowance_currency_id$i INTEGER", range(1, 9));
        foreach (
            [
            'payroll_groups' => $prefix . 'payroll_group_name TEXT, description TEXT, created_by TEXT, '
                . 'modified_by TEXT, created DATETIME, modified DATETIME, is_deleted BOOLEAN',
            'sal_grade_types' => $prefix . 'sal_grade_type_name TEXT' . $audit,
            'sal_grades' => $history . 'sal_grade_type_id INTEGER' . $audit,
            // Text affinity preserves all digits of the MySQL DECIMAL input in SQLite.
            'basic_salaries' => $history . 'basic_salary TEXT, salary_currency_id INTEGER, personal_rate TEXT, '
                . implode(', ', $slots) . $audit,
            'insurance_salaries' => $history . 'insurance_salary TEXT, ins_sal_currency_id INTEGER, insurance_rate TEXT'
                . $audit,
            'currencies' => $prefix . 'currency_name TEXT, is_default BOOLEAN, is_deleted BOOLEAN',
            'employees' => $prefix . 'employee_name TEXT, org_structure_id INTEGER, payroll_group_id INTEGER, is_deleted BOOLEAN',
            'org_structures' => $prefix . 'org_structure_name TEXT, parent_id INTEGER, order_number INTEGER, '
                . 'date_start DATETIME, date_end DATETIME, is_deleted BOOLEAN',
            'work_histories' => $prefix . 'payroll_group_id INTEGER, is_deleted BOOLEAN',
            'payroll_formulas' => $prefix . 'formula_name TEXT, formula_type TEXT, order_no INTEGER, '
                . 'payroll_group_id INTEGER, formula TEXT, is_all_payroll_group BOOLEAN, payslip_order_no INTEGER, '
                . 'payslip_tab_index INTEGER, payslip_is_visible BOOLEAN, payslip_is_bold BOOLEAN, statistic_type TEXT, '
                . 'is_get_back BOOLEAN, month_get_back INTEGER, is_save_payroll BOOLEAN, is_bonus BOOLEAN' . $audit,
            'payrolls' => $prefix . 'employee_id INTEGER, payroll_month DATETIME, is_deleted BOOLEAN',
            ] as $name => $columns
        ) {
            $this->db->execute("CREATE TABLE $name ($columns)");
        }
        foreach (
            [
            'Users', 'Roles', 'Permissions', 'UserRoles', 'RolePermissions', 'UserPermissions', 'Employees',
            'OrgStructures', 'PayrollGroups', 'SalGradeTypes', 'SalGrades', 'BasicSalaries', 'InsuranceSalaries',
            'Currencies',
            ] as $alias
        ) {
            $this->tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->db->insert('users', [
            'id' => 42, 'employee_id' => 1, 'username' => 'tester', 'password' => 'fixture',
            'full_name' => 'Test', 'is_active' => 1,
        ]);
        foreach ([1 => null, 2 => 1, 3 => null] as $id => $parent) {
            $this->db->insert('org_structures', [
                'id' => $id, 'code' => "O$id", 'org_structure_name' => "Đơn vị $id", 'parent_id' => $parent,
            ]);
            $this->db->insert('employees', [
                'id' => $id, 'code' => "E$id", 'employee_name' => "Nhân viên $id", 'org_structure_id' => $id,
            ]);
        }
        foreach ([1, 2, 3] as $id) {
            $this->db->insert('sal_grade_types', [
                'id' => $id, 'code' => "T$id", 'sal_grade_type_name' => "Phương thức $id", 'is_deleted' => (int)($id === 3),
            ]);
            $this->db->insert('currencies', [
                'id' => $id, 'code' => "C$id", 'currency_name' => "Tiền $id", 'is_deleted' => (int)($id === 3),
            ]);
        }
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $this->tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string $prefix, string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = "$prefix.$action";
            $this->db->insert('permissions', ['code' => $code, 'name' => $code, 'module' => $prefix]);
            $id = (int)$this->db->execute('SELECT MAX(id) FROM permissions')->fetchColumn(0);
            $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function exportSheet(): Worksheet
    {
        ob_start();
        try {
            $this->_response->getBody()->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        $tmp = tempnam(sys_get_temp_dir(), 'payroll-');
        try {
            file_put_contents($tmp, $bytes);

            return IOFactory::load($tmp)->getActiveSheet();
        } finally {
            unlink($tmp);
        }
    }

    /** Build both allowance sources on the existing isolated payroll connection. */
    private function setupAllowances(): void
    {
        foreach (['usual', 'unusual'] as $kind) {
            $type = $kind . '_allowance';
            $this->db->execute("CREATE TABLE {$type}s (
                id INTEGER PRIMARY KEY, code TEXT, {$type}_name TEXT, is_deleted BOOLEAN NOT NULL DEFAULT 0
            )");
            $this->db->execute("CREATE TABLE employee_{$type}s (
                id INTEGER PRIMARY KEY, employee_id INTEGER, {$type}_id INTEGER, amount TEXT,
                amount_currency_id INTEGER, date_start DATETIME, date_end DATETIME, description TEXT,
                created_by INTEGER, modified_by INTEGER, created DATETIME, modified DATETIME,
                is_deleted BOOLEAN NOT NULL DEFAULT 0
            )");
            foreach ([1, 2, 3] as $id) {
                $this->db->insert($type . 's', [
                    'id' => $id, 'code' => "PC_$id", $type . '_name' => "Phụ cấp $id", 'is_deleted' => (int)($id === 3),
                ]);
            }
            $this->tables->setConfig(ucfirst($kind) . 'Allowances', ['connection' => $this->db]);
            $this->tables->setConfig('Employee' . ucfirst($kind) . 'Allowances', ['connection' => $this->db]);
        }
    }

    private function setupFormulas(): void
    {
        $this->setupAllowances();

        $this->db->execute('CREATE TABLE payslip_visibilities (id INTEGER PRIMARY KEY, formula_id INTEGER, is_deleted BOOLEAN)');
        $this->tables->setConfig('PayrollFormulas', ['connection' => $this->db]);
        foreach ([1, 2, 3] as $id) {
            $this->db->insert('payroll_groups', [
                'id' => $id, 'code' => "G$id", 'payroll_group_name' => "Nhóm $id", 'is_deleted' => (int)($id === 3),
            ]);
        }
        $catalogs = ['leave_types' => 'name', 'overtime_types' => 'overtime_type_name', 'shifts' => 'shift_name'];
        foreach ($catalogs as $table => $label) {
            $this->db->execute("CREATE TABLE $table (id INTEGER PRIMARY KEY, code TEXT, $label TEXT, is_deleted BOOLEAN)");
            $this->db->insert($table, ['code' => 'TYPE_1', $label => 'Mẫu', 'is_deleted' => 0]);
            $this->db->insert($table, ['code' => 'OLD', $label => 'Cũ', 'is_deleted' => 1]);
            $this->db->insert($table, ['code' => 'BAD-CODE', $label => 'Sai', 'is_deleted' => 0]);
        }
    }

    public function testFormulaMetadataAndPermissions(): void
    {
        $this->setupFormulas();
        $url = '/payroll-formulas';
        foreach (['get-list', 'get-options', 'get-formula-metadata', 'view/1', 'export'] as $action) {
            $this->get("$url/$action");
            $this->assertResponseCode(403);
        }
        foreach (['add', 'validate-formula', 'test-formula', 'test-set'] as $action) {
            $this->post("$url/$action", []);
            $this->assertResponseCode(403);
        }
        $this->put("$url/edit/1", ['order_no' => 1]);
        $this->assertResponseCode(403);
        $this->delete("$url/delete/1");
        $this->assertResponseCode(403);
        $this->grant('payroll_formulas', 'view');
        $this->get($url);
        $this->assertResponseOk();
        $this->assertResponseNotContains('data-payroll-test-set');
        $this->post("$url/test-set", ['payroll_group_id' => 1]);
        $this->assertResponseCode(403);
        $this->get("$url/get-formula-metadata?index=5");
        $this->assertResponseOk();
        $metadata = $this->body()['data'];
        $names = array_column($metadata['variables'], 'name');
        foreach (
            ['LeaveHours_TYPE_1', 'LeaveCount_TYPE_1', 'OvertimeHours_TYPE_1', 'OvertimeHoursItem_TYPE_1',
            'UsualAllowance_PC_1', 'UnusualAllowance_PC_1', 'BasicSalary_5', 'WorkHours_5'] as $name
        ) {
            self::assertContains($name, $names);
        }
        self::assertContains('CountShiftType_TYPE_1_8', $names);
        self::assertNotContains('LeaveHours_OLD', $names);
        self::assertNotContains('LeaveHours_BAD-CODE', $names);
        self::assertNotEmpty($metadata['warnings']);
        $this->db->insert('leave_types', ['code' => 'type_1', 'name' => 'Trùng', 'is_deleted' => 0]);
        $this->get("$url/get-formula-metadata");
        self::assertNotContains('LeaveHours_TYPE_1', array_column($this->body()['data']['variables'], 'name'));
        $this->get("$url/get-formula-metadata?payroll_group_id=3");
        $this->assertResponseCode(422);
    }

    public function testFormulaCrudAndDependentChanges(): void
    {
        $this->setupFormulas();
        $this->grant('payroll_formulas', 'view', 'create', 'edit', 'delete', 'export');
        $url = '/payroll-formulas';
        $base = [
            'code' => 'LUONG_CB', 'formula_name' => 'Lương cơ bản', 'formula_type' => 'Number',
            'order_no' => 10, 'is_all_payroll_group' => 1, 'formula' => '[BasicSalaryNew]',
            'is_save_payroll' => 1, 'is_bonus' => 0, 'payslip_is_visible' => 1, 'payslip_is_bold' => 1,
            'payslip_tab_index' => 1, 'payslip_order_no' => 2, 'statistic_type' => 'Legacy.Unknown',
        ];
        $this->post("$url/add", $base);
        $this->assertResponseOk();
        $this->get("$url/view/1");
        $this->assertResponseOk();
        self::assertSame('Legacy.Unknown', $this->body()['data']['statistic_type']);
        $child = [
            'code' => 'TONG', 'formula' => 'LUONG_CB + UsualAllowance_PC_1', 'order_no' => 30,
            'payroll_group_id' => 1, 'is_all_payroll_group' => 0,
        ] + $base;
        $this->post("$url/add", $child);
        $this->assertResponseOk();
        $this->post("$url/add", ['payroll_group_id' => 2] + $child);
        $this->assertResponseOk();
        $this->post("$url/add", ['payroll_group_id' => 2, 'is_all_payroll_group' => 0] + $base);
        $this->assertResponseCode(422);
        $invalid = [
            ['payroll_group_id' => 3], ['formula' => '[Unknown]'], ['formula_type' => 'Date'],
            ['order_no' => 10], ['code' => 'MAX'], ['is_all_payroll_group' => 1],
            ['formula' => '1 + 2', 'is_get_back' => 1, 'month_get_back' => 1],
        ];
        foreach ($invalid as $bad) {
            $this->post("$url/add", $bad + ['code' => 'NEW'] + $child);
            $this->assertResponseCode(422);
        }
        foreach ([['code' => 'RENAMED'], ['order_no' => 30], ['payroll_group_id' => 1, 'is_all_payroll_group' => 0]] as $bad) {
            $this->put("$url/edit/1", $bad);
            $this->assertResponseCode(409);
        }
        $this->delete("$url/delete/1");
        $this->assertResponseCode(409);
        $this->put("$url/edit/1", ['description' => 'Mẫu']);
        $this->assertResponseOk();
        $this->get("$url/get-list?formula_type=Number&is_bonus=0&is_save_payroll=1");
        $this->assertResponseOk();
        self::assertSame(['LUONG_CB', 'TONG', 'TONG'], array_column($this->body()['data'], 'code'));
        $this->get("$url/export?payroll_group_id=1");
        $this->assertResponseOk();
        $sheet = $this->exportSheet();
        self::assertSame(2, $sheet->getHighestRow());
        self::assertSame('LUONG_CB + UsualAllowance_PC_1', $sheet->getCell('G2')->getValue());
        $this->delete("$url/delete/2");
        $this->assertResponseOk();
        $this->get("$url/view/2");
        $this->assertResponseCode(404);
        $this->post("$url/add", ['formula' => 'TONG + 1', 'code' => 'NEW', 'order_no' => 50] + $child);
        $this->assertResponseCode(422);
        $this->db->insert('payslip_visibilities', ['formula_id' => 3, 'is_deleted' => 0]);
        $this->delete("$url/delete/3");
        $this->assertResponseCode(409);
    }

    public function testFormulaDraftAndGroupTrialsNeverPersist(): void
    {
        $this->setupFormulas();
        $this->grant('payroll_formulas', 'view', 'test');
        $url = '/payroll-formulas';
        $draft = [
            'code' => 'LUONG_CONG', 'formula_name' => 'Lương theo công', 'formula_type' => 'Number',
            'order_no' => 10, 'is_all_payroll_group' => 0, 'payroll_group_id' => 1,
            'formula' => 'ROUND(BasicSalaryNew / StdWorkDay * PaidWorkDay, 0)',
        ];
        $this->post("$url/test-formula", [
            'draft' => ['formula' => 'CountShiftType_TYPE_1_6 + 1', 'formula_type' => 'Number'],
            'values' => ['CountShiftType_TYPE_1_6' => '5'],
        ]);
        $this->assertResponseOk();
        self::assertSame('6', $this->body()['data'][0]['result']);
        $this->post("$url/validate-formula", ['draft' => $draft]);
        $this->assertResponseOk();
        self::assertSame(['BasicSalaryNew', 'StdWorkDay', 'PaidWorkDay'], array_column($this->body()['data']['inputs'], 'name'));
        $values = ['BasicSalaryNew' => '15000000', 'StdWorkDay' => '27', 'PaidWorkDay' => '20'];
        $this->post("$url/test-formula", ['draft' => $draft, 'values' => $values]);
        $this->assertResponseOk();
        self::assertSame('11111111', $this->body()['data'][0]['result']);
        $this->post("$url/test-formula", ['draft' => $draft, 'values' => $values + ['Other' => '0']]);
        $this->assertResponseCode(422);
        $this->post("$url/test-formula", ['draft' => $draft, 'values' => ['StdWorkDay' => '0'] + $values]);
        $this->assertResponseOk();
        self::assertSame('error', $this->body()['data'][0]['status']);
        self::assertNull($this->body()['data'][0]['result']);
        self::assertSame(0, (int)$this->db->execute('SELECT COUNT(*) FROM payroll_formulas')->fetchColumn(0));
        $this->db->insert('payroll_formulas', $draft);
        $this->db->insert('payroll_formulas', [
            'code' => 'TONG', 'formula' => '[LUONG_CONG] + UsualAllowance_PC_1', 'order_no' => 20,
        ] + $draft);
        $this->post("$url/test-set", ['payroll_group_id' => 1, 'values' => $values + ['UsualAllowance_PC_1' => '100']]);
        $this->assertResponseOk();
        self::assertSame(['11111111', '11111211'], array_column($this->body()['data'], 'result'));
        $this->post("$url/test-set", ['payroll_group_id' => 2, 'values' => []]);
        $this->assertResponseOk();
        self::assertSame([], $this->body()['data']);
        self::assertSame(0, (int)$this->db->execute('SELECT COUNT(*) FROM payrolls')->fetchColumn(0));
        self::assertSame(2, (int)$this->db->execute('SELECT COUNT(*) FROM payroll_formulas')->fetchColumn(0));
    }

    public function testUsualAllowanceHistoryAndPeriods(): void
    {
        $this->setupAllowances();
        $this->grant('employee_usual_allowances', 'view', 'create', 'edit', 'delete');
        $url = '/employee-usual-allowances';
        $this->get($url);
        $this->assertResponseOk();
        $this->get("$url/get-options");
        $this->assertResponseOk();
        self::assertCount(2, $this->body()['data']['usual_allowance_id']);
        $input = [
            'employee_id' => 2, 'usual_allowance_id' => 1, 'amount_currency_id' => 1,
            'date_start' => '2027-01-01', 'amount' => '1,000,000.0001',
        ];
        $this->post("$url/add", $input);
        $this->assertResponseOk();
        $this->get("$url/view/1");
        $this->assertResponseOk();
        self::assertNull($this->body()['data']['date_end']);
        self::assertSame('1000000.0001', $this->body()['data']['amount']);
        $next = ['date_start' => '2027-01-15', 'amount' => '1500000'] + $input;
        $this->post("$url/add", $next);
        $this->assertResponseCode(409);
        $this->put("$url/edit/1", ['date_end' => '2027-01-14']);
        $this->assertResponseOk();
        $this->post("$url/add", ['date_start' => '2027-01-14'] + $next);
        $this->assertResponseCode(409);
        $this->post("$url/add", $next);
        $this->assertResponseOk();
        $this->put("$url/edit/1", ['date_end' => null]);
        $this->assertResponseCode(409);
        $this->put("$url/edit/1", ['date_start' => '2027-01-15']);
        $this->assertResponseCode(422);
        $this->post("$url/add", [
            'usual_allowance_id' => 2, 'date_start' => '2026-12-01', 'date_end' => '2027-01-16',
            'amount' => '0', 'amount_currency_id' => 2,
        ] + $input);
        $this->assertResponseOk();
        $this->get("$url/get-list?date_from=2027-01-14&date_to=2027-01-15&org_structure_id=1&sort=status");
        $this->assertResponseOk();
        self::assertSame(3, $this->body()['total']);
        $resolver = new PayrollAllowanceResolver($this->tables);
        $rows = $resolver->resolveUsualAllowancePeriods(2, '2027-01-10', '2027-01-31');
        self::assertSame(['2027-01-10', '2027-01-10', '2027-01-15'], array_column($rows, 'from'));
        self::assertSame(['2027-01-16', '2027-01-14', '2027-01-31'], array_column($rows, 'to'));
        self::assertSame(['0', '1000000.0001', '1500000'], array_column($rows, 'amount'));
        self::assertSame('UsualAllowance_PC_1', $rows[1]['element']);
        self::assertSame(['C2', 'C1', 'C1'], array_column($rows, 'currency_code'));
        self::assertSame([3, 1], array_column($resolver->resolveUsualAllowances(2, '2027-01-14'), 'id'));
        self::assertSame([3, 2], array_column($resolver->resolveUsualAllowances(2, '2027-01-15'), 'id'));
        self::assertSame([2], array_column($resolver->resolveUsualAllowances(2, '2027-01-17'), 'id'));
        self::assertSame([], $resolver->resolveUsualAllowances(1, '2027-01-15'));
        self::assertTrue($this->tables->get('UsualAllowances')->isReferenced(1));
        self::assertTrue($this->tables->get('Currencies')->isReferenced(2));
        $this->delete("$url/delete/2");
        $this->assertResponseOk();
        $this->get("$url/view/2");
        $this->assertResponseCode(404);
        self::assertSame([], $resolver->resolveUsualAllowances(2, '2027-01-17'));
    }

    public function testUsualAllowanceStatusesAndExport(): void
    {
        $this->setupAllowances();
        $this->grant('employee_usual_allowances', 'view', 'create');
        $url = '/employee-usual-allowances';
        $today = new DateTimeImmutable('today');
        $days = [];
        foreach ([-1, 0, 1] as $delta) {
            $days[] = $today->modify("$delta days")->format('Y-m-d');
        }
        foreach ($days as $i => $date) {
            $this->post("$url/add", [
                'employee_id' => 2, 'usual_allowance_id' => 1, 'amount_currency_id' => 1,
                'date_start' => $date, 'date_end' => $i === 2 ? null : $date, 'amount' => '10',
            ]);
            $this->assertResponseOk();
        }
        foreach (['expired' => 'Hết hiệu lực', 'active' => 'Đang hiệu lực', 'future' => 'Chưa hiệu lực'] as $key => $name) {
            $this->get("$url/get-list?status=$key&usual_allowance_id=1");
            $this->assertResponseOk();
            self::assertSame(1, $this->body()['total']);
            self::assertSame($name, $this->body()['data'][0]['status']);
        }
        $this->get("$url/get-list?status=invalid");
        $this->assertResponseCode(422);
        $this->get("$url/export?status=active");
        $this->assertResponseCode(403);
        $this->grant('employee_usual_allowances', 'export');
        $this->get("$url/export?status=active");
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'spreadsheetml');
        $sheet = $this->exportSheet();
        self::assertSame(2, $sheet->getHighestRow());
        self::assertSame('Đang hiệu lực', $sheet->getCell('I2')->getValue());
        self::assertSame('E2', $sheet->getCell('A2')->getValue());
    }

    public function testUnusualAllowanceOverlapAndConfirmation(): void
    {
        $this->setupAllowances();
        $this->grant('employee_unusual_allowances', 'view', 'create', 'edit', 'delete', 'export');
        $url = '/employee-unusual-allowances';
        $this->get($url);
        $this->assertResponseOk();
        $input = [
            'employee_id' => 2, 'unusual_allowance_id' => 1, 'amount_currency_id' => 1,
            'date_start' => '2027-01-10', 'date_end' => '2027-01-10', 'amount' => '500000',
        ];
        $this->post("$url/add", $input);
        $this->assertResponseOk();
        $this->post("$url/add", $input);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_ALLOWANCE', $this->body()['error_code']);
        $this->post("$url/add", ['confirm_duplicate' => true] + $input);
        $this->assertResponseOk();
        $this->post("$url/add", [
            'date_start' => '2027-01-20', 'date_end' => '2027-01-20', 'amount' => '700000',
        ] + $input);
        $this->assertResponseOk();
        $this->post("$url/add", [
            'date_start' => '2026-12-31', 'date_end' => '2027-01-25', 'amount_currency_id' => 2,
        ] + $input);
        $this->assertResponseOk();
        $this->put("$url/edit/3", ['date_end' => null]);
        $this->assertResponseCode(422);
        $this->put("$url/edit/3", ['description' => 'Khác']);
        $this->assertResponseOk();
        $this->get("$url/get-list?date_from=2027-01-20&date_to=2027-01-20&unusual_allowance_id=1");
        $this->assertResponseOk();
        self::assertSame(2, $this->body()['total']);
        $resolver = new PayrollAllowanceResolver($this->tables);
        $rows = $resolver->resolveUnusualAllowances(2, '2027-01-01', '2027-01-20');
        self::assertSame([4, 1, 2, 3], array_column($rows, 'id'));
        self::assertSame('UnusualAllowance_PC_1', $rows[0]['element']);
        self::assertSame('2027-01-01', $rows[0]['from']);
        self::assertSame('2027-01-20', $rows[0]['to']);
        self::assertSame('700000', $rows[3]['amount']);
        self::assertTrue($this->tables->get('UnusualAllowances')->isReferenced(1));
        $this->delete("$url/delete/2");
        $this->assertResponseOk();
        self::assertCount(3, $resolver->resolveUnusualAllowances(2, '2027-01-01', '2027-01-31'));
        $this->db->insert('employee_unusual_allowances', ['employee_id' => 3] + $input);
        $this->get("$url/export?date_from=2027-01-10&date_to=2027-01-10");
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'spreadsheetml');
        $sheet = $this->exportSheet();
        self::assertSame(3, $sheet->getHighestRow());
        self::assertSame('500000', $sheet->getCell('E2')->getValue());
        self::assertSame('s', $sheet->getCell('E2')->getDataType());
        self::assertSame('E2', $sheet->getCell('A3')->getValue());
    }

    public function testAllowanceValidationAndAccess(): void
    {
        $this->setupAllowances();
        foreach (['usual', 'unusual'] as $kind) {
            $url = "/employee-$kind-allowances";
            $field = $kind . '_allowance_id';
            $prefix = "employee_{$kind}_allowances";
            $input = [
                'employee_id' => 2, $field => 1, 'amount_currency_id' => 1, 'amount' => '0',
                'date_start' => '2027-01-01', 'date_end' => '2027-01-02',
            ];
            foreach (['get-list', 'get-options', 'view/1', 'employee-lookup', 'export'] as $action) {
                $this->get("$url/$action");
                $this->assertResponseCode(403);
            }
            $this->post("$url/add", $input);
            $this->assertResponseCode(403);
            $this->grant($prefix, 'view', 'create', 'edit', 'delete');
            $invalidInputs = [
                ['amount' => '-1'], ['amount' => null], ['amount' => '0.00001'], ['amount' => '1,23'],
                ['amount' => '10000000000000000'], [$field => 3], ['amount_currency_id' => 3],
                ['amount_currency_id' => null], ['date_start' => '2027-02-29'], ['date_start' => null],
                ['date_end' => '2026-12-31'],
            ];
            foreach ($invalidInputs as $invalid) {
                $this->post("$url/add", $invalid + $input);
                $this->assertResponseCode(422);
            }
            if ($kind === 'unusual') {
                $this->post("$url/add", ['date_end' => null] + $input);
                $this->assertResponseCode(422);
            }
            $this->post("$url/add", ['employee_id' => 3] + $input);
            $this->assertResponseCode(403);
            $this->db->insert($prefix, ['employee_id' => 3] + $input);
            $this->put("$url/edit/1", ['amount' => '1']);
            $this->assertResponseCode(404);
            $this->delete("$url/delete/1");
            $this->assertResponseCode(404);
            $this->get("$url/get-list");
            $this->assertResponseOk();
            self::assertSame(0, $this->body()['total']);
            $this->get("$url/employee-lookup?keyword=E3");
            self::assertSame([], $this->body()['data']);
            $this->grant($prefix, 'scope_all');
            $this->get("$url/get-list");
            $this->assertResponseOk();
            self::assertSame(1, $this->body()['total']);
        }
    }

    public function testAllowanceResolverReportsInvalidCatalog(): void
    {
        $this->setupAllowances();
        $this->db->insert('employee_usual_allowances', [
            'employee_id' => 2, 'usual_allowance_id' => 3, 'amount_currency_id' => 1,
            'date_start' => '2027-01-01', 'amount' => '0',
        ]);
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Thiếu danh mục');
        (new PayrollAllowanceResolver($this->tables))->resolveUsualAllowances(2, '2027-01-01');
    }

    public function testGroupCrudAndReferenceProtection(): void
    {
        $this->get('/payroll-groups/get-list');
        $this->assertResponseCode(403);
        $this->grant('payroll_groups', 'view', 'create', 'edit', 'delete');
        $this->get('/payroll-groups');
        $this->assertResponseOk();
        foreach ([['code' => ''], ['payroll_group_name' => '']] as $bad) {
            $this->post('/payroll-groups/add', $bad + ['code' => 'G1', 'payroll_group_name' => 'Nhóm 1']);
            $this->assertResponseCode(422);
        }
        $input = ['code' => 'G1', 'payroll_group_name' => 'Nhóm 1', 'created_by' => 'spoof'];
        $this->post('/payroll-groups/add', $input);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->post('/payroll-groups/add', $input);
        $this->assertResponseCode(409);
        $this->put("/payroll-groups/edit/$id", ['description' => 'Ghi chú']);
        $this->assertResponseOk();
        $this->get('/payroll-groups/get-list?keyword=Nhóm');
        self::assertSame(1, $this->body()['total']);
        $this->get('/payroll-groups/export');
        $this->assertResponseCode(403);
        foreach (['work_histories', 'payroll_formulas'] as $source) {
            $this->db->insert($source, ['payroll_group_id' => $id, 'is_deleted' => 0]);
            $this->delete("/payroll-groups/delete/$id");
            $this->assertResponseCode(409);
            $this->db->update($source, ['is_deleted' => 1], ['payroll_group_id' => $id]);
        }
        $this->delete("/payroll-groups/delete/$id");
        $this->assertResponseOk();
        $this->get("/payroll-groups/view/$id");
        $this->assertResponseCode(404);
        $row = $this->db->execute('SELECT * FROM payroll_groups')->fetch('assoc');
        self::assertSame('tester', $row['created_by']);
        self::assertSame('tester', $row['modified_by']);
        self::assertEquals(1, $row['is_deleted']);
        $this->post('/payroll-groups/add', $input);
        $this->assertResponseOk();
    }

    public function testEmployeeMethodAndScope(): void
    {
        $this->grant('sal_grades', 'view', 'create', 'edit', 'delete');
        $this->get('/sal-grades');
        $this->assertResponseOk();
        $this->get('/sal-grades/get-options');
        $this->assertResponseOk();
        self::assertSame([1, 2], array_map('intval', array_column($this->body()['data']['org_structure_id'], 'id')));
        $input = ['employee_id' => 2, 'date_effective' => '2027-01-01', 'sal_grade_type_id' => 1];
        $this->post('/sal-grades/add', ['sal_grade_type_id' => 3] + $input);
        $this->assertResponseCode(422);
        $this->post('/sal-grades/add', ['employee_id' => 3] + $input);
        $this->assertResponseCode(403);
        $this->post('/sal-grades/add', $input);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->post('/sal-grades/add', $input);
        $this->assertResponseCode(409);
        $this->post('/sal-grades/add', ['date_effective' => '2027-03-01', 'sal_grade_type_id' => 2] + $input);
        $this->assertResponseOk();
        $this->put("/sal-grades/edit/$id", ['employee_id' => 3]);
        $this->assertResponseCode(422);
        $resolver = new PayrollSalaryResolver($this->tables);
        self::assertNull($resolver->resolveSalGrade(2, '2026-12-31'));
        self::assertSame(1, $resolver->resolveSalGrade(2, '2027-02-15')['sal_grade_type_id']);
        self::assertSame(2, $resolver->resolveSalGrade(2, '2027-03-15')['sal_grade_type_id']);
        $this->get('/sal-grades/get-list?org_structure_id=1&date_from=2027-02-01&sal_grade_type_id=2');
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['total']);
        $this->get('/sal-grades/employee-lookup?keyword=E3');
        self::assertSame([], $this->body()['data']);
        $this->grant('sal_grades', 'scope_all');
        $this->post('/sal-grades/add', ['employee_id' => 3] + $input);
        $this->assertResponseOk();
        $this->get('/sal-grades/employee-lookup?keyword=E3');
        self::assertCount(1, $this->body()['data']);
    }

    public function testDirectApiAccessRequiresPermissionAndScope(): void
    {
        foreach (['get-list', 'view/1', 'employee-lookup', 'get-options', 'export'] as $action) {
            $this->get("/basic-salaries/$action");
            $this->assertResponseCode(403);
        }
        $this->post('/basic-salaries/add', self::BASIC);
        $this->assertResponseCode(403);
        $this->grant('basic_salaries', 'view', 'edit', 'delete');
        $this->db->insert('basic_salaries', ['employee_id' => 3] + self::BASIC);
        $this->put('/basic-salaries/edit/1', ['basic_salary' => '0']);
        $this->assertResponseCode(404);
        $this->delete('/basic-salaries/delete/1');
        $this->assertResponseCode(404);
        $this->get('/basic-salaries/get-list?org_structure_id=3');
        $this->assertResponseOk();
        self::assertSame(0, $this->body()['total']);
        $this->get('/basic-salaries/employee-lookup?keyword=E2');
        $this->assertResponseOk();
        self::assertSame(['id', 'name', 'code', 'parent_id'], array_keys($this->body()['data'][0]));
        $this->db->update('users', ['employee_id' => null], ['id' => 42]);
        $this->get('/basic-salaries/get-list');
        $this->assertResponseCode(403);
        $this->grant('basic_salaries', 'scope_all');
        $this->get('/basic-salaries/get-list');
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['total']);
    }

    public function testValidationPagingAndEditing(): void
    {
        $this->grant('basic_salaries', 'view', 'create', 'edit');
        foreach (['2027-02-29', '2027-04-31', '2027-01-01 11:00:00', ''] as $date) {
            $this->post('/basic-salaries/add', ['date_effective' => $date] + self::BASIC);
            $this->assertResponseCode(422);
        }
        foreach (['sort=allowance_value9', 'date_from=2027-02-01&date_to=2027-01-01', 'page=0'] as $filter) {
            $this->get("/basic-salaries/get-list?$filter");
            $this->assertResponseCode(422);
        }
        $this->post('/basic-salaries/add', ['basic_salary' => '0'] + self::BASIC);
        $this->assertResponseOk();
        $this->put('/basic-salaries/edit/1', ['employee_id' => 1, 'basic_salary' => '2']);
        $this->assertResponseCode(422);
        $this->put('/basic-salaries/edit/1', ['basic_salary' => '1,250.0001']);
        $this->assertResponseOk();
        $this->get('/basic-salaries/view/1');
        $row = $this->body()['data'];
        self::assertSame('1250.0001', $row['basic_salary']);
        $audit = $this->db->execute('SELECT created_by, modified_by FROM basic_salaries WHERE id = 1')->fetch('assoc');
        self::assertSame(42, (int)$audit['created_by']);
        self::assertSame(42, (int)$audit['modified_by']);
        self::assertSame(2, $row['employee_id']);
        self::assertNull($row['personal_rate']);
        for ($i = 1; $i <= 50; $i++) {
            $date = (new DateTimeImmutable('2027-01-01'))->modify("+$i days")->format('Y-m-d');
            $this->db->insert('basic_salaries', ['date_effective' => $date . ' 00:00:00'] + self::BASIC);
        }
        $this->get('/basic-salaries/get-list?page=2&sort=date_effective&direction=DESC');
        $this->assertResponseOk();
        self::assertSame(51, $this->body()['total']);
        self::assertSame([1], array_column($this->body()['data'], 'id'));
        $this->put('/basic-salaries/edit/1', ['date_effective' => '2027-01-02']);
        $this->assertResponseCode(409);
    }

    public function testCombinedChangesAndLegacyTies(): void
    {
        $resolver = new PayrollSalaryResolver($this->tables);
        $base = ['employee_id' => 2, 'date_effective' => '2027-01-01'];
        $this->db->insert('sal_grades', ['sal_grade_type_id' => 1] + $base);
        $this->db->insert('sal_grades', ['date_effective' => '2027-01-15', 'sal_grade_type_id' => 2] + $base);
        $this->db->insert('insurance_salaries', ['date_effective' => '2027-01-15', 'insurance_salary' => '120'] + $base);
        foreach ([10 => '10', 15 => '15', 20 => '20', 30 => '30', 31 => '31'] as $day => $amount) {
            $this->db->insert('basic_salaries', ['date_effective' => "2027-01-$day", 'basic_salary' => $amount] + $base);
        }
        $this->db->insert('basic_salaries', ['date_effective' => '2027-01-20', 'basic_salary' => '21'] + $base);
        $this->db->insert('basic_salaries', ['date_effective' => '2027-01-21', 'basic_salary' => '22', 'is_deleted' => 1] + $base);
        $periods = $resolver->resolveSalaryPeriods(2, '2027-01-05', '2027-01-30');
        self::assertSame([null, '10', '15', '21', '30'], array_map(
            static fn(array $p): ?string => $p['basic_salary']['basic_salary'] ?? null,
            $periods,
        ));
        self::assertSame('2027-01-30', $periods[4]['to']);
        self::assertSame(1, $periods[0]['sal_grade']['sal_grade_type_id']);
        self::assertSame(2, $periods[2]['sal_grade']['sal_grade_type_id']);
        self::assertNull($periods[1]['insurance_salary']);
        self::assertSame('120', $periods[2]['insurance_salary']['insurance_salary']);
        self::assertSame('21', $resolver->resolveBasicSalary(2, '2027-01-21')['basic_salary']);
        $empty = $resolver->resolveSalaryPeriods(3, '2027-01-01', '2027-01-31');
        self::assertCount(1, $empty);
        self::assertNull($empty[0]['basic_salary']);
        self::assertNull($empty[0]['sal_grade']);
        self::assertNull($empty[0]['insurance_salary']);
    }

    public function testExportAndReferencesForRemainingScreens(): void
    {
        $this->db->insert('basic_salaries', self::BASIC + ['allowance_currency_id9' => 1]);
        $this->db->insert('sal_grades', [
            'employee_id' => 2, 'date_effective' => '2027-01-01', 'sal_grade_type_id' => 1,
        ]);
        self::assertTrue($this->tables->get('Currencies')->isReferenced(1));
        self::assertTrue($this->tables->get('SalGradeTypes')->isReferenced(1));
        foreach (['payroll_groups', 'sal_grades', 'basic_salaries'] as $prefix) {
            $url = '/' . str_replace('_', '-', $prefix) . '/export';
            $this->grant($prefix, 'export');
            $this->get($url);
            $this->assertResponseCode(403);
            $this->grant($prefix, 'view');
            $this->get($url);
            $this->assertResponseOk();
            $this->assertHeaderContains('Content-Type', 'spreadsheetml');
        }
    }

    public function testFloatJsonInputIsRejected(): void
    {
        $this->grant('basic_salaries', 'create');
        $token = (new CsrfProtectionMiddleware())->createToken();
        $this->cookie('csrfToken', $token);
        $this->configRequest(['headers' => ['Content-Type' => 'application/json', 'X-CSRF-Token' => $token]]);
        $this->post('/basic-salaries/add', json_encode(['basic_salary' => 11.12] + self::BASIC, JSON_THROW_ON_ERROR));
        $this->assertResponseCode(422);
    }

    public function testBasicSalaryPrecisionAndPeriods(): void
    {
        $this->grant('basic_salaries', 'view', 'create', 'edit', 'delete');
        $this->get('/basic-salaries');
        $this->assertResponseOk();
        foreach (['-1', '1.23456', '10000000000000000', '2e5', '1,22', 'xyz', null] as $bad) {
            $this->post('/basic-salaries/add', ['basic_salary' => $bad] + self::BASIC);
            $this->assertResponseCode(422);
        }
        $this->post('/basic-salaries/add', self::BASIC + ['salary_currency_id' => 3]);
        $this->assertResponseCode(422);
        $this->post('/basic-salaries/add', [
            'basic_salary' => '15,000,000.0001', 'allowance_value9' => '9999999999999999.9999',
            'allowance_currency_id9' => 1, 'personal_rate' => '1.234567',
        ] + self::BASIC);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->get("/basic-salaries/view/$id");
        $this->assertResponseOk();
        $row = $this->body()['data'];
        self::assertSame('15000000.0001', $row['basic_salary']);
        self::assertSame('9999999999999999.9999', $row['allowance_value9']);
        self::assertSame('1.234567', $row['personal_rate']);
        self::assertNull($row['salary_currency_id']);
        self::assertNull($row['allowance_value1']);
        foreach ([15 => '18000000', 25 => '20000000'] as $day => $amount) {
            $this->post('/basic-salaries/add', [
                'basic_salary' => $amount, 'date_effective' => "2027-01-$day",
            ] + self::BASIC);
            $this->assertResponseOk();
        }
        $this->post('/basic-salaries/add', self::BASIC);
        $this->assertResponseCode(409);
        $this->get('/basic-salaries/get-list?employee_id=2&sort=date_effective&direction=DESC');
        $this->assertResponseOk();
        self::assertSame(3, $this->body()['total']);
        self::assertArrayNotHasKey('allowance_value9', $this->body()['data'][0]);
        $resolver = new PayrollSalaryResolver($this->tables);
        self::assertNull($resolver->resolveBasicSalary(3, '2027-01-25'));
        self::assertSame('18000000', $resolver->resolveBasicSalary(2, '2027-01-24')['basic_salary']);
        self::assertSame('20000000', $resolver->resolveBasicSalary(2, '2027-01-25')['basic_salary']);
        $periods = $resolver->resolveSalaryPeriods(2, '2027-01-10', '2027-01-31');
        self::assertSame(['2027-01-10', '2027-01-15', '2027-01-25'], array_column($periods, 'from'));
        self::assertSame(['2027-01-14', '2027-01-24', '2027-01-31'], array_column($periods, 'to'));
        self::assertSame('15000000.0001', $periods[0]['basic_salary']['basic_salary']);
        $this->delete("/basic-salaries/delete/$id");
        $this->assertResponseOk();
        self::assertNull($resolver->resolveBasicSalary(2, '2027-01-01'));
    }

    public function testInsuranceSalaryAndExportRequirePermissionAndScope(): void
    {
        $this->grant('insurance_salaries', 'view', 'create', 'edit', 'delete');
        $this->get('/insurance-salaries');
        $this->assertResponseOk();
        $input = ['employee_id' => 2, 'date_effective' => '2027-02-01', 'insurance_salary' => '8000000.0001'];
        foreach ([['insurance_salary' => '-1'], ['ins_sal_currency_id' => 3], ['insurance_rate' => '0.1234567']] as $bad) {
            $this->post('/insurance-salaries/add', $bad + $input);
            $this->assertResponseCode(422);
        }
        $this->post('/insurance-salaries/add', ['insurance_rate' => '0.123456', 'description' => '=1+1'] + $input);
        $this->assertResponseOk();
        $this->post('/insurance-salaries/add', $input);
        $this->assertResponseCode(409);
        $this->db->insert('insurance_salaries', ['employee_id' => 3] + $input);
        $this->get('/insurance-salaries/view/2');
        $this->assertResponseCode(404);
        $this->delete('/insurance-salaries/delete/2');
        $this->assertResponseCode(404);
        $this->get('/insurance-salaries/export');
        $this->assertResponseCode(403);
        $this->grant('insurance_salaries', 'export');
        $this->get('/insurance-salaries/export');
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'spreadsheetml');
        $sheet = $this->exportSheet();
        self::assertSame(2, $sheet->getHighestRow());
        self::assertSame('8000000.0001', $sheet->getCell('D2')->getValue());
        self::assertSame('=1+1', $sheet->getCell('H2')->getValue());
        self::assertSame('s', $sheet->getCell('H2')->getDataType());
        $resolver = new PayrollSalaryResolver($this->tables);
        self::assertNull($resolver->resolveInsuranceSalary(2, '2027-01-31'));
        self::assertSame('0.123456', $resolver->resolveInsuranceSalary(2, '2027-02-01')['insurance_rate']);
        $this->db->insert('payrolls', ['employee_id' => 2, 'payroll_month' => '2027-02-01', 'is_deleted' => 0]);
        $this->put('/insurance-salaries/edit/1', ['insurance_salary' => '100']);
        $this->assertResponseCode(409);
        $this->delete('/insurance-salaries/delete/1');
        $this->assertResponseCode(409);
    }
}
