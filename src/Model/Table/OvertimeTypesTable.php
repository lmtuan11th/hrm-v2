<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/** Reference catalog used by the four overtime slots. */
class OvertimeTypesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('overtime_types');
        $this->setDisplayField('overtime_type_name');
        $this->setPrimaryKey('id');
    }
}
