<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/history_filters', [
    'prefix' => 'EmployeeUsualAllowancesFilter',
    'gradeFilter' => false,
    'allowanceField' => 'usual_allowance_id',
    'statusFilter' => true,
]);
