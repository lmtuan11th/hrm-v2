<?php
declare(strict_types=1);

namespace App\Enum;

enum OvertimePaymentType: string
{
    use OvertimeEnumOptionsTrait;

    case Cash = 'Cash';
    case Compensation = 'Compensation';
    case CashAndCompensation = 'CashAndCompensation';

    /** Vietnamese caption for the catalog and its filters. */
    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tiền mặt',
            self::Compensation => 'Nghỉ bù',
            self::CashAndCompensation => 'Tiền mặt và nghỉ bù',
        };
    }
}
