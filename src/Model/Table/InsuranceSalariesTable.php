<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\InsuranceSalary;

class InsuranceSalariesTable extends SalaryHistoryTable
{
    public const WRITE_FIELDS = InsuranceSalary::WRITE_FIELDS;
    protected const REFERENCES = [
        'employee_id' => ['Employees', 'employee_name'],
        'ins_sal_currency_id' => ['Currencies', 'currency_name'],
    ];
    protected const AMOUNT_FIELD = 'insurance_salary';
    protected const RATE_FIELD = 'insurance_rate';
    protected const DECIMAL_FIELDS = [
        'insurance_salary',
    ];

    /** Map the verified insurance_salaries schema and its references. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('insurance_salaries');
        $this->setPrimaryKey('id');
        $this->setDisplayField('insurance_salary');
        $this->belongsTo('Currencies', ['foreignKey' => 'ins_sal_currency_id']);
    }
}
