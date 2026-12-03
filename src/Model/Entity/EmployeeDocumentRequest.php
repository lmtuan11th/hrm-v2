<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeDocumentRequest extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'employee_id' => true,
        'document_request_id' => true,
        'is_submit' => true,
        'description' => true,
    ];
}
