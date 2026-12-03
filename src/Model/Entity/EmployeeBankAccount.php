<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeBankAccount extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'employee_id' => true,
        'is_transfer' => true,
        'is_cash' => true,
        'bank_id_1' => true,
        'bank_branch_1' => true,
        'account_name' => true,
        'account_no' => true,
        'iban' => true,
        'swift_code' => true,
        'sort_code' => true,
        'date_expiry_1' => true,
        'bank_id_2' => true,
        'bank_branch_2' => true,
        'account_name_2' => true,
        'account_no_2' => true,
        'iban_2' => true,
        'swift_code_2' => true,
        'sort_code_2' => true,
        'date_expiry_2' => true,
        'description' => true,
    ];

    protected array $_hidden = ['account_no', 'account_no_2', 'iban', 'iban_2', 'swift_code', 'swift_code_2', 'sort_code', 'sort_code_2'];
}
