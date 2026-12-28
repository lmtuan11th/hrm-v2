<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollsTable;
use App\Service\DutyFields;
use Cake\Database\Connection;
use Cake\Database\Exception\DatabaseException;
use Cake\ORM\Locator\LocatorInterface;
use PDOException;

/** A transition affects one saved employee-month and never replaces its calculation. */
final class PayrollWorkflowService
{
    public const ACTIONS = [
        'approve' => [PayrollsTable::DRAFT, PayrollsTable::APPROVED, 'Approve'],
        'revokeApproval' => [PayrollsTable::APPROVED, PayrollsTable::DRAFT, 'RevokeApproval'],
        'lock' => [PayrollsTable::APPROVED, PayrollsTable::LOCKED, 'Lock'],
        'unlock' => [PayrollsTable::LOCKED, PayrollsTable::APPROVED, 'Unlock'],
    ];

    private readonly Connection $db;
    private readonly PayrollResultService $results;

    public function __construct(
        private readonly LocatorInterface $tables,
        private readonly int $actor,
        private readonly bool $all,
    ) {
        $this->db = $tables->get('Payrolls')->getConnection();
        $this->results = new PayrollResultService($tables, $actor, $all);
    }

    /** The approval and lock gates check current sources. Reversal must remain possible after a source change. */
    public static function check(string $action, ?string $status, string $sync): ?string
    {
        if (!isset(self::ACTIONS[$action]) || self::ACTIONS[$action][0] !== $status) {
            return 'Trạng thái hiện tại không cho phép thao tác này.';
        }
        if (in_array($sync, ['invalid', 'unverified'], true)) {
            return 'Kết quả hoặc lịch sử thao tác không hợp lệ. Cần đối soát.';
        }
        if (in_array($action, ['approve', 'lock'], true) && $sync !== 'current') {
            return 'Nguồn đã thay đổi hoặc thiếu thông tin đối soát. Cần kiểm tra và tính lại trước khi duyệt hoặc khóa.';
        }

        return null;
    }

    /** Preview a selection or every visible saved record in the submitted filters, never a whole-period lock. */
    public function preview(string $action, array $filters, array $ids = []): array
    {
        if (!$this->results->history->enabled || !$this->results->snapshot) {
            throw new ApiProblemException('Cần đủ bảng lịch sử thao tác và năm cột snapshot để dùng quy trình duyệt.', 409);
        }
        if (!isset(self::ACTIONS[$action])) {
            throw new ApiProblemException('Thao tác không hợp lệ.', 422);
        }
        $scope = $filters;
        if ($ids) {
            $filters['payroll_ids'] = $ids;
        }
        $rows = [];
        $page = 1;
        do {
            $result = $this->results->page($filters, $page);
            foreach ($result['data'] as $item) {
                if ($item['id'] === null) {
                    continue;
                }
                $id = (int)$item['id'];
                $error = self::check($action, $item['status'], $item['sync']);
                if ($action === 'approve' && !$item['recalculable']) {
                    $error = 'Chỉ duyệt bảng lương đã tính bằng HRM V2.';
                }
                $rows[$id] = [
                    'id' => $id, 'employee_id' => (int)$item['employee_id'],
                    'employee_code' => $item['employee_code'], 'employee_name' => $item['employee_name'],
                    'status' => $item['status'], 'sync' => $item['sync'], 'reason' => $error,
                    'token' => $error ? null : hash('sha256', json_encode([
                        $this->actor, $action, $scope, $id, $item['version'],
                    ], JSON_THROW_ON_ERROR)),
                ];
            }
        } while ($page++ * $result['page_size'] < $result['total']);
        foreach ($ids as $id) {
            $rows[$id] ??= ['id' => $id, 'token' => null, 'reason' => 'Không tìm thấy bảng lương trong phạm vi đã chọn.'];
        }
        $eligible = count(array_filter(array_column($rows, 'token')));

        return ['data' => array_values($rows), 'total' => count($rows), 'eligible' => $eligible,
            'ineligible' => count($rows) - $eligible];
    }

