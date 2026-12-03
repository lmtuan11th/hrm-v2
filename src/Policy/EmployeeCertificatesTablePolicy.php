<?php
declare(strict_types=1);

namespace App\Policy;

class EmployeeCertificatesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'employee_certificates';
    }
}
