<?php
declare(strict_types=1);

namespace App\Model\Table;

class ProductAnalysesTable extends ProductCatalogTable
{
    protected const REFERENCES = ['org_structure_id' => ['OrgStructures', 'org_structure_name']];

    /** Map the existing read-only analysis projections. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->belongsTo('OrgStructures', ['foreignKey' => 'org_structure_id']);
    }
}
