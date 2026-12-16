<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\WorkHistoryService;
use Cake\ORM\Exception\PersistenceFailedException;

class WorkHistoriesController extends AppController
{
    /** The same list and editor are available inside an authorized employee profile. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorized('index');
        $this->set([
            'pageTitle' => 'Lịch sử công tác',
            'breadcrumbs' => [['title' => 'Quản lý nhân sự', 'url' => null]],
            'historyPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    /** Page only after applying the employee, date and status filters. */
    public function getWorkHistories(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorized('view');
        $filters = $this->getStringQueryFilters([
            'keyword', ...WorkHistoriesTable::FILTER_IDS, 'at', 'status',
            'sort_by', 'sort_direction', 'page', 'page_size',
        ]);
        foreach (WorkHistoriesTable::FILTER_IDS as $field) {
            if ($filters[$field] !== '') {
                $this->requireId($filters[$field]);
            }
        }
        if ($filters['at'] !== '') {
            $this->parseDate($filters['at']);
        }
        if (
            ($filters['status'] !== '' && !isset(WorkHistoriesTable::STATUSES[$filters['status']]))
            || !in_array($filters['page_size'], ['', '20', '50', '100'], true)
            || !mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")
        ) {
            throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
        }
        $size = $filters['page_size'] === '' ? 20 : (int)$filters['page_size'];
        $page = $filters['page'] === '' ? 1 : $this->requireId($filters['page']);
        $query = $table->find('visible')->find('display')->find('filtered', filters: $filters);
        $total = $query->count();
        $page = min($page, max(1, (int)ceil($total / $size)));
        $rows = [];
        foreach ($query->limit($size)->page($page) as $record) {
            $record['status'] = WorkHistoriesTable::STATUSES[$record['status']];
            $rows[] = Rules::dates($record, WorkHistoriesTable::DATES);
        }
        $this->setJsonResponse([
            'success' => true,
            'data' => $rows,
            'meta' => ['page' => $page, 'page_size' => $size, 'total' => $total],
        ]);
    }

    /** Include archived labels only for the requested snapshot. */
    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $row = $this->authorized('view')->find('visible')->find('display', detail: true)
            ->where(['WorkHistories.id' => $this->requireId($id)])->first()
            ?? throw new ApiProblemException('Không tìm thấy lịch sử công tác.', 404);
        $this->setJsonResponse(['success' => true, 'data' => Rules::dates($row, WorkHistoriesTable::DATES)]);
    }

    /** Active catalogs for the history editor and search panel. */
    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorized('view');
        $this->setJsonResponse(['success' => true, 'data' => $table->formOptions()]);
    }

    /** Preview the current employee code before taking a new snapshot. */
    public function employeeCode(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $this->authorized('view');
        $row = $this->fetchTable('Employees')->find()->select(['id', 'code', 'employee_name'])
            ->where(Rules::active('Employees'))->where(['Employees.id' => $this->requireId($id)])
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy nhân viên.', 404);
        $this->setJsonResponse(['success' => true, 'data' => $row]);
    }

    /** Start a separate assignment without closing any existing history. */
    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $service = new WorkHistoryService($this->authorized('add'));
        $this->saveResult(fn() => $service->save($this->payload(), $this->currentUsername()));
    }

    /** Accept only the changed fields of an existing assignment. */
    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $service = new WorkHistoryService($this->authorized('edit'));
        $this->saveResult(fn() => $service->save($this->payload(), $this->currentUsername(), $this->requireId($id)));
    }

    /** Closing the source is a separate privilege from creating its successor. */
    public function createNext(?string $id = null): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->authorized('add');
        $this->Authorization->authorize($table, 'view');
        $input = $this->payload();
        $close = $input['close_previous'] ?? false;
        if (!in_array($close, [true, false, 1, 0, '1', '0'], true)) {
            throw new ApiProblemException('Xác nhận đóng lịch sử không hợp lệ.', 400);
        }
        if ($close) {
            $this->Authorization->authorize($table, 'edit');
        }
        $this->saveResult(fn() => (new WorkHistoryService($table))->createNextHistory(
            $this->requireId($id),
            $input,
            (bool)$close,
            $this->currentUsername(),
        ));
    }

    /** Archive a history without extending its predecessor. */
    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $service = new WorkHistoryService($this->authorized('delete'));
        $this->saveResult(
            fn() => $service->delete($this->requireId($id), $this->currentUsername()),
            'Đã xóa lịch sử công tác.',
        );
    }

    /** Resolve the policy on the table used for this action. */
    private function authorized(string $action): WorkHistoriesTable
    {
        $table = $this->fetchTable('WorkHistories');
        $this->Authorization->authorize($table, $action);

        return $table;
    }

    /** History keys are unsigned in the imported schema. */
    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: Rules::MAX_UNSIGNED_ID)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }

    /** Accept a record, never a batch of assignments. */
    private function payload(): array
    {
        $data = $this->request->getData();
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new ApiProblemException('Dữ liệu lịch sử không hợp lệ.', 400);
        }

        return $data;
    }

    /** Report field validation errors only after the transaction has rolled back. */
    private function saveResult(callable $operation, string $message = 'Đã lưu lịch sử công tác.'): void
    {
        try {
            $row = $operation();
        } catch (PersistenceFailedException $exception) {
            $this->setEntityErrorResponse($exception->getEntity(), 'Không thể lưu lịch sử công tác.');

            return;
        }
        $this->setJsonResponse(['success' => true, 'message' => $message, 'data' => ['id' => $row->id]]);
    }
}
