<?php
declare(strict_types=1);

// Only the registered JSON actions opt into the API error contract.
return [
    'DemoCategories' => ['getDemoCategories', 'view', 'add', 'edit', 'delete'],
    'Ethnics' => ['getEthnics', 'view', 'add', 'edit', 'delete'],
    'Religions' => ['getReligions', 'view', 'add', 'edit', 'delete'],
    'Educations' => ['getEducations', 'view', 'add', 'edit', 'delete', 'getOptions'],
    'Graduations' => ['getGraduations', 'view', 'add', 'edit', 'delete'],
    'LaborTypes' => ['getLaborTypes', 'view', 'add', 'edit', 'delete'],
    'LaborForms' => ['getLaborForms', 'view', 'add', 'edit', 'delete', 'getOptions'],
    'ReasonResigns' => ['getReasonResigns', 'view', 'add', 'edit', 'delete'],
    'EmployeeLevels' => ['getEmployeeLevels', 'view', 'add', 'edit', 'delete'],
    'EmployeeGroups' => ['getEmployeeGroups', 'view', 'add', 'edit', 'delete'],
    'EmployeeTypes' => ['getEmployeeTypes', 'view', 'add', 'edit', 'delete'],
];
