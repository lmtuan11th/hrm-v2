<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\User;
use App\Service\PermissionService;
use App\Service\Portal\PortalIdentity;
use Cake\Routing\Router;
use Cake\Event\EventInterface;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;

class UsersController extends AppController
{
    /**
     * Initialize controller
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->Authentication->allowUnauthenticated(['login']);
    }

    /** Login is the only action available before authentication. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        if ($this->request->getParam('action') === 'login') {
            $this->Authorization->skipAuthorization();
        }
    }

    public function login()
    {
        $this->request->allowMethod(['get', 'post']);

        $this->viewBuilder()->setLayout('login');

        $result = $this->Authentication->getResult();

        if ($result?->isValid()) {
            return $this->redirect($this->loginDestination());
        }

        if ($this->request->is('post')) {
            $this->Flash->error('Tên đăng nhập hoặc mật khẩu không chính xác.');
        }
    }

    private function loginDestination(): string|array
    {
        $portal = new PortalIdentity();
        $userId = $this->currentUserId();
        if ($portal->portalOnly($userId)) {
            $this->Authorization->authorize($portal->resolve($userId), 'access');

            return ['_name' => 'portal_home'];
        }
        $fallback = ['_name' => 'dashboard'];
        if (!is_string($this->request->getQuery('redirect', ''))) {
            return $fallback;
        }
        $target = $this->Authentication->getLoginRedirect();
        if (!$target) {
            return $fallback;
        }
        $path = rawurldecode(explode('?', $target, 2)[0]);
        $base = (string)$this->request->getAttribute('base');
        if (!str_starts_with($path, $base . '/') || str_contains($path, '//')
            || preg_match('~[\x00-\x1f\x7f\\\\%]|(?:^|/)\.{1,2}(?:/|$)~', $path)
            || preg_match('~^/users/(?:login|logout)(?:/|$)~i', substr($path, strlen($base)))
        ) {
            return $fallback;
        }
        if (rtrim($path, '/') === Router::url(['_name' => 'portal_home'])) {
            return $this->Authorization->can($portal->resolve($userId), 'access')
                ? ['_name' => 'portal_home'] : $fallback;
        }

        return $target;
    }

    public function logout()
    {
        $this->request->allowMethod(['post']);

        $this->Authentication->logout();

        return $this->redirect(['_name' => 'login']);
    }

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Users');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Quản lý tài khoản',
            'pageDescription' => 'Quản lý người dùng và phân quyền truy cập hệ thống',
            'breadcrumbs' => [
                ['title' => 'Hệ thống', 'url' => null],
                ['title' => 'Tài khoản', 'url' => null]
            ],
            'userPermissions' => [
                'create' => $this->hasPermission('users.create'),
                'edit' => $this->hasPermission('users.edit'),
                'change_status' => $this->hasPermission('users.change_status'),
                'reset_password' => $this->hasPermission('users.reset_password')
            ]
        ]);
    }

    public function getUsers(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Users');
        $this->Authorization->authorize($table, 'getUsers');

        $filters = $this->getStringQueryFilters([
            'username', 'full_name', 'email', 'is_active', 'date_from', 'date_to', 'role_id',
        ]);
        $where = [];

        $username = $filters['username'];
        $fullName = $filters['full_name'];
        $email = $filters['email'];

        if ($username !== '') {
            $where['Users.username LIKE'] = '%' . $username . '%';
        }

        if ($fullName !== '') {
            $where['Users.full_name LIKE'] = '%' . $fullName . '%';
        }

        if ($email !== '') {
            $where['Users.email LIKE'] = '%' . $email . '%';
        }

        if ($filters['is_active'] !== '') {
            if (!in_array($filters['is_active'], ['0', '1'], true)) {
                throw new BadRequestException('Trạng thái tài khoản không hợp lệ.');
            }
            $where['Users.is_active'] = (int)$filters['is_active'];
        }

        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];

        $from = $dateFrom !== '' ? $this->parseDate($dateFrom) : null;
        $to = $dateTo !== '' ? $this->parseDate($dateTo) : null;

        if ($from !== null && $to !== null && $from > $to) {
            throw new BadRequestException('Từ ngày không được lớn hơn đến ngày.');
        }

        if ($from !== null) {
            $where['Users.created >='] = $from . ' 00:00:00';
        }

        if ($to !== null) {
            $nextDay = (new \DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
            $where['Users.created <'] = $nextDay . ' 00:00:00';
        }

        $roleId = $filters['role_id'];
        if ($roleId !== '' && !$this->isValidIntegerId($roleId, min: 0, max: PHP_INT_MAX)) {
            throw new BadRequestException('ID vai trò không hợp lệ.');
        }
        $roleId = (int)$roleId;

        $query = $table->find()
            ->select([
                'Users.id',
                'Users.username',
                'Users.full_name',
                'Users.email',
                'Users.is_active',
                'Users.last_login',
                'Users.created'
            ])
            ->contain(['Roles'])
            ->where($where)
            ->orderBy(['Users.id' => 'DESC'])
            ->enableHydration(false);

        if ($roleId > 0) {
            $query->matching('Roles', function ($q) use ($roleId) {
                return $q->where(['Roles.id' => $roleId]);
            })->distinct(['Users.id']);
        }

        $data = $query->toArray();

        foreach ($data as &$item) {
            $item['is_active'] = (int)$item['is_active'];
            $item['roles'] = implode(', ', array_column($item['roles'] ?? [], 'name'));
            $item['created'] = $item['created'] ? $item['created']->i18nFormat('dd/MM/yyyy HH:mm:ss') : '';
            $item['last_login'] = $item['last_login'] ? $item['last_login']->i18nFormat('dd/MM/yyyy HH:mm:ss') : '';
        }
        unset($item);

        $this->setJsonResponse([
            'success' => true,
            'data' => $data
        ]);
    }

    public function view($id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Users');
        $this->Authorization->authorize($table, 'view');

        $item = $table->find()
            ->select([
                'Users.id',
                'Users.username',
                'Users.full_name',
                'Users.email',
                'Users.is_active'
            ])
            ->contain(['Roles'])
            ->where(['Users.id' => $this->requireUserId($id)])
            ->enableHydration(false)
            ->first();

        if (!$item) {
            throw new NotFoundException('Không tìm thấy tài khoản.');
        }

        $item['role_ids'] = array_map('intval', array_column($item['roles'] ?? [], 'id'));
        unset($item['roles']);

        $this->setJsonResponse([
            'success' => true,
            'data' => $item
        ]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('Users');
        $this->Authorization->authorize($table, 'add');

        $this->saveUser($table->newEmptyEntity(), true);
    }

    public function edit($id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('Users');
        $this->Authorization->authorize($table, 'edit');

        $item = $table->find()
            ->where(['Users.id' => $this->requireUserId($id)])
            ->first();

        if (!$item) {
            throw new NotFoundException('Không tìm thấy tài khoản.');
        }

        if ((int)$item->id === $this->currentUserId()) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không được thay đổi tài khoản của chính mình tại màn hình quản trị.'
            ], 403);

            return;
        }

        $this->assertCanManageAccount((int)$item->id);
        $this->saveUser($item, false);
    }

    public function changeStatus($id = null): void
    {
        $this->request->allowMethod(['patch']);

        $table = $this->fetchTable('Users');
        $this->Authorization->authorize($table, 'changeStatus');

        $item = $table->find()
            ->where(['Users.id' => $this->requireUserId($id)])
            ->first();

        if (!$item) {
            throw new NotFoundException('Không tìm thấy tài khoản.');
        }

        if ((int)$item->id === $this->currentUserId()) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không được khóa tài khoản đang đăng nhập.'
            ], 403);

            return;
        }

        $this->assertCanManageAccount((int)$item->id);
        $isActive = $this->request->getData('is_active');

        if (!in_array($isActive, [0, 1, '0', '1'], true)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Trạng thái tài khoản không hợp lệ.'
            ], 422);

            return;
        }

        $item->is_active = (int)$isActive;

        if (!$table->save($item)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không thể cập nhật trạng thái.',
                'errors' => $item->getErrors()
            ], 422);

            return;
        }

        $this->setJsonResponse([
            'success' => true,
            'message' => $item->is_active ? 'Mở khóa tài khoản thành công.' : 'Khóa tài khoản thành công.'
        ]);
    }

    public function resetPassword($id = null): void
    {
        $this->request->allowMethod(['patch']);

        $table = $this->fetchTable('Users');
        $this->Authorization->authorize($table, 'resetPassword');

        $item = $table->find()
            ->where(['Users.id' => $this->requireUserId($id)])
            ->first();

        if (!$item) {
            throw new NotFoundException('Không tìm thấy tài khoản.');
        }

        $this->assertCanManageAccount((int)$item->id);
        $password = $this->request->getData('password');
        $confirmPassword = $this->request->getData('confirm_password');

        if (!is_string($password) || mb_strlen($password) < 12 || $password !== $confirmPassword) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Mật khẩu phải có ít nhất 12 ký tự và xác nhận phải trùng khớp.'
            ], 422);

            return;
        }

        // Yêu cầu User Entity hiện tại tự hash mật khẩu khi gán password.
        $item = $table->patchEntity($item, ['password' => $password]);

        if (!$table->save($item)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không thể đặt lại mật khẩu.',
                'errors' => $item->getErrors()
            ], 422);

            return;
        }

        $this->setJsonResponse([
            'success' => true,
            'message' => 'Đặt lại mật khẩu thành công.'
        ]);
    }

    private function saveUser(User $item, bool $isAdd): void
    {
        $usersTable = $this->fetchTable('Users');
        $rolesTable = $this->fetchTable('Roles');
        $userRolesTable = $this->fetchTable('UserRoles');

        $data = (array)$this->request->getData();

        $roleIds = $data['role_ids'] ?? [];

        if (!is_array($roleIds)) {
            $roleIds = [];
        }

        foreach ($roleIds as $roleId) {
            if (!$this->isValidIntegerId($roleId, max: PHP_INT_MAX)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Danh sách vai trò không hợp lệ.',
                ], 422);

                return;
            }
        }
        $roleIds = array_values(array_unique(array_map('intval', $roleIds)));

        if (empty($roleIds)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Vui lòng chọn ít nhất một vai trò.'
            ], 422);

            return;
        }

        // Kiểm tra các vai trò được chọn.
        $validRoles = $rolesTable->find()
            ->select(['id', 'code'])
            ->where([
                'Roles.id IN' => $roleIds,
                'Roles.is_active' => 1
            ])
            ->enableHydration(false)
            ->all()
            ->toArray();

        if (count($validRoles) !== count($roleIds)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Danh sách vai trò không hợp lệ hoặc đã ngừng hoạt động.'
            ], 422);

            return;
        }

        $actorId = $this->currentUserId();
        $permissionService = new PermissionService();
        if (!$permissionService->isAdministrator($actorId)) {
            if (in_array(PermissionService::ADMIN_ROLE, array_column($validRoles, 'code'), true)) {
                throw new ForbiddenException('Bạn không có quyền gán vai trò quản trị.');
            }

            $permissionIds = $this->fetchTable('RolePermissions')->find()
                ->select(['permission_id'])
                ->distinct(['permission_id'])
                ->where(['role_id IN' => $roleIds])
                ->all()
                ->extract('permission_id')
                ->toList();
            if (!$permissionService->canDelegatePermissions($actorId, $permissionIds)) {
                throw new ForbiddenException('Bạn không có quyền gán vai trò đã chọn.');
            }
        }

        $fields = [
            'username' => trim((string)($data['username'] ?? '')),
            'full_name' => trim((string)($data['full_name'] ?? '')),
            'email' => trim((string)($data['email'] ?? '')),
        ];
        if ($fields['email'] === '') {
            $fields['email'] = null;
        }

        if ($isAdd) {
            $password = $data['password'] ?? null;
            if (!is_string($password) || mb_strlen($password) < 12) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Mật khẩu phải có ít nhất 12 ký tự.',
                ], 422);

                return;
            }
            $fields['password'] = $password;
        }

        // Không patch Roles vì sẽ lưu user_roles thủ công.
        $item = $usersTable->patchEntity($item, $fields);
        if ($isAdd) {
            $item->set('is_active', true);
        }

        if ($item->hasErrors()) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Dữ liệu tài khoản không hợp lệ.',
                'errors' => $item->getErrors()
            ], 422);

            return;
        }

        $connection = $usersTable->getConnection();
        $connection->begin();

        try {
            // 1. Lưu thông tin User.
            if (!$usersTable->save($item, ['atomic' => false])) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Không thể lưu tài khoản.',
                    'errors' => $item->getErrors()
                ], 422);

                $connection->rollback();

                return;
            }

            $userId = (int)$item->id;

            // 2. Xóa vai trò cũ khi cập nhật.
            if (!$isAdd) {
                $userRolesTable->deleteAll([
                    'user_id' => $userId
                ]);
            }

            // 3. Thêm danh sách vai trò mới.
            foreach ($roleIds as $roleId) {
                $userRole = $userRolesTable->newEntity([
                    'user_id' => $userId,
                    'role_id' => $roleId
                ]);

                if (!$userRolesTable->save($userRole, [
                    'atomic' => false
                ])) {
                    throw new \RuntimeException(
                        'Không thể lưu vai trò: ' . json_encode(
                            $userRole->getErrors(),
                            JSON_UNESCAPED_UNICODE
                        )
                    );
                }
            }

            $connection->commit();

            $this->setJsonResponse([
                'success' => true,
                'message' => $isAdd
                    ? 'Thêm tài khoản thành công.'
                    : 'Cập nhật tài khoản thành công.',
                'data' => [
                    'id' => $userId
                ]
            ]);
        } catch (\Throwable $e) {
            $connection->rollback();

            throw $e;
        }
    }

    public function getRoles(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Users');
        $this->Authorization->authorize($table, 'getUsers');

        $data = $this->fetchTable('Roles')->find()
            ->select(['id', 'name'])
            ->orderBy(['name' => 'ASC'])
            ->enableHydration(false)
            ->toArray();

        $this->setJsonResponse([
            'success' => true,
            'data' => $data
        ]);
    }

    /** Account identifiers can exceed the signed INT range used by catalog records. */
    private function requireUserId(mixed $id): int
    {
        if (!$this->isValidIntegerId($id, max: PHP_INT_MAX)) {
            throw new BadRequestException('ID tài khoản không hợp lệ.');
        }

        return (int)$id;
    }

    /** Account edits and password resets must respect delegated authority. */
    private function assertCanManageAccount(int $id): void
    {
        $permissionService = new PermissionService();
        if (!$permissionService->canManageAccount($this->currentUserId(), $id)) {
            throw new ForbiddenException('Bạn không có quyền thay đổi tài khoản này.');
        }
    }
}
