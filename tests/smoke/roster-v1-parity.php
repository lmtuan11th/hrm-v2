<?php
declare(strict_types=1);

use App\Service\AttendanceLegacyRoster;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$sourceRoot = $argv[1] ?? dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'hrm';
$source = $sourceRoot . '/src/Service/AttendanceLegacyRoster.php';
if (!is_file($source)) {
    fwrite(STDERR, "Provide the HRM V1 checkout path.\n");
    exit(2);
}
require $source;

$resolver = new AttendanceLegacyRoster();
$daily = [
    'roster_type' => 'Daily',
    'date_start' => '2025-01-06 00:00:00',
    'date_end' => '2025-01-13 00:00:00',
    'mon_shift_id' => 11,
    'status' => '0',
];
$switch = array_replace($daily, ['roster_type' => 'Switch', 'mon_shift_id' => 12]);
$off = array_replace($daily, ['roster_type' => 'Off', 'mon_shift_id' => null]);
$parent = ['org_structure_id' => 21, 'date_effective' => '2025-01-01 00:00:00', 'mon_shift_id1' => 23, 'mon_shift_id2' => 24];
$child = array_replace($parent, ['org_structure_id' => 22, 'mon_shift_id1' => 25, 'mon_shift_id2' => 26]);
$moved = array_replace($child, ['org_structure_id' => 29, 'mon_shift_id1' => 27, 'mon_shift_id2' => 28]);
$newChild = array_replace($child, ['date_effective' => '2025-01-13 00:00:01', 'mon_shift_id1' => 31, 'mon_shift_id2' => 32]);
$history = ['org_structure_id' => 22, 'date_effective' => '2025-01-01 00:00:00', 'date_expiry' => '2025-01-05 00:00:00'];
$transfer = ['org_structure_id' => 29, 'date_effective' => '2025-01-13 00:00:00'];
$cases = [
    'Daily at inclusive start' => ['2025-01-06', [$daily], [$history], [$child], [11]],
    'Daily at inclusive end' => ['2025-01-13', [$daily], [$history], [$child], [11]],
    'Off blocks Switch and fallback' => ['2025-01-06', [$daily, $switch, $off], [$history], [$child], []],
    'Switch precedes Daily' => ['2025-01-06', [$daily, $switch], [$history], [$child], [12]],
    'Unassigned Switch falls back to Daily' => ['2025-01-06', [array_replace($switch, ['mon_shift_id' => 0]), $daily], [$history], [$child], [11]],
    'Personal zero prevents organization fallback' => ['2025-01-06', [array_replace($daily, ['mon_shift_id' => 0])], [$history], [$child], []],
    'Personal null prevents organization fallback' => ['2025-01-06', [array_replace($daily, ['mon_shift_id' => null])], [$history], [$child], []],
    'Historical open interval' => ['2025-01-20', [array_replace($daily, ['date_end' => null])], [$history], [$child], [11]],
    'Expired interval falls back' => ['2025-01-20', [$daily], [$history], [$child], [26]],
    'ISO even week uses slot 2' => ['2025-01-06', [], [$history], [$child], [26]],
    'ISO odd week uses slot 1' => ['2025-01-13', [], [$history], [$child], [25]],
    'Exact child ignores parent' => ['2025-01-06', [], [$history], [$parent, $child], [26]],
    'Child without an exact match' => ['2025-01-06', [], [$history], [$parent], []],
    'No WorkHistory' => ['2025-01-06', [], [], [$child], []],
    'Future transfer not yet active' => ['2025-01-06', [], [$transfer, $history], [$child, $moved], [26]],
    'Transfer mid-period' => ['2025-01-13', [], [$history, $transfer], [$child, $moved], [27]],
    'Future timestamp even within same day' => ['2025-01-13', [], [$history], [$newChild, $child], [25]],
    'New roster after cutoff day' => ['2025-01-20', [], [$history], [$child, $newChild], [32]],
    'Equal timestamps use incoming order' => [
        '2025-01-06', [], [$history], [$child, array_replace($child, ['mon_shift_id2' => 44])], [26],
    ],
    'Personal overlap uses incoming order within same type' => [
        '2025-01-06', [array_replace($daily, ['mon_shift_id' => 44]), $daily], [$history], [$child], [44],
    ],
    'ISO year boundary' => [
        '2024-12-30', [], [array_replace($history, ['date_effective' => '2024-12-01 00:00:00'])],
        [array_replace($child, ['date_effective' => '2024-12-01 00:00:00'])], [25],
    ],
    'Sunday may have a shift' => [
        '2025-01-12', [], [$history], [array_replace($child, ['sun_shift_id2' => 37])], [37],
    ],
];

foreach ($cases as $name => [$day, $personal, $histories, $organization, $expected]) {
    $actual = $resolver->getShifts($day, $personal, $histories, $organization);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL $name: " . json_encode($actual, JSON_THROW_ON_ERROR) . PHP_EOL);
        exit(1);
    }
}
$night = $resolver->getShiftTimes('2025-01-31', [
    'time_start' => '1999-12-31 22:00:15',
    'time_end' => '1999-12-31 06:00:30',
]);
if ($night['shift_start'] !== '2025-01-31 22:00:15' || $night['shift_end'] !== '2025-02-01 06:00:30') {
    fwrite(STDERR, "FAIL overnight shift crossing a month.\n");
    exit(1);
}
echo 'PASS ' . (count($cases) + 1) . ' HRM V1 resolver cases.' . PHP_EOL;
