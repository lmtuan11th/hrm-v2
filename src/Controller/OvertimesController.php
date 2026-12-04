<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Overtime;
use App\Model\Table\OvertimesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OptionService;

class OvertimesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Overtimes');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Tăng ca',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Overtimes');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters([
            'code', 'status', 'date_from', 'date_to', 'employee_id', 'shift_id', 'overtime_type_id',
        ]);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }

        $query = $table->find('visible')->find('withNames');
        foreach (['code', 'status'] as $field) {
            if ($filters[$field] !== '') {
                $query->where([$table->aliasField($field) . ' LIKE' => '%' . $filters[$field] . '%']);
            }
        }
        foreach (['employee_id', 'shift_id', 'overtime_type_id'] as $field) {
            if ($filters[$field] === '') {
                continue;
            }
            if (!$this->isValidIntegerId($filters[$field])) {
                throw new ApiProblemException('ID bộ lọc không hợp lệ.', 422);
            }
            if ($field === 'overtime_type_id') {
                $slots = array_map(static fn(int $slot): string => 'Overtimes.overtime_type_id' . $slot, OvertimesTable::SLOTS);
                $query->where(['OR' => array_fill_keys($slots, (int)$filters[$field])]);
            } else {
                $query->where([$table->aliasField($field) => (int)$filters[$field]]);
            }
        }
        Rules::filterDateRange($query, 'Overtimes.work_date', $filters['date_from'], $filters['date_to']);
        $rows = $query->select(array_map($table->aliasField(...), [
            'id', 'code', 'work_date', 'in_time', 'out_time',
            'register_hours1', 'register_hours2', 'register_hours3', 'register_hours4', 'approved_hours',
            'status', 'duration_type', 'reason_ot', 'created',
        ]))->orderBy(['Overtimes.work_date' => 'DESC', 'Overtimes.id' => 'DESC'])
            ->enableHydration(false)->all()
            ->map(static fn(array $row): array => Rules::dates($row, OvertimesTable::DATES))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Overtimes');
        $this->Authorization->authorize($table, 'view');
        $id = $this->requireId($id);
        $row = $table->find('visible')->find('withNames')->where(['Overtimes.id' => $id])
            ->select(array_map($table->aliasField(...), ['id', ...array_keys(Overtime::WRITE_FIELDS)]))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $row['stored_labels'] = [
            'shift_id' => $row['shift_name'] ?: $row['shift_code'],
        ];
        foreach (OvertimesTable::SLOTS as $slot) {
            $row['stored_labels']['overtime_type_id' . $slot] =
                $row['overtime_type_' . $slot . '_name'] ?: $row['overtime_type_' . $slot . '_code'];
        }
        $this->setJsonResponse(['success' => true, 'data' => Rules::dates($row, OvertimesTable::DATES)]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Overtimes');
        $this->Authorization->authorize($table, 'view');
        $connection = $table->getConnection();
        $this->setJsonResponse(['success' => true, 'data' => [
            'overtime_types' => OptionService::getReferenceList($connection, 'overtime_types', nullIsActive: false),
            'shifts' => OptionService::getReferenceList($connection, 'shifts', nullIsActive: false),
            'filter_shifts' => OptionService::getReferenceList($connection, 'shifts', includeDeleted: true),
            'filter_overtime_types' => OptionService::getReferenceList($connection, 'overtime_types', includeDeleted: true),
        ]]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('Overtimes');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'patch']);
        $table = $this->fetchTable('Overtimes');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('Overtimes');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $deleted = Rules::write($table->getConnection(), function () use ($table, $id): bool {
            $row = $this->getRecord($table, $id, lock: true);
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => [], 'checkRules' => false])) {
                $this->setEntityErrorResponse($row, 'Không thể xóa bản ghi.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa bản ghi.']);
        }
    }

    private function saveRecord(OvertimesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, Overtime::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $input, $id): Overtime|false {
            $row = $id === null ? $table->newEmptyEntity() : $this->getRecord($table, $id, lock: true);
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if ($row->isNew()) {
                $row->unset('modified_by');
            }
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');

                return false;
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu dữ liệu.', 'data' => ['id' => $saved->id]]);
        }
    }

    private function getRecord(OvertimesTable $table, int $id, bool $lock = false): Overtime
    {
        $query = $table->find('visible')->where(['Overtimes.id' => $id]);
        if ($lock) {
            Rules::locked($query, $table->getConnection());
        }

        return $query->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
    }

    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: 2147483647)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
