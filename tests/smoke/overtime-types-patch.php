<?php
declare(strict_types=1);

use App\Model\Entity\OvertimeType;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Test\Support\AttendanceFixture;

if (PHP_SAPI !== 'cli') {
    throw new RuntimeException('Run this isolated marshalling check from the CLI.');
}

require dirname(__DIR__) . '/bootstrap.php';

[$db, $tables] = AttendanceFixture::environment();
$table = $tables->get('OvertimeTypes');
$db->insert('overtime_types', [
    'id' => 1,
    'code' => 'OLD',
    'overtime_type_name' => 'Legacy',
    'overtime_type' => 'Workday',
    'overtime_rate' => '1.5000',
]);

// Keep the first patch cold. Loading the enums or validator beforehand can hide the native crash.
$patch = static function (array $data, ?int $id = null) use ($table, $db): OvertimeType {
    $input = Rules::normalize(array_intersect_key($data, OvertimeType::WRITE_FIELDS));

    return Rules::write($db, static function () use ($table, $input, $id): OvertimeType {
        $row = $id === null ? $table->newEmptyEntity() : $table->find('visible')->where(['id' => $id])->firstOrFail();
        $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);

        return $row;
    });
};

$row = $patch(['payment_type' => 'Compensation'], 1);
if ($row->hasErrors() || $row->payment_type !== 'Compensation' || $row->overtime_type !== 'Workday') {
    throw new RuntimeException('Partial update failed or overwrote the existing code.');
}

$allowedCodes = [
    'payment_type' => ['Cash', 'Compensation', 'CashAndCompensation'],
    'overtime_type' => ['OTNormal', 'OTWeekend', 'OTHoliday', 'OTNormalNight', 'OTWeekendNight', 'OTHolidayNight'],
];
foreach ($allowedCodes as $field => $codes) {
    foreach ([...$codes, null, ''] as $code) {
        $row = $patch([$field => $code], 1);
        if ($row->hasErrors() || $row->get($field) !== ($code === '' ? null : $code)) {
            throw new RuntimeException("Unexpected marshalled value for $field.");
        }
    }
    foreach (['unknown', strtolower($codes[0]), [$codes[0]]] as $invalid) {
        if (!isset($patch([$field => $invalid], 1)->getError($field)['inList'])) {
            throw new RuntimeException("Missing validation error for $field.");
        }
    }
}

$input = [
    'code' => ' NEW ',
    'overtime_type_name' => 'Test',
    'overtime_type' => 'OTNormal',
    'payment_type' => 'Compensation',
    'overtime_rate' => '1',
    'compensatory_rate' => '2',
    'cash_rate' => '0',
    'tax_rate' => '',
    'description' => null,
    'is_deleted' => 1,
];
$row = $patch($input);
if (
    $row->hasErrors() || $row->code !== 'NEW' || $row->overtime_type !== 'OTNormal'
    || $row->payment_type !== 'Compensation' || (float)$row->compensatory_rate !== 2.0
    || $row->tax_rate !== null || $row->isDirty('is_deleted')
) {
    throw new RuntimeException('Full create failed during marshalling.');
}
echo "OvertimeTypes patchEntity OK\n";
