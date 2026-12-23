<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\SalaryRankDetail;
use App\Model\Table\SalaryRankDetailsTable;
use Cake\Datasource\EntityInterface;

class SalaryRankDetailsController extends AppController
{
    /** Load the catalog page and its authorized actions. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('SalaryRankDetails');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Chi tiết ngạch lương',
            'entityLabel' => 'chi tiết ngạch lương',
            'breadcrumbs' => [['title' => 'Lương', 'url' => null], ['title' => 'Cấu hình lương', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    /** Return a bounded, server-sorted catalog page. */
    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('SalaryRankDetails');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters($table->queryFields());
        $this->setJsonResponse(['success' => true] + $table->page($filters));
    }

    /** Read the stored catalog fields, including historical labels. */
    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('SalaryRankDetails');
        $this->Authorization->authorize($table, 'view');
        $this->setJsonResponse(['success' => true, 'data' => $table->viewRecord($this->requireId($id))]);
    }

    /** Authorize lookup options through the catalog consumer. */
    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('SalaryRankDetails');
        $this->Authorization->authorize($table, 'view');
        $this->setJsonResponse(['success' => true, 'data' => $table->referenceOptions()]);
    }

    /** Create a catalog entry under the payroll write lock. */
    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('SalaryRankDetails');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    /** Validate a partial update of the selected entry. */
    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('SalaryRankDetails');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    /** Soft-delete an unreferenced entry. */
    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('SalaryRankDetails');
        $this->Authorization->authorize($table, 'delete');
        $row = $table->deleteCatalog(
            $this->requireId($id),
            fn(EntityInterface $row) => $table->applyLegacyAudit($row, $this->currentUsername()),
        );
        if ($row->hasErrors()) {
            $this->setEntityErrorResponse($row, 'Không thể xóa bản ghi.');

            return;
        }
        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa bản ghi.']);
    }

    /** Whitelist writable fields and return the standard validation response. */
    private function saveRecord(SalaryRankDetailsTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $data = array_intersect_key($input, SalaryRankDetail::WRITE_FIELDS);
        if ($id !== null && $data === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        $row = $table->saveCatalog(
            $data,
            $id,
            fn(EntityInterface $row) => $table->applyLegacyAudit($row, $this->currentUsername()),
        );
        if ($row->hasErrors()) {
            if (isset($row->getError('code')['uniqueCode'])) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Mã đã tồn tại trong phạm vi danh mục.',
                    'error_code' => 'DUPLICATE_CODE',
                    'errors' => $row->getErrors(),
                ], 409);
            } else {
                $this->setEntityErrorResponse($row, 'Không thể lưu bản ghi.');
            }

            return;
        }
        $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu bản ghi.', 'data' => ['id' => $row->id]]);
    }

    /** Validate identifiers against the unsigned INT schema. */
    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: SalaryRankDetailsTable::MAX_ID)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
