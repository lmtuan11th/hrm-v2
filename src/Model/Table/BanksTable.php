<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class BanksTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('banks');
        $this->setPrimaryKey('id');
        $this->setDisplayField('bank_name');
    }
}
