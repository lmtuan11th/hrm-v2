<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/** Personal data is scoped to the current, server-resolved Portal identity. */
final class PortalProfile extends Entity
{
    public function __construct(public readonly PortalAccess $access)
    {
        parent::__construct();
    }
}
