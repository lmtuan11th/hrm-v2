<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\BusinessTripsTable;
use App\Model\Table\HolidaysTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceInputService;
use App\Service\OrgStructureHierarchyService;
use Cake\ORM\Table;

/** HTTP contract shared by the calendar inputs consumed by Workday Analysis. */
trait AttendanceInputActionsTrait
{
    private const PERIODS = [
        'current' => 'Đang áp dụng',
        'future' => 'Sắp áp dụng',
        'past' => 'Đã kết thúc',
        'unknown' => 'Chưa xác định',
    ];

    /** Only reveal actions authorized by the module's own policy. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->inputTable('index');
        $permissions = $this->getCrudPermissions($table);
        if ($table instanceof BusinessTripsTable) {
            $permissions['approve'] = $this->Authorization->can($table, 'approve');
        }
        $this->set([
            'pageTitle' => self::TITLE,
            'periodOptions' => self::PERIODS,
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $permissions,
        ]);
    }

    /** A single employee or holiday calendar page, with server filtering and pagination. */
    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->inputTable('view');
        $keys = $table instanceof HolidaysTable ? ['country_id', 'year'] : ['employee_id', 'org_structure_id'];
        if ($table instanceof BusinessTripsTable) {
            $keys[] = 'status';
        }
        $filters = $this->getStringQueryFilters([
            'keyword', 'date_from', 'date_to', 'period', 'page', 'page_size', ...$keys,
        ]);
        foreach ($filters as $key => $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
            if ($value !== '' && (str_ends_with($key, '_id') || $key === 'page')) {
                $this->inputId($value);
            }
        }
        foreach (['date_from', 'date_to'] as $key) {
            if ($filters[$key] !== '') {
                $this->parseDate($filters[$key]);
            }
        }
        if (
            ($filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to'])
            || ($filters['period'] !== '' && !isset(self::PERIODS[$filters['period']]))
            || !in_array($filters['page_size'], ['', '20', '50', '100'], true)
            || (($filters['year'] ?? '') !== '' && !preg_match('/\A[1-9]\d{3}\z/', $filters['year']))
        ) {
            throw new ApiProblemException('Khoảng ngày, năm hoặc bộ lọc không hợp lệ.', 400);
        }
        $query = $table->find('visible')->find('screen')->find('calendar', filters: $filters);
        $total = $query->count();
        $size = (int)($filters['page_size'] ?: 20);
        $page = min((int)($filters['page'] ?: 1), max(1, (int)ceil($total / $size)));
        $rows = [];
        foreach ($query->limit($size)->page($page) as $row) {
            $rows[] = Rules::dates($row, $table::DATES);
        }
        $this->setJsonResponse([
            'success' => true,
            'data' => $rows,
            'meta' => ['page' => $page, 'page_size' => $size, 'total' => $total],
        ]);
    }

    /** Fetch only fields needed to reopen this module's form. */
    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->inputTable('view');
        $row = $table->find('visible')->find('screen', detail: true)
            ->where([$table->aliasField('id') => $this->inputId($id)])->first()
            ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $row = Rules::dates($row, $table::DATES);
        if ($table instanceof BusinessTripsTable) {
            $row['stored_labels'] = $table->storedLabels($row);
        } elseif ($table instanceof HolidaysTable) {
            $row['stored_labels'] = ['country_id' => $row['country_name']];
        }
        $this->setJsonResponse(['success' => true, 'data' => $row]);
    }

    /** Employee lookups are bounded and separately authorized by the consumer policy. */
    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->inputTable('view');
        $options = [];
        if (!$table instanceof HolidaysTable) {
            $orgs = $this->fetchTable('OrgStructures');
            $options['org_structures'] = (new OrgStructureHierarchyService($orgs))->getTreeOptions();
        }
        if ($table instanceof BusinessTripsTable || $table instanceof HolidaysTable) {
            $options += $table->formOptions();
        }
        $this->setJsonResponse(['success' => true, 'data' => $options]);
    }

    /** Create a calendar input without generating workdays. */
    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $this->saveInput('add');
    }

    /** Apply only submitted business fields. */
    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $this->saveInput('edit', $id);
    }

    /** Retain the original record for reconciliation. */
    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $this->saveInput('delete', $id);
    }

    /** Approval is an explicit operation, never a submitted status field. */
    private function saveInput(string $action, ?string $id = null): void
    {
        $table = $this->inputTable($action);
        $recordId = $action === 'add' ? null : $this->inputId($id);
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu gửi lên không hợp lệ.', 400);
        }
        $canApprove = $table instanceof BusinessTripsTable && $this->Authorization->can($table, 'approve');
        $service = new AttendanceInputService($table);
        $row = $service->write(
            $recordId,
            $action,
            $input,
            $this->currentUsername(),
            $this->currentUserId(),
            $canApprove,
        );
        if ($row->hasErrors()) {
            $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

            return;
        }
        $message = match ($action) {
            'approve' => 'Đã duyệt chuyến công tác.',
            'delete' => 'Đã xóa bản ghi.',
            default => 'Đã lưu dữ liệu.',
        };
        $this->setJsonResponse(['success' => true, 'message' => $message, 'data' => ['id' => $row->id]]);
    }

    /** Authorize against the concrete module rather than a shared permission. */
    private function inputTable(string $action): Table
    {
        $table = $this->fetchTable();
        $this->Authorization->authorize($table, $action);

        return $table;
    }

    /** Imported record IDs use unsigned integers. */
    private function inputId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: Rules::MAX_UNSIGNED_ID)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
