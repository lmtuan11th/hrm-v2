<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class WorkdaysTablePolicy extends BasePolicy
{
    /** Organization-wide report access is independent of operational permissions. */
    public function canViewLateEarly(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.attendance_late_early.view');
    }

    /** A download requires both grants. */
    public function canExportLateEarly(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewLateEarly($identity, $table)
            && $this->check($identity, 'reports.attendance_late_early.export');
    }

    /** Read access covers the full organization. */
    public function canViewInOut(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.attendance_in_out.view');
    }

    /** An export-only grant cannot reveal workdays. */
    public function canExportInOut(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewInOut($identity, $table)
            && $this->check($identity, 'reports.attendance_in_out.export');
    }

    /** The workday screen shares its read permission with the data endpoint. */
    public function canIndex(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table);
    }

    /** Access to operational workdays remains tied to attendance calculation. */
    public function canView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'attendances.calculate');
    }

    /** Analysis uses the existing operational permission. */
    public function canAnalyse(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table);
    }
}
