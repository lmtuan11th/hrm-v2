<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Portal;

use Authentication\PasswordHasher\DefaultPasswordHasher;

final class PortalAccessTest extends PortalTestCase
{

    private function submitLogin(string $redirect): void
    {
        $password = 'synthetic fixture password';
        $this->db->update('users', ['password' => (new DefaultPasswordHasher())->hash($password)], ['id' => 9]);
        $this->session(['Auth' => null]);
        $this->enableCsrfToken();
        $this->post('/users/login?redirect=' . rawurlencode($redirect), ['username' => 'pilot', 'password' => $password]);
    }

    private function login(string $redirect = ''): void
    {
        $this->submitLogin($redirect);
        $this->assertSession(9, 'Auth.id');
        $this->session(['Auth' => ['id' => 9, 'employee_id' => 2]]);
    }

    public function testPortalOnlyLoginAndProjection(): void
    {
        $this->login('/employees');
        $this->assertRedirect('/portal');
        $this->get('/');
        $this->assertRedirect('/portal');
        $this->get('/portal');
        $this->assertResponseOk();
        $this->assertResponseContains('Nguyễn Minh Anh');
        $this->assertResponseContains('Khoa Nội');
        $this->assertResponseNotContains('HRM Administration');
        $this->assertResponseNotContains('Trần Bình');
        $this->assertResponseContains('action="/users/logout"');
        $this->get('/portal/summary');
        $this->assertResponseOk();
        $this->assertHeaderContains('Cache-Control', 'no-store');
        $data = json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
        self::assertSame([
            'code' => 'NV001', 'employee_name' => 'Nguyễn Minh Anh', 'org_structure_name' => 'Khoa Nội',
            'job_title_name' => 'Bác sĩ', 'position_name' => 'Bác sĩ điều trị', 'avatar' => null, 'today' => date('Y-m-d'),
        ], $data);
        $this->get('/employees/get-list');
        $this->assertResponseCode(403);
    }

    public function testDualWorkspaceAndAdminOnly(): void
    {
        $this->grant(2);
        $this->login('/employees');
        $this->assertRedirect('/employees');
        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseContains('href="/portal"');
        $this->get('/portal');
        $this->assertResponseOk();
        $this->assertResponseContains('HRM Administration');
        $this->db->update('roles', ['is_active' => 0], ['id' => 1]);
        $this->get('/portal');
        $this->assertResponseCode(403);
        $this->login('/portal');
        $this->assertRedirect('/');
        $this->get('/');
        $this->assertResponseNotContains('href="/portal"');
    }

    public function testAdminRequiresExplicitGrantAndLink(): void
    {
        $this->db->update('user_roles', ['role_id' => 2], ['user_id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
        $this->grant(1);
        $this->get('/portal/summary');
        $this->assertResponseOk();
        $this->db->update('users', ['employee_id' => null], ['id' => 9]);
        $this->get('/portal');
        $this->assertResponseCode(403);
        $this->db->update('users', ['employee_id' => 1], ['id' => 9]);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['user_id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
    }

    public function testAdminKeepsCoreAccessDespitePortalDeny(): void
    {
        $this->db->update('user_roles', ['role_id' => 2], ['user_id' => 9]);
        $this->db->insert('role_permissions', ['role_id' => 2, 'permission_id' => 1]);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
        $this->grant(1, false);
        $this->grant(2, false);
        $this->get('/portal');
        $this->assertResponseCode(403);
        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseNotContains('href="/portal"');
        $this->get('/employees/get-list');
        $this->assertResponseOk();
        $this->assertResponseContains('NV002');
    }

    public function testWorkspaceSwitchHonorsRevocationAndMissingLink(): void
    {
        $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => 2]);
        $this->get('/portal');
        $this->assertResponseContains('HRM Administration');
        $this->grant(2, false);
        $this->get('/portal');
        $this->assertResponseNotContains('HRM Administration');
        $this->get('/');
        $this->assertRedirect('/portal');
        $this->get('/employees/get-list');
        $this->assertResponseCode(403);
        $this->db->update('users', ['employee_id' => null], ['id' => 9]);
        $this->get('/');
        $this->assertResponseCode(403);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
        $this->submitLogin('');
        $this->assertResponseCode(403);
    }

    public function testDenyAndLockDuringSession(): void
    {
        $this->grant(1, false);
        $this->get('/portal');
        $this->assertResponseCode(403);
        $this->db->update('user_permissions', ['is_allowed' => 1], ['user_id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseOk();
        $this->db->update('users', ['is_active' => 0], ['id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseCode(401);
        $this->assertSessionNotHasKey('Auth');
    }

    public function testCurrentLinkAndEmploymentDates(): void
    {
        $this->get('/portal/summary');
        $this->assertResponseContains('NV001');
        $this->db->update('users', ['employee_id' => 2], ['id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseContains('NV002');
        $this->assertResponseNotContains('NV001');
        foreach ([
            ['date_employment' => null], ['date_employment' => date('Y-m-d', strtotime('+1 day'))],
            ['date_quit' => date('Y-m-d') . ' 17:00:00'], ['is_deleted' => 1],
        ] as $changes) {
            $this->db->update('employees', $changes + ['date_employment' => '2020-01-01', 'date_quit' => null], ['id' => 2]);
            $this->get('/portal/summary');
            $this->assertResponseCode(403);
        }
        $this->db->update('users', ['employee_id' => 999], ['id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
    }

    public function testClientCannotChooseSubject(): void
    {
        $this->get('/portal/summary?employee_id=2');
        $this->assertResponseCode(400);
        $this->get('/portal/2');
        $this->assertResponseCode(404);
        $this->get('/portal/summary/2');
        $this->assertResponseCode(404);
        $this->post('/portal/summary', ['employee_id' => 2]);
        $this->assertResponseNotContains('NV002');
        $this->configRequest(['headers' => ['X-Employee-Id' => '2']]);
        $this->get('/portal/summary');
        $this->assertResponseCode(400);
    }

    public function testRedirectsAndCsrf(): void
    {
        $this->grant(2);
        $this->post('/users/logout');
        $this->assertResponseCode(403);
        foreach (['https://example.test', '//example.test', '/users/login', '/users/logout', '/%2fexample.test', '/../other'] as $url) {
            $this->login($url);
            $this->assertRedirect('/');
        }
        $this->post('/users/logout');
        $this->assertRedirect('/users/login');
        $this->session(['Auth' => null]);
        $this->get('/portal/summary');
        $this->assertResponseCode(401);
    }
}
