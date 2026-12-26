<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;

/** Fixed-point calculations with explicit scale, independent of the server's bcscale. */
final class PayrollDecimal
{
    public const SCALE = 24;

    /** Use decimal strings or integers only. Never convert a JSON float to a monetary value. */
    public static function input(mixed $value): string
    {
        if (!extension_loaded('bcmath')) {
            throw new InvalidArgumentException('Cần bật BCMath để xử lý công thức lương.');
        }
        if ((!is_string($value) && !is_int($value)) || !preg_match('/\A-?\d{1,16}(?:\.\d{1,24})?\z/', (string)$value)) {
            throw new InvalidArgumentException('Cần số thập phân hợp lệ, tối đa 16 chữ số nguyên và 24 chữ số lẻ.');
        }

        return self::normalize((string)$value);
    }

    /** Reject overflow before returning an intermediate or a rounded result. */
    public static function normalize(string $value): string
    {
        if (str_contains($value, '.')) {
            $value = rtrim(rtrim($value, '0'), '.');
        }
        $negative = str_starts_with($value, '-');
        $digits = ltrim($value, '-0');
        if ($digits === '') {
            return '0';
        }
        if (str_starts_with($digits, '.')) {
            $digits = '0' . $digits;
        }
        if (strlen(explode('.', $digits, 2)[0]) > 16) {
            throw new InvalidArgumentException('Kết quả vượt giới hạn 16 chữ số nguyên.');
        }

        return ($negative ? '-' : '') . $digits;
    }

    /** Round half away from zero, including negative values. */
    public static function round(string $value, string $places): string
    {
        if (!preg_match('/\A(?:[0-9]|1[0-9]|2[0-4])\z/', $places)) {
            throw new InvalidArgumentException('ROUND cần số chữ số lẻ nguyên từ 0 đến 24.');
        }
        $scale = (int)$places;
        $half = '0.' . str_repeat('0', $scale) . '5';

        return self::normalize(bcadd($value, str_starts_with($value, '-') ? '-' . $half : $half, $scale));
    }

    /** Round toward positive or negative infinity without using a float. */
    public static function integer(string $value, bool $ceil): string
    {
        $base = bcadd($value, '0', 0);
        $diff = bccomp($value, $base, self::SCALE);
        if (($ceil && $diff > 0) || (!$ceil && $diff < 0)) {
            $base = bcadd($base, $ceil ? '1' : '-1', 0);
        }

        return self::normalize($base);
    }
}
