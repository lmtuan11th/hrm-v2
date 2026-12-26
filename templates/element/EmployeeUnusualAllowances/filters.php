<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/history_filters', [
    'prefix' => 'EmployeeUnusualAllowancesFilter',
    'gradeFilter' => false,
    'allowanceField' => 'unusual_allowance_id',
]);
