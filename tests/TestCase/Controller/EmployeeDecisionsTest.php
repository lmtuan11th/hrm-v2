<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Laminas\Diactoros\UploadedFile;
use ZipArchive;

final class EmployeeDecisionsTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private string $storage;
    private mixed $priorStorage;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated fixture.');
        }
        $this->storage = TMP . 'phase77-tests-' . bin2hex(random_bytes(8));
        $this->priorStorage = Configure::read('HRM.recordAttachmentRoot');
        Configure::write('HRM.recordAttachmentRoot', $this->storage);
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $audit = 'id INTEGER PRIMARY KEY, created_by TEXT, modified_by TEXT, created DATETIME, modified DATETIME, '
            . 'is_deleted BOOLEAN NOT NULL DEFAULT 0, file_attached TEXT';
        // SQLite numeric affinity rounds large values. TEXT lets this fixture verify the exact API string.
        foreach ([
            'rewards' => $audit . ', ' . implode(', ', [
                'code TEXT',
                'reward_no TEXT',
                'employee_id INTEGER',
                'reward_type_id INTEGER',
                'department_submit TEXT',
                'date_issued DATETIME',
                'date_effective DATETIME',
                'date_expiry DATETIME',
                'reward_reason TEXT',
                'reward_material TEXT',
                'reward_value TEXT',
                'description TEXT',
                'UNIQUE (code)',
            ]),
            'disciplines' => $audit . ', ' . implode(', ', [
                'code TEXT',
                'discipline_no TEXT',
                'employee_id INTEGER',
                'discipline_type_id INTEGER',
                'fault_type_id INTEGER',
                'employee_signed_id INTEGER',
                'discipline_level TEXT',
                'date_violation DATETIME',
                'date_review DATETIME',
                'date_issued DATETIME',
                'date_start DATETIME',
                'date_end DATETIME',
                'discipline_reason TEXT',
                'description_fault TEXT',
                'discipline_value TEXT',
                'description TEXT',
                'UNIQUE (code)',
            ]),
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, status TEXT, date_quit DATETIME, is_deleted BOOLEAN',
            'reward_types' => 'id INTEGER PRIMARY KEY, code TEXT, reward_type_name TEXT, is_deleted BOOLEAN NOT NULL',
            'discipline_types' => 'id INTEGER PRIMARY KEY, code TEXT, discipline_type_name TEXT, is_deleted BOOLEAN NOT NULL',
            'fault_types' => 'id INTEGER PRIMARY KEY, code TEXT, fault_type_name TEXT, is_deleted BOOLEAN NOT NULL',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN, employee_id INTEGER',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
        ] as $name => $fields) {
            $this->db->execute("CREATE TABLE $name ($fields)");
        }
        $this->db->insert('users', ['id' => 19, 'is_active' => 1]);
        $this->db->insert('employees', [
            'id' => 1, 'code' => 'NV01', 'employee_name' => 'Nhân viên mẫu', 'status' => 'LEGACY',
            'date_quit' => '2024-04-01 10:11:21', 'is_deleted' => 0,
        ]);
        $this->db->insert('employees', ['id' => 2, 'code' => 'S02', 'employee_name' => 'Người ký mẫu', 'is_deleted' => 0]);
        $this->db->insert('employees', ['id' => 3, 'code' => 'OLD3', 'employee_name' => 'Nhân viên đã xóa', 'is_deleted' => 1]);
        $this->db->insert('employees', ['id' => 4, 'code' => 'OLD4', 'employee_name' => 'Nhân viên có cờ NULL', 'is_deleted' => null]);
        $this->db->insert('reward_types', ['id' => 10, 'code' => 'RT', 'reward_type_name' => 'Loại thưởng mẫu', 'is_deleted' => 0]);
        $this->db->insert('reward_types', ['id' => 90, 'code' => 'CRT', 'reward_type_name' => 'Loại cũ', 'is_deleted' => 1]);
        $this->db->insert('discipline_types', ['id' => 11, 'code' => 'DT', 'discipline_type_name' => 'Loại kỷ luật mẫu', 'is_deleted' => 0]);
        $this->db->insert('fault_types', ['id' => 12, 'code' => 'FT', 'fault_type_name' => 'Vi phạm mẫu', 'is_deleted' => 0]);
        $this->db->insert('fault_types', ['id' => 13, 'code' => 'OFT', 'fault_type_name' => 'Vi phạm cũ', 'is_deleted' => 1]);

        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach ([
            'Rewards', 'Disciplines', 'Employees', 'SignedEmployees', 'RewardTypes', 'DisciplineTypes', 'FaultTypes',
            'Users', 'UserRoles', 'UserPermissions',
        ] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->configApplication(DecisionRecordsTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    protected function tearDown(): void
    {
        if (isset($this->storage)) {
            foreach (['rewards', 'disciplines'] as $module) {
                $directory = $this->storage . DIRECTORY_SEPARATOR . $module;
                if (is_dir($directory)) {
                    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') as $path) {
                        unlink($path);
                    }
                    rmdir($directory);
                }
            }
            if (is_dir($this->storage)) {
                rmdir($this->storage);
            }
            Configure::write('HRM.recordAttachmentRoot', $this->priorStorage);
        }
        parent::tearDown();
    }

    public function testRewardsValidateRequiredReferencesAndPrecision(): void
    {
        $this->grant('rewards', 'view', 'create', 'edit', 'delete');
        $payload = $this->reward();
        foreach ([
            ['employee_id', 99], ['employee_id', 3], ['employee_id', 4],
            ['reward_type_id', 90], ['reward_type_id', 777], ['reward_no', ''], ['code', ''],
            ['reward_value', '-0.01'], ['reward_value', '1.001'], ['reward_value', '10000000000000000.01'],
            ['date_issued', '2026-02-30'],
        ] as [$field, $value]) {
            $this->post('/rewards/add', array_replace($payload, [$field => $value]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->json()['errors']);
        }
        $this->post('/rewards/add', $payload + [
            'reward_value' => '9999999999999999.99', 'created_by' => 'forged', 'modified_by' => 'forged',
            'file_attached' => 'manual-path', 'is_deleted' => 1, 'id' => 900,
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $row = $this->row('rewards', $id);
        self::assertNotSame(900, $id);
        self::assertSame('19', $row['created_by']);
        self::assertNull($row['modified_by']);
        self::assertNull($row['file_attached']);
        self::assertNull($row['date_expiry']);
        self::assertSame('9999999999999999.99', $row['reward_value']);

        $this->get('/rewards/get-list?date_from=2026-04-05&date_to=2026-04-05&reward_type_id=10&code=R-01');
        $this->assertResponseOk();
        $list = $this->json();
        self::assertSame(1, $list['meta']['total']);
        self::assertSame('9999999999999999.99', $list['data'][0]['reward_value']);
        self::assertArrayNotHasKey('file_attached', $list['data'][0]);
        $this->get('/rewards/get-list?date_from=2026-04-06&date_to=2026-04-05');
        $this->assertResponseCode(400);

        $this->put('/rewards/edit/' . $id, ['date_effective' => '2026-04-09', 'date_expiry' => '2026-04-08']);
        $this->assertResponseCode(422);
        self::assertArrayHasKey('date_expiry', $this->json()['errors']);
        $this->put('/rewards/edit/' . $id, ['date_issued' => '2026-04-07', 'created_by' => 'spoofed', 'description' => 'Ghi chú']);
        $this->assertResponseOk();
        $updated = $this->row('rewards', $id);
        self::assertSame('19', $updated['created_by']);
        self::assertSame('19', $updated['modified_by']);
        self::assertSame($row['created'], $updated['created']);
        self::assertSame('2026-04-07 15:45:13', $updated['date_issued']);
        self::assertSame('9999999999999999.99', $updated['reward_value']);
        self::assertSame('LEGACY', $this->row('employees', 1)['status']);

        $this->post('/rewards/add', array_replace($payload, ['code' => 'R-02']));
        $this->assertResponseOk();
        $this->delete('/rewards/delete/' . $id);
        $this->assertResponseOk();
        $this->post('/rewards/add', $payload);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CODE', $this->json()['error_code']);
        $this->get('/rewards/view/' . $id);
        $this->assertResponseCode(404);
    }

    public function testDisciplineIndependentCatalogsAndHistoricalBinding(): void
    {
        $this->grant('disciplines', 'view', 'create', 'edit', 'delete');
        $source = $this->discipline();
        foreach ([['employee_signed_id', 3], ['discipline_type_id', 99], ['fault_type_id', 13]] as [$field, $id]) {
            $this->post('/disciplines/add', array_replace($source, [$field => $id]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->json()['errors']);
        }
        $this->post('/disciplines/add', $source + ['date_start' => '2026-05-02', 'date_end' => '2026-05-01']);
        $this->assertResponseCode(422);
        self::assertArrayHasKey('date_end', $this->json()['errors']);
        $this->post('/disciplines/add', $source);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $this->db->update('fault_types', ['is_deleted' => 1], ['id' => 12]);
        $this->db->update('employees', ['is_deleted' => 1], ['id' => 2]);
        $this->get('/disciplines/view/' . $id);
        $this->assertResponseOk();
        self::assertSame('Người ký mẫu', $this->json()['data']['signed_employee_name']);
        self::assertSame('Vi phạm mẫu', $this->json()['data']['fault_type_name']);
        self::assertNull($this->json()['data']['date_start']);
        $this->put('/disciplines/edit/' . $id, ['description' => 'Giữ liên kết cũ', 'discipline_value' => '0.00']);
        $this->assertResponseOk();
        $row = $this->row('disciplines', $id);
        self::assertSame(12, (int)$row['fault_type_id']);
        self::assertSame(2, (int)$row['employee_signed_id']);
        self::assertSame('0.00', $row['discipline_value']);
        $this->put('/disciplines/edit/' . $id, ['fault_type_id' => null, 'employee_signed_id' => null]);
        $this->assertResponseOk();
        self::assertNull($this->row('disciplines', $id)['fault_type_id']);
        self::assertSame('LEGACY', $this->row('employees', 1)['status']);
    }

    public function testPolicySeparatesLookupDetailsAndWritePermissions(): void
    {
        $this->grant('disciplines', 'view');
        $this->get('/employees/lookup?context=disciplines&keyword=S02');
        $this->assertResponseOk();
        self::assertSame([2], array_column($this->json()['data'], 'id'));
        $this->get('/employees/lookup?context=rewards');
        $this->assertResponseCode(403);
        $this->post('/disciplines/add', $this->discipline());
        $this->assertResponseCode(403);
        $this->put('/disciplines/edit/1', ['description' => 'Không được ghi']);
        $this->assertResponseCode(403);
        $this->delete('/disciplines/delete/1');
        $this->assertResponseCode(403);
        $this->get('/disciplines/download/1');
        $this->assertResponseCode(404);
        $this->get('/rewards/download/1');
        $this->assertResponseCode(403);
        $this->get('/disciplines');
        $this->assertResponseOk();
        $this->assertResponseContains('data-field="employee_signed_id"');
        $this->assertResponseNotContains('data-crud-action="add"');
        $this->get('/disciplines/add');
        $this->assertResponseCode(405);
    }

    public function testAttachmentsUseAuthorizedStorageAndRollback(): void
    {
        $this->grant('rewards', 'view', 'create', 'edit', 'delete');
        $this->grant('disciplines', 'view', 'create', 'edit', 'delete');
        $pdf = "%PDF-1.4\n% Decision fixture\n%%EOF\n";
        $this->postAttachment('/rewards/add', $this->reward(), 'bad.pdf', 'Fixture text mismatches the extension');
        $this->assertResponseCode(422);
        self::assertArrayHasKey('attachment', $this->json()['errors']);
        $this->postAttachment('/rewards/add', $this->reward(), 'decision.pdf', $pdf);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $first = $this->row('rewards', $id)['file_attached'];
        self::assertMatchesRegularExpression('~^rewards/[a-f0-9]{32}\.pdf$~', $first);
        $this->get('/rewards/view/' . $id);
        $this->assertResponseOk();
        self::assertTrue($this->json()['data']['has_attachment']);
        $this->assertResponseNotContains($first);
        $this->get('/rewards/download/' . $id);
        $this->assertResponseOk();
        $this->assertHeader('X-Content-Type-Options', 'nosniff');
        self::assertStringContainsString('attachment;', $this->_response->getHeaderLine('Content-Disposition'));
        self::assertSame($pdf, (string)$this->_response->getBody());
        $this->_response->getBody()->close();
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 1]);
        $this->get('/rewards/download/' . $id);
        $this->assertResponseCode(403);
        $this->db->update('user_permissions', ['is_allowed' => 1], ['permission_id' => 1]);

        $this->postAttachment('/rewards/edit/' . $id, ['reward_type_id' => 99], 'replacement.pdf', $pdf . 'Fixture replacement');
        $this->assertResponseCode(422);
        self::assertSame($first, $this->row('rewards', $id)['file_attached']);
        self::assertCount(1, glob($this->storage . '/rewards/*.pdf'));

        $this->postAttachment('/rewards/edit/' . $id, [], 'replacement.pdf', $pdf . 'Fixture replacement');
        $this->assertResponseOk();
        $second = $this->row('rewards', $id)['file_attached'];
        self::assertNotSame($first, $second);
        self::assertFileDoesNotExist($this->storage . '/' . $first);
        $this->db->insert('rewards', array_replace($this->reward(), ['id' => 20, 'code' => 'R-SHARED', 'file_attached' => $second]));
        $this->put('/rewards/edit/20', ['remove_attachment' => 1]);
        $this->assertResponseOk();
        self::assertNull($this->row('rewards', 20)['file_attached']);
        self::assertFileExists($this->storage . '/' . $second);

        $this->postAttachment('/disciplines/add', $this->discipline(), 'discipline.pdf', $pdf);
        $this->assertResponseOk();
        $disciplineId = $this->json()['data']['id'];
        $disciplineFile = $this->row('disciplines', $disciplineId)['file_attached'];
        $this->put('/disciplines/edit/' . $disciplineId, ['remove_attachment' => 1]);
        $this->assertResponseOk();
        self::assertNull($this->row('disciplines', $disciplineId)['file_attached']);
        self::assertFileDoesNotExist($this->storage . '/' . $disciplineFile);
        $this->db->update('disciplines', ['file_attached' => $second], ['id' => $disciplineId]);
        $this->get('/disciplines/download/' . $disciplineId);
        $this->assertResponseCode(404);

        $this->delete('/rewards/delete/' . $id);
        $this->assertResponseOk();
        self::assertFileExists($this->storage . '/' . $second);
        $this->get('/rewards/download/' . $id);
        $this->assertResponseCode(404);
    }

    public function testAttachmentSizeAndDocxPackageValidation(): void
    {
        if (!class_exists(ZipArchive::class)) {
            self::markTestSkipped('The fixture requires PHP Zip.');
        }
        $this->grant('rewards', 'create');
        $this->postAttachment('/rewards/add', $this->reward(), 'large.pdf', "%PDF-1.4\n", 10485761);
        $this->assertResponseCode(422);
        self::assertArrayHasKey('attachment', $this->json()['errors']);

        $archive = tempnam(TMP, 'phase77-docx-');
        try {
            $zip = new ZipArchive();
            self::assertTrue($zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE));
            $zip->addFromString('fixture.txt', 'Fixture ZIP with no Word package');
            $zip->close();
            $this->postAttachment('/rewards/add', $this->reward(), 'invalid.docx', file_get_contents($archive));
            $this->assertResponseCode(422);

            self::assertTrue($zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE));
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
            $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"/>');
            $zip->close();
            $this->postAttachment('/rewards/add', $this->reward(), 'decision.docx', file_get_contents($archive));
            $this->assertResponseOk();
            self::assertCount(1, glob($this->storage . '/rewards/*.docx'));
        } finally {
            unlink($archive);
        }
    }

    private function postAttachment(string $url, array $fields, string $name, string $contents, ?int $size = null): void
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $contents);
        $file = new UploadedFile($stream, $size ?? strlen($contents), UPLOAD_ERR_OK, $name);
        $this->configRequest(['files' => ['attachment' => $file]]);
        try {
            $this->post($url, $fields);
        } finally {
            unset($this->_request['files']);
        }
    }

    private function reward(): array
    {
        return [
            'code' => 'R-01', 'reward_no' => 'QD-01', 'employee_id' => 1, 'reward_type_id' => 10,
            'date_issued' => '2026-04-05 15:45:13',
        ];
    }

    private function discipline(): array
    {
        return [
            'code' => 'D-01', 'discipline_no' => 'QD-01', 'employee_id' => 1, 'discipline_type_id' => 11,
            'fault_type_id' => 12, 'employee_signed_id' => 2, 'discipline_level' => 'Mức độ theo quyết định',
        ];
    }

    private function row(string $table, int $id): array
    {
        return $this->db->selectQuery()->from($table)->select('*')->where(['id' => $id])->execute()->fetch('assoc');
    }

    private function grant(string $module, string ...$operations): void
    {
        foreach ($operations as $operation) {
            $code = $module . '.' . $operation;
            $this->db->insert('permissions', ['code' => $code]);
            $id = $this->db->selectQuery()->from('permissions')->select(['id'])
                ->where(['code' => $code])->execute()->fetch('assoc')['id'];
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    private function json(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class DecisionRecordsTestApplication extends Application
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
