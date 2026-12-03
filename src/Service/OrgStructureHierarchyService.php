<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\OrgStructuresTable;
use Cake\Database\Expression\QueryExpression;
use Cake\ORM\Query\SelectQuery;
use DateTimeInterface;

final class OrgStructureHierarchyService
{
    public function __construct(private readonly OrgStructuresTable $organizations)
    {
    }

    /** @param list<int>|null $allowedIds Scope already authorized by the consumer. */
    public function getTree(string $keyword = '', ?array $allowedIds = null): array
    {
        if ($allowedIds === []) {
            return [];
        }

        $rows = $this->visibleQuery($allowedIds)
            ->select([
                'id', 'parent_id', 'code', 'org_structure_name', 'order_number', 'date_start', 'date_end',
            ])
            ->orderBy(new QueryExpression('OrgStructures.order_number IS NULL'))
            ->orderByAsc('OrgStructures.order_number')
            ->orderByAsc('OrgStructures.org_structure_name')
            ->orderByAsc('OrgStructures.id')
            ->enableHydration(false)
            ->all()
            ->toList();
        $parents = $this->displayParents($rows);

        $included = null;
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $matches = $this->visibleQuery($allowedIds)
                ->select(['id'])
                ->where(['OR' => [
                    'OrgStructures.code LIKE' => $pattern,
                    'OrgStructures.org_structure_name LIKE' => $pattern,
                ]])
                ->enableHydration(false)
                ->all()
                ->extract('id');
            $included = [];
            foreach ($matches as $id) {
                while ($id !== null && !isset($included[$id])) {
                    $included[$id] = true;
                    $id = $parents[$id] ?? null;
                }
            }
        }

        $tree = [];
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            if ($included !== null && !isset($included[$id])) {
                continue;
            }

            $row['id'] = $id;
            $row['parent_id'] = $parents[$id];
            foreach (['date_start', 'date_end'] as $field) {
                if ($row[$field] instanceof DateTimeInterface) {
                    $row[$field] = $row[$field]->format('Y-m-d H:i:s');
                }
            }
            $tree[] = $row;
        }

        return $tree;
    }

    /** @param list<int>|null $allowedIds Scope already authorized by the consumer. */
    public function getTreeOptions(?array $allowedIds = null): array
    {
        return array_map(static fn(array $row): array => [
            'id' => $row['id'],
            'name' => $row['org_structure_name'],
            'code' => $row['code'],
            'parent_id' => $row['parent_id'],
            'order_number' => $row['order_number'],
        ], $this->getTree(allowedIds: $allowedIds));
    }

    /** @return list<int> */
    public function getSelfAndDescendantIds(int $orgStructureId, ?array $allowedIds = null): array
    {
        return $this->getSelfAndDescendantIdsForMany([$orgStructureId], $allowedIds);
    }

    /**
     * @param list<int> $orgStructureIds
     * @param list<int>|null $allowedIds
     * @return list<int>
     */
    public function getSelfAndDescendantIdsForMany(array $orgStructureIds, ?array $allowedIds = null): array
    {
        if ($orgStructureIds === [] || $allowedIds === []) {
            return [];
        }

        $rows = $this->visibleQuery($allowedIds)
            ->select(['id', 'parent_id'])
            ->enableHydration(false)
            ->all();
        $children = [];
        $existing = [];
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $existing[$id] = true;
            if ((int)$row['parent_id'] > 0) {
                $children[(int)$row['parent_id']][] = $id;
            }
        }

        $stack = array_values(array_intersect($orgStructureIds, array_keys($existing)));
        $visited = [];
        while ($stack !== []) {
            $id = (int)array_pop($stack);
            if (isset($visited[$id])) {
                continue;
            }
            $visited[$id] = true;
            foreach ($children[$id] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return array_keys($visited);
    }

    public function canAssignParent(int $parentId, ?int $nodeId): bool
    {
        $rows = $this->organizations->find()
            ->useWriteRole()
            ->select(['id', 'parent_id', 'is_deleted'])
            ->enableHydration(false)
            ->all()
            ->indexBy('id')
            ->toArray();
        if (!isset($rows[$parentId]) || (int)$rows[$parentId]['is_deleted'] !== 0) {
            return false;
        }

        $visited = $nodeId === null ? [] : [$nodeId => true];
        while ($parentId > 0 && isset($rows[$parentId])) {
            if (isset($visited[$parentId])) {
                return false;
            }
            $visited[$parentId] = true;
            $parentId = (int)$rows[$parentId]['parent_id'];
        }

        return true;
    }

    private function visibleQuery(?array $allowedIds): SelectQuery
    {
        $query = $this->organizations->find('visible');
        if ($allowedIds !== null) {
            $query->where(['OrgStructures.id IN' => $allowedIds]);
        }

        return $query;
    }

    /** @return array<int, ?int> */
    private function displayParents(array $rows): array
    {
        $raw = [];
        foreach ($rows as $row) {
            $raw[(int)$row['id']] = (int)$row['parent_id'];
        }

        $parents = [];
        $cyclic = [];
        foreach ($raw as $id => $parent) {
            if (!isset($cyclic[$id])) {
                $trail = [];
                $cursor = $id;
                while (isset($raw[$cursor]) && !isset($cyclic[$cursor]) && !isset($trail[$cursor])) {
                    $trail[$cursor] = true;
                    $cursor = $raw[$cursor];
                }
                $hasCycle = $cyclic[$cursor] ?? isset($trail[$cursor]);
                foreach ($trail as $member => $ignored) {
                    $cyclic[$member] = $hasCycle;
                }
            }
            $parents[$id] = isset($raw[$parent]) && !$cyclic[$id] ? $parent : null;
        }

        return $parents;
    }
}
