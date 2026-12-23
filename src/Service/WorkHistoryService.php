<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use App\Model\Entity\WorkHistory;
use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\Database\Driver\Mysql;
use Cake\Database\Driver\Sqlite;
use Cake\ORM\Exception\PersistenceFailedException;
use DateTimeImmutable;
use PDOException;
use Throwable;

final class WorkHistoryService
{
    /** All reads and writes share the history table connection. */
    public function __construct(private readonly WorkHistoriesTable $table)
    {
    }

    /** Return all snapshots intersecting the requested calendar period, including legacy conflicts. */
    public function getEmployeeHistories(int $employeeId, string $from, string $to): array
    {
        foreach ([$from, $to] as $day) {
            if (
                !preg_match('/\A[1-9]\d{3}-\d\d-\d\d\z/', $day)
                || DateTimeImmutable::createFromFormat('!Y-m-d', $day)?->format('Y-m-d') !== $day
            ) {
                throw new ApiProblemException('Ngày tra cứu không hợp lệ.', 422);
            }
        }
        if ($from > $to || $employeeId < 1) {
            throw new ApiProblemException('Nhân viên hoặc kỳ tra cứu không hợp lệ.', 422);
        }

        return $this->table->find('visible')
            ->find('intersecting', employeeId: $employeeId, from: $from, to: $to)
            ->where(['OR' => ['date_quit IS' => null, 'date_quit >' => $from . ' 23:59:59']])
            ->orderByAsc('date_effective')->orderByAsc('id')->toArray();
    }

    /** A gap returns null and an ambiguous day requires reconciliation. */
    public function getActiveHistory(int $employeeId, string $day): ?WorkHistory
    {
        $rows = $this->getEmployeeHistories($employeeId, $day, $day);
        if (count($rows) > 1) {
            throw new ApiProblemException('Có nhiều lịch sử cùng hiệu lực. Cần đối soát trước khi sử dụng.', 409);
        }

        return $rows[0] ?? null;
    }

    /** Create an independent period or patch an existing one without changing its owner. */
    public function save(array $input, string $actor, ?int $id = null): WorkHistory
    {
        $employee = $id === null ? ($input['employee_id'] ?? null) : $this->owner($id);

        return $this->write($employee, function (int $employeeId) use ($input, $actor, $id): WorkHistory {
            $row = $id === null ? $this->table->newEmptyEntity() : $this->locked($id, $employeeId);
            $original = DutyFields::day($row->date_effective);
            $this->prepare($row, $input, $employeeId);
            $start = DutyFields::day($row->date_effective);
            $this->ensureUnprocessed($employeeId, $original === '' ? $start : min($original, $start));
            $this->checkOverlap($row);

            return $this->persist($row, $actor);
        });
    }

    /** Lock the source before copying and roll back the closure if the successor fails. */
    public function createNextHistory(int $id, array $input, bool $close, string $actor): WorkHistory
    {
        $owner = $this->owner($id);

        return $this->write($owner, function (int $employeeId) use ($id, $input, $close, $actor): WorkHistory {
            $source = $this->locked($id, $employeeId);
            $sourceStart = DutyFields::day($source->date_effective);
            if ($sourceStart === '') {
                throw new ApiProblemException('Lịch sử nguồn chưa có ngày hiệu lực.', 409);
            }
            // Copy only work assignments, never the old code, resignation, dates or audit.
            $copy = $source->extract([...array_keys($this->table->availableReferences()), 'job_rotation_type']);
            unset($copy['reason_resign_id']);
            $row = $this->table->newEmptyEntity();
            $this->prepare($row, $input + $copy, $employeeId);
            $start = DutyFields::day($row->date_effective);
            if ($start <= $sourceStart) {
                throw new ApiProblemException('Ngày hiệu lực mới phải sau ngày hiệu lực của lịch sử nguồn.', 422);
            }
            $this->ensureUnprocessed($employeeId, $start);
            if ($close) {
                if ($source->date_expiry !== null || $source->date_quit !== null) {
                    throw new ApiProblemException('Chỉ có thể đóng lịch sử đang mở và chưa có ngày nghỉ việc.', 409);
                }
                $lastDay = (new DateTimeImmutable($start))->modify('-1 day')->format('Y-m-d');
                $this->table->patchEntity($source, ['date_expiry' => $lastDay . ' 00:00:00'], ['associated' => []]);
                $this->checkOverlap($source);
                $this->persist($source, $actor);
            }
            $this->checkOverlap($row);

            return $this->persist($row, $actor);
        });
    }

