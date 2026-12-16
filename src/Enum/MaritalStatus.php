<?php
declare(strict_types=1);

namespace App\Enum;

/** Numeric codes shared with the legacy C# application. */
enum MaritalStatus: int
{
    case Others = 0;
    case Widow = 1;
    case Divorce = 2;
    case Single = 3;
    case Married = 4;
    case Separation = 5;

    public function label(): string
    {
        return match ($this) {
            self::Others => 'Khác',
            self::Widow => 'Góa',
            self::Divorce => 'Ly hôn',
            self::Single => 'Độc thân',
            self::Married => 'Đã kết hôn',
            self::Separation => 'Ly thân',
        };
    }

    /** @return list<array{id: int, name: string}> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[] = [
                'id' => $case->value,
                'name' => $case->label(),
            ];
        }

        return $options;
    }

    /** @return list<int> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function labelOf(?int $value): string
    {
        return $value === null ? '' : (self::tryFrom($value)?->label() ?? '');
    }
}
