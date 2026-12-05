<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PermissionService;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Exception\UnprocessableContentException;

class RolesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Roles');
        $this->Authorization->authorize($table, 'index');

        $permissionService = new PermissionService();
        $userId = $this->currentUserId();

        $rolePermissions = [
            'create' => $permissionService->hasPermission($userId, 'roles.create'),
            'update' => $permissionService->hasPermission($userId, 'roles.update'),
            'delete' => $permissionService->hasPermission($userId, 'roles.delete'),
            'permissions_view' => $permissionService->hasPermission($userId, 'permissions.view'),
            'assign' => $permissionService->hasPermission($userId, 'permissions.assign')
        ];

        $this->set(compact('rolePermissions'));

        $this->set('pageTitle', 'Quản lý vai trò');
        $this->set('pageDescription', 'Quản lý vai trò và phân quyền truy cập hệ thống');
        $this->set('breadcrumbs', [
            ['title' => 'Hệ thống'],
            ['title' => 'Vai trò']
        ]);
    }

    public function getRoles(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Roles');
        $this->Authorization->authorize($table, 'getRoles');

        $filters = $this->getStringQueryFilters(['code', 'name']);
        $status = $this->request->getQuery('is_active');
        $where = [];

        if ($filters['code'] !== '') {
            $where['Roles.code LIKE'] = '%' . $filters['code'] . '%';
        }

        if ($filters['name'] !== '') {
            $where['Roles.name LIKE'] = '%' . $filters['name'] . '%';
        }

        if ($status !== null && $status !== '') {
            $where['Roles.is_active'] = (int)$status;
        }

        $data = $table->find()
            ->select([
                'Roles.id',
                'Roles.code',
                'Roles.name',
                'Roles.description',
                'Roles.is_active',
                'Roles.created',
                'Roles.modified'
            ])
            ->where($where)
            ->orderBy(['Roles.id' => 'DESC'])
            ->enableHydration(false)
            ->toArray();

        $rolePermissionsTable = $this->fetchTable('RolePermissions');

        $counts = $rolePermissionsTable->find()
            ->select([
                'role_id',
                'total' => $rolePermissionsTable->find()->func()->count('*')
            ])
            ->groupBy(['role_id'])
            ->enableHydration(false)
            ->toArray();

        $permissionCounts = array_column($counts, 'total', 'role_id');

        foreach ($data as &$row) {
            $row['permission_count'] = (int)($permissionCounts[$row['id']] ?? 0);
            $row['created'] = $row['created']?->i18nFormat('dd/MM/yyyy HH:mm:ss');
            $row['modified'] = $row['modified']?->i18nFormat('dd/MM/yyyy HH:mm:ss');
        }

        unset($row);

        $this->setJsonResponse([
            'success' => true,
            'data' => $data
        ]);
    }

    public function view(int $id): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Roles');
        $this->Authorization->authorize($table, 'view');

        $role = $table->find()
            ->select([
                'id',
                'code',
                'name',
                'description',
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

        $this->setJsonResponse([
            'success' => true,
            'data' => $role
        ]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('Roles');
        $this->Authorization->authorize($table, 'add');

        $this->saveRole();
    }

    public function edit(int $id): void
    {
        $this->request->allowMethod(['put', 'patch']);

        $table = $this->fetchTable('Roles');
        $this->Authorization->authorize($table, 'edit');

        $this->saveRole($id);
    }

    private function saveRole(?int $id = null): void
    {
        $table = $this->fetchTable('Roles');

        $role = $id === null
            ? $table->newEmptyEntity()
            : $table->find()->where(['id' => $id])->first();

        if (!$role) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không tìm thấy vai trò.'
            ], 404);

            return;
        }

        $input = (array)$this->request->getData();

        $fields = [
            'code' => strtoupper(trim((string)($input['code'] ?? ''))),
            'name' => trim((string)($input['name'] ?? '')),
            'description' => trim((string)($input['description'] ?? '')),
            'is_active' => $input['is_active'] ?? 1
        ];

        if (!in_array((string)$fields['is_active'], ['0', '1'], true)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Trạng thái không hợp lệ.'
            ], 422);

            return;
        }

        $fields['is_active'] = (int)$fields['is_active'];

        if ($id !== null && $role->code === PermissionService::ADMIN_ROLE) {
            if (!(new PermissionService())->isAdministrator($this->currentUserId())) {
                throw new ForbiddenException('Bạn không có quyền thay đổi vai trò quản trị.');
            }
            if ($fields['code'] !== PermissionService::ADMIN_ROLE || $fields['is_active'] !== 1) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Không được đổi mã hoặc vô hiệu hóa ADMIN.'
                ], 422);

                return;
            }
        }

        if (
            $fields['code'] === PermissionService::ADMIN_ROLE
            && ($id === null || $role->code !== PermissionService::ADMIN_ROLE)
        ) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Vai trò ADMIN đã được dành riêng.'
            ], 422);

            return;
        }

        if ($id !== null && (int)$role->is_active !== $fields['is_active']) {
            $service = new PermissionService();
            if (!$service->canReplaceRolePermissions($this->currentUserId(), $id, $role->code, [])) {
                throw new ForbiddenException('Bạn không có quyền thay đổi trạng thái của vai trò này.');
            }
        }

        $role = $table->patchEntity($role, $fields);

        if (!$table->save($role)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ.',
                'errors' => $role->getErrors()
            ], 422);

            return;
        }

        $this->setJsonResponse([
            'success' => true,
            'message' => 'Lưu vai trò thành công.',
            'data' => [
                'id' => $role->id
            ]
        ]);
    }

    public function delete(int $id): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('Roles');
        $this->Authorization->authorize($table, 'delete');

        $role = $table->find()
            ->where(['id' => $id])
            ->first();

        if (!$role) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không tìm thấy vai trò.'
            ], 404);

            return;
        }

        if ($role->code === PermissionService::ADMIN_ROLE) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không được xóa ADMIN.'
            ], 422);

            return;
        }

        if ($this->fetchTable('UserRoles')->exists(['role_id' => $id])) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Vai trò đang được gán cho tài khoản.'
            ], 422);

            return;
        }

        $connection = $table->getConnection();
        $connection->begin();

        try {
            $rolePermissionsTable = $this->fetchTable('RolePermissions');
            $rolePermissionsTable->deleteAll(['role_id' => $id]);

            if (!$table->delete($role)) {
                throw new \RuntimeException('Không thể xóa vai trò.');
            }

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollback();
            throw $e;
        }

        $this->setJsonResponse([
            'success' => true,
            'message' => 'Đã xóa vai trò.'
        ]);
    }

    public function getPermissions(int $id): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Roles');
        $this->Authorization->authorize($table, 'getPermissions');

        if (!$table->exists(['id' => $id])) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không tìm thấy vai trò.'
            ], 404);

            return;
        }

        $permissions = $this->fetchTable('Permissions')->find()
            ->select([
                'id',
                'code',
                'name',
                'module'
            ])
            ->orderBy([
                'module' => 'ASC',
                'id' => 'ASC'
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
                'permissions' => $permissions,
                'assigned' => array_map('intval', $assigned)
            ]
        ]);
    }

    public function assignPermissions(int $id): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('Roles');
        $this->Authorization->authorize($table, 'assignPermissions');

        $role = $table->find()
            ->where(['id' => $id])
            ->first();

        if (!$role) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không tìm thấy vai trò.'
            ], 404);

            return;
        }

        if (!$role->is_active) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Không thể phân quyền cho vai trò ngừng hoạt động.',
            ], 422);

            return;
        }

        $ids = $this->request->getData('permission_ids');

        if (!is_array($ids)) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Danh sách quyền không hợp lệ.'
            ], 422);

            return;
        }

        $normalizedIds = [];

        foreach ($ids as $value) {
            if (!$this->isValidIntegerId($value, max: PHP_INT_MAX)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'ID quyền không hợp lệ.'
                ], 422);

                return;
            }

            $normalizedIds[] = (int)$value;
        }

        if (count($normalizedIds) !== count(array_unique($normalizedIds))) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Danh sách quyền bị trùng.'
            ], 422);

            return;
        }

        $ids = $normalizedIds;
        $permissionsTable = $this->fetchTable('Permissions');

        if (!empty($ids)) {
            $existingCount = $permissionsTable->find()
                ->where(['id IN' => $ids])
                ->count();

            if ($existingCount !== count($ids)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Có quyền không tồn tại.'
                ], 422);

                return;
            }
        }

        if ($role->code === PermissionService::ADMIN_ROLE) {
            $required = $permissionsTable->find()
                ->select(['id'])
                ->where([
                    'code IN' => PermissionService::ADMIN_REQUIRED_PERMISSIONS,
                ])
                ->enableHydration(false)
                ->all()
                ->extract('id')
                ->toList();

            if (array_diff(array_map('intval', $required), $ids)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Không được gỡ các quyền quản trị cốt lõi của ADMIN.'
                ], 422);

                return;
            }
        }

        $connection = $table->getConnection();
        $connection->begin();

        try {
            $lockedRole = $table->find()
                ->where(['id' => $id])
                ->epilog('FOR UPDATE')
                ->first();
            if (!$lockedRole) {
                throw new NotFoundException('Không tìm thấy vai trò.');
            }
            if (!$lockedRole->is_active) {
                throw new UnprocessableContentException('Vai trò đã ngừng hoạt động.');
            }
            $permissionService = new PermissionService();
            if (!$permissionService->canReplaceRolePermissions($this->currentUserId(), $id, $lockedRole->code, $ids)) {
                throw new ForbiddenException('Bạn không có quyền thực hiện thay đổi phân quyền này.');
            }

            $rolePermissionsTable = $this->fetchTable('RolePermissions');
            $rolePermissionsTable->deleteAll(['role_id' => $id]);

            foreach ($ids as $permissionId) {
                $entity = $rolePermissionsTable->newEntity([
                    'role_id' => $id,
                    'permission_id' => $permissionId,
                    'created' => date('Y-m-d H:i:s')
                ]);

                if (!$rolePermissionsTable->save($entity)) {
                    throw new \RuntimeException('Không thể lưu quyền.');
                }
            }

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollback();
            throw $e;
        }

        $this->setJsonResponse([
            'success' => true,
            'message' => 'Phân quyền thành công.'
        ]);
    }

}
