<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\Efficiency;
use App\Service\AttendanceConfigurationRules as Rules;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\Validation\Validator;

class EfficienciesTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = Efficiency::WRITE_FIELDS;
    protected const TEXT_FIELDS = ['code' => 32, 'description' => 100];
    protected const DATE_FIELDS = ['date_from', 'date_to'];
    protected const REQUIRED_DATES = self::DATE_FIELDS;
    protected const FILTER_FIELDS = ['efficiency_year' => 'text', 'seniority_month' => 'text',
        'date_from' => 'date', 'date_to' => 'date'];

    /** Normalize the calendar date controls to the legacy DATETIME fields. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        parent::beforeMarshal($event, $data);
        foreach (self::DATE_FIELDS as $field) {
            if (is_string($data[$field] ?? null) && preg_match('/\A\d{4}-\d\d-\d\d\z/', $data[$field])) {
                $data[$field] .= ' 00:00:00';
            }
        }
    }

    /** Require a year, a seniority band and an explicit target for at least one starting month. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);
        Rules::integer($validator, 'efficiency_year', 1000, 9999, true);
        Rules::integer($validator, 'seniority_month', 1, 2147483647, true);
        foreach (range(1, 12) as $index) {
            $validator->add("month$index", 'target', [
                'rule' => static fn($v): bool => (is_string($v) || is_int($v))
                    && preg_match('/\A\d{1,14}(?:\.\d{1,6})?\z/', (string)$v) === 1,
                'message' => 'Mức yêu cầu phải là số không âm, tối đa 6 chữ số lẻ.',
            ])->allowEmptyString("month$index");
        }

        return $validator;
    }

    /** Include overlapping intervals in search results. */
    protected function applyDateFilters(SelectQuery $query, string $from, string $to): void
    {
        Rules::filterDateRange($query, $this->aliasField('date_from'), $from, $to, $this->aliasField('date_to'));
    }

    /** A single target can apply to an employee on any given day. */
    protected function guardUpdate(EntityInterface $row): void
    {
        if ($row->date_from > $row->date_to || $row->date_from->format('Y') != $row->efficiency_year
            || $row->date_to->format('Y') != $row->efficiency_year) {
            throw new ApiProblemException('Khoảng hiệu lực phải nằm trong năm cấu hình.', 422);
        }
        $targets = array_filter(array_intersect_key($row->toArray(), array_flip(array_map(
            static fn(int $i): string => "month$i",
            range(1, 12),
        ))), static fn($v): bool => $v !== null);
        if (!$targets) {
            throw new ApiProblemException('Nhập ít nhất một mức hiệu suất yêu cầu.', 422);
        }
        $query = $this->find('visible')->select('id')->where([
            'efficiency_year' => $row->efficiency_year, 'seniority_month' => $row->seniority_month,
            'date_from <=' => $row->date_to, 'date_to >=' => $row->date_from,
        ]);
        if (!$row->isNew()) {
            $query->where(['id !=' => $row->id]);
        }
        if (Rules::locked($query, $this->getConnection())->first()) {
            throw new ApiProblemException('Khoảng hiệu lực trùng mức thâm niên đã cấu hình.', 409);
        }
    }
}
