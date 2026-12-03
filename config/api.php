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
    'JobTitles' => ['getJobTitles', 'view', 'add', 'edit', 'delete', 'getOptions'],
    'Positions' => ['getPositions', 'view', 'add', 'edit', 'delete', 'getOptions'],
    'Regions' => ['getRegions', 'view', 'add', 'edit', 'delete'],
    'RewardTypes' => ['getRewardTypes', 'view', 'add', 'edit', 'delete'],
    'DisciplineTypes' => ['getDisciplineTypes', 'view', 'add', 'edit', 'delete'],
    'FaultTypes' => ['getFaultTypes', 'view', 'add', 'edit', 'delete'],
    'ContractTypes' => ['getContractTypes', 'view', 'add', 'edit', 'delete', 'getOptions'],
    'AppContractTypes' => ['getAppContractTypes', 'view', 'add', 'edit', 'delete'],
    'OrgStructures' => ['getTree', 'getOptions', 'view', 'add', 'edit', 'delete'],
    'Employees' => ['getList', 'getOptions', 'lookup', 'view', 'saveNew', 'saveExisting', 'delete'],
    'EmployeeQualifications' => ['getList', 'view', 'add', 'edit', 'delete', 'getOptions'],
    'EmployeeCertificates' => ['getList', 'view', 'add', 'edit', 'delete'],
    'EmployeeBankAccounts' => ['getList', 'view', 'add', 'edit', 'delete', 'getOptions'],
    'EmployeeDocumentRequests' => ['getList', 'view', 'add', 'edit', 'delete', 'getOptions'],
    'Rewards' => ['getList', 'getOptions', 'view', 'add', 'edit', 'delete', 'download'],
    'Disciplines' => ['getList', 'getOptions', 'view', 'add', 'edit', 'delete', 'download'],
];
