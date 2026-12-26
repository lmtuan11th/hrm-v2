<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class PayrollFormula extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'formula_name' => true,
        'formula_type' => true,
        'order_no' => true,
        'payroll_group_id' => true,
        'formula' => true,
        'is_all_payroll_group' => true,
        'payslip_order_no' => true,
        'payslip_tab_index' => true,
        'payslip_is_visible' => true,
        'payslip_is_bold' => true,
        'statistic_type' => true,
        'is_get_back' => true,
        'month_get_back' => true,
        'is_save_payroll' => true,
        'is_bonus' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
