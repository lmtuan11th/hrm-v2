<?php
declare(strict_types=1);

namespace App\Enum;

/** String codes used by both Workday and Attendance. */
enum LeaveDurationType: string
{
    case Full = 'Full';
    case FirstHalfShift = 'FirstHalfShift';
    case LastHalfShift = 'LastHalfShift';
    case MiddleShift = 'MiddleShift';

    /** Vietnamese caption for forms, lists and day details. */
    public function label(): string
    {
        return match ($this) {
            self::Full => 'Nghỉ cả ngày',
            self::FirstHalfShift => 'Nghỉ nửa ca đầu',
            self::LastHalfShift => 'Nghỉ nửa ca cuối',
            self::MiddleShift => 'Nghỉ theo khoảng thời gian trong ca',
        };
    }

    /** @return list<array{id: string, name: string}> */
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

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Preserve unknown historical codes for review. */
    public static function labelOf(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return self::tryFrom($value)?->label() ?? 'Mã cũ · ' . $value;
    }
}
