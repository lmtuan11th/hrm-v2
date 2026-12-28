<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Service\AttendanceConfigurationRules as Rules;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\Validation\Validator;
use Closure;
use InvalidArgumentException;

/** A confirmation is an explicit action, never a writable field in a CRUD payload. */
trait PayrollConfirmationTrait
{
    protected ?int $confirmingActor = null;
    private ?string $expectedVersion = null;

    /** Called only after the separate confirmation permission is checked. */
    public function confirmRecord(
        int $id,
        int $actor,
        string $version,
        Closure $audit,
        ?string $expiry = null,
    ): EntityInterface {
        $this->confirmingActor = $actor;
        $this->expectedVersion = $version;
        try {
            $data = $expiry === null ? [] : ['date_expiry' => $expiry];

            return $this->saveCatalog($data, $id, $audit);
        } finally {
            $this->confirmingActor = null;
            $this->expectedVersion = null;
        }
    }

    /** Bind confirmation to the exact saved content reviewed by the operator. */
    public function viewRecord(int $id): array
    {
        $record = parent::viewRecord($id);
        $record['version'] = $this->version($record);

        return $record;
    }

    /** Normalize calendar dates across ORM entities and the JSON projection. */
    private function version(array $row): string
    {
        $fields = ['id' => $row['id']];
        foreach (array_keys(static::WRITE_FIELDS) as $key) {
            $value = $row[$key] ?? null;
            if (in_array($key, static::DATE_FIELDS, true) && $value !== null) {
                $value = is_string($value) ? substr($value, 0, 10) : $value->format('Y-m-d');
            }
            $fields[$key] = $value;
        }

        return hash('sha256', json_encode($fields, JSON_THROW_ON_ERROR));
    }

    /** Return ISO calendar dates and confirmation timestamps, independent of the active locale. */
    protected function formatRow(array $row): array
    {
        $row = parent::formatRow($row);
        foreach (static::DATE_FIELDS as $field) {
            if (is_object($row[$field])) {
                $row[$field] = $row[$field]->format('Y-m-d');
            }
        }
        $stamp = static::CONFIRM_DATE;
        if (is_object($row[$stamp])) {
            $row[$stamp] = $row[$stamp]->format('Y-m-d H:i:s');
        }

        return $row;
    }

    /** Reuse the standard save transaction and validate the merged record. */
    protected function guardUpdate(EntityInterface $row): void
    {
        $confirmed = $row->get(static::CONFIRM_FIELD) !== null;
        if ($confirmed) {
            $this->checkClosure($row);

            return;
        }
        if ($this->confirmingActor !== null && $row->isDirty('date_expiry')) {
            throw new ApiProblemException('Chỉ kết thúc hiệu lực của bản ghi đã xác nhận.', 409);
        }
        try {
            parent::guardUpdate($row);
            $this->validateRecord($row);
        } catch (InvalidArgumentException $error) {
            throw new ApiProblemException($error->getMessage(), 422);
        }
        if ($this->confirmingActor !== null) {
            if (!hash_equals($this->version($row->toArray()), $this->expectedVersion)) {
                throw new ApiProblemException('Bản ghi đã thay đổi. Vui lòng tải lại trước khi xác nhận.', 409);
            }
            $row->set(static::CONFIRM_FIELD, $this->confirmingActor);
            $row->set(static::CONFIRM_DATE, date('Y-m-d H:i:s'));
            if (static::CONFIRM_STATUS !== null) {
                $row->set('status', static::CONFIRM_STATUS);
            }
        }
    }

