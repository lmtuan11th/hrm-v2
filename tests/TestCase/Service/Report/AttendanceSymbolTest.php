<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Report;

use App\Service\AttendanceSymbolService;
use App\Test\Support\TimesheetFixture;
use PHPUnit\Framework\TestCase;

final class AttendanceSymbolTest extends TestCase
{
    public function testAllReferenceValues(): void
    {
        $reference = <<<'DATA'
X/Nc|Làm sáng, nghỉ chiều|0.5|0|0|0
Ns/X|Nghỉ sáng, làm chiều|0.5|0|0|0
X/O|Sáng làm, chiều nghỉ không lương|0.5|0|0|0
O/X|Sáng nghỉ không lương, chiều làm|0.5|0|0|0
X/2|Làm nửa ngày|0.5|0|0|0
X/P|Làm sáng, chiều nghỉ phép|0.5|0.5|0|0
P/X|Sáng nghỉ phép, chiều làm|0.5|0.5|0|0
B|Nghỉ bù|1|0|0|0
X|Đi làm|1|0|0|0
P|Nghỉ phép|0|1|0|0
P/2|Nghỉ phép nửa ngày|0|0.5|0|0
Ns/P|Sáng off, chiều nghỉ phép|0|0.5|0|0
P/Nc|Sáng nghỉ phép, chiều off|0|0.5|0|0
CĐ|Nghỉ chế độ|1|0|0|0
RT|Ra trực|1|0|0|0
Ho|Công ty cử đi học|1|0|0|0
Ho/X|Sáng đi học, chiều làm|1|0|0|0
X/Ho|Sáng làm, chiều đi học|1|0|0|0
CT|Công ty cử đi công tác|1|0|0|0
CT/X|Sáng đi công tác, chiều làm|1|0|0|0
X/CT|Sáng làm, chiều đi công tác|1|0|0|0
X/RT|Sáng làm, chiều ra trực|1.5|0|0|0
X/T|Làm cả ngày, tối trực|1|0|0|0
RT/T|Ngày ra trực, tối trực|1|0|0|0
X/B|Sáng làm, chiều nghỉ bù|1|0|0|0
B/X|Sáng nghỉ bù, chiều làm|1|0|0|0
B/Nc|Sáng nghỉ bù, chiều off|0.5|0|0|0
Ns/B|Sáng off, chiều nghỉ bù|0.5|0|0|0
I|Làm online|1|0|0|0
I/X|Sáng làm online, chiều làm offline|1|0|0|0
X/I|Sáng làm offline, chiều làm online|1|0|0|0
P/I|Sáng nghỉ phép, chiều làm online|0.5|0.5|0|0
I/P|Sáng làm online, chiều nghỉ phép|0.5|0.5|0|0
Ns/I|Sáng nghỉ, chiều làm online|0.5|0|0|0
I/Nc|Sáng làm online, chiều nghỉ|0.5|0|0|0
RT/X|Ra trực nhưng ở lại làm|2|0|0|0
RT/L|Ra trực nhưng ở lại trực lễ|1|0|0|1
Tn/T|Trực cả ngày, tối trực|1|0|0|0
CT/P|Sáng đi công tác, chiều nghỉ phép|0.5|0.5|0|0
P/CT|Sáng nghỉ phép, chiều đi công tác|0.5|0.5|0|0
Ho/P|Sáng đi học, chiều nghỉ phép|0.5|0.5|0|0
P/Ho|Sáng nghỉ phép, chiều đi học|0.5|0.5|0|0
X/CĐ|Sáng làm, chiều nghỉ chế độ|1|0|0|0
CĐ/X|Sáng nghỉ chế độ, chiều làm|1|0|0|0
L|Nghỉ lễ|0|0|1|0
TL|Làm lễ|0|0|0|1
L/TL|Sáng nghỉ lễ, chiều làm lễ|0|0|0.5|0.5
TL/L|Sáng làm lễ, chiều nghỉ lễ|0|0|0.5|0.5
DATA;
        [$db] = TimesheetFixture::environment();
        $service = new AttendanceSymbolService($db);
        $actual = $service->options('1900-01-01');
        self::assertCount(48, $actual);
        $snapshot = [];
        foreach ($actual as $row) {
            $snapshot[] = [
                $row['rule_key'], $row['code'], $row['label'], $row['category'], (string)$row['work_days'],
                (string)$row['leave_days'], (string)$row['holiday_days'], (string)$row['holiday_work_days'],
                (string)$row['sort_order'], $row['date_effective'], $row['date_expiry'],
            ];
        }
        // Fingerprint of the 48 supplied tuples, excluding generated IDs and audit columns.
        self::assertSame(
            '5d57709ce7404bcd08a2afbbf991a671b692330689cb20d0342dc0cd740567f5',
            hash('sha256', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
        );
        $db->update('attendance_symbols', ['label' => 'Custom'], ['rule_key' => 'Work']);
        $seed = file_get_contents(ROOT . '/data/attendance_symbols_seed.sql');
        $db->execute(str_replace('NOW()', 'CURRENT_TIMESTAMP', $seed));
        self::assertCount(48, $service->options('1900-01-01'));
        self::assertSame('Custom', $service->getByRuleKey('Work', '1900-01-01')['label']);
        foreach (explode("\n", $reference) as $index => $line) {
            $row = $actual[$index];
            $row = array_intersect_key($row, array_flip([
                'code', 'label', 'work_days', 'leave_days', 'holiday_days', 'holiday_work_days',
            ]));
            self::assertSame($line, implode('|', $row));
        }
        foreach (['HO', 'NS/X', 'CD', 'Nn', 'OFF', ''] as $code) {
            self::assertNull($service->getByCode($code, '1900-01-01'));
        }
    }
}
