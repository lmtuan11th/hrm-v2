<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/** Reference data for the contract workflow. */
class SalaryRankDetailsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('salary_rank_details');
        $this->setDisplayField('salary_rank_detail_name');
        $this->setPrimaryKey('id');
        $this->belongsTo('SalaryRanks', ['foreignKey' => 'salary_rank_id']);
    }
}
