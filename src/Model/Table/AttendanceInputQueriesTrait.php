<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;

/** Shared projections for the four calendar inputs. Only constant field names enter expressions. */
trait AttendanceInputQueriesTrait
{
    /** Imported rows with a null deletion flag are also consumed by both attendance stages. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    /** A null endpoint cannot establish a complete effective period. */
    public function findWindow(SelectQuery $query, string $from, string $to): SelectQuery
    {
        [$start, $end] = $this->windowColumns();
        if ($from !== '') {
            $query->where($query->expr()->gte($query->expr($end), $from . ' 00:00:00', 'string'));
        }
        if ($to !== '') {
            $query->where($query->expr()->lte($query->expr($start), $to . ' 23:59:59', 'string'));
        }

        return $query;
    }

    /** Resolve display names in bulk and keep private fields out of list responses. */
    public function findScreen(SelectQuery $query, bool $detail = false): SelectQuery
    {
        $alias = $this->getAlias();
        $fields = $detail ? self::DETAIL_FIELDS : self::LIST_FIELDS;
        $query->select(array_map($this->aliasField(...), ['id', ...$fields]));
        foreach (self::PEOPLE as $field => $name) {
            if (!$detail && !in_array($field, self::LIST_FIELDS, true)) {
                continue;
            }
            $join = 'person_' . $name;
            $query->leftJoin([$join => 'employees'], "$join.id = $alias.$field")
                ->select([$name . '_code' => "$join.code", $name . '_name' => "$join.employee_name"]);
            if ($field === 'employee_id') {
                $query->leftJoin(['Unit' => 'org_structures'], "Unit.id = $join.org_structure_id")
                    ->select(['org_structure_name' => 'Unit.org_structure_name']);
            }
        }
        if ($alias === 'Holidays') {
            $query->leftJoin(['Country' => 'countries'], 'Country.id = Holidays.country_id')
                ->select(['country_name' => 'Country.name']);
        }

        return $query->enableHydration(false);
    }

    /** Filter by interval intersection and calculate status as of the application date. */
    public function findCalendar(SelectQuery $query, array $filters): SelectQuery
    {
        $alias = $this->getAlias();
        [$start, $end] = $this->windowColumns();
        $today = date('Y-m-d');
        $status = "CASE WHEN ($start) IS NULL OR ($end) IS NULL THEN 'unknown'
            WHEN ($start) > '$today 23:59:59' THEN 'future'
            WHEN ($end) < '$today 00:00:00' THEN 'past' ELSE 'current' END";
        $query->select(['period' => $query->expr($status)]);
        if ($filters['period'] !== '') {
            $query->where($query->expr()->eq($query->expr($status), $filters['period'], 'string'));
        }
        if ($filters['keyword'] !== '') {
            $match = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $columns = [$alias . '.code', $alias . '.description'];
            if (self::PEOPLE !== []) {
                $columns[] = 'person_employee.code';
                $columns[] = 'person_employee.employee_name';
            }
            if ($alias === 'Holidays') {
                $columns[] = 'Holidays.holiday_name';
            }
            if ($alias === 'BusinessTrips') {
                $columns[] = 'BusinessTrips.business_trip_name';
                $columns[] = 'BusinessTrips.address';
            }
            $conditions = [];
            foreach ($columns as $column) {
                $conditions[$column . ' LIKE'] = $match;
            }
            $query->where(['OR' => $conditions]);
        }
        if (($filters['status'] ?? '') === 'unmarked') {
            $query->where(['OR' => ['BusinessTrips.status IS' => null, 'BusinessTrips.status' => '']]);
            unset($filters['status']);
        }
        foreach (['employee_id', 'country_id', 'status'] as $key) {
            if (($filters[$key] ?? '') !== '') {
                $query->where([$alias . '.' . $key => $filters[$key]]);
            }
        }
        if (($filters['org_structure_id'] ?? '') !== '') {
            $query->where(['person_employee.org_structure_id' => (int)$filters['org_structure_id']]);
        }
        if (($filters['year'] ?? '') !== '') {
            $query->find('window', from: $filters['year'] . '-01-01', to: $filters['year'] . '-12-31');
        }

        return $query->find('window', from: $filters['date_from'], to: $filters['date_to'])
            ->orderByDesc($query->expr($start))->orderByDesc($this->aliasField('id'));
    }
}
