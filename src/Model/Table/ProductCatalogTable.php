<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Service\Payroll\Provider\EmployeeProvider;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\TableRegistry;
use Cake\Validation\Validator;
use Closure;

/** Common checks for unit-scoped product records. */
abstract class ProductCatalogTable extends PayrollCatalogTable
{
    protected ?EmployeeProvider $access = null;
    protected const QUANTITY_FIELDS = [];

    /** Run a full calculation with the same lock used by source catalog writes. */
    public function calculate(Closure $callback): array
    {
        return $this->write($callback);
    }

    /** Resolve the organization tree only after authorization. */
    public function setActorScope(int $actor, bool $all): void
    {
        $this->access = new EmployeeProvider(TableRegistry::getTableLocator(), $actor, $all);
    }

    /** Do not expose another unit's price or fund through an ID lookup. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        parent::findVisible($query);
        $ids = $this->access?->units();
        if ($ids !== null) {
            $query->where([$this->aliasField('org_structure_id') . ' IN' => $ids]);
        } elseif (!$this->access) {
            $query->where(['1 = 0']);
        }

        return $query;
    }

    /** Limit the unit selector to permitted organizations. */
    public function referenceOptions(): array
    {
        $options = parent::referenceOptions();
        $options['org_structure_id'] = $this->access->options()['org_structure_id'];

        return $options;
    }

    /** Store dates at midnight for point-in-time prices and monthly funds. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        parent::beforeMarshal($event, $data);
        foreach (static::DATE_FIELDS as $field) {
            if (is_string($data[$field] ?? null) && preg_match('/\A\d{4}-\d\d-\d\d\z/', $data[$field])) {
                $data[$field] .= ' 00:00:00';
            }
        }
    }

    /** Quantities and weights have six fractional digits and fourteen integer digits. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);
        foreach (static::QUANTITY_FIELDS as $field) {
            $validator->add($field, 'quantity', [
                'rule' => static fn($v): bool => (is_string($v) || is_int($v))
                    && preg_match('/\A\d{1,14}(?:\.\d{1,6})?\z/', (string)$v) === 1,
                'message' => 'Nhập số không âm, tối đa 14 chữ số nguyên và 6 chữ số lẻ.',
            ])->allowEmptyString($field);
        }

        return $validator;
    }

    /** Guard writes as well as reads when the unit is submitted directly. */
    protected function guardUpdate(EntityInterface $row): void
    {
        $this->access->requireUnit((int)$row->org_structure_id);
        if (!$row->isNew() && $row->isDirty('org_structure_id')) {
            throw new ApiProblemException('Không thể chuyển bản ghi sang đơn vị khác.', 409);
        }
    }
}
