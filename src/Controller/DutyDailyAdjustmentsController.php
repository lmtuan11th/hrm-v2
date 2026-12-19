<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\DutyDailyAdjustmentsTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;

class DutyDailyAdjustmentsController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyDailyAdjustments');
        $this->Authorization->authorize($table, 'index');
        $permissions = ['view' => true, 'create' => false, 'edit' => false, 'delete' => false];
        $this->set([
            'pageTitle' => 'Đối soát công trực',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $permissions,
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyDailyAdjustments');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'employee_id', 'date_from', 'date_to']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }

        $query = $table->find('visible')->find('withNames');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . $filters['keyword'] . '%';
            $query->where(['OR' => [
                'Employees.code LIKE' => $pattern,
                'Employees.employee_name LIKE' => $pattern,
            ]]);
        }
        if ($filters['employee_id'] !== '') {
            if (!$this->isValidIntegerId($filters['employee_id'], max: 2147483647)) {
                throw new ApiProblemException('ID bộ lọc không hợp lệ.', 422);
            }
            $query->where(['DutyDailyAdjustments.employee_id' => (int)$filters['employee_id']]);
        }
        DutyFields::applyDateFilter($query, 'DutyDailyAdjustments.work_date', $filters['date_from'], $filters['date_to']);
        $rows = $query->select($this->responseFields($table))
            ->orderBy(['DutyDailyAdjustments.id' => 'DESC'])->limit(3000)->enableHydration(false)->all()
            ->map(static fn(array $row): array => DutyFields::format($row, DutyDailyAdjustmentsTable::FORMATS))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows, 'limit' => 3000]);
    }

    /** Support both the original and extended Duty schemas. */
    private function responseFields(DutyDailyAdjustmentsTable $table, bool $detail = false): array
    {
        $fields = [
            'id',
            'work_date',
            'duty_rest_id',
            'worked_mask',
            'base_paid_days',
            'target_paid_days',
            'adjustment_paid_days',
            'calculated_at',
        ];
        if ($table->getSchema()->hasColumn('employee_duty_id')) {
            array_push($fields, 'employee_duty_id', 'source_duty_ids', 'verified_mask', 'duty_credit_rule_id');
        }
        if ($detail) {
            array_push($fields, 'employee_id', 'attendance_id', 'duty_policy_id');
        }

        return array_map($table->aliasField(...), $fields);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyDailyAdjustments');
        $this->Authorization->authorize($table, 'view');
        $this->setJsonResponse(['success' => true, 'data' => []]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyDailyAdjustments');
        $this->Authorization->authorize($table, 'view');
        $row = $table->find('visible')->find('withNames')->where(['DutyDailyAdjustments.id' => $this->requireId($id)])
            ->select($this->responseFields($table, detail: true))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $this->setJsonResponse(['success' => true, 'data' => DutyFields::format($row, DutyDailyAdjustmentsTable::FORMATS)]);
    }

    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: Rules::MAX_UNSIGNED_ID)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
