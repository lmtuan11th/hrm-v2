<?php
declare(strict_types=1);

namespace App\Enum;

use ReflectionEnum;

/** Shared lookup for the two string-backed overtime catalogs. */
trait OvertimeEnumOptionsTrait
{
    /**
     * Native cases() and tryFrom() can abort PHP 8.2.0 ZTS with Xdebug 3.5.3 on first use.
     * Read the declared cases once per request without duplicating the allowed codes.
     *
     * @return array<string, self>
     */
    private static function indexedCases(): array
    {
        static $cases = null;
        if ($cases === null) {
            $cases = [];
            foreach ((new ReflectionEnum(self::class))->getCases() as $definition) {
                $case = $definition->getValue();
                $cases[$case->value] = $case;
            }
        }

        return $cases;
    }

    /** @return list<array{id: string, name: string}> */
    public static function options(): array
    {
        $options = [];
        foreach (self::indexedCases() as $case) {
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
        return array_keys(self::indexedCases());
    }

    /** Preserve unknown historical codes for review. */
    public static function labelOf(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $case = self::indexedCases()[$value] ?? null;

        return $case?->label() ?? 'Mã cũ · ' . $value;
    }
}
