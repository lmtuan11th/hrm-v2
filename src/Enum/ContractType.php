<?php
declare(strict_types=1);

namespace App\Enum;

enum ContractType: string
{
    case Probation = 'Probation';
    case FixedTerm = 'FixedTerm';
    case Indefinite = 'Indefinite';

    public function label(): string
    {
        return match ($this) {
            self::Probation => 'Hợp đồng thử việc',
            self::FixedTerm => 'Hợp đồng lao động xác định thời hạn',
            self::Indefinite => 'Hợp đồng lao động không xác định thời hạn',
        };
    }

    /** @return list<array{id: string, name: string}> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[] = ['id' => $case->value, 'name' => $case->label()];
        }

        return $options;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
