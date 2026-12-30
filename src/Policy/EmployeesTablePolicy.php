<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class EmployeesTablePolicy extends CrudTablePolicy
{
    public function canExport(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'employees.export');
    }

    public function canViewProbation(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.probation.view');
    }

    public function canExportProbation(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewProbation($identity, $table) && $this->check($identity, 'reports.probation.export');
    }

    public function canViewBirthdays(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.birthdays.view');
    }

    public function canExportBirthdays(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewBirthdays($identity, $table) && $this->check($identity, 'reports.birthdays.export');
    }

    public function canViewSeniority(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.seniority.view');
    }

    public function canExportSeniority(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewSeniority($identity, $table) && $this->check($identity, 'reports.seniority.export');
    }

    public function canViewResignations(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.resignations.view');
    }

    public function canExportResignations(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewResignations($identity, $table) && $this->check($identity, 'reports.resignations.export');
    }

    public function canViewProbationContractExpiry(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.probation_contract_expiry.view');
    }

    public function canExportProbationContractExpiry(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewProbationContractExpiry($identity, $table) && $this->check($identity, 'reports.probation_contract_expiry.export');
    }

    public function canViewContractExpiry(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.contract_expiry.view');
    }

    public function canExportContractExpiry(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewContractExpiry($identity, $table) && $this->check($identity, 'reports.contract_expiry.export');
    }

    public function canViewEmployeeMovements(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.employee_movements.view');
    }

    public function canExportEmployeeMovements(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewEmployeeMovements($identity, $table) && $this->check($identity, 'reports.employee_movements.export');
    }

    public function canViewWorkforceStructure(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.workforce_structure.view');
    }

    public function canExportWorkforceStructure(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewWorkforceStructure($identity, $table) && $this->check($identity, 'reports.workforce_structure.export');
    }

    public function canViewWorkHistories(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'reports.work_histories.view');
    }

    public function canExportWorkHistories(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewWorkHistories($identity, $table) && $this->check($identity, 'reports.work_histories.export');
    }

    protected function getPermissionPrefix(): string
    {
        return 'employees';
    }
}
