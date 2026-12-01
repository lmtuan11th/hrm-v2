<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PermissionService;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Exception\UnprocessableContentException;

class PermissionsController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Permissions');
        $this->Authorization->authorize($table, 'index');

        $service = new PermissionService();
        $canAssign = $service->hasPermission($this->currentUserId(), 'permissions.assign');

        $this->set(compact('canAssign'));
        $this->set('pageTitle', 'Phân quyền');
        $this->set('pageDescription', 'Quản lý quyền truy cập theo vai trò và tài khoản');
        $this->set('breadcrumbs', [
            ['title' => 'Hệ thống'],
            ['title' => 'Phân quyền']
        ]);
    }

    public function getRoles(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Permissions');
        $this->Authorization->authorize($table, 'getRoles');

        $params = $this->request->getQuery();
        $where = [];

        if (!empty($params['keyword'])) {
            $keyword = '%' . trim((string)$params['keyword']) . '%';
            $where['OR'] = [
                'Roles.code LIKE' => $keyword,
                'Roles.name LIKE' => $keyword
            ];
        }

        $rolesTable = $this->fetchTable('Roles');
        $roles = $rolesTable->find()
            ->select([
                'id',
                'code',
                'name',
                'description',
                'is_active'
            ])
            ->where($where)
            ->orderBy([
                'Roles.is_active' => 'DESC',
                'Roles.name' => 'ASC'
            ])
            ->enableHydration(false)
            ->toArray();

        $this->setJsonResponse([
            'success' => true,
            'data' => $roles
        ]);
    }

    public function getRolePermissions(int $id): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Permissions');
        $this->Authorization->authorize($table, 'getRolePermissions');

        $rolesTable = $this->fetchTable('Roles');
        $role = $rolesTable->find()
            ->select([
                'id',
                'code',
                'name',
                'is_active'
            ])
            ->where(['id' => $id])
            ->enableHydration(false)
            ->first();

        if (!$role) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không tìm thấy vai trò.'
            ], 404);

            return;
        }

        $permissions = $table->find()
            ->select([
                'id',
                'code',
                'name',
                'module'
            ])
            ->orderBy([
                'module' => 'ASC',
                'code' => 'ASC'
            ])
            ->enableHydration(false)
            ->toArray();

        $assigned = $this->fetchTable('RolePermissions')->find()
            ->select(['permission_id'])
            ->where(['role_id' => $id])
            ->enableHydration(false)
            ->all()
            ->extract('permission_id')
            ->toList();

        $this->setJsonResponse([
            'success' => true,
            'data' => [
                'role' => $role,
                'permissions' => $permissions,
                'assigned' => array_map('intval', $assigned)
            ]
        ]);
    }

    public function assignRolePermissions(int $id): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('Permissions');
        $this->Authorization->authorize($table, 'assignRolePermissions');

        $rolesTable = $this->fetchTable('Roles');
        $role = $rolesTable->find()
            ->where(['id' => $id])
            ->first();

        if (!$role) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không tìm thấy vai trò.'
            ], 404);

            return;
        }

        if (!(bool)$role->is_active) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không thể phân quyền cho vai trò ngừng hoạt động.'
            ], 422);

            return;
        }

        $input = $this->request->getData('permission_ids');

        if (!is_array($input)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Danh sách quyền không hợp lệ.'
            ], 422);

            return;
        }

        $ids = [];

        foreach ($input as $value) {
            if (!$this->isValidIntegerId($value, max: PHP_INT_MAX)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'ID quyền không hợp lệ.'
                ], 422);

                return;
            }

            $ids[] = (int)$value;
        }

        $ids = array_values(array_unique($ids));

        if (!empty($ids)) {
            // Chunk để tránh câu truy vấn IN quá lớn.
            $found = 0;

            foreach (array_chunk($ids, 500) as $chunk) {
                $found += $table->find()
                    ->where(['id IN' => $chunk])
                    ->count();
            }

            if ($found !== count($ids)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Có quyền không tồn tại trong hệ thống.'
                ], 422);

                return;
            }
        }

        if ($role->code === PermissionService::ADMIN_ROLE) {
            $requiredIds = $table->find()
                ->select(['id'])
                ->where(['code IN' => PermissionService::ADMIN_REQUIRED_PERMISSIONS])
                ->enableHydration(false)
                ->all()
                ->extract('id')
                ->toList();

            if (array_diff(array_map('intval', $requiredIds), $ids)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Không được bỏ các quyền quản trị cốt lõi của ADMIN.'
                ], 422);

                return;
            }
        }

        $rolePermissionsTable = $this->fetchTable('RolePermissions');
        $connection = $rolePermissionsTable->getConnection();
        $connection->begin();

        try {
            // Khóa vai trò trong transaction để tránh hai lượt lưu đồng thời.
            $lockedRole = $rolesTable->find()
                ->where(['id' => $id])
                ->epilog('FOR UPDATE')
                ->first();

            if (!$lockedRole) {
                throw new NotFoundException('Vai trò không còn tồn tại.');
            }
            if (!$lockedRole->is_active) {
                throw new UnprocessableContentException('Vai trò đã ngừng hoạt động.');
            }
            $permissionService = new PermissionService();
            if (!$permissionService->canReplaceRolePermissions($this->currentUserId(), $id, $lockedRole->code, $ids)) {
                throw new ForbiddenException('Bạn không có quyền thực hiện thay đổi phân quyền này.');
            }

            $rolePermissionsTable->deleteAll(['role_id' => $id]);

            foreach ($ids as $permissionId) {
                $entity = $rolePermissionsTable->newEmptyEntity();
                $entity->set('role_id', $id);
                $entity->set('permission_id', $permissionId);
                $entity->set('created', new \Cake\I18n\DateTime());

                if (!$rolePermissionsTable->save($entity)) {
                    throw new \RuntimeException('Không thể lưu quyền: ' . json_encode($entity->getErrors(), JSON_UNESCAPED_UNICODE));
                }
            }

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollback();
            throw $e;
        }

        // Nếu PermissionService cache quyền, phải làm mới cache liên quan sau khi commit.
        $this->setJsonResponse([
            'success' => true,
            'message' => 'Lưu phân quyền thành công.'
        ]);
    }

    /** Danh sách tài khoản để phân quyền ngoại lệ. */
    public function getUsers(): void
    {
        $this->request->allowMethod(['get']);

        $this->Authorization->authorize($this->fetchTable('Permissions'), 'getUsers');

        $keyword = trim((string)$this->request->getQuery('keyword', ''));
        $usersTable = $this->fetchTable('Users');
        $query = $usersTable->find()
            ->select(['id', 'username']);

        // Đổi username theo tên cột đăng nhập thực tế nếu dự án sử dụng email/code.
        if ($keyword !== '') {
            $query->where([
                'Users.username LIKE' => '%' . $keyword . '%'
            ]);
        }

        $users = $query
            ->orderBy(['Users.username' => 'ASC'])
            ->limit(100)
            ->enableHydration(false)
            ->toArray();

        $this->setJsonResponse([
            'success' => true,
            'data' => $users
        ]);
    }

    /** Quyền Role và ngoại lệ riêng của User. */
    public function getUserPermissions(int $id): void
    {
        $this->request->allowMethod(['get']);

        $this->Authorization->authorize($this->fetchTable('Permissions'), 'getUserPermissions');

        $usersTable = $this->fetchTable('Users');
        $user = $usersTable->find()
            ->select(['id', 'username'])
            ->where(['Users.id' => $id])
            ->enableHydration(false)
            ->first();

        if (!$user) {
            $this->setJsonResponse(['success' => false, 'message' => 'Không tìm thấy tài khoản.'], 404);
            return;
        }

        $permissionsTable = $this->fetchTable('Permissions');
        $permissions = $permissionsTable->find()
            ->select(['id', 'code', 'name', 'module'])
            ->orderBy(['module' => 'ASC', 'code' => 'ASC'])
            ->enableHydration(false)
            ->toArray();

        $userRoles = $this->fetchTable('UserRoles')->find()
            ->select(['UserRoles.role_id'])
            ->innerJoinWith('Roles', static fn($query) => $query->where(['Roles.is_active' => true]))
            ->where(['UserRoles.user_id' => $id])
            ->enableHydration(false)
            ->all()
            ->extract('role_id')
            ->toList();

        $roleIds = array_map('intval', $userRoles);
        $rolePermissionIds = [];

        if ($roleIds) {
            $rolePermissionIds = $this->fetchTable('RolePermissions')->find()
                ->select(['permission_id'])
                ->where(['role_id IN' => $roleIds])
                ->enableHydration(false)
                ->all()
                ->extract('permission_id')
                ->toList();
        }

        $overrides = $this->fetchTable('UserPermissions')->find()
            ->select(['permission_id', 'is_allowed'])
            ->where(['user_id' => $id])
            ->enableHydration(false)
            ->toArray();

        $overrideMap = [];
        foreach ($overrides as $row) {
            $overrideMap[(int)$row['permission_id']] = (bool)$row['is_allowed'];
        }

        $this->setJsonResponse([
            'success' => true,
            'data' => [
                'user' => $user,
                'permissions' => $permissions,
                'role_assigned' => array_values(array_unique(array_map('intval', $rolePermissionIds))),
                'overrides' => $overrideMap
            ]
        ]);
    }

    /** PUT: Ghi đè quyền riêng; không có trong overrides nghĩa là kế thừa Role. */
    public function assignUserPermissions(int $id): void
    {
        $this->request->allowMethod(['put']);
        $permissionsTable = $this->fetchTable('Permissions');
        $this->Authorization->authorize($permissionsTable, 'assignUserPermissions');

        if (!$this->fetchTable('Users')->exists(['id' => $id])) {
            $this->setJsonResponse(['success' => false, 'message' => 'Không tìm thấy tài khoản.'], 404);
            return;
        }

        $input = $this->request->getData('overrides');
        if (!is_array($input)) {
            $this->setJsonResponse(['success' => false, 'message' => 'Dữ liệu phân quyền không hợp lệ.'], 422);
            return;
        }

        $map = [];
        foreach ($input as $row) {
            if (!is_array($row)) {
                $this->setJsonResponse(['success' => false, 'message' => 'Dòng phân quyền không hợp lệ.'], 422);
                return;
            }

            $permissionId = $row['permission_id'] ?? null;
            $allowed = $row['is_allowed'] ?? null;

            if (
                !$this->isValidIntegerId($permissionId, max: PHP_INT_MAX)
                || !in_array($allowed, [0, 1, '0', '1', false, true], true)
            ) {
                $this->setJsonResponse(['success' => false, 'message' => 'ID hoặc trạng thái quyền không hợp lệ.'], 422);
                return;
            }

            $map[(int)$permissionId] = (int)(bool)$allowed;
        }

        $ids = array_keys($map);
        $found = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $found += $permissionsTable->find()->where(['id IN' => $chunk])->count();
        }

        if ($found !== count($ids)) {
            $this->setJsonResponse(['success' => false, 'message' => 'Có quyền không tồn tại.'], 422);
            return;
        }

        // Không cho phép chỉnh ngoại lệ trên chính tài khoản đang thực hiện.
        // Tránh tự cấp quyền quản trị hoặc tự khóa tài khoản quản trị.
        if ($id === $this->currentUserId()) {
            $this->setJsonResponse(['success' => false, 'message' => 'Không thể chỉnh quyền riêng của chính tài khoản đang đăng nhập.'], 403);
            return;
        }

        $table = $this->fetchTable('UserPermissions');
        $connection = $table->getConnection();
        $connection->begin();

        try {
            // Serialize các lượt lưu đồng thời cho cùng một User.
            $lockedUser = $this->fetchTable('Users')->find()
                ->where(['Users.id' => $id])
                ->epilog('FOR UPDATE')
                ->first();

            if (!$lockedUser) {
                throw new NotFoundException('Tài khoản không còn tồn tại.');
            }

            $permissionService = new PermissionService();
            if ($permissionService->hasAdministratorRole($id)) {
                throw new ForbiddenException('Không được ghi đè quyền riêng của tài khoản quản trị.');
            }

            $current = $table->find()
                ->select(['permission_id', 'is_allowed'])
                ->where(['user_id' => $id])
                ->all()
                ->combine('permission_id', 'is_allowed')
                ->map(static fn($allowed): int => (int)$allowed)
                ->toArray();
            $changedIds = array_keys(array_diff_assoc($current, $map) + array_diff_assoc($map, $current));
            if (!$permissionService->canDelegatePermissions($this->currentUserId(), $changedIds)) {
                throw new ForbiddenException('Bạn không có quyền thực hiện thay đổi phân quyền này.');
            }

            $table->deleteAll(['user_id' => $id]);

            foreach ($map as $permissionId => $allowed) {
                $entity = $table->newEmptyEntity();
                $entity->set('user_id', $id);
                $entity->set('permission_id', $permissionId);
                $entity->set('is_allowed', $allowed);
                $entity->set('created', new \Cake\I18n\DateTime());

                if (!$table->save($entity)) {
                    throw new \RuntimeException('Lỗi lưu phân quyền: ' . json_encode($entity->getErrors(), JSON_UNESCAPED_UNICODE));
                }
            }

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollback();
            throw $e;
        }

        // Nếu PermissionService có cache, cần invalidation sau commit.
        $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu quyền riêng của tài khoản.']);
    }
}
