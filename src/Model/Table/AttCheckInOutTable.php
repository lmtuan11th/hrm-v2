<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Database\Driver\Sqlserver;
use Cake\ORM\Table;
use RuntimeException;

/** Source only. No associations across the two database connections. */
class AttCheckInOutTable extends Table
{
    /** Keep machine credentials separate from HRM. */
    public static function defaultConnectionName(): string
    {
        return 'attlog';
    }

    /** Use the existing source table without Cake naming conventions. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('CHECKINOUT');
    }

    /** Stream the half-open interval, including events without a matching user. */
    public function events(
        string $start,
        string $stop,
        ?string $badge,
        array $serials,
        string $sourceId,
    ): iterable {
        $alias = $this->getAlias();
        $time = "$alias.CHECKTIME";
        $sqlServer = $this->getConnection()->getDriver() instanceof Sqlserver;
        $query = $this->find()->disableHydration()->disableBufferedResults();
        $fields = [
            'badge' => 'UserInfo.Badgenumber',
            // Preserve fractional seconds for event identity. Keep the predicate on the indexed column.
            'punched' => $sqlServer ? $query->newExpr("CONVERT(varchar(33), $time, 126)") : $time,
            'direction' => "$alias.CHECKTYPE",
            'serial' => "$alias.sn",
        ];
        if ($sourceId !== '') {
            if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $sourceId) || !$this->getSchema()->hasColumn($sourceId)) {
                throw new RuntimeException('Invalid attendance event identifier configuration.');
            }
            $fields['event_id'] = "$alias.$sourceId";
        }
        $query->select($fields)
            ->leftJoin(['UserInfo' => 'USERINFO'], "UserInfo.USERID = $alias.USERID")
            ->where([
                "$time >=" => $sqlServer ? str_replace(' ', 'T', $start) : $start,
                "$time <" => $sqlServer ? str_replace(' ', 'T', $stop) : $stop,
            ], [$time => 'string']);
        if ($badge !== null) {
            $query->where(['UserInfo.Badgenumber' => $badge], ['UserInfo.Badgenumber' => 'string']);
        }
        if ($serials) {
            $query->where(["$alias.sn IN" => $serials], ["$alias.sn" => 'string[]']);
        }

        yield from $query->orderByAsc($time)->orderByAsc("$alias.USERID")->all();
    }
}
