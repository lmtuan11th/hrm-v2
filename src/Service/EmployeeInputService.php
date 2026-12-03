<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\Employee;
use App\Model\Table\EmployeesTable;

final class EmployeeInputService
{
    /** Keep omitted fields out of the partial update. */
    public function filter(EmployeesTable $table, Employee $employee, array $input): array
    {
        $fields = [];
        foreach (array_intersect_key($input, Employee::PROFILE_FIELDS) as $name => $value) {
            if (!$table->getSchema()->hasColumn($name) || !$employee->isAccessible($name)) {
                continue;
            }
            if (is_string($value) && in_array($name, ['code', 'employee_name'], true)) {
                $value = trim($value);
            }
            $fields[$name] = $value === '' ? null : $value;
        }

        return $fields;
    }

    public function applyAudit(Employee $employee, int $actorId): void
    {
        $employee->set('user_update', (string)$actorId);
        if ($employee->isNew()) {
            $employee->set('user_create', (string)$actorId);
            $employee->set('is_deleted', false);
        }
    }
}
