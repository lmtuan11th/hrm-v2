<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Service\OptionService;

class BusinessTripsController extends AppController
{
    use AttendanceInputActionsTrait;

    private const TITLE = 'Quản lý công tác';

    /** An explicit approval must also allow reading this trip. */
    public function approve(?string $id = null): void
    {
        $this->request->allowMethod(['post']);
        $this->inputTable('view');
        $this->saveInput('approve', $id);
    }

    /** Resolve only the requested children of a selected address. */
    public function addressOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->inputTable('view');
        $filters = $this->getStringQueryFilters(['type', 'parent_id']);
        $parent = $this->inputId($filters['parent_id']);
        if ($parent > 2147483647 || !in_array($filters['type'], ['provinces', 'districts', 'wards'], true)) {
            throw new ApiProblemException('Cấp địa chỉ không hợp lệ.', 400);
        }
        $options = OptionService::getReferenceList($table->getConnection(), $filters['type'], $parent);
        $this->setJsonResponse(['success' => true, 'data' => $options]);
    }
}
