<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/** Request-local authorization resource, never populated from client fields. */
final class PortalAccess extends Entity
{
    public function __construct(
        public readonly int $userId,
        public readonly ?int $employeeId,
        public readonly ?array $employee,
    ) {
        parent::__construct();
    }
}
