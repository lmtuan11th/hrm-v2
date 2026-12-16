<?php
declare(strict_types=1);

namespace App\Enum;

/** Values explicitly recognized by AttendanceLegacyWorkday. */
enum PregnancyEarlyType: string
{
    case Late = 'Late';
    case Early = 'Early';
    case ShiftLateEarly = 'ShiftLateEarly';

    /** Follow the shift when its priority flag overrides the individual choice. */
    public function label(): string
    {
        return match ($this) {
            self::Late => 'Đi trễ',
            self::Early => 'Về sớm',
            self::ShiftLateEarly => 'Theo ca làm việc',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
