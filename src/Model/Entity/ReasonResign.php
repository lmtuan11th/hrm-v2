<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ReasonResign extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'reason_resign_name' => true,
        'description' => true,
    ];
}
