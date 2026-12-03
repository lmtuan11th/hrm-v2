<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class DocumentRequestsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('document_requests');
        $this->setPrimaryKey('id');
        $this->setDisplayField('paper_type_name');
    }
}
