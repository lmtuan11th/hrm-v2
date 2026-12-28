<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Product;

class ProductsTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = Product::WRITE_FIELDS;
    protected const NAME_FIELD = 'product_name';
    protected const TEXT_FIELDS = [
        'code' => 32,
        'product_name' => 100,
        'product_type' => 100,
        'product_style' => 100,
        'design_style' => 100,
        'ranges' => 100,
        'unit_price' => 1000,
        'description' => 100,
    ];
    protected const REFERENCES = [
        'currency_id' => ['Currencies', 'currency_name'],
    ];
    protected const FILTER_FIELDS = [
        'product_type' => 'text',
        'currency_id' => 'reference',
    ];
    protected const USED_BY = [
        'procedures' => 'product_id',
        'product_bonus_rates' => 'product_id',
        'product_personals' => 'product_id',
    ];

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('products');
        $this->setDisplayField('product_name');
        $this->setPrimaryKey('id');
        $this->belongsTo('Currencies', ['foreignKey' => 'currency_id']);
    }
}
