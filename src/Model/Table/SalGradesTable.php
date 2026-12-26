<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\SalGrade;

class SalGradesTable extends SalaryHistoryTable
{
    public const WRITE_FIELDS = SalGrade::WRITE_FIELDS;
    protected const REFERENCES = [
        'employee_id' => ['Employees', 'employee_name'],
        'sal_grade_type_id' => ['SalGradeTypes', 'sal_grade_type_name'],
    ];
    protected const REQUIRED_REFERENCES = ['employee_id', 'sal_grade_type_id'];
    protected const FILTER_FIELDS = [
        'employee_id' => 'reference',
        'sal_grade_type_id' => 'reference',
        'date_from' => 'date',
        'date_to' => 'date',
    ];

    /** Map the verified sal_grades schema and its references. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('sal_grades');
        $this->setPrimaryKey('id');
        $this->setDisplayField('date_effective');
        $this->belongsTo('SalGradeTypes', ['foreignKey' => 'sal_grade_type_id']);
    }
}
