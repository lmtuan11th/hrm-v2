<?php
declare(strict_types=1);

namespace App\Enum;

enum AppContractType: string
{
    case Extend = 'Extend';
    case SalPromotion = 'SalPromotion';
    case Transfer = 'Transfer';

    public function label(): string
    {
        return match ($this) {
            self::Extend => 'Gia hạn hợp đồng',
            self::SalPromotion => 'Điều chỉnh tăng lương',
            self::Transfer => 'Điều chuyển công tác',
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
