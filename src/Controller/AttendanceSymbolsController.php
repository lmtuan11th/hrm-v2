<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\AttendanceSymbol;
use App\Model\Table\AttendanceSymbolsTable;
use App\Service\Report\AttendanceSymbolResolver;
use Cake\Database\Exception\QueryException;
use DateTimeImmutable;
use PDOException;

class AttendanceSymbolsController extends AppController
{
    /** A separate permission set controls the version catalog. */
    public function index(): void
    {
        $table = $this->authorized('get', 'index');
        $this->set([
            'pageTitle' => 'Danh mục ký hiệu công',
            'pageDescription' => 'Quản lý ký hiệu và số ngày tham chiếu theo thời gian hiệu lực.',
            'breadcrumbs' => [['title' => 'Chấm công'], ['title' => 'Cấu hình chấm công'], ['title' => 'Ký hiệu công']],
            'symbolPermissions' => $this->getCrudPermissions($table),
            'categories' => $table->find()->select(['category'])->where(['is_deleted' => false])
                ->distinct()->orderByAsc('category')->all()->extract('category')->toList(),
        ]);
    }

    /** List all visible versions by default, including historical ones. */
    public function getList(): void
    {
        $table = $this->authorized('get', 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'category', 'effective_on', 'status']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        if ($filters['effective_on'] !== '') {
            $this->parseDate($filters['effective_on']);
        }
        $rows = $table->find('search', filters: $filters)->all()->map($this->present(...))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows]);
    }

    /** Show one version and its resolver support. */
    public function view(?string $id = null): void
    {
        $table = $this->authorized('get', 'view');
        $this->setJsonResponse(['success' => true, 'data' => $this->present($this->record($table, $id))]);
    }

    /** Start an independent rule. */
    public function add(): void
    {
        $this->write($this->authorized('post', 'add'), 'add');
    }

    /** Only future versions can be edited in place. */
    public function edit(?string $id = null): void
    {
        $this->write($this->authorized('put', 'edit'), 'edit', $id);
    }

    /** Close the open version and append its successor atomically. */
    public function createNextVersion(?string $id = null): void
    {
        $table = $this->authorized('post', 'add');
        $this->Authorization->authorize($table, 'edit');
        $this->write($table, 'next', $id);
    }

    /** A deleted version remains in the physical unique index. */
    public function delete(?string $id = null): void
    {
        $this->write($this->authorized('delete', 'delete'), 'delete', $id);
    }

    /** Check the method and the matching CRUD permission before reading the catalog. */
    private function authorized(string $method, string $action): AttendanceSymbolsTable
    {
        $this->request->allowMethod([$method]);
        $table = $this->fetchTable('AttendanceSymbols');
        $this->Authorization->authorize($table, $action);

        return $table;
    }

    /** Read from the writer so a waiting request sees the latest committed version. */
    private function record(AttendanceSymbolsTable $table, ?string $id): AttendanceSymbol
    {
        if (!$this->isValidIntegerId($id)) {
            throw new ApiProblemException('ID ký hiệu công không hợp lệ.', 400);
        }
        $item = $table->find()->useWriteRole()->where(['id' => $id, 'is_deleted' => false])->first();
        if (!$item) {
            throw new ApiProblemException('Không tìm thấy phiên bản ký hiệu công.', 404);
        }

        return $item;
    }

    /** Keep decimals as exact strings on the edit form, including zero. */
    private function present(AttendanceSymbol $item): array
    {
        $row = $item->extract(['id', ...AttendanceSymbolsTable::FIELDS]);
        foreach (AttendanceSymbolsTable::MEASURES as $field) {
            $row[$field] = rtrim(rtrim(number_format((float)$row[$field], 6, '.', ''), '0'), '.');
        }
        $row['date_effective'] = $item->date_effective->format('Y-m-d');
        $row['date_expiry'] = $item->date_expiry?->format('Y-m-d');
        $today = date('Y-m-d');
        $row['status'] = match (true) {
            $row['date_effective'] > $today => 'future',
            $row['date_expiry'] && $row['date_expiry'] < $today => 'expired',
            default => 'current',
        };
        $row['supported'] = AttendanceSymbolResolver::supports($item->rule_key);
        $row['revision'] = hash('sha256', serialize($row));

        return $row;
    }

    /** Exclude audit data and reject attempts to reassign a rule. */
    private function payload(string $mode): array
    {
        $input = $this->request->getData();
        $data = array_intersect_key($input, array_flip(AttendanceSymbolsTable::FIELDS));
        if ($mode !== 'add' && array_key_exists('rule_key', $data)) {
            throw new ApiProblemException('Không được thay đổi mã nghiệp vụ.', 422);
        }
        if ($mode === 'edit' && !$data) {
            throw new ApiProblemException('Không có trường hợp lệ để cập nhật.', 400);
        }
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim($value);
            } elseif (is_float($value) && in_array($key, AttendanceSymbolsTable::MEASURES, true)) {
                if ($value >= 0 && $value < 10000 && abs($value - round($value, 6)) < 1e-12) {
                    $data[$key] = number_format($value, 6, '.', '');
                }
            }
        }
        foreach (['description', 'date_expiry'] as $field) {
            if (($data[$field] ?? null) === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }

    /** Reload after taking the lock. Returning false from transactional rolls back both saves. */
    private function write(AttendanceSymbolsTable $table, string $mode, ?string $id = null): void
    {
        $data = $mode === 'delete' ? [] : $this->payload($mode);
        try {
            $result = $table->withWriteLock(function () use ($table, $mode, $id, $data) {
                $existing = $mode === 'add' ? null : $this->record($table, $id);
                if ($existing) {
                    $before = $this->present($existing);
                    $revision = $this->request->getData('revision');
                    if ($revision !== null && $before['revision'] !== $revision) {
                        throw new ApiProblemException('Phiên bản đã thay đổi. Vui lòng tải lại.', 409);
                    }
                    if ($mode === 'next') {
                        if ($before['date_expiry'] !== null) {
                            throw new ApiProblemException('Chỉ tạo tiếp từ phiên bản chưa có ngày hết hiệu lực.', 409);
                        }
                    } elseif ($before['status'] !== 'future') {
                        throw new ApiProblemException('Phiên bản đã có hiệu lực. Hãy tạo phiên bản mới.', 409);
                    }
                }
                if ($mode === 'delete') {
                    $existing->set('is_deleted', true);

                    return $this->persist($table, $existing) ? $existing->id : false;
                }
                if ($mode === 'next') {
                    $data += array_diff_key($before, ['date_effective' => true, 'date_expiry' => true]);
                    $data = array_intersect_key($data, array_flip(AttendanceSymbolsTable::FIELDS));
                }
                $item = $mode === 'edit' ? $table->patchEntity($existing, $data) : $table->newEntity($data);
                if ($item->hasErrors()) {
                    $this->setEntityErrorResponse($item, 'Thông tin ký hiệu công không hợp lệ.');

                    return false;
                }
                $start = $item->date_effective->format('Y-m-d');
                if ($start < date('Y-m-d') || ($mode !== 'add' && $start === date('Y-m-d'))) {
                    throw new ApiProblemException('Không thể ghi hồi tố. Hãy chọn ngày hiệu lực tương lai.', 422);
                }
                if ($mode === 'next') {
                    if ($start <= $before['date_effective']) {
                        throw new ApiProblemException('Phiên bản mới phải bắt đầu sau phiên bản gốc.', 422);
                    }
                    $existing->date_expiry = (new DateTimeImmutable($start))->modify('-1 day')->format('Y-m-d');
                    if (!$this->persist($table, $existing)) {
                        return false;
                    }
                }
                $table->checkInterval($item);

                return $this->persist($table, $item) ? $item->id : false;
            });
        } catch (QueryException | PDOException $error) {
            if (!$this->findMysqlDuplicateKey($error)) {
                throw $error;
            }
            throw new ApiProblemException('Mã nghiệp vụ đã có phiên bản bắt đầu ngày này.', 409);
        }
        if ($result !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $mode === 'delete' ? 'Đã xóa phiên bản.' : 'Đã lưu phiên bản ký hiệu công.',
                'data' => ['id' => $result],
            ]);
        }
    }

    /** The audit columns store usernames, not integer account IDs. */
    private function persist(AttendanceSymbolsTable $table, AttendanceSymbol $item): bool
    {
        $actor = $this->currentUsername();
        if ($actor === '' || mb_strlen($actor) > 32) {
            throw new ApiProblemException('Tên tài khoản không phù hợp với trường lưu vết.', 422);
        }
        if ($item->isNew()) {
            $item->set('created_by', $actor);
            $item->set('is_deleted', false);
        }
        $item->set('modified_by', $actor);
        if ($item->hasErrors() || !$table->save($item, ['associated' => [], 'atomic' => false])) {
            $this->setEntityErrorResponse($item, 'Không thể lưu phiên bản ký hiệu công.');

            return false;
        }

        return true;
    }
}
