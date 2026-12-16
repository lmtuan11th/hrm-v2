<?php
declare(strict_types=1);

namespace App\Test\TestCase\Enum;

use App\Enum\MaritalStatus;
use PHPUnit\Framework\TestCase;

final class MaritalStatusTest extends TestCase
{
    public function testLegacyCodesAndVietnameseLabels(): void
    {
        $expected = [
            [MaritalStatus::Others, 'Khác'],
            [MaritalStatus::Widow, 'Góa'],
            [MaritalStatus::Divorce, 'Ly hôn'],
            [MaritalStatus::Single, 'Độc thân'],
            [MaritalStatus::Married, 'Đã kết hôn'],
            [MaritalStatus::Separation, 'Ly thân'],
        ];
        self::assertSame(array_keys($expected), MaritalStatus::values());
        $options = [];
        foreach ($expected as $id => [$case, $label]) {
            self::assertSame($case, MaritalStatus::tryFrom($id));
            self::assertSame($label, $case->label());
            self::assertSame($label, MaritalStatus::labelOf($id));
            $options[] = ['id' => $id, 'name' => $label];
        }
        self::assertSame($options, MaritalStatus::options());
        self::assertSame('', MaritalStatus::labelOf(null));
        self::assertSame('', MaritalStatus::labelOf(99));
    }
}
