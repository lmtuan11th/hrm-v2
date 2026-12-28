<?php
declare(strict_types=1);

namespace App\Controller;

class PayrollPoliciesController extends AppController
{
    use PayrollSetupActionsTrait;
    use PayrollConfirmationActionsTrait;

    private const MODEL = 'PayrollPolicies';
    private const TITLE = 'Chính sách bảo hiểm và thuế';
    private const LABEL = 'chính sách';

    /** Return active payroll groups for the policy editor. */
    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $this->setJsonResponse(['success' => true, 'data' => $table->referenceOptions()]);
    }
}