    /** Close an open interval without altering the original approval or any already calculated period. */
    private function checkClosure(EntityInterface $row): void
    {
        if (
            $this->confirmingActor === null || !in_array('date_expiry', static::DATE_FIELDS, true)
            || !$row->isDirty('date_expiry') || $row->getOriginal('date_expiry') !== null
            || $row->date_expiry === null || $row->date_expiry < $row->date_effective
        ) {
            throw new ApiProblemException('Chỉ được kết thúc khoảng mở bằng quyền xác nhận.', 409);
        }
        $original = $row->toArray();
        $original['date_expiry'] = null;
        if (!hash_equals($this->version($original), $this->expectedVersion)) {
            throw new ApiProblemException('Bản ghi đã thay đổi. Vui lòng tải lại.', 409);
        }
        $db = $this->getConnection();
        $end = $row->date_expiry->format('Y-m-d');
        $query = $db->selectQuery()->from(['p' => 'payrolls'])->useWriteRole()->select('p.id')
            ->where(['p.is_deleted' => 0, 'p.payroll_month >=' => substr($end, 0, 7) . '-01']);
        if (isset($row->employee_id)) {
            $query->where(['p.employee_id' => $row->employee_id]);
        } else {
            $query->innerJoin(['h' => 'work_histories'], 'h.id = p.work_history_id')
                ->where(['h.payroll_group_id' => $row->payroll_group_id]);
        }
        if ($query->limit(1)->execute()->fetch('assoc')) {
            throw new ApiProblemException('Đã có bảng lương trong khoảng cần điều chỉnh.', 409);
        }
    }

    /** Preserve evidence once a record has been confirmed. */
    protected function guardDelete(EntityInterface $row): void
    {
        if ($row->get(static::CONFIRM_FIELD) !== null) {
            throw new ApiProblemException('Không thể xóa bản ghi đã xác nhận.', 409);
        }
        parent::guardDelete($row);
    }

    /** Check both boundaries under the payroll catalog write lock. */
    protected function checkInterval(EntityInterface $row, array $scope): void
    {
        $start = $row->date_effective->format('Y-m-d');
        $end = $row->date_expiry?->format('Y-m-d');
        if ($end !== null && $end < $start) {
            throw new ApiProblemException('Ngày hết hiệu lực phải từ ngày bắt đầu trở đi.', 422);
        }
        $query = $this->find()->select('id')->where($scope + [
            'is_deleted' => 0, 'OR' => ['date_expiry IS' => null, 'date_expiry >=' => $start],
        ]);
        if ($end !== null) {
            $query->where(['date_effective <=' => $end]);
        }
        if (!$row->isNew()) {
            $query->where(['id !=' => $row->id]);
        }
        if (Rules::locked($query, $this->getConnection())->first()) {
            throw new ApiProblemException('Khoảng hiệu lực trùng bản ghi cùng phạm vi.', 409);
        }
    }

    /** Apply inclusive date filters, including intervals that started before the search. */
    protected function applyDateFilters(SelectQuery $query, string $from, string $to): void
    {
        Rules::filterDateRange(
            $query,
            $this->aliasField(static::DATE_FIELDS[0]),
            $from,
            $to,
            in_array('date_expiry', static::DATE_FIELDS, true) ? $this->aliasField('date_expiry') : null,
            dateOnly: true,
        );
    }

    /** The new tables use DATE, while existing salary histories use midnight DATETIME. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        parent::beforeMarshal($event, $data);
        foreach (static::DATE_FIELDS as $field) {
            $value = $data[$field] ?? null;
            if (is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2} 00:00:00\z/', $value)) {
                $data[$field] = substr($value, 0, 10);
            }
        }
    }

    /** Require every business field even when a client bypasses the form. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);
        foreach (static::DATE_FIELDS as $field) {
            $validator->remove($field)->date($field, ['ymd'], 'Ngày không hợp lệ.');
            if (in_array($field, static::REQUIRED_DATES, true)) {
                $validator->requirePresence($field, 'create')->notEmptyDate($field, 'Vui lòng chọn ngày.');
            } else {
                $validator->allowEmptyDate($field);
            }
        }
        foreach (static::REQUIRED_TEXT as $field) {
            $validator->requirePresence($field, 'create')->notEmptyString($field, 'Vui lòng nhập thông tin.');
        }

        return $validator;
    }
}
