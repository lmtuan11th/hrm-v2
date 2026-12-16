<?php
declare(strict_types=1);

echo $this->element('AttendanceInputs/filters', [
    'employeeFilter' => false,
    'extra' => [
        'year' => ['Năm', 'text', 4],
        'country_id' => ['Quốc gia', 'reference', 'countries'],
    ],
]);
