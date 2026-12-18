<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class AttendanceLogsTablePolicy extends CrudTablePolicy
{
    /** Use the catalog prefix shared by the menu and CRUD actions. */
    protected function getPermissionPrefix(): string
    {
        return 'attendance_logs';
    }

    /** Import requires both visibility and a separate sync permission. */
    public function canSyncAttendanceLog(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'attendance_logs.sync');
    }
}
