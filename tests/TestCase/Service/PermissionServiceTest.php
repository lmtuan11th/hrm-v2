<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\PermissionService;
use Cake\Database\Connection;
use Cake\ORM\Entity;
use Cake\ORM\Locator\TableLocator;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\ResultSet;
use Cake\ORM\Table;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PermissionServiceTest extends TestCase
{
    #[DataProvider('permissionDecisions')]
    public function testPermissionPrecedence(
        bool $active,
        bool $admin,
        ?bool $override,
        bool $roleGrant,
        bool $expected,
    ): void {
        $locator = new TableLocator();
        $users = $this->query();
        $users->expects(self::once())->method('first')->willReturn($active ? new Entity(['id' => 5]) : null);
        $locator->set('Users', $this->table('Users', $users));

        $roles = $this->query();
        $roleRows = $active ? [$admin ? new Entity(['role_id' => 1]) : null] : [];
        if ($active && !$admin && $override === null) {
            $roleRows[] = $roleGrant ? new Entity(['role_id' => 2]) : null;
        }
        $roles->expects(self::exactly(count($roleRows)))->method('first')->willReturnOnConsecutiveCalls(...$roleRows);
        $locator->set('UserRoles', $this->table('UserRoles', $roles));

        $overrides = $this->query();
        $overrides->expects(self::exactly((int)($active && !$admin)))->method('first')
            ->willReturn($override === null ? null : new Entity(['is_allowed' => $override]));
        $locator->set('UserPermissions', $this->table('UserPermissions', $overrides));

        $service = new PermissionService();
        $service->setTableLocator($locator);
        self::assertSame($expected, $service->hasPermission(5, 'catalog.view'));
    }

    public static function permissionDecisions(): iterable
    {
        yield 'inactive user' => [false, true, true, true, false];
        yield 'administrator' => [true, true, false, false, true];
        yield 'override deny wins' => [true, false, false, true, false];
        yield 'override allow wins' => [true, false, true, false, true];
        yield 'role fallback' => [true, false, null, true, true];
        yield 'default deny' => [true, false, null, false, false];
    }

    #[DataProvider('roleMembershipDecisions')]
    public function testRoleFallbackUsesAnyActiveMembership(int $grantingRoleActive, bool $expected): void
    {
        $locator = new TableLocator();
        $users = $this->query();
        $users->method('first')->willReturn(new Entity(['id' => 5]));
        $locator->set('Users', $this->table('Users', $users));
        $locator->set('UserPermissions', $this->table('UserPermissions', $this->query()));

        $roles = $this->createMock(SelectQuery::class);
        $roles->expects(self::exactly(4))->method('innerJoin')->willReturnSelf();
        $conditions = [];
        $roles->expects(self::exactly(2))->method('where')->willReturnCallback(
            static function (array $where) use ($roles, &$conditions): SelectQuery {
                $conditions = $where;

                return $roles;
            },
        );
        $roles->expects(self::exactly(2))->method('first')->willReturnCallback(
            static function () use (&$conditions, $grantingRoleActive): ?Entity {
                self::assertSame(5, $conditions['UserRoles.user_id']);
                self::assertSame(1, $conditions['Roles.is_active']);
                if (isset($conditions['Roles.code'])) {
                    self::assertSame('ADMIN', $conditions['Roles.code']);

                    return null;
                }

                $memberships = [
                    ['role_id' => 2, 'active' => 1, 'permission' => 'catalog.edit'],
                    ['role_id' => 3, 'active' => $grantingRoleActive, 'permission' => 'catalog.view'],
                ];
                self::assertSame('catalog.view', $conditions['Permissions.code']);
                foreach ($memberships as $membership) {
                    if ($membership['active'] === $conditions['Roles.is_active']
                        && $membership['permission'] === $conditions['Permissions.code']
                    ) {
                        return new Entity(['role_id' => $membership['role_id']]);
                    }
                }

                return null;
            },
        );
        $locator->set('UserRoles', $this->table('UserRoles', $roles));

        $service = new PermissionService();
        $service->setTableLocator($locator);
        self::assertSame($expected, $service->hasPermission(5, 'catalog.view'));
    }

    public static function roleMembershipDecisions(): iterable
    {
        yield 'one of two active roles grants the permission' => [1, true];
        yield 'inactive role is the only one granting the permission' => [0, false];
    }

    public function testDelegatedAdministratorCannotGrantPermissionsTheyDoNotHold(): void
    {
        $query = $this->query();
        $query->expects(self::once())->method('all')->willReturn(new ResultSet([
            ['code' => 'catalog.view'],
            ['code' => 'settings.edit'],
        ]));
        $locator = new TableLocator();
        $locator->set('Permissions', $this->table('Permissions', $query));

        $service = $this->createPartialMock(PermissionService::class, ['isAdministrator', 'hasPermission']);
        $service->method('isAdministrator')->willReturn(false);
        $service->method('hasPermission')->willReturnCallback(
            static fn(int $userId, string $code): bool => $code === 'catalog.view',
        );
        $service->setTableLocator($locator);

        self::assertFalse($service->canDelegatePermissions(5, [1, 2]));
        self::assertFalse($service->canReplaceRolePermissions(5, 1, PermissionService::ADMIN_ROLE, []));
    }

    public function testAccountManagementUsesEffectiveGrantsAfterOverrides(): void
    {
        $roles = $this->query();
        $roles->method('distinct')->willReturnSelf();
        $roles->method('innerJoinWith')->willReturnSelf();
        $roles->method('all')->willReturn(new ResultSet([['permission_id' => 1]]));
        $overrides = $this->query();
        $overrides->method('all')->willReturn(new ResultSet([
            ['permission_id' => 1, 'is_allowed' => false],
            ['permission_id' => 2, 'is_allowed' => true],
        ]));

        $locator = new TableLocator();
        $locator->set('RolePermissions', $this->table('RolePermissions', $roles));
        $locator->set('UserPermissions', $this->table('UserPermissions', $overrides));

        $service = $this->createPartialMock(
            PermissionService::class,
            ['isAdministrator', 'hasAdministratorRole', 'canDelegatePermissions'],
        );
        $service->method('isAdministrator')->willReturn(false);
        $service->method('hasAdministratorRole')->willReturn(false);
        $service->expects(self::once())->method('canDelegatePermissions')->with(5, [2])->willReturn(false);
        $service->setTableLocator($locator);

        self::assertFalse($service->canManageAccount(5, 6));
    }

    private function query(): SelectQuery
    {
        $query = $this->createMock(SelectQuery::class);
        $query->method('innerJoin')->willReturnSelf();
        $query->method('select')->willReturnSelf();
        $query->method('where')->willReturnSelf();

        return $query;
    }

    private function table(string $alias, SelectQuery $query): Table
    {
        $table = $this->getMockBuilder(Table::class)
            ->setConstructorArgs([['alias' => $alias, 'connection' => $this->createMock(Connection::class)]])
            ->onlyMethods(['find'])
            ->getMock();
        $table->method('find')->willReturn($query);

        return $table;
    }
}
