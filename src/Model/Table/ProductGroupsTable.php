<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\ProductGroup;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\Validation\Validator;

class ProductGroupsTable extends ProductCatalogTable
{
    public const WRITE_FIELDS = ProductGroup::WRITE_FIELDS;
    protected const TEXT_FIELDS = ['code' => 32, 'description' => 100];
    protected const DATE_FIELDS = ['month_year', 'date_from', 'date_to', 'month_transfer'];
    protected const REQUIRED_DATES = ['month_year', 'date_from', 'date_to'];
    protected const DECIMAL_FIELDS = ['salary_budget', 'salary_budget2', 'salary_productivity', 'salary_productivity_other'];
    protected const REFERENCES = [
        'org_structure_id' => ['OrgStructures', 'org_structure_name'],
        'product_group_type_id' => ['ProductGroupTypes', 'product_group_type_name'],
        'currency_id' => ['Currencies', 'currency_name'],
    ];
    protected const REQUIRED_REFERENCES = ['org_structure_id', 'product_group_type_id', 'currency_id'];
    protected const FILTER_FIELDS = [
        'org_structure_id' => 'reference', 'product_group_type_id' => 'reference',
        'date_from' => 'date', 'date_to' => 'date',
    ];
    protected const USED_BY = ['product_group_details' => 'product_group_id'];

    /** Resolve the existing group type, department and currency. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->belongsTo('OrgStructures', ['foreignKey' => 'org_structure_id']);
        $this->belongsTo('ProductGroupTypes', ['foreignKey' => 'product_group_type_id']);
        $this->belongsTo('Currencies', ['foreignKey' => 'currency_id']);
    }

    /** Require the primary fund while preserving a nullable second fund. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);
        $validator->requirePresence('salary_budget', 'create')->notEmptyString('salary_budget');

        return $validator;
    }

    /** Include any group that overlaps the requested dates. */
    protected function applyDateFilters(SelectQuery $query, string $from, string $to): void
    {
        Rules::filterDateRange($query, $this->aliasField('date_from'), $from, $to, $this->aliasField('date_to'));
    }

    /** Keep the dates inside one month and protect the assignment of existing members. */
    protected function guardUpdate(EntityInterface $row): void
    {
        parent::guardUpdate($row);
        $month = $row->month_year->format('Y-m');
        if ($row->month_year->format('d') !== '01' || $row->date_from > $row->date_to
            || $row->date_from->format('Y-m') !== $month || $row->date_to->format('Y-m') !== $month
            || ($row->month_transfer && ($row->month_transfer->format('d') !== '01'
                || $row->month_transfer <= $row->month_year))) {
            throw new ApiProblemException('Ngày nhóm hoặc tháng chuyển kỳ không hợp lệ.', 422);
        }
        foreach (self::DECIMAL_FIELDS as $field) {
            if ($row->get($field) < 0) {
                throw new ApiProblemException('Quỹ và giá trị năng suất không được âm.', 422);
            }
        }
        if (!$row->isNew() && array_intersect($row->getDirty(), ['month_year', 'currency_id', 'product_group_type_id'])
            && $this->isReferenced($row->id)) {
            throw new ApiProblemException('Nhóm đã có thành viên. Không thể đổi kỳ, loại nhóm hoặc tiền tệ.', 409);
        }
    }

    /** A partial scope must not see the totals of a group with members outside the permitted tree. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        parent::findVisible($query);
        $scope = $this->access?->units();
        if ($scope !== null) {
            $outside = $this->getConnection()->selectQuery()->from(['d' => 'product_group_details'])
                ->leftJoin(['e' => 'employees'], ['e.id = d.employee_id', Rules::active('e')])
                ->select('d.product_group_id')->where([
                    'd.is_deleted' => 0, 'd.product_group_id IS NOT' => null,
                    'OR' => ['e.org_structure_id IS' => null, 'e.org_structure_id NOT IN' => $scope],
                ]);
            $query->where([$this->aliasField('id') . ' NOT IN' => $outside]);
        }

        return $query;
    }

    /** Compute saved totals only for the current grid page, with one detail query. */
    public function page(array $filters): array
    {
        $result = parent::page($filters);
        if (!$result['data']) {
            return $result;
        }
        $query = $this->getConnection()->selectQuery()->from('product_group_details')
            ->select(['product_group_id', 'employee_id', 'amount_salary', 'amount_salary2'])
            ->where(['product_group_id IN' => array_column($result['data'], 'id'), 'is_deleted' => 0]);
        $members = [];
        foreach ($query->execute()->fetchAll('assoc') as $row) {
            $members[$row['product_group_id']][] = $row;
        }
        foreach ($result['data'] as &$group) {
            $details = $members[$group['id']] ?? [];
            $group['member_count'] = count($details);
            foreach (['', '2'] as $suffix) {
                $total = '0';
                foreach ($details as $detail) {
                    if ($detail['amount_salary' . $suffix] === null) {
                        $total = null;
                        break;
                    }
                    $total = bcadd($total, (string)$detail['amount_salary' . $suffix], 4);
                }
                $budget = $group['salary_budget' . $suffix];
                $group['allocated' . $suffix] = $budget !== null ? $total : null;
                $group['remaining' . $suffix] = $budget !== null && $total !== null
                    ? bcsub((string)$budget, $total, 4) : null;
            }
        }
        unset($group);

        return $result;
    }
}
