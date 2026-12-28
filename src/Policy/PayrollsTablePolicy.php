<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class PayrollsTablePolicy extends BasePolicy
{
    /** Grant only the monthly payroll report and its filtered lookup. */
    public function canView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payrolls.view');
    }

    /** Stored details have a separate grant. */
    public function canDetail(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.detail');
    }

    /** Preview exposes inputs, formulas and calculated amounts. */
    public function canPreview(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.preview');
    }

    /** Initial creation requires the user to have access to preview. */
    public function canCalculate(IdentityInterface $identity, Table $table): bool
    {
        return $this->canPreview($identity, $table) && $this->check($identity, 'payrolls.calculate');
    }

    /** A draft replacement requires an explicit grant independent of creation. */
    public function canRecalculate(IdentityInterface $identity, Table $table): bool
    {
        return $this->canPreview($identity, $table) && $this->check($identity, 'payrolls.recalculate');
    }

    public function canApprove(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.approve');
    }

    public function canRevokeApproval(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.revoke_approval');
    }

    public function canLock(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.lock');
    }

    public function canUnlock(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.unlock');
    }

    public function canAudit(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.audit_view');
    }

    public function canSummaryView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_reports.summary_view');
    }

    public function canDetailView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_reports.detail_view');
    }

    public function canInsuranceView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_reports.insurance_view');
    }

    public function canTaxView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_reports.tax_view');
    }

    public function canPerformanceView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_reports.performance_view');
    }

    public function canUnlockedView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_reports.unlocked_view');
    }

    public function canReportExport(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_reports.export');
    }

    public function canPayslipsView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payslips.view');
    }

    public function canPreviewSlip(IdentityInterface $identity, Table $table): bool
    {
        return $this->canPayslipsView($identity, $table) && $this->check($identity, 'payslips.preview');
    }

    public function canPrintSlip(IdentityInterface $identity, Table $table): bool
    {
        return $this->canPayslipsView($identity, $table) && $this->check($identity, 'payslips.print');
    }

    /** Access outside the actor's department tree is opt-in. */
    public function canScopeAll(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payrolls.scope_all');
    }
}
