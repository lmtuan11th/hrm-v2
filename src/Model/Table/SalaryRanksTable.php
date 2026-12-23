<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\SalaryRank;

class SalaryRanksTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = SalaryRank::WRITE_FIELDS;
    protected const NAME_FIELD = 'salary_rank_name';
    protected const TEXT_FIELDS = [
        'code' => 32,
        'salary_rank_name' => 100,
        'description' => 100,
    ];
    protected const DOUBLE_FIELDS = ['increase_year'];
    protected const USED_BY = [
        'salary_rank_details' => 'salary_rank_id',
        'positions' => 'salary_rank_id',
        'contracts' => 'salary_rank_id',
        'appendix_contracts' => 'salary_rank_id',
    ];
    protected const RANK_AUDIT = true;

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('salary_ranks');
        $this->setDisplayField('salary_rank_name');
        $this->setPrimaryKey('id');
        $this->hasMany('SalaryRankDetails', ['foreignKey' => 'salary_rank_id']);
    }
}