    /** References are retained even when an associated contract has since been archived. */
    public function delete(int $id, string $actor): WorkHistory
    {
        return $this->write($this->owner($id), function (int $employeeId) use ($id, $actor): WorkHistory {
            $row = $this->locked($id, $employeeId);
            foreach (['contracts', 'appendix_contracts', 'attendances'] as $table) {
                if ($this->exists($table, ['work_history_id' => $id])) {
                    throw new ApiProblemException('Lịch sử đã được hợp đồng, phụ lục hoặc bảng công tham chiếu.', 409);
                }
            }
            $this->ensureUnprocessed($employeeId, DutyFields::day($row->date_effective));
            $row->set('is_deleted', true);

            return $this->persist($row, $actor);
        });
    }

    /** Resolve the lock key before opening the transaction, then verify it under lock. */
    private function owner(int $id): ?int
    {
        $row = $this->table->find('visible')->select(['employee_id'])->useWriteRole()->where(['id' => $id])->first()
            ?? throw new ApiProblemException('Không tìm thấy lịch sử công tác.', 404);

        return $row->employee_id;
    }

    /** Reject a stale owner or an archived source after acquiring the employee lock. */
    private function locked(int $id, int $employeeId): WorkHistory
    {
        $query = $this->table->find('visible')->where(['id' => $id, 'employee_id' => $employeeId]);

        return Rules::locked($query, $this->table->getConnection())->first()
            ?? throw new ApiProblemException('Lịch sử đã thay đổi. Vui lòng tải lại.', 409);
    }

    /** Serialize timeline changes with the attendance writers for this employee. */
    private function write(mixed $employee, callable $operation): WorkHistory
    {
        if (
            (!is_int($employee) && !is_string($employee)) || !preg_match('/\A[1-9]\d{0,9}\z/', (string)$employee)
            || (int)$employee > 2147483647
        ) {
            throw new ApiProblemException('Vui lòng chọn nhân viên hợp lệ.', 422);
        }
        $db = $this->table->getConnection();
        $db->begin();
        try {
            // Serialize even the first history. Use the same lock order as Workday and Attendance writers.
            DutyFields::lockEmployee($db, (int)$employee);
            $result = $operation((int)$employee);
            $db->commit();

            return $result;
        } catch (Throwable $error) {
            $db->rollback();
            $cause = $error->getPrevious() instanceof PDOException ? $error->getPrevious() : $error;
            if ($cause instanceof PDOException) {
                $code = (int)($cause->errorInfo[1] ?? 0);
                if (
                    ($db->getDriver() instanceof Mysql && in_array($code, [1205, 1213], true))
                    || ($db->getDriver() instanceof Sqlite && in_array($code, [5, 6], true))
                ) {
                    throw new ApiProblemException('Lịch sử đang được cập nhật. Vui lòng tải lại và thử lại.', 409);
                }
            }
            throw $error;
        }
    }

    /** Validate the merged snapshot and derive employee_code only on creation. */
    private function prepare(WorkHistory $row, array $input, int $employeeId): void
    {
        $fields = Rules::normalize(array_intersect_key($input, WorkHistory::FIELDS));
        if (
            array_key_exists('employee_id', $fields)
            && !in_array($fields['employee_id'], [$employeeId, (string)$employeeId], true)
        ) {
            throw new ApiProblemException('Không thể chuyển lịch sử sang nhân viên khác.', 422);
        }
        if (!$row->isNew()) {
            unset($fields['employee_id']);
            if ($fields === []) {
                throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
            }
        }
        foreach (WorkHistoriesTable::DATES as $field) {
            if (is_string($fields[$field] ?? null) && strlen($fields[$field]) === 10) {
                $fields[$field] .= ' 00:00:00';
            }
        }
        $this->table->patchEntity($row, $fields, ['fields' => array_keys($fields), 'associated' => []]);
        if ($row->hasErrors()) {
            throw new PersistenceFailedException($row, 'Dữ liệu lịch sử không hợp lệ.');
        }
        if ($row->isNew()) {
            $employee = $this->table->getConnection()->selectQuery()->select(['code'])->from('employees')
                ->where(['id' => $employeeId])->where(Rules::active('employees'))->execute()->fetch('assoc');
            if (!$employee || mb_strlen((string)$employee['code']) > 32) {
                throw new ApiProblemException('Nhân viên đã lưu trữ hoặc mã nhân viên không hợp lệ.', 422);
            }
            $row->set('employee_code', $employee['code']);
        }
        if (array_key_exists('employee_code', $input) && $input['employee_code'] !== $row->employee_code) {
            throw new ApiProblemException('Mã nhân viên không khớp hồ sơ.', 422);
        }
        $start = DutyFields::day($row->date_effective);
        $end = DutyFields::day($row->date_expiry);
        $quit = DutyFields::day($row->date_quit);
        if ($start === '' || ($end !== '' && $end < $start)) {
            throw new ApiProblemException('Cần ngày hiệu lực và ngày hết hiệu lực không được trước ngày bắt đầu.', 422);
        }
        if ($quit !== '' && ($quit < $start || ($end !== '' && $quit > $end))) {
            throw new ApiProblemException('Ngày nghỉ việc phải nằm trong khoảng công tác.', 422);
        }
        $this->validateReferences($row);
    }

