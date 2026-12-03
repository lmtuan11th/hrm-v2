<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class OrgStructure extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'org_structure_name' => true,
        'org_structure_name_en' => true,
        'parent_id' => true,
        'org_structure_level' => true,
        'order_number' => true,
        'description' => true,
        'manager_id' => true,
        'senior_manager_id' => true,
        'region_id' => true,
        'province_id' => true,
        'district_id' => true,
        'ward_id' => true,
        'address' => true,
        'location_id' => true,
        'company_id' => true,
        'headcount_plan' => true,
        'date_start' => true,
        'date_end' => true,
    ];
}
