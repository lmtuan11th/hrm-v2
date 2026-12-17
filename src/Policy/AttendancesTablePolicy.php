<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class AttendancesTablePolicy extends CrudTablePolicy
{
    /** Separate, organization-wide reporting permission. */
    public function canViewTimesheet(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.attendance_timesheet.view');
    }

    /** An export-only grant never implies permission to view. */
    public function canExportTimesheet(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewTimesheet($identity, $table)
            && $this->check($identity, 'reports.attendance_timesheet.export');
    }

    protected function getPermissionPrefix(): string
    {
        return 'attendances';
    }

    public function canCalculate(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'attendances.calculate');
    }
}
