<?php
declare(strict_types=1);

namespace App\Service\Portal;

use App\Model\Entity\PortalAccess;
use App\Model\Table\EmployeesTable;
use App\Service\PermissionService;
use Cake\ORM\Locator\LocatorAwareTrait;

final class PortalIdentity
{
    use LocatorAwareTrait;

    /** Only the authenticated account ID is used. A stale session link has no authority. */
    public function resolve(int $userId): PortalAccess
    {
        if ($userId <= 0 || !$this->fetchTable('Users')->getSchema()->hasColumn('employee_id')) {
            return new PortalAccess($userId, null, null);
        }
        $today = date('Y-m-d');
        $query = $this->fetchTable('Employees')->find('visible')->useWriteRole()
            ->innerJoin(['Actor' => 'users'], 'Actor.employee_id = Employees.id')
            ->where([
                'Actor.id' => $userId,
                'Actor.is_active' => 1,
                'Employees.id >' => 0,
                'Employees.id <=' => EmployeesTable::MAX_ID,
                'Employees.date_employment >=' => '1000-01-01',
                'Employees.date_employment <=' => $today . ' 23:59:59',
                'OR' => ['Employees.date_quit IS' => null, 'Employees.date_quit >' => $today . ' 23:59:59'],
            ])
            ->select(['id', 'code', 'employee_name', 'picture'])->enableHydration(false);
        foreach (['OrgStructures', 'JobTitles', 'Positions'] as $alias) {
            $association = $this->fetchTable('Employees')->getAssociation($alias);
            $target = $association->getTarget();
            $field = $target->getDisplayField();
            $query->leftJoin([$alias => $target->getTable()], [
                "$alias.id = Employees." . $association->getForeignKey(),
                'OR' => ["$alias.is_deleted" => 0, "$alias.is_deleted IS" => null],
            ])->select([$field => "$alias.$field"]);
        }

        $employee = $query->first();
        if ($employee === null) {
            return new PortalAccess($userId, null, null);
        }
        $employeeId = (int)$employee['id'];
        unset($employee['id']);
        $picture = ltrim((string)$employee['picture'], '/');
        $employee['avatar'] = preg_match('~^(?:img|uploads)/[a-z0-9/_-]+\.(?:jpe?g|png|webp|gif)$~iD', $picture)
            && is_file(WWW_ROOT . $picture) ? $picture : null;
        unset($employee['picture']);

        return new PortalAccess($userId, $employeeId, $employee);
    }

    public function portalOnly(int $userId): bool
    {
        if (!$this->fetchTable('Users')->getSchema()->hasColumn('employee_id')) {
            return false;
        }
        $permissions = new PermissionService();

        return $permissions->hasPortalAccess($userId) && !$permissions->hasAdministrationAccess($userId);
    }
}
