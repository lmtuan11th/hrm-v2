<?php
declare(strict_types=1);

namespace App\Test\TestCase\Enum;

use App\Enum\ContractType;
use PHPUnit\Framework\TestCase;

final class ContractTypeTest extends TestCase
{
    public function testCodesLabelsAndOptions(): void
    {
        $expected = [
            'Probation' => 'Hợp đồng thử việc',
            'FixedTerm' => 'Hợp đồng lao động xác định thời hạn',
            'Indefinite' => 'Hợp đồng lao động không xác định thời hạn',
        ];
        self::assertSame(array_keys($expected), ContractType::values());
        self::assertSame($expected, array_column(ContractType::options(), 'name', 'id'));
        foreach (ContractType::cases() as $case) {
            self::assertSame($case->name, $case->value);
            self::assertSame($expected[$case->value], $case->label());
        }
        self::assertNull(ContractType::tryFrom('fixedterm'));
    }
}
