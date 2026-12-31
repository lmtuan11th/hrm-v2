<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

final class PortalAttendance extends Entity
{
    public function __construct(public readonly PortalAccess $access, public readonly string $permission)
    {
        parent::__construct();
    }
}
