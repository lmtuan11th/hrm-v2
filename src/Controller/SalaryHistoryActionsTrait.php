<?php
declare(strict_types=1);

namespace App\Controller;

/** Reference endpoints for employee salary histories only. */
trait SalaryHistoryActionsTrait
{
    /** Load active references and the allowed organization tree. */
    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $this->setJsonResponse(['success' => true, 'data' => $table->referenceOptions()]);
    }

    /** Supply bounded employee choices to the shared lookup widget. */
    public function employeeLookup(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $keyword = $this->getStringQueryFilters(['keyword'], 100)['keyword'];
        $this->setJsonResponse(['success' => true, 'data' => $table->employeeOptions($keyword)]);
    }
}
