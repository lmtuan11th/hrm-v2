<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\UnusualAllowance;

class UnusualAllowancesTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = UnusualAllowance::WRITE_FIELDS;
    protected const NAME_FIELD = 'unusual_allowance_name';
    protected const USED_BY = ['employee_unusual_allowances' => 'unusual_allowance_id'];
    protected const TEXT_FIELDS = [
        'code' => 32,
        'unusual_allowance_name' => 100,
        'allowance_type' => 32,
        'formula_pit' => 100,
        'formula' => 1000,
        'description' => 100,
    ];
    protected const BOOLEAN_FIELDS = ['is_add_to_hourly_rate', 'is_charge_pit'];
    protected const FILTER_FIELDS = [
        'allowance_type' => 'text',
        'is_add_to_hourly_rate' => 'boolean',
        'is_charge_pit' => 'boolean',
    ];

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('unusual_allowances');
        $this->setDisplayField('unusual_allowance_name');
        $this->setPrimaryKey('id');
    }
}
