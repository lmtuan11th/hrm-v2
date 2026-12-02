<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class LaborForm extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'labor_form_name' => true,
        'job_title_id' => true,
        'bonus_rate' => true,
        'description' => true,
    ];
}
