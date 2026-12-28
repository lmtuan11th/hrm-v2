<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use Cake\Database\Connection;

/** Append-only history. The caller owns the employee lock and transaction. */
final class PayrollActionHistory
{
    public readonly bool $enabled;

    public function __construct(private readonly Connection $db, private readonly int $actor)
    {
        $this->enabled = in_array('payroll_action_logs', $db->getSchemaCollection()->listTables(), true);
    }

    /** Read the last committed revision for each authorized payroll in one query. */
    public function latest(array $ids): array
    {
        if (!$ids || !$this->enabled) {
            return [];
        }
        $last = $this->db->selectQuery()->from('payroll_action_logs')->useWriteRole();
        $last->select(['id' => $last->func()->max('id')])->where(['payroll_id IN' => $ids])->groupBy('payroll_id');
        $rows = $this->db->selectQuery()->from('payroll_action_logs')->useWriteRole()
            ->select(['id', 'payroll_id', 'new_status', 'source_hash', 'result_hash'])
            ->where(['id IN' => $last])->execute()->fetchAll('assoc');

        return array_column($rows, null, 'payroll_id');
    }

    /** The original hashes follow the result through all transitions, including reversals. */
    public function append(
        int $id,
        string $event,
        ?string $old,
        string $new,
        string $reason,
        string $now,
        ?array $evidence = null,
    ): void {
        $evidence ??= $this->latest([$id])[$id] ?? [];
        if (!isset($evidence['source_hash'], $evidence['result_hash']) || !$this->db->inTransaction()) {
            throw new ApiProblemException('Thiếu thông tin đối soát hoặc giao dịch ghi lịch sử.', 409);
        }
        $written = $this->db->insert('payroll_action_logs', [
            'payroll_id' => $id, 'action_type' => $event, 'old_status' => $old, 'new_status' => $new,
            'reason' => $reason === '' ? null : $reason, 'created_by' => $this->actor, 'created' => $now,
            'source_hash' => $evidence['source_hash'], 'result_hash' => $evidence['result_hash'],
        ]);
        if ($written->rowCount() !== 1) {
            throw new ApiProblemException('Không ghi được lịch sử bảng lương.', 409);
        }
    }

    /** Only the event and actor are shown. Evidence hashes are internal. */
    public function events(int $id): array
    {
        if (!$this->enabled) {
            throw new ApiProblemException('Chưa có bảng lịch sử thao tác.', 409);
        }

        return $this->db->selectQuery()->from(['a' => 'payroll_action_logs'])->useWriteRole()
            ->leftJoin(['u' => 'users'], 'u.id = a.created_by')
            ->select(['a.id', 'a.created', 'a.created_by', 'actor' => 'u.full_name', 'a.action_type',
                'a.old_status', 'a.new_status', 'a.reason'])
            ->where(['a.payroll_id' => $id])->orderByDesc('a.created')->orderByDesc('a.id')
            ->execute()->fetchAll('assoc');
    }
}