    /** Recheck scope, status, revision and evidence after taking the employee lock, one transaction per result. */
    public function apply(string $action, array $filters, array $tokens, string $reason): array
    {
        $reason = trim($reason);
        if (mb_strlen($reason) > 500 || !mb_check_encoding($reason, 'UTF-8')
            || preg_match('/[\x00-\x1f\x7f]/', $reason)
            || ($reason === '' && in_array($action, ['revokeApproval', 'unlock'], true))) {
            throw new ApiProblemException('Nhập lý do hợp lệ, tối đa 500 ký tự. Hủy duyệt và mở khóa cần lý do.', 422);
        }
        if (!$tokens) {
            throw new ApiProblemException('Cần chọn bảng lương đã xem trước.', 422);
        }
        $selection = $this->preview($action, $filters, array_keys($tokens));
        $rows = [];
        $counts = ['ok' => 0, 'error' => 0, 'skipped' => 0];
        foreach ($selection['data'] as $item) {
            $id = $item['id'];
            $row = ['id' => $id, 'employee_code' => $item['employee_code'] ?? null, 'reason' => $item['reason']];
            if ($tokens[$id] === null) {
                $row['status'] = 'skipped';
                $row['reason'] ??= 'Dòng chưa được xác nhận trong lần xem trước.';
            } elseif (!$item['token'] || !hash_equals($item['token'], $tokens[$id])) {
                $row['status'] = 'error';
                $row['reason'] ??= 'Bảng lương đã thay đổi. Vui lòng xem trước lại.';
            } else {
                try {
                    $this->db->transactional(function () use ($item, $filters, $action, $reason, $tokens, $id) {
                        $employee = $item['employee_id'];
                        DutyFields::lockEmployee($this->db, $employee, activeOnly: true);
                        $saved = $this->results->existing([$employee], $filters['payroll_month'], true)[$employee] ?? [];
                        if (count($saved) !== 1 || (int)$saved[0]['id'] !== $id) {
                            throw new ApiProblemException('Bảng lương trong kỳ đã thay đổi hoặc bị trùng.', 409);
                        }
                        $current = $this->preview($action, $filters, [$id]);
                        $fresh = array_column($current['data'], null, 'id')[$id];
                        if (!$fresh['token'] || !hash_equals($fresh['token'], $tokens[$id])) {
                            throw new ApiProblemException($fresh['reason'] ?? 'Dữ liệu đã thay đổi. Vui lòng xem trước lại.', 409);
                        }
                        [$old, $new, $event] = self::ACTIONS[$action];
                        $now = date('Y-m-d H:i:s');
                        $updated = $this->db->update('payrolls', [
                            'status' => $new, 'modified' => $now, 'modified_by' => $this->actor,
                        ], ['id' => $id, 'status' => $old, 'is_deleted' => 0]);
                        if ($updated->rowCount() !== 1) {
                            throw new ApiProblemException('Trạng thái bảng lương đã thay đổi.', 409);
                        }
                        $this->results->history->append($id, $event, $old, $new, $reason, $now);
                    });
                    $row['status'] = 'ok';
                } catch (ApiProblemException $error) {
                    $row['status'] = 'error';
                    $row['reason'] = $error->getMessage();
                } catch (PDOException | DatabaseException) {
                    $row['status'] = 'error';
                    $row['reason'] = 'Ghi trạng thái hoặc lịch sử thất bại. Đã hoàn tác giao dịch.';
                }
            }
            $counts[$row['status']]++;
            $rows[] = $row;
        }

        return ['data' => $rows, 'total' => count($rows), 'success_count' => $counts['ok'],
            'skipped_count' => $counts['skipped'], 'error_count' => $counts['error']];
    }
}
