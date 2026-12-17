<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use App\Model\Table\AttendanceSymbolsTable;
use Cake\Database\Connection;

/** Request-local catalog. An explicit load refreshes the snapshot, even for the same period. */
final class AttendanceSymbolService
{
    private AttendanceSymbolsTable $table;
    private array $byRule = [];
    private array $byCode = [];
    private string $from = '';
    private string $to = '';

    /** Always use the report's connection. */
    public function __construct(Connection $connection)
    {
        $this->table = new AttendanceSymbolsTable(['connection' => $connection]);
    }

    /** Return a sorted point-in-time legend. */
    public function options(string $effectiveDate): array
    {
        return $this->loadForPeriod($effectiveDate, $effectiveDate);
    }

    /** Reject ambiguous catalogs before any employee is rendered. */
    public function loadForPeriod(string $dateFrom, string $dateTo): array
    {
        if ($dateFrom > $dateTo) {
            throw new ApiProblemException('Khoảng tra cứu ký hiệu không hợp lệ.', 422);
        }
        $query = $this->table->find('effective', from: $dateFrom, to: $dateTo)
            ->select([
                'id', 'rule_key', 'code', 'label', 'category', ...AttendanceSymbolsTable::MEASURES,
                'date_effective', 'date_expiry', 'sort_order',
            ])->enableHydration(false);
        $rows = $rules = $codes = [];
        foreach ($query as $row) {
            $row['id'] = (int)$row['id'];
            $row['date_effective'] = $row['date_effective']->format('Y-m-d');
            $row['date_expiry'] = $row['date_expiry']?->format('Y-m-d');
            foreach (AttendanceSymbolsTable::MEASURES as $field) {
                $row[$field] = (float)$row[$field];
            }
            $this->index($rules, $row['rule_key'], $row);
            $this->index($codes, $row['code'], $row);
            $rows[] = $row;
        }
        $this->byRule = $rules;
        $this->byCode = $codes;
        $this->from = $dateFrom;
        $this->to = $dateTo;

        return $rows;
    }

    /** Both code and rule key must identify at most one version per day. */
    private function index(array &$index, string $key, array $row): void
    {
        foreach ($index[$key] ?? [] as $other) {
            if (
                $row['date_effective'] <= ($other['date_expiry'] ?? '9999-12-31')
                && $other['date_effective'] <= ($row['date_expiry'] ?? '9999-12-31')
            ) {
                throw new ApiProblemException('Trùng hiệu lực ký hiệu công. Vui lòng kiểm tra danh mục.', 409);
            }
        }
        $index[$key][] = $row;
    }

    /** Resolve the stable identity independently of the displayed code. */
    public function getByRuleKey(string $ruleKey, string $effectiveDate): ?array
    {
        $this->ensureLoaded($effectiveDate);

        return $this->at($this->byRule[$ruleKey] ?? [], $effectiveDate);
    }

    /** Look up a display code only for a specified date. */
    public function getByCode(string $code, string $effectiveDate): ?array
    {
        $this->ensureLoaded($effectiveDate);

        return $this->at($this->byCode[$code] ?? [], $effectiveDate);
    }

    /** Never substitute today's version for a historical gap. */
    private function at(array $versions, string $date): ?array
    {
        foreach ($versions as $row) {
            if ($row['date_effective'] <= $date && (!$row['date_expiry'] || $row['date_expiry'] >= $date)) {
                return $row;
            }
        }

        return null;
    }

    /** Standalone lookups load one day. Reports preload the exact period. */
    private function ensureLoaded(string $date): void
    {
        if ($date < $this->from || $date > $this->to) {
            $this->options($date);
        }
    }
}
