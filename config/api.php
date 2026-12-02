<?php
declare(strict_types=1);

// Only the registered JSON actions opt into the API error contract.
return [
    'DemoCategories' => ['getDemoCategories', 'view', 'add', 'edit', 'delete'],
    'Ethnics' => ['getEthnics', 'view', 'add', 'edit', 'delete'],
];
