<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\BasicSalary;

class BasicSalariesTable extends SalaryHistoryTable
{
    public const WRITE_FIELDS = BasicSalary::WRITE_FIELDS;
    protected const REFERENCES = [
        'employee_id' => ['Employees', 'employee_name'],
        'salary_currency_id' => ['Currencies', 'currency_name'],
        'allowance_currency_id1' => ['AllowanceCurrency1', 'currency_name'],
        'allowance_currency_id2' => ['AllowanceCurrency2', 'currency_name'],
        'allowance_currency_id3' => ['AllowanceCurrency3', 'currency_name'],
        'allowance_currency_id4' => ['AllowanceCurrency4', 'currency_name'],
        'allowance_currency_id5' => ['AllowanceCurrency5', 'currency_name'],
        'allowance_currency_id6' => ['AllowanceCurrency6', 'currency_name'],
        'allowance_currency_id7' => ['AllowanceCurrency7', 'currency_name'],
        'allowance_currency_id8' => ['AllowanceCurrency8', 'currency_name'],
        'allowance_currency_id9' => ['AllowanceCurrency9', 'currency_name'],
    ];
    protected const AMOUNT_FIELD = 'basic_salary';
    protected const RATE_FIELD = 'personal_rate';
    protected const DECIMAL_FIELDS = [
        'basic_salary',
        'allowance_value1',
        'allowance_value2',
        'allowance_value3',
        'allowance_value4',
        'allowance_value5',
        'allowance_value6',
        'allowance_value7',
        'allowance_value8',
        'allowance_value9',
    ];

    /** Map the verified basic_salaries schema and its references. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('basic_salaries');
        $this->setPrimaryKey('id');
        $this->setDisplayField('basic_salary');
        $this->belongsTo('Currencies', ['foreignKey' => 'salary_currency_id']);
        foreach (range(1, 9) as $slot) {
            $this->belongsTo('AllowanceCurrency' . $slot, [
                'foreignKey' => 'allowance_currency_id' . $slot,
            ])->setTarget($this->getAssociation('Currencies')->getTarget());
        }
    }

    /** Keep the nine legacy allowance positions out of the list and include them in detail. */
    protected function listFields(): array
    {
        return [
            'id',
            'employee_id',
            'date_effective',
            'salary_currency_id',
            'basic_salary',
            'personal_rate',
            'description',
        ];
    }
}
