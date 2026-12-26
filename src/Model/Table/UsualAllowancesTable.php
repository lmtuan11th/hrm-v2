<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\UsualAllowance;

class UsualAllowancesTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = UsualAllowance::WRITE_FIELDS;
    protected const NAME_FIELD = 'usual_allowance_name';
    protected const USED_BY = ['employee_usual_allowances' => 'usual_allowance_id'];
    protected const TEXT_FIELDS = [
        'code' => 32,
        'usual_allowance_name' => 100,
        'allowance_type' => 32,
        'method_payroll_type' => 32,
        'formula_pit' => 1000,
        'formula' => 1000,
        'description' => 100,
    ];
    protected const FILTER_FIELDS = [
        'allowance_type' => 'text',
        'method_payroll_type' => 'text',
    ];

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('usual_allowances');
        $this->setDisplayField('usual_allowance_name');
        $this->setPrimaryKey('id');
    }
}
