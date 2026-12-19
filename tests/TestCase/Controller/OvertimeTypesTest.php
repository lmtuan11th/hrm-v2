<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\Support\AttendanceFixture;
use App\Test\Support\TimesheetFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class OvertimeTypesTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = TimesheetFixture::environment();
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'not-used', 'full_name' => 'Tester', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = 'overtime_types.' . $action;
            $this->db->insert('permissions', ['code' => $code, 'name' => $code, 'module' => 'overtime_types']);
            $id = $this->db->execute('SELECT id FROM permissions WHERE code = ?', [$code])->fetch()[0];
            $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testPermissionsPagingAndZeroFilters(): void
    {
        $this->get('/overtime-types/get-list');
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get('/overtime-types');
        $this->assertResponseOk();
        $this->assertResponseContains('gridOvertimeTypes');
        $this->post('/overtime-types/add', []);
        $this->assertResponseCode(403);
        $this->put('/overtime-types/edit/1', ['code' => 'X']);
        $this->assertResponseCode(403);
        $this->delete('/overtime-types/delete/1');
        $this->assertResponseCode(403);
        foreach (range(0, 50) as $n) {
            $this->db->insert('overtime_types', ['code' => "OT$n", 'payment_type' => (string)$n]);
        }
        $this->get('/overtime-types/get-list?page=2');
        $this->assertResponseOk();
        self::assertSame(51, $this->body()['total']);
        self::assertSame(['OT0'], array_column($this->body()['data'], 'code'));
        $this->get('/overtime-types/get-list?payment_type=0&keyword=OT');
        self::assertSame(1, $this->body()['total']);
        $this->get('/overtime-types/get-list?page=-1');
        $this->assertResponseCode(422);
    }

    public function testCrudAndPrecision(): void
    {
        $this->grant('view', 'create', 'edit', 'delete');
        $input = ['code' => ' OT ', 'overtime_type_name' => 'Tăng ca đêm', 'overtime_rate' => '1.2345'];
        foreach ([
            ['code' => ' '], ['overtime_type_name' => null], ['description' => str_repeat('a', 101)],
            ['overtime_rate' => '1.00001'], ['cash_rate' => '-1'], ['tax_rate' => []],
            ['compensatory_rate' => '1000000'], ['payment_type' => str_repeat('a', 33)],
        ] as $invalid) {
            $this->post('/overtime-types/add', $invalid + $input);
            $this->assertResponseCode(422);
        }
        $this->post('/overtime-types/add', $input + ['is_deleted' => 1, 'cash_rate' => '999999.9999']);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->post('/overtime-types/add', $input);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CODE', $this->body()['error_code']);
        $this->put('/overtime-types/edit/' . $id, ['tax_rate' => 0]);
        $this->assertResponseOk();
        $this->get('/overtime-types/view/' . $id);
        $this->assertResponseOk();
        $data = $this->body()['data'];
        self::assertSame('OT', $data['code']);
        self::assertSame(1.2345, (float)$data['overtime_rate']);
        self::assertSame(999999.9999, (float)$data['cash_rate']);
        self::assertEquals(0, $data['tax_rate']);
        $this->delete('/overtime-types/delete/' . $id);
        $this->assertResponseOk();
        $this->get('/overtime-types/view/' . $id);
        $this->assertResponseCode(404);
        self::assertSame(1, (int)$this->db->execute('SELECT is_deleted FROM overtime_types')->fetch()[0]);
    }

    public function testCatalogEnumOptionsAndRoundTrip(): void
    {
        $this->grant('view', 'create', 'edit');
        $types = [
            'OTNormal' => 'Tăng ca ngày thường',
            'OTWeekend' => 'Tăng ca ngày nghỉ',
            'OTHoliday' => 'Tăng ca ngày lễ',
            'OTNormalNight' => 'Tăng ca đêm ngày thường',
            'OTWeekendNight' => 'Tăng ca đêm ngày nghỉ',
            'OTHolidayNight' => 'Tăng ca đêm ngày lễ',
        ];
        $payments = [
            'Cash' => 'Tiền mặt',
            'Compensation' => 'Nghỉ bù',
            'CashAndCompensation' => 'Tiền mặt và nghỉ bù',
        ];
        $this->get('/overtime-types');
        $this->assertResponseOk();
        $html = (string)$this->_response->getBody();
        foreach (['overtime_type' => $types, 'payment_type' => $payments] as $field => $options) {
            foreach (['OvertimeType', 'OvertimeTypeFilter'] as $prefix) {
                $pattern = '/id="' . $prefix . '-' . $field . '"[^>]+data-choices="([^"]+)"/';
                self::assertSame(1, preg_match($pattern, $html, $matches));
                self::assertSame($options, json_decode(html_entity_decode($matches[1]), true, flags: JSON_THROW_ON_ERROR));
            }
        }
        $this->assertResponseContains('Chọn phân loại tăng ca');
        $this->assertResponseContains('Chọn hình thức thanh toán');
        $this->post('/overtime-types/add', [
            'code' => 'OT', 'overtime_type_name' => 'Tăng ca 1.2',
            'overtime_type' => 'OTNormal', 'payment_type' => 'Cash',
        ]);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        foreach (array_keys($types) as $n => $type) {
            $payment = array_keys($payments)[$n % count($payments)];
            $this->put('/overtime-types/edit/' . $id, ['overtime_type' => $type, 'payment_type' => $payment]);
            $this->assertResponseOk();
            $this->get('/overtime-types/get-list?overtime_type=' . $type . '&payment_type=' . $payment);
            $this->assertResponseOk();
            $row = $this->body()['data'][0];
            self::assertSame($type, $row['overtime_type']);
            self::assertSame($payment, $row['payment_type']);
            self::assertSame($types[$type], $row['overtime_type_label']);
            self::assertSame($payments[$payment], $row['payment_type_label']);
        }
        $this->get('/overtime-types/get-list?overtime_type=OTNormal');
        self::assertSame(0, $this->body()['total']);
        $this->put('/overtime-types/edit/' . $id, ['overtime_type' => '', 'payment_type' => null]);
        $this->assertResponseOk();
        $this->get('/overtime-types/view/' . $id);
        self::assertNull($this->body()['data']['overtime_type']);
        self::assertNull($this->body()['data']['payment_type']);
    }

    public function testUnknownCatalogCodesAreReadableButCannotBeAssigned(): void
    {
        $this->grant('view', 'create', 'edit');
        $this->db->insert('overtime_types', [
            'id' => 7, 'code' => 'OLD', 'overtime_type_name' => 'Tên cũ',
            'overtime_type' => 'Workday', 'payment_type' => 'Legacy',
        ]);
        $this->put('/overtime-types/edit/7', ['description' => 'Giữ mã cũ']);
        $this->assertResponseOk();
        $this->get('/overtime-types/view/7');
        $row = $this->body()['data'];
        self::assertSame('Workday', $row['overtime_type']);
        self::assertSame('Legacy', $row['payment_type']);
        self::assertSame('Mã cũ · Workday', $row['stored_labels']['overtime_type']);
        $this->get('/overtime-types/get-list');
        self::assertSame('Mã cũ · Legacy', $this->body()['data'][0]['payment_type_label']);
        foreach ([
            ['overtime_type' => 'Workday'], ['overtime_type' => 'otnormal'], ['overtime_type' => 'Tăng ca 1.0'],
            ['payment_type' => 'cash'], ['payment_type' => 'Tiền mặt'], ['payment_type' => ['Cash']],
        ] as $invalid) {
            $this->post('/overtime-types/add', $invalid + ['code' => 'NEW', 'overtime_type_name' => 'Mới']);
            $this->assertResponseCode(422);
            self::assertArrayHasKey(array_key_first($invalid), $this->body()['errors']);
            $this->put('/overtime-types/edit/7', $invalid);
            $this->assertResponseCode(422);
        }
        $this->put('/overtime-types/edit/7', ['overtime_type' => 'OTNormal']);
        $this->assertResponseOk();
        $this->get('/overtime-types/view/7');
        self::assertSame('OTNormal', $this->body()['data']['overtime_type']);
        self::assertSame('Legacy', $this->body()['data']['payment_type']);
    }

    public function testDeletionChecksRegistrationsDaysAndMonthlyTotals(): void
    {
        $this->grant('delete');
        TimesheetFixture::populate($this->db, 1);
        AttendanceFixture::overtime($this->db, 1, '2025-12-15', ['overtime_type_id4' => 1]);
        $this->db->update('attendance_items', ['overtime_type_id4' => 2], ['id' => 1]);
        $this->db->update('attendances', ['overtime_type_id8' => 3], ['id' => 1]);
        foreach ([1, 2, 3] as $id) {
            $this->db->insert('overtime_types', ['id' => $id, 'code' => "OT$id"]);
            $this->delete('/overtime-types/delete/' . $id);
            $this->assertResponseCode(409);
        }
    }
}
