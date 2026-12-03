<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/** Reference data for the contract workflow. */
class WorkHistoriesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('work_histories');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
    }
}
