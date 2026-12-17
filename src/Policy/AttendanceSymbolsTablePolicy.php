<?php
declare(strict_types=1);

namespace App\Policy;

class AttendanceSymbolsTablePolicy extends CrudTablePolicy
{
    /** Use dedicated management permissions, independent of report access. */
    protected function getPermissionPrefix(): string
    {
        return 'attendance_symbols';
    }
}
