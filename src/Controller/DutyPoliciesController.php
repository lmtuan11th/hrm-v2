<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\DutyPolicy;
use App\Model\Table\DutyPoliciesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use App\Service\OrgStructureHierarchyService;
use App\Service\OptionService;

class DutyPoliciesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyPolicies');
        $this->Authorization->authorize($table, 'index');
        $permissions = $this->getCrudPermissions($table);
        $this->set([
            'pageTitle' => 'Chính sách trực và ra trực',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $permissions,
            'supportsLogPolicy' => $table->supportsLogPolicy(),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyPolicies');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'org_structure_id']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }

        $query = $table->find('visible')->find('withNames');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . $filters['keyword'] . '%';
            $query->where(['OR' => [
                'DutyPolicies.code LIKE' => $pattern,
                'DutyPolicies.policy_name LIKE' => $pattern,
                'DutyPolicies.description LIKE' => $pattern,
            ]]);
        }
        if ($filters['org_structure_id'] !== '') {
            if (!$this->isValidIntegerId($filters['org_structure_id'], max: Rules::MAX_UNSIGNED_ID)) {
                throw new ApiProblemException('ID bộ lọc không hợp lệ.', 422);
            }
            $query->where(['DutyPolicies.org_structure_id' => (int)$filters['org_structure_id']]);
        }
        $fields = ['id', 'code', 'policy_name', 'date_effective', 'is_active', 'org_structure_id', 'att_grade_type_id'];
        if ($table->supportsLogPolicy()) {
            $fields[] = 'requires_attendance_log';
        }
        $rows = $query->select(array_map($table->aliasField(...), $fields))
            ->orderBy(['DutyPolicies.id' => 'DESC'])->limit(3000)->enableHydration(false)->all()
            ->map(static fn(array $row): array => DutyFields::format(
                $row + ['requires_attendance_log' => true],
                DutyPoliciesTable::FORMATS,
            ))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows, 'limit' => 3000]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyPolicies');
        $this->Authorization->authorize($table, 'view');
        $connection = $table->getConnection();
        $this->setJsonResponse(['success' => true, 'data' => [
            'org_structures' => (new OrgStructureHierarchyService($this->fetchTable('OrgStructures')))->getTreeOptions(),
            'att_grade_types' => OptionService::getReferenceList($connection, 'att_grade_types'),
        ]]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyPolicies');
        $this->Authorization->authorize($table, 'view');
        $fields = DutyPolicy::WRITE_FIELDS;
        if (!$table->supportsLogPolicy()) {
            unset($fields['requires_attendance_log']);
        }
        $row = $table->find('visible')->find('withNames')->where(['DutyPolicies.id' => $this->requireId($id)])
            ->select(array_map($table->aliasField(...), ['id', ...array_keys($fields)]))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $row['requires_attendance_log'] ??= true;
        $row['stored_labels'] = [
            'att_grade_type_id' => $row['grade_name'],
        ];
        $this->setJsonResponse(['success' => true, 'data' => DutyFields::format($row, DutyPoliciesTable::FORMATS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('DutyPolicies');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'patch']);
        $table = $this->fetchTable('DutyPolicies');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('DutyPolicies');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        Rules::write($table->getConnection(), function () use ($table, $id): void {
            $row = $this->record($table, $id, lock: true);
            $this->assertEditable($table, $row);
            if ($table->usedByRules((int)$row->id)) {
                throw new ApiProblemException('Bản ghi đang được tham chiếu.', 422);
            }
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => [], 'checkRules' => false])) {
                throw new ApiProblemException('Không thể xóa bản ghi.', 422);
            }
        });
        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa mềm.']);
    }

    private function saveRecord(DutyPoliciesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, DutyPolicy::WRITE_FIELDS));
        if (!$table->supportsLogPolicy() && array_key_exists('requires_attendance_log', $input)) {
            throw new ApiProblemException('Cần nâng cấp cấu trúc chính sách trực trước khi lưu tùy chọn này.', 422);
        }
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        foreach (['morning_start', 'morning_end', 'afternoon_start', 'afternoon_end', 'night_start', 'night_end'] as $field) {
            if (is_string($input[$field] ?? null) && preg_match('/\\A[0-9]{2}:[0-9]{2}\\z/', $input[$field])) {
                $input[$field] .= ':00';
            }
        }
        if ($id === null) {
            if ($table->supportsLogPolicy()) {
                $input += ['requires_attendance_log' => true];
            }
            $input += [
                'is_active' => true,
                'night_end_next_day' => true,
                'auto_suggest_rest' => true,
                'default_rest_type' => 3,
                'overtime_handling' => 'SEPARATE',
            ];
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $id, $input): DutyPolicy|false {
            $restored = $id === null ? $this->findDeleted($table, $input) : null;
            $row = $id === null ? ($restored ?? $table->newEmptyEntity()) : $this->record($table, $id, lock: true);
            if (!$row->isNew()) {
                $this->assertEditable($table, $row);
            }
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            if ($restored !== null) {
                $row->set('is_deleted', false);
            }
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                if (isset($row->getError('code')['uniqueCode'])) {
                    $this->setJsonResponse([
                        'success' => false, 'error_code' => 'DUPLICATE_CODE',
                        'message' => 'Mã đã tồn tại.', 'errors' => $row->getErrors(),
                    ], 409);
                } else {
                    $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');
                }

                return false;
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => 'Đã lưu dữ liệu.',
                'data' => [
                    'id' => $saved->id,
                    'requires_attendance_log' => (int)($saved->requires_attendance_log ?? true),
                ],
            ]);
        }
    }

    private function assertEditable(DutyPoliciesTable $table, DutyPolicy $row): void
    {
        if ($table->usedByDuties((int)$row->id)) {
            throw new ApiProblemException('Bản ghi đang được sử dụng. Hãy giữ phiên bản đã áp dụng.', 422);
        }
    }

    private function findDeleted(DutyPoliciesTable $table, array $input): ?DutyPolicy
    {
        $keys = ['code'];
        foreach ($keys as $key) {
            if (!is_string($input[$key] ?? null) && !is_int($input[$key] ?? null)) {
                return null;
            }
        }
        $query = $table->find()->where(['is_deleted' => 1] + array_intersect_key($input, array_fill_keys($keys, true)));

        return Rules::locked($query, $table->getConnection())->first();
    }

    private function record(DutyPoliciesTable $table, int $id, bool $lock = false): DutyPolicy
    {
        $query = $table->find('visible')->useWriteRole()->where([$table->aliasField('id') => $id]);
        if ($lock) {
            Rules::locked($query, $table->getConnection());
        }

        return $query->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
    }
    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: Rules::MAX_UNSIGNED_ID)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
