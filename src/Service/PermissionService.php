<?php

declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

class PermissionService
{
    use LocatorAwareTrait;

    public const ADMIN_ROLE = 'ADMIN';
    public const ADMIN_REQUIRED_PERMISSIONS = ['roles.view', 'roles.update', 'permissions.view', 'permissions.assign'];

    /**
     * Kiểm tra quyền truy cập của User.
     *
     * Thứ tự ưu tiên:
     * 1. User phải đang hoạt động.
     * 2. ADMIN có toàn quyền.
     * 3. Quyền riêng User (Allow / Deny).
     * 4. Quyền kế thừa từ Role.
     * 5. Mặc định từ chối.
     */
    public function hasPermission(int $userId, string $permissionCode): bool
    {
        $permissionCode = trim($permissionCode);

        if ($userId <= 0 || $permissionCode === '') {
            return false;
        }

        if (!$this->isActiveUser($userId)) {
            return false;
        }

        if ($this->hasAdministratorRole($userId)) {
            return true;
        }

        $userPermission = $this->getUserPermission(
            $userId,
            $permissionCode
        );

        if ($userPermission !== null) {
            return $userPermission;
        }

        return $this->hasRolePermission(
            $userId,
            $permissionCode
        );
    }

    /** Portal access must be granted explicitly, including for administrators. */
    public function hasPortalAccess(int $userId): bool
    {
        return $this->hasPortalPermission($userId, 'portal.access');
    }

    public function hasPortalPermission(int $userId, string $code): bool
    {
        if (!str_starts_with($code, 'portal.') || !$this->isActiveUser($userId)) {
            return false;
        }

        return $this->getUserPermission($userId, $code)
            ?? $this->hasRolePermission($userId, $code, excludeAdmin: true);
    }

    /** A workspace switch requires an effective non-portal grant. */
    public function hasAdministrationAccess(int $userId): bool
    {
        if (!$this->isActiveUser($userId)) {
            return false;
        }
        if ($this->hasAdministratorRole($userId)) {
            return true;
        }
        $overrides = $this->fetchTable('UserPermissions')->find()
            ->innerJoin(['P' => 'permissions'], 'P.id = UserPermissions.permission_id')
            ->where(['UserPermissions.user_id' => $userId, 'P.code NOT LIKE' => 'portal.%'])
            ->select(['permission_id', 'is_allowed'])->disableHydration()->all()
            ->combine('permission_id', 'is_allowed')->toArray();
        if (array_filter($overrides)) {
            return true;
        }
        $query = $this->fetchTable('UserRoles')->find()
            ->innerJoin(['R' => 'roles'], 'R.id = UserRoles.role_id')
            ->innerJoin(['RP' => 'role_permissions'], 'RP.role_id = R.id')
            ->innerJoin(['P' => 'permissions'], 'P.id = RP.permission_id')
            ->where(['UserRoles.user_id' => $userId, 'R.is_active' => 1, 'P.code NOT LIKE' => 'portal.%']);
        if ($overrides) {
            $query->where(['P.id NOT IN' => array_keys($overrides)]);
        }

        return $query->first() !== null;
    }

    /**
     * Kiểm tra tài khoản đang hoạt động.
     */
    private function isActiveUser(int $userId): bool
    {
        $usersTable = $this->fetchTable('Users');

        return $usersTable->find()
            ->where([
                'Users.id' => $userId,
                'Users.is_active' => 1
            ])
            ->first() !== null;
    }

    /**
     * Kiểm tra User thuộc vai trò ADMIN đang hoạt động.
     */
    public function hasAdministratorRole(int $userId): bool
    {
        $userRolesTable = $this->fetchTable('UserRoles');

        return $userRolesTable->find()
            ->innerJoin(
                ['Roles' => 'roles'],
                ['Roles.id = UserRoles.role_id']
            )
            ->where([
                'UserRoles.user_id' => $userId,
                'Roles.code' => self::ADMIN_ROLE,
                'Roles.is_active' => 1
            ])
            ->first() !== null;
    }

    /** The reserved role grants administration only while the account is active. */
    public function isAdministrator(int $userId): bool
    {
        return $userId > 0 && $this->isActiveUser($userId) && $this->hasAdministratorRole($userId);
    }

