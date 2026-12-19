<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\ORM\Query\SelectQuery;
use Cake\Validation\Validator;
use DateTimeImmutable;

final class DutyFields
{
    public const NIGHT = 4;
    public const LEGACY_MASKS = [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 7, 6 => 5, 7 => 6];
    public const EDITABLE_STATUSES = ['Draft', 'Rejected'];
    public const TRANSITIONS = [
        'submit' => [['Draft', 'Rejected'], 'Pending'],
        'approve' => [['Pending'], 'Approved'],
        'reject' => [['Pending'], 'Rejected'],
        'cancel' => [['Draft', 'Pending', 'Rejected'], 'Cancelled'],
    ];
    public const LABELS = [
        'legacy' => [
            1 => 'Trực sáng',
            2 => 'Trực chiều',
            3 => 'Trực sáng và chiều',
            4 => 'Trực đêm',
            5 => 'Trực cả ngày và đêm',
            6 => 'Trực sáng và đêm',
            7 => 'Trực chiều và đêm',
        ],
        'period' => [
            1 => 'Sáng',
            2 => 'Chiều',
            3 => 'Sáng và chiều',
            4 => 'Đêm',
            5 => 'Sáng và đêm',
            6 => 'Chiều và đêm',
            7 => 'Cả ngày và đêm',
        ],
        'day_type' => [
            'Workday' => 'Ngày làm việc',
            'Weekend' => 'Ngày nghỉ theo lịch',
            'Holiday' => 'Ngày lễ',
        ],
        'credit_kind' => [
            'Rest' => 'Công ra trực',
            'Duty' => 'Công thực hiện trực',
        ],
        'rest' => [
            0 => 'Đi làm',
            1 => 'Ra trực sáng',
            2 => 'Ra trực chiều',
            3 => 'Ra trực cả ngày',
        ],
        'worked' => [
            0 => 'Không đi làm',
            1 => 'Làm buổi sáng',
            2 => 'Làm buổi chiều',
            3 => 'Làm cả ngày',
        ],
        'status' => [
            'Draft' => 'Nháp',
            'Pending' => 'Chờ duyệt',
            'Approved' => 'Đã duyệt',
            'Rejected' => 'Từ chối',
            'Cancelled' => 'Đã hủy',
        ],
        'overtime' => [
            'SEPARATE' => 'Trực và tăng ca độc lập',
        ],
    ];

    public static function validDate(string $value): bool
    {
        if (!preg_match('/\A[1-9]\d{3}-\d\d-\d\d\z/', $value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public static function date(Validator $validator, string $field): void
    {
        $validator->requirePresence($field, 'create', 'Vui lòng chọn ngày.')
            ->notEmptyDate($field, 'Vui lòng chọn ngày.')
            ->add($field, 'sqlDate', [
                'rule' => static fn(mixed $value): bool => is_string($value) && self::validDate($value),
                'message' => 'Ngày không hợp lệ.',
            ]);
    }

    public static function time(Validator $validator, string $field): void
    {
        $validator->allowEmptyTime($field)
            ->add($field, 'clock', [
                'rule' => static fn(mixed $time): bool => is_string($time)
                    && preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d\z/', $time) === 1,
                'message' => 'Giờ không hợp lệ.',
            ]);
    }

    public static function format(array $row, array $fields): array
    {
        foreach ($fields as $field => $format) {
            $value = $row[$field] ?? null;
            if (is_object($value) && is_callable([$value, 'format'])) {
                $row[$field] = $value->format($format);
            }
        }

        return $row;
    }

    public static function applyDateFilter(SelectQuery $query, string $field, string $from, string $to): void
    {
        foreach ([' >=' => $from, ' <=' => $to] as $operator => $date) {
            if ($date === '') {
                continue;
            }
            if (!self::validDate($date)) {
                throw new ApiProblemException('Ngày lọc không hợp lệ.', 422);
            }
            $query->where([$field . $operator => $date]);
        }
    }

    /** Use the stable employee row, the same coordination point as V1 duty writes. */
    public static function lockEmployee(Connection $connection, int $id, bool $activeOnly = false): void
    {
        $query = $connection->selectQuery()->from('employees')->select(['id'])->useWriteRole()->where(['id' => $id]);
        if ($activeOnly) {
            $query->where(AttendanceConfigurationRules::active('employees'));
        }
        if ($connection->getDriver() instanceof Mysql) {
            $query->epilog('FOR UPDATE');
        }
        if ($query->execute()->fetch('assoc') === false) {
            if ($activeOnly) {
                throw new ApiProblemException('Nhân viên không còn tồn tại hoặc đã lưu trữ.', 409);
            }
            throw new ApiProblemException('Nhân viên không tồn tại.', 422);
        }
    }

    public static function day(mixed $value): string
    {
        return is_object($value) && is_callable([$value, 'format']) ? $value->format('Y-m-d') : (string)$value;
    }

    public static function nextDay(mixed $value): string
    {
        return (new DateTimeImmutable(self::day($value)))->modify('+1 day')->format('Y-m-d');
    }
}
