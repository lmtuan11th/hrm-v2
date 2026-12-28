<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\PayrollGroup;

class PayrollGroupsTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = PayrollGroup::WRITE_FIELDS;
    protected const NAME_FIELD = 'payroll_group_name';
    protected const TEXT_FIELDS = [
        'code' => 32,
        'payroll_group_name' => 100,
        'description' => 100,
    ];
    protected const USED_BY = [
        'work_histories' => 'payroll_group_id',
        'payroll_formulas' => 'payroll_group_id',
        'payroll_policies' => 'payroll_group_id',
        'employees' => 'payroll_group_id',
        'job_titles' => 'payroll_group_id',
        'positions' => 'payroll_group_id',
    ];

    /** Map the verified payroll_groups schema and its references. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('payroll_groups');
        $this->setPrimaryKey('id');
        $this->setDisplayField('payroll_group_name');
    }
}
