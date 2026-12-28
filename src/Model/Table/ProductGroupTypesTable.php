<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\ProductGroupType;

class ProductGroupTypesTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = ProductGroupType::WRITE_FIELDS;
    protected const NAME_FIELD = 'product_group_type_name';
    protected const USED_BY = ['product_groups' => 'product_group_type_id'];
    protected const TEXT_FIELDS = [
        'code' => 32,
        'product_group_type_name' => 50,
        'product_group_type' => 32,
        'formula_work_day' => 2000,
        'formula_amount' => 1000,
        'formula_amount2' => 1000,
        'description' => 100,
    ];
    protected const FILTER_FIELDS = [
        'product_group_type' => 'text',
    ];

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('product_group_types');
        $this->setDisplayField('product_group_type_name');
        $this->setPrimaryKey('id');
    }
}
