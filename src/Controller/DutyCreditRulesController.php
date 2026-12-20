<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\DutyCreditRule;
use App\Model\Table\DutyCreditRulesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use App\Service\OptionService;

class DutyCreditRulesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyCreditRules');
        $this->Authorization->authorize($table, 'index');
        $permissions = $this->getCrudPermissions($table);
        $this->set([
            'pageTitle' => 'Quy tắc công trực và ra trực',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $permissions,
            'directEnabled' => $table->getSchema()->hasColumn('day_type'),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyCreditRules');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'duty_policy_id']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }

        $query = $table->find('visible')->find('withNames');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . $filters['keyword'] . '%';
            $query->where(['OR' => [
                'DutyCreditRules.description LIKE' => $pattern,
                'DutyPolicies.policy_name LIKE' => $pattern,
                'DutyPolicies.code LIKE' => $pattern,
                $query->expr()->like('DutyCreditRules.duty_policy_id', $pattern, 'string'),
            ]]);
        }
        if ($filters['duty_policy_id'] !== '') {
            if (!$this->isValidIntegerId($filters['duty_policy_id'], max: Rules::MAX_UNSIGNED_ID)) {
                throw new ApiProblemException('ID bộ lọc không hợp lệ.', 422);
            }
            $query->where(['DutyCreditRules.duty_policy_id' => (int)$filters['duty_policy_id']]);
        }
        $rows = $query->select($this->responseFields($table))
            ->orderBy(['DutyCreditRules.id' => 'DESC'])->limit(3000)->enableHydration(false)->all()
            ->map(static fn(array $row): array => DutyFields::format($row, DutyCreditRulesTable::FORMATS))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows, 'limit' => 3000]);
    }

    /** Support both the original and extended Duty schemas. */
    private function responseFields(DutyCreditRulesTable $table): array
    {
        $fields = array_intersect(['id', ...array_keys(DutyCreditRule::WRITE_FIELDS)], $table->getSchema()->columns());

        return array_map($table->aliasField(...), array_values($fields));
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyCreditRules');
        $this->Authorization->authorize($table, 'view');
        $connection = $table->getConnection();
        $this->setJsonResponse(['success' => true, 'data' => [
            'duty_policies' => OptionService::getReferenceList($connection, 'duty_policies', enabledOnly: true),
        ]]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyCreditRules');
        $this->Authorization->authorize($table, 'view');
        $row = $table->find('visible')->find('withNames')->where(['DutyCreditRules.id' => $this->requireId($id)])
            ->select($this->responseFields($table))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $row['stored_labels'] = [
            'duty_policy_id' => $row['policy_name'],
        ];
        $this->setJsonResponse(['success' => true, 'data' => DutyFields::format($row, DutyCreditRulesTable::FORMATS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('DutyCreditRules');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'patch']);
        $table = $this->fetchTable('DutyCreditRules');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('DutyCreditRules');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        Rules::write($table->getConnection(), function () use ($table, $id): void {
            $row = $this->record($table, $id, lock: true);
            $this->assertEditable($table, $row);
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => [], 'checkRules' => false])) {
                throw new ApiProblemException('Không thể xóa bản ghi.', 422);
            }
        });
        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa mềm.']);
    }

    private function saveRecord(DutyCreditRulesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, DutyCreditRule::WRITE_FIELDS));
        if (array_diff(array_keys($input), $table->getSchema()->columns())) {
            throw new ApiProblemException('Chưa áp dụng cấu trúc quy tắc công trực.', 422);
        }
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $id, $input): DutyCreditRule|false {
            $restored = $id === null ? $this->findDeleted($table, $input) : null;
            $row = $id === null ? ($restored ?? $table->newEmptyEntity()) : $this->record($table, $id, lock: true);
            if (!$row->isNew()) {
                $this->assertEditable($table, $row);
            }
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if (!$row->isNew() && ($row->getOriginal('day_type') === null) !== ($row->get('day_type') === null)) {
                throw new ApiProblemException('Không thể chuyển nhóm quy tắc. Hãy tạo quy tắc mới.', 422);
            }
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            if ($restored !== null) {
                $row->set('is_deleted', false);
            }
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');

                return false;
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => 'Đã lưu dữ liệu.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }

    private function assertEditable(DutyCreditRulesTable $table, DutyCreditRule $row): void
    {
        $used = $row->get('day_type') !== null
            ? $table->hasSnapshot((int)$row->id)
            : $table->hasApprovedDuties((int)$row->duty_policy_id);
        if ($used) {
            throw new ApiProblemException('Bản ghi đang được sử dụng. Hãy giữ phiên bản đã áp dụng.', 422);
        }
    }

    private function findDeleted(DutyCreditRulesTable $table, array $input): ?DutyCreditRule
    {
        $keys = isset($input['day_type'])
            ? ['duty_policy_id', 'day_type', 'duty_mask', 'date_effective']
            : ['duty_policy_id', 'rest_type', 'worked_mask'];
        if (
            isset($input['date_effective']) && (!is_string($input['date_effective'])
            || !DutyFields::validDate($input['date_effective']))
        ) {
            return null;
        }
        foreach ($keys as $key) {
            if (!is_string($input[$key] ?? null) && !is_int($input[$key] ?? null)) {
                return null;
            }
        }
        $query = $table->find()->where(['is_deleted' => 1] + array_intersect_key($input, array_fill_keys($keys, true)));

        return Rules::locked($query, $table->getConnection())->first();
    }

    private function record(DutyCreditRulesTable $table, int $id, bool $lock = false): DutyCreditRule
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
