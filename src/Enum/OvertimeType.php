<?php
declare(strict_types=1);

namespace App\Enum;

enum OvertimeType: string
{
    use OvertimeEnumOptionsTrait;

    case OTNormal = 'OTNormal';
    case OTWeekend = 'OTWeekend';
    case OTHoliday = 'OTHoliday';
    case OTNormalNight = 'OTNormalNight';
    case OTWeekendNight = 'OTWeekendNight';
    case OTHolidayNight = 'OTHolidayNight';

    /** Vietnamese caption for the catalog and its filters. */
    public function label(): string
    {
        return match ($this) {
            self::OTNormal => 'Tăng ca ngày thường',
            self::OTWeekend => 'Tăng ca ngày nghỉ',
            self::OTHoliday => 'Tăng ca ngày lễ',
            self::OTNormalNight => 'Tăng ca đêm ngày thường',
            self::OTWeekendNight => 'Tăng ca đêm ngày nghỉ',
            self::OTHolidayNight => 'Tăng ca đêm ngày lễ',
        };
    }
}
