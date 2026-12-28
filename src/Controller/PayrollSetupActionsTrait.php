<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\EmployeeUnusualAllowancesTable;
use App\Model\Table\PayrollCatalogTable;
use App\Model\Table\PayrollFormulasTable;
use App\Model\Table\PayrollGroupsTable;
use App\Model\Table\ProductPersonalsTable;
use App\Model\Table\SalaryHistoryTable;
use App\Service\Excel\ExcelResponseService;
use Cake\Datasource\EntityInterface;
use Cake\Http\Response;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** Actions shared by the payroll setup screens, using the existing catalog persistence rules. */
trait PayrollSetupActionsTrait
{
    /** Check action permissions before applying any employee scope. */
    private function authorizedSetup(string $action): PayrollCatalogTable
    {
        $table = $this->fetchTable(self::MODEL);
        $this->Authorization->authorize($table, $action);
        if (method_exists($table, 'setActorScope')) {
            $table->setActorScope($this->currentUserId(), $this->Authorization->can($table, 'scopeAll'));
        }

        return $table;
    }

    /** Render a separate page for the current payroll resource. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('index');
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
        $this->set([
            'pageTitle' => self::TITLE,
            'entityLabel' => self::LABEL,
            'breadcrumbs' => [
                ['title' => 'Lương', 'url' => null],
                ['title' => match (true) {
                    $table instanceof PayrollGroupsTable => 'Danh mục lương',
                    $table instanceof SalaryHistoryTable => 'Thiết lập lương nhân viên',
                    default => 'Cấu hình tính lương',
                }, 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
            'canExport' => $this->Authorization->can($table, 'export'),
            'canTest' => $table instanceof PayrollFormulasTable && $this->Authorization->can($table, 'test'),
            'canPreview' => self::MODEL === 'ProductGroups' && $this->Authorization->can($table, 'preview'),
            'canCalculate' => self::MODEL === 'ProductGroups' && $this->Authorization->can($table, 'calculate'),
            'canConfirm' => method_exists($table, 'confirmRecord') && $this->Authorization->can($table, 'confirm'),
        ]);
    }

    /** Return the filtered, sorted page for jqxGrid. */
    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $this->setJsonResponse(['success' => true] + $table->page($this->getStringQueryFilters($table->queryFields())));
    }

    /** Read a single visible record, including the allowance detail where applicable. */
    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $this->setJsonResponse(['success' => true, 'data' => $table->viewRecord($this->setupId($id))]);
    }

    /** Insert a new independent history row or group. */
    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $this->saveSetup($this->authorizedSetup('add'));
    }

    /** Apply only submitted, permitted fields. */
    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $this->saveSetup($this->authorizedSetup('edit'), $this->setupId($id));
    }

    /** Check references under the catalog lock and soft-delete the record. */
    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->authorizedSetup('delete');
        $row = $table->deleteCatalog(
            $this->setupId($id),
            fn(EntityInterface $row) => $this->auditSetup($table, $row),
        );
        if ($row->hasErrors()) {
            $this->setEntityErrorResponse($row, 'Không thể xóa bản ghi.');

            return;
        }
        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa bản ghi.']);
    }

    /** Export only the displayed fields. Explicit strings preserve precision and prevent formula injection. */
    public function export(): Response
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('export');
        $rows = $table->exportRows($this->getStringQueryFilters($table->queryFields()));
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(self::TITLE);
        $sheet->fromArray(array_values(self::EXPORT_COLUMNS), null, 'A1');
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach ($rows as $i => $row) {
            $column = 1;
            foreach (self::EXPORT_COLUMNS as $field => $caption) {
                $value = $row[$field] ?? null;
                if ($value !== null) {
                    $sheet->setCellValueExplicit([$column, $i + 2], (string)$value, DataType::TYPE_STRING);
                }
                $column++;
            }
        }
        foreach (range(1, count(self::EXPORT_COLUMNS)) as $column) {
            $sheet->getColumnDimensionByColumn($column)->setWidth(26);
        }

        return (new ExcelResponseService())->download($this->getResponse(), $book, $table->getTable() . '.xlsx');
    }

    /** Whitelist input and report conflicts without including submitted values in error messages. */
    private function saveSetup(PayrollCatalogTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        if ($table instanceof ProductPersonalsTable && isset($input['operation_id'])) {
            throw new ApiProblemException('Chưa có danh mục công đoạn đã xác nhận.', 422);
        }
        $fields = array_intersect_key($input, $table::WRITE_FIELDS);
        if ($id !== null && !$fields) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        if ($table instanceof EmployeeUnusualAllowancesTable) {
            $table->confirmDuplicate(in_array($input['confirm_duplicate'] ?? null, [true, '1'], true));
        }
        $row = $table->saveCatalog($fields, $id, fn(EntityInterface $row) => $this->auditSetup($table, $row));
        if (isset($row->getError('amount')['duplicateAllowance'])) {
            $this->setJsonResponse([
                'success' => false,
                'error_code' => 'DUPLICATE_ALLOWANCE',
                'message' => $row->getError('amount')['duplicateAllowance'],
            ], 409);

            return;
        }
        if (isset($row->getError('code')['uniqueCode'])) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Mã nhóm lương đã tồn tại.',
                'error_code' => 'DUPLICATE_CODE',
                'errors' => $row->getErrors(),
            ], 409);

            return;
        }
        if ($row->hasErrors()) {
            $this->setEntityErrorResponse($row, 'Không thể lưu bản ghi.');

            return;
        }
        $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu bản ghi.', 'data' => ['id' => $row->id]]);
    }

    /** Existing group audit fields are strings, unlike the numeric employee history audit fields. */
    private function auditSetup(PayrollCatalogTable $table, EntityInterface $row): void
    {
        if ($table instanceof PayrollGroupsTable) {
            $table->applyLegacyAudit($row, $this->currentUsername());

            return;
        }
        $this->applyAuditFields($row, PayrollCatalogTable::MAX_ID);
    }

    /** Respect the unsigned INT identifier range. */
    private function setupId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: PayrollCatalogTable::MAX_ID)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
