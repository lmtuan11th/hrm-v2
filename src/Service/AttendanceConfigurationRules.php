<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Database\Exception\QueryException;
use Cake\Datasource\EntityInterface;
use Cake\Log\Log;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use PDOException;

/** Storage and cross-table rules for attendance configuration and rosters. */
final class AttendanceConfigurationRules
{
    public const MAX_UNSIGNED_ID = 4294967295;

    public static function active(string $alias): array
    {
        return ['OR' => [$alias . '.is_deleted' => 0, $alias . '.is_deleted IS' => null]];
    }

    public static function normalize(array $input): array
    {
        foreach ($input as $field => $value) {
            if (is_string($value)) {
                $input[$field] = trim($value) === '' ? null : trim($value);
            }
        }

        return $input;
    }

    public static function text(Validator $validator, string $field, int $length, bool $required = false): void
    {
        $validator->add($field, 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value)
                && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0"),
            'message' => 'Vui lòng nhập văn bản hợp lệ.',
        ])->maxLength($field, $length, 'Tối đa ' . $length . ' ký tự.');
        self::required($validator, $field, $required);
    }

    public static function integer(Validator $validator, string $field, int $min, int $max, bool $required = false): void
    {
        $validator->add($field, 'integerRange', [
            'rule' => static fn(mixed $value): bool =>
                (is_int($value) || (is_string($value) && preg_match('/\A-?\d+\z/', $value) === 1))
                && (int)$value >= $min && (int)$value <= $max,
            'message' => 'Nhập số nguyên từ ' . $min . ' đến ' . $max . '.',
        ]);
        self::required($validator, $field, $required);
    }

    public static function decimal(Validator $validator, string $field, int $precision, bool $signed = true): void
    {
        $pattern = '/\A' . ($signed ? '-?' : '') . '0*\d{1,' . ($precision - 2) . '}(?:\.\d{1,2})?\z/';
        $validator->add($field, 'decimalPrecision', [
            'rule' => static fn(mixed $value): bool => (is_int($value) || is_string($value))
                && preg_match($pattern, (string)$value) === 1,
            'message' => 'Nhập số có tối đa ' . ($precision - 2) . ' chữ số nguyên và 2 chữ số thập phân.',
        ])->allowEmptyString($field);
    }

    public static function boolean(Validator $validator, string $field, bool $nullable = true): void
    {
        $validator->add($field, 'booleanValue', [
            'rule' => static fn(mixed $value): bool => in_array($value, [0, 1, '0', '1', true, false], true),
            'message' => 'Giá trị phải là Có hoặc Không.',
        ]);
        if ($nullable) {
            $validator->allowEmptyString($field);
        } else {
            $validator->notEmptyString($field, 'Vui lòng chọn Có hoặc Không.');
        }
    }

    public static function dateTime(Validator $validator, string $field, bool $required): void
    {
        $validator->add($field, 'sqlDateTime', [
            'rule' => static function (mixed $value): bool {
                if (!is_string($value) || !preg_match('/\A[1-9]\d{3}-\d\d-\d\d \d\d:\d\d:\d\d\z/', $value)) {
                    return false;
                }
                $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);

                return $date !== false && $date->format('Y-m-d H:i:s') === $value;
            },
            'message' => 'Ngày giờ không hợp lệ.',
        ]);
        if ($required) {
            $validator->requirePresence($field, 'create', 'Vui lòng chọn ngày giờ.')
                ->notEmptyDateTime($field, 'Vui lòng chọn ngày giờ.');
        } else {
            $validator->allowEmptyDateTime($field);
        }
    }

    public static function uniqueActive(
        RulesChecker $rules,
        Table $table,
        array $fields,
        string $name,
        string $message,
        array $nullableFields = [],
        bool $activeOnly = true,
    ): void {
        $rules->add(static function (EntityInterface $row) use ($table, $fields, $nullableFields, $activeOnly): bool {
            if (!$row->isNew() && !$row->isDirty('is_deleted') && array_intersect($fields, $row->getDirty()) === []) {
                return true;
            }
            $alias = $table->getAlias();
            $conditions = $activeOnly ? self::active($alias) : [];
            foreach ($fields as $field) {
                $value = $row->get($field);
                if ($value === null && in_array($field, $nullableFields, true)) {
                    $conditions[$alias . '.' . $field . ' IS'] = null;
                    continue;
                }
                if ($value === null || $value === '') {
                    return true;
                }
                $conditions[$alias . '.' . $field] = $value;
            }
            if (!$row->isNew()) {
                $conditions[$alias . '.id !='] = $row->get('id');
            }

            return $table->find()->useWriteRole()->select([$alias . '.id'])->where($conditions)->first() === null;
        }, $name, ['errorField' => end($fields), 'message' => $message]);
    }

    public static function references(
        RulesChecker $rules,
        Table $table,
        array $references,
        bool $activeOnly = true,
        bool $nullIsActive = true,
    ): void {
        foreach ($references as $field => $target) {
            $rules->add(static function (EntityInterface $row) use ($table, $field, $target, $activeOnly, $nullIsActive): bool {
                $id = $row->get($field);
                if ($id === null || (!$row->isNew() && !$row->isDirty($field))) {
                    return true;
                }
                $connection = $table->getConnection();
                if ($activeOnly) {
                    return self::hasActiveReference($connection, $target, ['id'], (int)$id, $nullIsActive);
                }

                return $connection->selectQuery()->from($target)->select(['id'])->useWriteRole()
                    ->where(['id' => (int)$id])->limit(1)->execute()->fetch('assoc') !== false;
            }, ($activeOnly ? 'active_' : 'reference_') . $field, [
                'errorField' => $field,
                'message' => $activeOnly ? 'Bản ghi liên kết không tồn tại hoặc đã bị xóa.' : 'Bản ghi liên kết không tồn tại.',
            ]);
        }
    }

    public static function hasActiveReference(
        Connection $connection,
        string $table,
        array $columns,
        int $id,
        bool $nullIsActive = true,
    ): bool {
        return $connection->selectQuery()->from($table)->select(['id'])->useWriteRole()
            ->where($nullIsActive ? self::active($table) : [$table . '.is_deleted' => 0])
            ->andWhere(['OR' => array_fill_keys($columns, $id)])
            ->limit(1)->execute()->fetch('assoc') !== false;
    }

    /** Match a single date or an inclusive interval with an optional open end. */
    public static function filterDateRange(
        SelectQuery $query,
        string $field,
        string $from,
        string $to,
        ?string $endField = null,
        bool $dateOnly = false,
    ): void {
        foreach ([$from, $to] as $value) {
            if ($value === '') {
                continue;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($date === false || $date->format('Y-m-d') !== $value) {
                throw new ApiProblemException('Ngày tìm kiếm phải đúng định dạng YYYY-MM-DD.', 422);
            }
        }
        if ($from !== '' && $to !== '' && $from > $to) {
            throw new ApiProblemException('Từ ngày không được lớn hơn đến ngày.', 422);
        }
        if ($from !== '') {
            $start = $dateOnly ? $from : $from . ' 00:00:00';
            $query->where($endField === null
                ? [$field . ' >=' => $start]
                : ['OR' => [$endField . ' >=' => $start, $endField . ' IS' => null]]);
        }
        if ($to !== '') {
            $query->where([$field . ' <=' => $dateOnly ? $to : $to . ' 23:59:59']);
        }
    }

    public static function locked(SelectQuery $query, Connection $connection): SelectQuery
    {
        $query->useWriteRole();
        if ($connection->getDriver() instanceof Mysql) {
            $query->epilog('FOR UPDATE');
        }

        return $query;
    }

    public static function write(Connection $connection, Closure $callback): mixed
    {
        $driver = $connection->getDriver();
        if (!$driver instanceof Mysql) {
            return $connection->transactional($callback);
        }

        // Coordinate duplicate checks and deletes with writes to linked attendance catalogs.
        $lock = 'hrm_v2_att_config_' . substr(hash('sha256', (string)$driver->config()['database']), 0, 32);
        $acquired = $connection->execute('SELECT GET_LOCK(:lock_name, 5) AS acquired', ['lock_name' => $lock])->fetch('assoc');
        if ((int)($acquired['acquired'] ?? 0) !== 1) {
            throw new ApiProblemException('Cấu hình chấm công đang được cập nhật. Vui lòng thử lại.', 409);
        }
        try {
            return $connection->transactional($callback);
        } finally {
            try {
                $connection->execute('SELECT RELEASE_LOCK(:lock_name)', ['lock_name' => $lock]);
            } catch (QueryException | PDOException) {
                Log::warning('Không thể giải phóng khóa cấu hình chấm công.');
            }
        }
    }

    public static function dates(array $row, array $fields): array
    {
        foreach ($fields as $field) {
            if (($row[$field] ?? null) instanceof DateTimeInterface) {
                $row[$field] = $row[$field]->format('Y-m-d H:i:s');
            }
        }

        return $row;
    }

    private static function required(Validator $validator, string $field, bool $required): void
    {
        if ($required) {
            $validator->requirePresence($field, 'create', 'Vui lòng nhập trường này.')
                ->notEmptyString($field, 'Vui lòng nhập trường này.');
        } else {
            $validator->allowEmptyString($field);
        }
    }
}