    /** Allow retained legacy links but check each newly selected ID. */
    private function validateReferences(WorkHistory $row): void
    {
        $available = $this->table->availableReferences();
        foreach (WorkHistoriesTable::REFERENCES as $field => [$table]) {
            if ($field === 'employee_id' || !$row->isDirty($field)) {
                continue;
            }
            if (!isset($available[$field])) {
                throw new ApiProblemException('Danh mục chưa được cấu hình. Vui lòng giữ nguyên dữ liệu cũ.', 422);
            }
            $value = $row->get($field);
            if ($value === null) {
                continue;
            }
            if ($table === 'employees' && (int)$value === (int)$row->employee_id) {
                throw new ApiProblemException('Nhân viên không thể là người quản lý của chính mình.', 422);
            }
            if (!$this->exists($table, ['id' => $value] + Rules::active($table))) {
                throw new ApiProblemException('Danh mục liên kết không tồn tại hoặc đã bị xóa.', 422);
            }
        }
        if (
            ($row->isDirty('position_id') || $row->isDirty('job_title_id')) && $row->job_title_id && $row->position_id
            && !$this->exists('job_titles', ['id' => $row->job_title_id, 'position_id' => $row->position_id])
        ) {
            throw new ApiProblemException('Chức danh không thuộc vị trí đã chọn.', 422);
        }
    }

    /** Date expiry is inclusive, so adjacent assignments must start on different days. */
    private function checkOverlap(WorkHistory $row): void
    {
        $query = $this->table->find('visible')->find(
            'intersecting',
            employeeId: (int)$row->employee_id,
            from: DutyFields::day($row->date_effective),
            to: $row->date_expiry === null ? null : DutyFields::day($row->date_expiry),
        );
        if (!$row->isNew()) {
            $query->where(['id !=' => $row->id]);
        }
        if (Rules::locked($query, $this->table->getConnection())->select(['id'])->first()) {
            throw new ApiProblemException('Khoảng hiệu lực trùng với lịch sử công tác khác của nhân viên.', 409);
        }
    }

    /** Use recorded workdays, monthly results and duty assignments until period locks are defined. */
    private function ensureUnprocessed(int $employeeId, string $from): void
    {
        // Legacy roster and attendance can keep using a row beyond expiry. Do not cap the check at date_expiry.
        $sources = ['workdays' => 'work_date', 'attendances' => 'attendance_month', 'employee_duties' => 'duty_date'];
        foreach ($sources as $table => $field) {
            $where = ['employee_id' => $employeeId] + Rules::active($table);
            if ($from !== '') {
                $boundary = $table === 'attendances' ? substr($from, 0, 7) . '-01' : $from;
                $where[] = ['OR' => [$field . ' >=' => $boundary, $field . ' IS' => null]];
            }
            if ($this->exists($table, $where)) {
                throw new ApiProblemException(
                    'Đã có dữ liệu công hoặc lịch trực từ kỳ bị ảnh hưởng. Cần đối soát trước khi thay đổi.',
                    409,
                );
            }
        }
    }

    /** Use only schema names from the fixed reference and dependency lists. */
    private function exists(string $table, array $where): bool
    {
        $query = $this->table->getConnection()->selectQuery()->from($table)->select(['id'])
            ->useWriteRole()->where($where)->limit(1);
        if ($table === 'payroll_tables' && $this->table->getConnection()->getDriver() instanceof Mysql) {
            $query->epilog('FOR UPDATE');
        }

        return $query->execute()->fetch('assoc') !== false;
    }

    /** Use the authenticated username for both audit columns on creation. */
    private function persist(WorkHistory $row, string $actor): WorkHistory
    {
        if ($actor === '' || mb_strlen($actor) > 32) {
            throw new ApiProblemException('Tên tài khoản không phù hợp với cột kiểm toán.', 422);
        }
        if ($row->isNew()) {
            $row->set('created_by', $actor);
            $row->set('is_deleted', false);
        }
        $row->set('modified_by', $actor);

        return $this->table->saveOrFail($row, ['associated' => [], 'atomic' => false]);
    }
}
