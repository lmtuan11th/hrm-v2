<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollFormulasTable;
use App\Service\Payroll\PayrollFormulaRegistry;
use App\Service\Payroll\PayrollFormulaService;
use InvalidArgumentException;

class PayrollFormulasController extends AppController
{
    use PayrollSetupActionsTrait;

    private const MODEL = 'PayrollFormulas';
    private const TITLE = 'Công thức lương';
    private const LABEL = 'công thức lương';
    private const EXPORT_COLUMNS = [
        'order_no' => 'Thứ tự tính',
        'code' => 'Mã công thức',
        'formula_name' => 'Tên công thức',
        'payroll_group_id_label' => 'Nhóm lương',
        'is_all_payroll_group' => 'Dùng chung',
        'formula_type' => 'Kiểu kết quả',
        'formula' => 'Công thức',
        'is_save_payroll' => 'Lưu kết quả',
        'payslip_is_visible' => 'Hiển thị phiếu lương',
    ];

    /** Return active group labels for the editor and trial selector. */
    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $this->setJsonResponse(['success' => true, 'data' => $table->referenceOptions()]);
    }

    /** Supply authorized guidance, never employee or payroll results. */
    public function getFormulaMetadata(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $index = $this->request->getQuery('index', '1');
        if (!$this->isValidIntegerId($index)) {
            throw new ApiProblemException('Chỉ số lịch sử không hợp lệ.', 422);
        }
        $group = $this->groupId($table, $this->request->getQuery('payroll_group_id'));
        $registry = new PayrollFormulaRegistry($table->getConnection());
        $metadata = $registry->metadata((int)$index);
        $rows = (new PayrollFormulaService($registry))->forGroup($table->configuration(), $group);
        foreach ($rows as $row) {
            $metadata['variables'][] = [
                'name' => $row['code'],
                'label' => $row['formula_name'],
                'group' => 'Công thức đã cấu hình',
                'type' => $row['formula_type'],
                'unit' => '',
                'description' => 'Kết quả từ công thức có thứ tự tính nhỏ hơn.',
                'source' => 'payroll_formulas',
                'example' => null,
                'availability' => 'formula',
            ];
        }
        $this->setJsonResponse(['success' => true, 'data' => $metadata]);
    }

    /** Inspect a draft or a whole group without executing any formula. */
    public function validateFormula(): void
    {
        $this->preview(false, false);
    }

    /** Run only the draft and its required dependencies. */
    public function testFormula(): void
    {
        $this->preview(true, false);
    }

    /** Run the selected group with request-local input values. */
    public function testSet(): void
    {
        $this->preview(true, true);
    }

    /** Reuse the write allowlist and validate the entire projected configuration for a draft. */
    private function preview(bool $run, bool $set): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->authorizedSetup($run ? 'test' : 'view');
        $data = $this->request->getData();
        if (!is_array($data) || !is_array($data['values'] ?? [])) {
            throw new ApiProblemException('Dữ liệu chạy thử không hợp lệ.', 422);
        }
        $draft = $data['draft'] ?? null;
        $group = $this->groupId($table, $data['payroll_group_id'] ?? null);
        $target = null;
        if ($draft !== null && !$set) {
            if (!is_array($draft) || array_is_list($draft)) {
                throw new ApiProblemException('Công thức thử không hợp lệ.', 422);
            }
            $id = $draft['id'] ?? null;
            if ($id !== null && !$this->isValidIntegerId($id, max: PayrollFormulasTable::MAX_ID)) {
                throw new ApiProblemException('ID công thức không hợp lệ.', 422);
            }
            $row = $id === null ? $table->newEmptyEntity() : $table->find('visible')->where(['id' => $id])->first();
            if ($row === null) {
                throw new ApiProblemException('Không tìm thấy công thức.', 404);
            }
            if ($id === null) {
                // A scratch expression can be checked before the user names or orders it.
                $draft['code'] = ($draft['code'] ?? '') === '' ? '_TRIAL_' . bin2hex(random_bytes(6)) : $draft['code'];
                $draft['formula_name'] = ($draft['formula_name'] ?? '') === '' ? 'Chạy thử' : $draft['formula_name'];
                $draft['order_no'] = ($draft['order_no'] ?? '') === '' ? 2147483647 : $draft['order_no'];
                $draft['payroll_group_id'] ??= $group;
                $draft['is_all_payroll_group'] ??= $draft['payroll_group_id'] === null;
            }
            $table->patchEntity($row, array_intersect_key($draft, $table::WRITE_FIELDS));
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Công thức không hợp lệ.');

                return;
            }
            $rows = $table->proposed($row);
            $target = $row->get('code');
            $group = $row->get('payroll_group_id');
        } else {
            if ($draft !== null || ($run && !$set) || $group === null) {
                throw new ApiProblemException('Cần chọn nhóm lương hoặc nhập công thức thử.', 422);
            }
            $rows = $table->configuration();
        }
        $service = new PayrollFormulaService(new PayrollFormulaRegistry($table->getConnection()));
        try {
            $result = $run
                ? $service->trial($rows, $group, $data['values'] ?? [], $target)
                : $service->inspect($rows, $group, $target);
        } catch (InvalidArgumentException $e) {
            throw new ApiProblemException($e->getMessage(), 422);
        }
        $this->setJsonResponse(['success' => true, 'data' => $result]);
    }

    /** Only an active payroll group can be used as a trial scope. */
    private function groupId(PayrollFormulasTable $table, mixed $id): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }
        if (
            !$this->isValidIntegerId($id, max: PayrollFormulasTable::MAX_ID)
            || !$table->getAssociation('PayrollGroups')->getTarget()->find('visible')->where(['id' => $id])->count()
        ) {
            throw new ApiProblemException('Nhóm lương không hợp lệ.', 422);
        }

        return (int)$id;
    }
}
