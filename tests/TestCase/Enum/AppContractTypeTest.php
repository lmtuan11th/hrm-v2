<?php
declare(strict_types=1);

namespace App\Test\TestCase\Enum;

use App\Enum\AppContractType;
use PHPUnit\Framework\TestCase;

final class AppContractTypeTest extends TestCase
{
    public function testCodesLabelsAndOptions(): void
    {
        $expected = [
            'Extend' => 'Gia hạn hợp đồng',
            'SalPromotion' => 'Điều chỉnh tăng lương',
            'Transfer' => 'Điều chuyển công tác',
        ];
        self::assertSame(array_keys($expected), AppContractType::values());
        self::assertSame($expected, array_column(AppContractType::options(), 'name', 'id'));
        foreach (AppContractType::cases() as $case) {
            self::assertSame($case->name, $case->value);
            self::assertSame($expected[$case->value], $case->label());
        }
        self::assertNull(AppContractType::tryFrom('transfer'));
    }
}