    /**
     * Delegated administrators can only change grants that they hold themselves.
     *
     * @param array<int> $permissionIds
     */
    public function canDelegatePermissions(int $userId, array $permissionIds): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $permissionIds = array_values(array_unique($permissionIds));
        if ($permissionIds === [] || $this->isAdministrator($userId)) {
            return true;
        }

        foreach (array_chunk($permissionIds, 500) as $ids) {
            $codes = $this->fetchTable('Permissions')->find()
                ->select(['code'])
                ->where(['id IN' => $ids])
                ->all()
                ->extract('code')
                ->toList();

            if (count($codes) !== count($ids)) {
                return false;
            }

            foreach ($codes as $code) {
                if (!$this->hasPermission($userId, $code)) {
                    return false;
                }
            }
        }

        return true;
    }

    /** @param array<int> $ids */
    public function canReplaceRolePermissions(int $userId, int $roleId, string $roleCode, array $ids): bool
    {
        if ($this->isAdministrator($userId)) {
            return true;
        }
        if ($roleCode === self::ADMIN_ROLE) {
            return false;
        }

        $current = $this->fetchTable('RolePermissions')->find()
            ->select(['permission_id'])
            ->where(['role_id' => $roleId])
            ->all()
            ->extract('permission_id')
            ->toList();

        return $this->canDelegatePermissions($userId, [
            ...array_diff($ids, $current),
            ...array_diff($current, $ids),
        ]);
    }

    /** Prevent delegated operators from taking control of a higher-privilege account. */
    public function canManageAccount(int $actorId, int $targetId): bool
    {
        if ($actorId <= 0 || $targetId <= 0) {
            return false;
        }
        if ($this->isAdministrator($actorId)) {
            return true;
        }
        if ($this->hasAdministratorRole($targetId)) {
            return false;
        }

        $rolePermissions = $this->fetchTable('RolePermissions')->find()
            ->select(['RolePermissions.permission_id'])
            ->distinct(['RolePermissions.permission_id'])
            ->innerJoinWith('Roles', static fn($query) => $query->where(['Roles.is_active' => true]))
            ->innerJoin(['UserRoles' => 'user_roles'], ['UserRoles.role_id = RolePermissions.role_id'])
            ->where(['UserRoles.user_id' => $targetId])
            ->all()
            ->extract('permission_id')
            ->toList();
        $overrides = $this->fetchTable('UserPermissions')->find()
            ->select(['permission_id', 'is_allowed'])
            ->where(['user_id' => $targetId])
            ->all()
            ->combine('permission_id', 'is_allowed')
            ->toArray();

        return $this->canDelegatePermissions($actorId, [
            ...array_diff($rolePermissions, array_keys($overrides)),
            ...array_keys(array_filter($overrides)),
        ]);
    }

    /**
     * Lấy quyền riêng của User.
     *
     * null  : Kế thừa quyền từ Role.
     * true  : Cho phép.
     * false : Từ chối.
     */
    private function getUserPermission(
        int $userId,
        string $permissionCode
    ): ?bool {
        $userPermissionsTable = $this->fetchTable('UserPermissions');

        $permission = $userPermissionsTable->find()
            ->select([
                'UserPermissions.is_allowed'
            ])
            ->innerJoin(
                ['Permissions' => 'permissions'],
                ['Permissions.id = UserPermissions.permission_id']
            )
            ->where([
                'UserPermissions.user_id' => $userId,
                'Permissions.code' => $permissionCode
            ])
            ->first();

        if ($permission === null) {
            return null;
        }

        return (bool)$permission->is_allowed;
    }

    /**
     * Kiểm tra quyền được kế thừa từ Role.
     */
    private function hasRolePermission(
        int $userId,
        string $permissionCode,
        bool $excludeAdmin = false,
    ): bool {
        $userRolesTable = $this->fetchTable('UserRoles');

        return $userRolesTable->find()
            ->innerJoin(
                ['Roles' => 'roles'],
                ['Roles.id = UserRoles.role_id']
            )
            ->innerJoin(
                ['RolePermissions' => 'role_permissions'],
                ['RolePermissions.role_id = Roles.id']
            )
            ->innerJoin(
                ['Permissions' => 'permissions'],
                ['Permissions.id = RolePermissions.permission_id']
            )
            ->where([
                'UserRoles.user_id' => $userId,
                'Roles.is_active' => 1,
                'Permissions.code' => $permissionCode,
                ...($excludeAdmin ? ['Roles.code !=' => self::ADMIN_ROLE] : []),
            ])
            ->first() !== null;
    }
}
