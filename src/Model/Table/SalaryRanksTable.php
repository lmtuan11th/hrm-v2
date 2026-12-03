<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/** Reference data for the contract workflow. */
class SalaryRanksTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('salary_ranks');
        $this->setDisplayField('salary_rank_name');
        $this->setPrimaryKey('id');
        $this->hasMany('SalaryRankDetails', ['foreignKey' => 'salary_rank_id']);
    }
}
