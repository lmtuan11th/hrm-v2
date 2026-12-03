<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;
use Cake\Datasource\EntityInterface;

final class EmployeeAddressValidator
{
    public const LEVELS = [
        'country' => ['countries', null],
        'province' => ['provinces', 'country_id'],
        'district' => ['districts', 'province_id'],
        'ward' => ['wards', 'district_id'],
    ];
    public const GROUPS = ['permanent', 'temporary'];

    /** Validate a changed ID chain using the patched and already stored values. */
    public function validate(Connection $connection, EntityInterface $employee): array
    {
        $errors = [];
        foreach (self::GROUPS as $group) {
            $prefix = $group . '_';
            $fields = array_map(
                static fn(string $level): string => $prefix . $level . '_id',
                array_keys(self::LEVELS),
            );
            if (!array_filter($fields, $employee->isDirty(...))) {
                continue;
            }

            $parentId = null;
            foreach (self::LEVELS as $level => [$source, $parentField]) {
                $field = $prefix . $level . '_id';
                $id = $employee->get($field);
                if ($id === null || ($id === 0 && !$employee->isDirty($field))) {
                    $parentId = null;
                    continue;
                }
                if ($id < 1 || ($parentField !== null && $parentId === null)) {
                    $errors[$field] = ['parent' => 'Vui lòng chọn cấp địa chỉ phía trên hoặc để trống cấp này.'];
                    $parentId = null;
                    continue;
                }

                $where = ['id' => $id, 'is_deleted' => 0];
                if ($parentField !== null) {
                    $where[$parentField] = $parentId;
                }
                $match = $connection->selectQuery()->select(['id'])->from($source)
                    ->where($where)->limit(1)->execute()->fetch('assoc');
                if ($match === false) {
                    $errors[$field] = ['activeReference' => 'Địa chỉ không còn hiệu lực hoặc không thuộc cấp trên.'];
                }
                $parentId = $match === false ? null : (int)$id;
            }
        }

        return $errors;
    }

    /** Only resolve IDs already read from an authorized employee profile. */
    public function savedOptions(Connection $connection, array $profile): array
    {
        $options = [];
        $cache = [];
        foreach (self::GROUPS as $group) {
            foreach (self::LEVELS as $level => [$type]) {
                $field = $group . '_' . $level . '_id';
                $id = (int)($profile[$field] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $key = $type . ':' . $id;
                if (!array_key_exists($key, $cache)) {
                    $cache[$key] = OptionService::findReferenceOption($connection, $type, $id, includeDeleted: true);
                }
                if ($cache[$key] !== null) {
                    $options[$field] = $cache[$key];
                }
            }
        }

        return $options;
    }
}
