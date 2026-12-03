<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Discipline;
use App\Model\Table\DisciplinesTable;
use App\Service\HrmRecordAttachmentService;
use App\Service\OptionService;
use Cake\Database\Driver\Mysql;
use Cake\Database\Exception\QueryException;
use Cake\Http\Response;
use Cake\Log\Log;
use DateTimeInterface;
use InvalidArgumentException;
use PDOException;

class DisciplinesController extends AppController
{
    private const FIELDS = [
        'code',
        'discipline_no',
        'employee_id',
        'discipline_type_id',
        'fault_type_id',
        'employee_signed_id',
        'discipline_level',
        'date_violation',
        'date_review',
        'date_issued',
        'date_start',
        'date_end',
        'discipline_reason',
        'description_fault',
        'discipline_value',
        'description',
    ];
    private const LIST_FIELDS = [
        'Disciplines.id',
        'Disciplines.code',
        'Disciplines.discipline_no',
        'Disciplines.employee_id',
        'Disciplines.discipline_type_id',
        'Disciplines.date_issued',
        'Disciplines.discipline_value',
    ];
    private const SORT_FIELDS = [
        'code' => 'Disciplines.code',
        'discipline_no' => 'Disciplines.discipline_no',
        'employee_name' => 'Employees.employee_name',
        'type_name' => 'DisciplineTypes.discipline_type_name',
        'date_issued' => 'Disciplines.date_issued',
        'discipline_value' => 'Disciplines.discipline_value',
    ];

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Disciplines');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Kỷ luật',
            'breadcrumbs' => [
                ['title' => 'Quản lý nhân sự', 'url' => null],
                ['title' => 'Kỷ luật', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Disciplines');
        $this->Authorization->authorize($table, 'view');
        $input = $this->getStringQueryFilters([
            'code', 'keyword', 'employee_id', 'discipline_type_id', 'date_from', 'date_to', 'page', 'page_size',
            'sort_by', 'sort_direction',
        ], 100);
        $query = $table->find('visible')->find('withLabels');
        $code = $input['code'] !== '' ? $input['code'] : $input['keyword'];
        if ($code !== '') {
            if (!mb_check_encoding($code, 'UTF-8') || str_contains($code, "\0")) {
                throw new ApiProblemException('Mã tìm kiếm không hợp lệ.', 400);
            }
            $query->where(['Disciplines.code LIKE' => '%' . addcslashes($code, '%_\\') . '%']);
        }
        foreach (['employee_id', 'discipline_type_id'] as $field) {
            if ($input[$field] !== '') {
                $query->where(['Disciplines.' . $field => $this->requireId($input[$field])]);
            }
        }
        $from = $input['date_from'] === '' ? null : $this->parseDate($input['date_from']);
        $to = $input['date_to'] === '' ? null : $this->parseDate($input['date_to']);
        if ($from !== null && $to !== null && $from > $to) {
            throw new ApiProblemException('Ngày quyết định từ không được sau ngày quyết định đến.', 400);
        }
        if ($from !== null) {
            $query->where(['Disciplines.date_issued >=' => $from . ' 00:00:00']);
        }
        if ($to !== null) {
            $query->where(['Disciplines.date_issued <=' => $to . ' 23:59:59']);
        }

        $size = $input['page_size'] === '' ? 20 : $this->requireId($input['page_size']);
        if (!in_array($size, [10, 20, 50, 100], true)) {
            throw new ApiProblemException('Số dòng mỗi trang không hợp lệ.', 400);
        }
        $total = $query->count();
        $requested = $input['page'] === '' ? 1 : $this->requireId($input['page']);
        $page = min($requested, max(1, (int)ceil($total / $size)));
        $sortBy = self::SORT_FIELDS[$input['sort_by']] ?? 'Disciplines.id';
        $direction = $input['sort_direction'] === 'asc' ? 'ASC' : 'DESC';
        $order = [$sortBy => $direction] + ['Disciplines.id' => 'DESC'];
        $rows = $query->select(self::LIST_FIELDS)->orderBy($order)
            ->limit($size)->page($page)->enableHydration(false)->toArray();

        $this->setJsonResponse([
            'success' => true,
            'data' => array_map($this->formatDates(...), $rows),
            'meta' => ['total' => $total, 'page' => $page, 'page_size' => $size],
        ]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Disciplines');
        $this->Authorization->authorize($table, 'view');
        $options = [
            'discipline_types' => OptionService::getList($table->getAssociation('DisciplineTypes')->getTarget(), 'discipline_type_name'),
            'fault_types' => OptionService::getList($table->getAssociation('FaultTypes')->getTarget(), 'fault_type_name'),
        ];
        $this->setJsonResponse(['success' => true, 'data' => $options]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Disciplines');
        $this->Authorization->authorize($table, 'view');
        $record = $table->find('visible')->find('withLabels')->select(
            array_map(static fn(string $field): string => 'Disciplines.' . $field, [
                'id', ...self::FIELDS, 'file_attached', 'created', 'modified',
            ])
        )->where(['Disciplines.id' => $this->requireId($id)])->first();
        if ($record === null) {
            throw new ApiProblemException('Không tìm thấy hồ sơ.', 404);
        }
        $data = $record->extract(['id', ...self::FIELDS, 'created', 'modified', 'employee_code', 'employee_name', 'type_name', 'fault_type_name', 'signed_employee_code', 'signed_employee_name']);
        $data['has_attachment'] = $record->file_attached !== null && $record->file_attached !== '';
        $this->setJsonResponse(['success' => true, 'data' => $this->formatDates($data)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('Disciplines');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'post']);
        $table = $this->fetchTable('Disciplines');
        $this->Authorization->authorize($table, 'edit');
        // PHP parses multipart uploads on POST. Plain record updates use PUT.
        if ($this->request->is('post') && $this->request->getUploadedFile('attachment') === null) {
            throw new ApiProblemException('POST cập nhật yêu cầu tệp đính kèm.', 400);
        }
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('Disciplines');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $record = $this->getVisible($table, $id, lock: true);
            $record->set('is_deleted', true);
            $record->set('modified_by', (string)$this->currentUserId());
            if (!$table->save($record, ['associated' => [], 'atomic' => false, 'checkRules' => false])) {
                $this->setEntityErrorResponse($record, 'Không thể xóa hồ sơ.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa mềm hồ sơ.']);
        }
    }

    public function download(?string $id = null): Response
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Disciplines');
        $this->Authorization->authorize($table, 'view');
        $record = $this->getVisible($table, $this->requireId($id));
        $path = (new HrmRecordAttachmentService())->find($record->file_attached, 'disciplines');
        if ($path === null) {
            throw new ApiProblemException('Tệp đính kèm không khả dụng.', 404);
        }

        return $this->getResponse()->withFile($path, ['download' => true, 'name' => basename($path)])
            ->withHeader('X-Content-Type-Options', 'nosniff');
    }

    private function saveRecord(DisciplinesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu hồ sơ không hợp lệ.', 400);
        }
        $fields = array_intersect_key($input, array_flip(self::FIELDS));
        foreach ($fields as $field => $value) {
            if ($value !== null && !is_scalar($value)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Kiểu dữ liệu không hợp lệ.',
                    'error_code' => 'VALIDATION_FAILED',
                    'errors' => [$field => ['Kiểu dữ liệu không hợp lệ.']],
                ], 422);

                return;
            }
            $value = is_string($value) ? trim($value) : $value;
            $fields[$field] = $value === '' ? null : $value;
        }
        if (is_int($fields['discipline_value'] ?? null)) {
            $fields['discipline_value'] = (string)$fields['discipline_value'];
        }

        $file = $this->request->getUploadedFile('attachment');
        if (($input['attachment'] ?? null) !== null && ($input['attachment'] ?? '') !== '' && $file === null) {
            throw new ApiProblemException('Tệp đính kèm không hợp lệ.', 400);
        }
        if ($file?->getError() === UPLOAD_ERR_NO_FILE) {
            $file = null;
        }
        $remove = $input['remove_attachment'] ?? false;
        if (!in_array($remove, [0, 1, '0', '1', false, true], true)) {
            throw new ApiProblemException('Yêu cầu gỡ tệp không hợp lệ.', 400);
        }
        if ($id !== null && $fields === [] && $file === null && !$remove) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $storage = new HrmRecordAttachmentService();
        $newPath = null;
        $oldPath = null;
        $saved = false;
        try {
            $saved = $table->getConnection()->transactional(function () use (
                $table, $fields, $file, $remove, $id, $storage, &$newPath, &$oldPath
            ): Discipline|false {
                $record = $id === null ? $table->newEmptyEntity() : $this->getVisible($table, $id, lock: true);
                $values = $fields;
                foreach (DisciplinesTable::DATE_FIELDS as $field) {
                    $day = $values[$field] ?? null;
                    $prior = $record->get($field);
                    if (is_string($day) && strlen($day) === 10 && $prior instanceof DateTimeInterface) {
                        $values[$field] = $day . ' ' . $prior->format('H:i:s');
                    }
                }
                $table->patchEntity($record, $values, ['fields' => array_keys($values), 'associated' => []]);
                if ($record->hasErrors()) {
                    $this->setEntityErrorResponse($record, 'Dữ liệu hồ sơ không hợp lệ.');

                    return false;
                }
                $oldPath = $record->file_attached;
                if ($file !== null) {
                    try {
                        $newPath = $storage->store($file, 'disciplines');
                        $record->set('file_attached', $newPath);
                    } catch (InvalidArgumentException $error) {
                        $record->setError('attachment', [$error->getMessage()]);
                        $this->setEntityErrorResponse($record, 'Tệp đính kèm không hợp lệ.');

                        return false;
                    }
                } elseif ($remove && $id !== null) {
                    $record->set('file_attached', null);
                }

                $record->set($id === null ? 'created_by' : 'modified_by', (string)$this->currentUserId());
                if ($id === null) {
                    $record->set('is_deleted', false);
                }
                if (!$table->save($record, ['associated' => [], 'atomic' => false])) {
                    if (isset($record->getError('code')['uniqueCode'])) {
                        $this->duplicateCode();
                    } else {
                        $this->setEntityErrorResponse($record, 'Không thể lưu hồ sơ.');
                    }

                    return false;
                }

                return $record;
            });
        } catch (QueryException | PDOException $error) {
            $duplicate = $this->findMysqlDuplicateKey($error);
            if ($duplicate !== null && str_contains((string)($duplicate->errorInfo[2] ?? ''), 'uq_disciplines_code')) {
                $this->duplicateCode();

                return;
            }
            throw $error;
        } finally {
            if ($saved === false && $newPath !== null) {
                $storage->remove($newPath, 'disciplines');
            }
        }
        if ($saved !== false) {
            if ($oldPath !== null && $oldPath !== $saved->file_attached) {
                try {
                    $referenced = $table->find()->useWriteRole()->where(['file_attached' => $oldPath])->first() !== null;
                    if (!$referenced) {
                        $storage->remove($oldPath, 'disciplines');
                    }
                } catch (QueryException | PDOException) {
                    Log::warning('Không thể kiểm tra tham chiếu của tệp quyết định sau cập nhật.');
                }
            }
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu hồ sơ.', 'data' => ['id' => $saved->id]]);
        }
    }

    private function getVisible(DisciplinesTable $table, int $id, bool $lock = false): Discipline
    {
        $query = $table->find('visible')->where(['Disciplines.id' => $id]);
        if ($lock) {
            $query->useWriteRole();
            if ($table->getConnection()->getDriver() instanceof Mysql) {
                $query->epilog('FOR UPDATE');
            }
        }
        $record = $query->first();
        if ($record === null) {
            throw new ApiProblemException('Không tìm thấy hồ sơ.', 404);
        }

        return $record;
    }

    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id)) {
            throw new ApiProblemException('ID hoặc giá trị phân trang không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function duplicateCode(): void
    {
        $message = 'Mã hồ sơ đã tồn tại, kể cả bản ghi đã xóa.';
        $this->setJsonResponse([
            'success' => false,
            'message' => $message,
            'error_code' => 'DUPLICATE_CODE',
            'errors' => ['code' => ['uniqueCode' => $message]],
        ], 409);
    }

    private function formatDates(array $row): array
    {
        foreach ([...DisciplinesTable::DATE_FIELDS, 'created', 'modified'] as $field) {
            if (($row[$field] ?? null) instanceof DateTimeInterface) {
                $row[$field] = $row[$field]->format('Y-m-d H:i:s');
            }
        }

        return $row;
    }
}
