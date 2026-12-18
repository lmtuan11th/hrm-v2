<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class AttendanceLog extends Entity
{
    public const MANUAL_FIELDS = ['employee_id', 'time_log', 'log_type', 'description'];

    protected array $_accessible = ['*' => false];

    /** Unclassified historical codes do not confer manual edit rights. */
    public static function origin(?string $code): string
    {
        return match (substr((string)$code, 0, 4)) {
            'MAN:' => 'manual',
            'SQL:' => 'machine',
            default => 'legacy',
        };
    }
}
