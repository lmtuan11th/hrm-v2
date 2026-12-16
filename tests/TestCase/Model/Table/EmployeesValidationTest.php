<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Enum\MaritalStatus;
use App\Model\Table\EmployeesTable;
use PHPUnit\Framework\TestCase;

final class EmployeesValidationTest extends TestCase
{
    public function testOptionalMaritalStatusAcceptsIntegerCodesAndStoredStrings(): void
    {
        $validator = (new EmployeesTable())->getValidator();
        $profile = ['code' => 'E1', 'employee_name' => 'Mẫu'];
        self::assertSame([], $validator->validate($profile, true));
        foreach ([null, '', ...MaritalStatus::values(), ...array_map('strval', MaritalStatus::values())] as $value) {
            self::assertSame([], $validator->validate($profile + ['marital_status' => $value], true));
        }
    }

    public function testMaritalStatusRejectsInvalidCodesAndTypes(): void
    {
        $validator = (new EmployeesTable())->getValidator();
        foreach ([-1, 6, 99, 'Married', 'Độc thân', '00', '1.0', '4x', ' ', true, false, 1.0, 1.5, [1]] as $value) {
            $errors = $validator->validate(['marital_status' => $value], false);
            self::assertSame(['Tình trạng hôn nhân không hợp lệ.'], array_values($errors['marital_status']));
        }
    }
}
