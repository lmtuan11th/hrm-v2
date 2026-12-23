<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\PayrollTable;

class PayrollTablesTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = PayrollTable::WRITE_FIELDS;
    protected const NAME_FIELD = 'payroll_table_name';
    protected const TEXT_FIELDS = [
        'code' => 32,
        'payroll_table_name' => 50,
        'description' => 100,
    ];
    protected const READ_ONLY_FIELDS = ['export_id'];
    protected const USED_BY = [
        'employees' => 'payroll_table_id',
        'job_titles' => 'payroll_table_id',
        'work_histories' => 'payroll_table_id',
    ];

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('payroll_tables');
        $this->setDisplayField('payroll_table_name');
        $this->setPrimaryKey('id');
    }
}
