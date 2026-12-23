<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Procedure;

class ProceduresTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = Procedure::WRITE_FIELDS;
    protected const TEXT_FIELDS = [
        'code' => 32,
        'formula_price' => 500,
        'formula_amount1' => 500,
        'description' => 100,
    ];
    protected const DECIMAL_FIELDS = ['unit_price', 'bonus_plan'];
    protected const DATE_FIELDS = ['date_effective'];
    protected const REFERENCES = [
        'product_id' => ['Products', 'product_name'],
        'unit_price_currency_id' => ['Currencies', 'currency_name'],
    ];
    protected const REQUIRED_REFERENCES = ['product_id'];
    protected const READ_ONLY_FIELDS = ['operation_id'];
    protected const FILTER_FIELDS = [
        'product_id' => 'reference',
        'unit_price_currency_id' => 'reference',
        'date_from' => 'date',
        'date_to' => 'date',
    ];
    protected const CODE_SCOPE = ['product_id', 'operation_id', 'date_effective', 'code'];
    protected const NULLABLE_CODE_SCOPE = ['operation_id', 'date_effective'];

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('procedures');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->belongsTo('Products', ['foreignKey' => 'product_id']);
        $this->belongsTo('Currencies', ['foreignKey' => 'unit_price_currency_id']);
    }
}
