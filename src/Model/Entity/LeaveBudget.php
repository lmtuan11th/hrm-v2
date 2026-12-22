<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class LeaveBudget extends Entity
{
    public const CARRY_FIELDS = ['addin_last_year', 'expire_last_year', 'description'];

    protected array $_accessible = [
        'addin_last_year' => true,
        'expire_last_year' => true,
        'description' => true,
    ];
}
