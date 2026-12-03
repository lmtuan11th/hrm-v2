<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Shift;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeInterface;

class ShiftsTable extends Table
{
    public const TIME_FIELDS = ['time_start', 'time_end', 'break_time_start', 'break_time_end', 'night_shift_start', 'night_shift_end'];

    // Date component used for new shift times in the reference snapshot.
    private const TIME_ANCHOR = '2000-01-01';

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('shifts');
        $this->setDisplayField('shift_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('Workdays', ['foreignKey' => 'shift_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active('Shifts'));
    }

    public function expandTimeInputs(array $values, Shift $row): array
    {
        foreach (array_intersect_key($values, array_fill_keys(self::TIME_FIELDS, true)) as $field => $time) {
            if (is_string($time) && preg_match('/\\A\\d{2}:\\d{2}(?::\\d{2})?\\z/', $time)) {
                $stored = $row->get($field);
                $day = $stored instanceof DateTimeInterface ? $stored->format('Y-m-d') : self::TIME_ANCHOR;
                $values[$field] = $day . ' ' . (strlen($time) === 5 ? $time . ':00' : $time);
            }
        }

        return $values;
    }

    public function validationDefault(Validator $validator): Validator
    {
        foreach (['code' => 32, 'shift_name' => 100] as $field => $length) {
            Rules::text($validator, $field, $length, required: true);
        }
        foreach (['statistic_code' => 32, 'description' => 100, 'pregnancy_type' => 32, 'color_shift' => 32] as $field => $length) {
            Rules::text($validator, $field, $length);
        }
        foreach (['work_hours', 'paid_hours', 'before_hours', 'after_hours'] as $field) {
            Rules::decimal($validator, $field, 10);
        }
        foreach (['time_start', 'time_end'] as $field) {
            Rules::dateTime($validator, $field, true);
        }
        foreach (['break_time_start', 'break_time_end', 'night_shift_start', 'night_shift_end'] as $field) {
            Rules::dateTime($validator, $field, false);
        }
        foreach (['is_night_shift', 'first_half_as_full', 'pregnancy_priority'] as $field) {
            Rules::boolean($validator, $field);
        }

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueActiveCode', 'Mã đã tồn tại trong danh mục.');
        foreach (['time_start' => 'time_end', 'break_time_start' => 'break_time_end', 'night_shift_start' => 'night_shift_end'] as $from => $to) {
            $rules->add(static function (EntityInterface $row) use ($from, $to): bool {
                return (!$row->isNew() && !$row->isDirty($from) && !$row->isDirty($to))
                    || (($row->get($from) === null) === ($row->get($to) === null));
            }, 'timePair_' . $to, ['errorField' => $to, 'message' => 'Cần khai báo đủ hai thời điểm.']);
        }

        return $rules;
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $days = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
        $individual = array_map(static fn(string $day): string => $day . '_shift_id', $days);
        $organization = [...array_map(static fn(string $key): string => $key . '1', $individual),
            ...array_map(static fn(string $key): string => $key . '2', $individual)];

        return Rules::hasActiveReference($connection, 'att_grade_types', AttGradeTypesTable::SHIFT_FIELDS, $id)
            || Rules::hasActiveReference($connection, 'rosters', $individual, $id)
            || Rules::hasActiveReference($connection, 'org_rosters', $organization, $id)
            || Rules::hasActiveReference($connection, 'workdays', ['shift_id'], $id);
    }
}
