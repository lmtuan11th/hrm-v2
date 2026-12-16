<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use App\Model\Table\BusinessTripsTable;
use App\Model\Table\HolidaysTable;
use App\Model\Table\MaternitiesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Table;
use DateTimeImmutable;

/** Single-record writes share the attendance configuration lock with LeaveDays. */
final class AttendanceInputService
{
    /** Keep all validation, locks and persistence on the module's connection. */
    public function __construct(private readonly Table $table)
    {
    }

    /** No operation here writes to a dependent calendar or calculated result. */
    public function write(
        ?int $id,
        string $action,
        array $input,
        string $username,
        int $userId,
        bool $canApprove,
    ): EntityInterface {
        $table = $this->table;
        $db = $table->getConnection();
        $fields = Rules::normalize(array_intersect_key($input, $table::WRITE_FIELDS));
        if ($table instanceof BusinessTripsTable && array_key_exists('status', $input)) {
            throw new ApiProblemException('Trạng thái công tác chỉ thay đổi qua thao tác duyệt.', 422);
        }
        if ($action === 'edit' && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        if ($username === '' || mb_strlen($username) > 32) {
            throw new ApiProblemException('Tên tài khoản không phù hợp với trường kiểm toán.', 422);
        }

        return Rules::write($db, function () use ($db, $table, $id, $fields, $action, $username, $userId, $canApprove) {
            if ($id === null) {
                $row = $table->newEmptyEntity();
            } else {
                $query = $table->find('visible')->where(['id' => $id]);
                $row = Rules::locked($query, $db)->first()
                    ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
            }
            $original = $row->isNew() ? null : clone $row;
            if (
                $table instanceof BusinessTripsTable && !$canApprove
                && strcasecmp(trim((string)$row->status), BusinessTripsTable::APPROVED) === 0
            ) {
                throw new ApiProblemException('Cần quyền duyệt để thay đổi công tác đã duyệt.', 403);
            }
            if ($action === 'delete') {
                if ($table instanceof BusinessTripsTable && $table->hasDependents($id)) {
                    throw new ApiProblemException('Chuyến công tác đã có người tham gia hoặc chi phí liên kết.', 409);
                }
                $row->set('is_deleted', true);
            } elseif ($action === 'approve') {
                $table->approveTrip($row, $userId);
                if ($row->hasErrors()) {
                    return $row;
                }
            } else {
                $this->patch($row, $fields);
                if ($row->hasErrors()) {
                    return $row;
                }
            }
            if (!$table instanceof HolidaysTable) {
                $owners = array_unique(array_filter([$original?->employee_id, $row->employee_id]));
                sort($owners, SORT_NUMERIC);
                foreach ($owners as $employeeId) {
                    DutyFields::lockEmployee($db, (int)$employeeId, activeOnly: $action === 'approve');
                }
            }
            if ($original !== null) {
                $this->protectResults($original);
            }
            if ($action !== 'delete') {
                $this->protectResults($row);
                $this->checkOverlap($row);
            }
            if ($row->isNew()) {
                $row->set('created_by', $username);
                $row->set('is_deleted', false);
            }
            $row->set('modified_by', $username);
            if (!$table->save($row, ['associated' => [], 'atomic' => false]) && !$row->hasErrors()) {
                throw new ApiProblemException('Không thể lưu bản ghi.', 422);
            }

            return $row;
        });
    }

    /** Day-only input is midnight. Preserve untouched legacy timestamps on partial updates. */
    private function patch(EntityInterface $row, array $fields): void
    {
        $table = $this->table;
        foreach ($table::DATES as $field) {
            if (is_string($fields[$field] ?? null) && strlen($fields[$field]) === 10) {
                $fields[$field] .= ' 00:00:00';
            }
        }
        $table->patchEntity($row, $fields, ['fields' => array_keys($fields), 'associated' => []]);
        if ($row->hasErrors()) {
            return;
        }
        if ($table instanceof HolidaysTable) {
            if ($row->isDirty('holiday_date') && $row->holiday_date?->format('H:i:s') !== '00:00:00') {
                $row->setError('holiday_date', ['Ngày lễ phải bắt đầu lúc 00:00:00.']);
            }

            return;
        }
        foreach ($table::PAIRS as [$from, $to]) {
            if (!$row->isNew() && !$row->isDirty($from) && !$row->isDirty($to)) {
                continue;
            }
            $start = $row->get($from);
            $end = $row->get($to);
            if ($start !== null && $end !== null && $start > $end) {
                $row->setError($to, ['Thời điểm kết thúc không được trước thời điểm bắt đầu.']);
            }
        }
        if ($table instanceof BusinessTripsTable) {
            $table->validateTrip($row);
        }
    }

    /** Match the engine's inclusive day comparisons, including the later of both maternity ends. */
    private function window(EntityInterface $row): array
    {
        if ($this->table instanceof HolidaysTable) {
            $date = DutyFields::day($row->holiday_date);

            return [$date, $date];
        }
        if ($this->table instanceof BusinessTripsTable) {
            return [
                DutyFields::day($row->date_start_actual ?? $row->date_from_plan),
                DutyFields::day($row->date_end_actual ?? $row->date_end_plan),
            ];
        }
        $end = DutyFields::day($row->date_end);
        if ($this->table instanceof MaternitiesTable) {
            $end = max($end, DutyFields::day($row->date_end_real));
        }

        return [DutyFields::day($row->date_start), $end];
    }

    /** Calendar coverage is by employee, except holidays which Workday applies globally. */
    private function checkOverlap(EntityInterface $row): void
    {
        [$from, $to] = $this->window($row);
        if ($from === '' || $to === '') {
            return;
        }
        $table = $this->table;
        $query = $table->find('visible')->find('window', from: $from, to: $to);
        if (!$row->isNew()) {
            $query->where(['id !=' => $row->id]);
        }
        if (!$table instanceof HolidaysTable) {
            $query->where(['employee_id' => $row->employee_id]);
        }
        if ($query->select(['id'])->first()) {
            throw new ApiProblemException($table instanceof HolidaysTable
                ? 'Ngày lễ đã tồn tại. Hệ thống chấm công dùng chung lịch cho mọi quốc gia.'
                : 'Khoảng ngày bị trùng với bản ghi khác của nhân viên.', 409);
        }
        if ($table instanceof BusinessTripsTable) {
            $table->checkAbsences($row, $from, $to);
        }
    }

    /** No period-lock registry exists. Protect recorded days, overnight holiday shifts and adjacent pay periods. */
    private function protectResults(EntityInterface $row): void
    {
        [$from, $to] = $this->window($row);
        if ($from === '' || $to === '') {
            return;
        }
        $holiday = $this->table instanceof HolidaysTable;
        $first = new DateTimeImmutable($from);
        if ($holiday) {
            $first = $first->modify('-1 day');
        }
        $last = new DateTimeImmutable($to);
        $ranges = [
            'workdays' => ['work_date', $first->format('Y-m-d'), $last->modify('+1 day')->format('Y-m-d')],
            'attendances' => [
                'attendance_month',
                $first->format('Y-m-01'),
                $last->modify('first day of +2 months')->format('Y-m-d'),
            ],
        ];
        foreach ($ranges as $table => [$date, $start, $stop]) {
            $query = $this->table->getConnection()->selectQuery()->from($table)->select(['id'])
                ->useWriteRole()->where(Rules::active($table))
                ->where([$date . ' >=' => $start, $date . ' <' => $stop]);
            if (!$holiday) {
                if ($row->employee_id === null) {
                    throw new ApiProblemException('Cần đối soát hồ sơ chưa có nhân viên.', 409);
                }
                $query->where(['employee_id' => $row->employee_id]);
            }
            if ($query->limit(1)->execute()->fetch('assoc') !== false) {
                throw new ApiProblemException('Kỳ liên quan đã có dữ liệu công. Cần đối soát trước khi thay đổi.', 409);
            }
        }
    }
}
