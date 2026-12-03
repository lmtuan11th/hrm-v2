<?php
declare(strict_types=1);

namespace App\Policy;

class EmployeeDocumentRequestsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'employee_document_requests';
    }
}
