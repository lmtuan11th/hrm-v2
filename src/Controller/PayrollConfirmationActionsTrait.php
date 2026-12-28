<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use Cake\Datasource\EntityInterface;

trait PayrollConfirmationActionsTrait
{
    /** Explicitly confirm the saved version. A client cannot provide a status, actor or confirmation date. */
    public function confirm(?string $id = null): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->authorizedSetup('confirm');
        $version = $this->request->getData('version');
        if (!is_string($version) || !preg_match('/\A[a-f0-9]{64}\z/', $version)) {
            throw new ApiProblemException('Cần tải lại bản ghi trước khi xác nhận.', 422);
        }
        $expiry = $this->request->getData('date_expiry');
        if ($expiry !== null && (!is_string($expiry) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $expiry))) {
            throw new ApiProblemException('Ngày kết thúc không hợp lệ.', 422);
        }
        $row = $table->confirmRecord(
            $this->setupId($id),
            $this->currentUserId(),
            $version,
            fn(EntityInterface $row) => $this->auditSetup($table, $row),
            $expiry,
        );
        if ($row->hasErrors()) {
            $this->setEntityErrorResponse($row, 'Không thể xác nhận bản ghi.');

            return;
        }
        $this->setJsonResponse(['success' => true, 'message' => 'Đã xác nhận bản ghi.']);
    }
}
