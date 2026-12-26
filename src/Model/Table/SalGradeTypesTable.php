<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\SalGradeType;

class SalGradeTypesTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = SalGradeType::WRITE_FIELDS;
    protected const NAME_FIELD = 'sal_grade_type_name';
    protected const USED_BY = ['sal_grades' => 'sal_grade_type_id'];
    protected const TEXT_FIELDS = [
        'code' => 32,
        'sal_grade_type_name' => 50,
        'description' => 100,
    ];

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('sal_grade_types');
        $this->setDisplayField('sal_grade_type_name');
        $this->setPrimaryKey('id');
    }
}
