<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Service\DutyFields;
use Cake\Database\Connection;
use Cake\Database\Exception\DatabaseException;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;
use PDOException;

/** Monthly preview and save share the same authorized input batch and typed formula evaluation. */
final class PayrollCalculationService
{
    private readonly Connection $db;
    private readonly PayrollResultService $results;
    private PayrollContextService $contexts;

    /** Bind the server-authorized actor and use a single write connection for the result tables. */
    public function __construct(
        private readonly LocatorInterface $tables,
        private readonly int $actorId,
        private readonly bool $all = false,
    ) {
        $this->db = $tables->get('Payrolls')->getConnection();
        $this->results = new PayrollResultService($tables, $actorId, $all);
    }

    /** Read one bounded set. No writes, including for employees who already have a payroll. */
    public function preview(array $filters, int $page = 1): array
    {
        $this->contexts = new PayrollContextService($this->tables, $this->actorId, $this->all, monthly: true);
        if (($filters['payroll_status'] ?? '') === 'stale') {
            $stale = $this->results->page($filters, $page);
            $ids = array_column($stale['data'], 'employee_id');
            if (!$ids) {
                return $this->summary([], 0, 1);
            }
            $filters['employee_ids'] = $ids;
            $filters['payroll_status'] = 'Draft';
            $batch = $this->contexts->calculationPage($filters, 1);
            $batch['total'] = $stale['total'];
        } else {
            $batch = $this->contexts->calculationPage($filters, $page);
        }
        $ids = array_column($batch['contexts'], 'employee_id');
        $saved = $this->results->existing($ids, $filters['payroll_month']);
        $rows = [];
        foreach ($batch['contexts'] as $context) {
            $previous = $saved[$context['employee_id']] ?? [];
            $row = $this->evaluate($context, $previous, $this->results->history->enabled);
            if ($previous && $this->results->history->enabled && $row['status'] === 'ok') {
                if ($previous[0]['source_hash'] !== $row['source_hash']) {
                    $row['warnings'][] = 'Thông tin đối soát thiếu hoặc nguồn đã thay đổi. Cần tính lại.';
                }
            }
            unset($row['source_hash'], $row['projection']);
            $rows[] = $row;
        }

        return $this->summary($rows, $batch['total'], $page);
    }

    /** Read-only comparison of the current inputs, without authorizing a write to an approved result. */
    public function sourceHashes(string $month, array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $this->contexts = new PayrollContextService($this->tables, $this->actorId, $this->all, monthly: true);
        $batch = $this->contexts->calculationPage(['payroll_month' => $month, 'employee_ids' => $ids], 1);
        $hashes = [];
        foreach ($batch['contexts'] as $context) {
            $row = $this->evaluate($context, [], true);
            $hashes[$context['employee_id']] = $row['source_hash'] ?? null;
        }

        return $hashes;
    }

    /** Only a server-generated, current preview for the same actor and operation can be saved. */
    public function save(string $month, array $tokens, bool $recalculate): array
    {
        if (!$tokens || count($tokens) > PayrollContextService::BATCH) {
            throw new ApiProblemException('Chọn từ 1 đến 50 nhân viên đã xem trước.', 422);
        }
        $this->contexts = new PayrollContextService($this->tables, $this->actorId, $this->all, monthly: true);
        $batch = $this->contexts->calculationPage([
            'payroll_month' => $month, 'employee_ids' => array_keys($tokens),
        ], 1);
        $contexts = array_column($batch['contexts'], null, 'employee_id');
        $saved = $this->results->existing(array_keys($contexts), $month);
        $rows = [];
        foreach ($tokens as $id => $token) {
            $row = ['employee_id' => $id, 'status' => 'error', 'errors' => []];
            if (!isset($contexts[$id])) {
                $row['errors'][] = 'Nhân viên không còn trong phạm vi truy cập.';
                $rows[] = $row;
                continue;
            }
            $context = $contexts[$id];
            $row['employee_code'] = $context['employee_code'];
            $previous = $saved[$id] ?? [];
            $computed = $this->evaluate($context, $previous, true);
            if ($computed['status'] !== 'ok') {
                $row['errors'] = [...$computed['errors'], ...$computed['warnings']];
            } elseif ($computed['action'] !== ($recalculate ? 'recalculate' : 'calculate')) {
                $row['errors'][] = 'Thao tác không phù hợp với trạng thái bảng lương.';
            } elseif (!is_string($token) || !hash_equals($computed['token'], $token)) {
                $row['errors'][] = 'Dữ liệu đã thay đổi. Vui lòng xem trước lại.';
            } else {
                try {
                    $row['payroll_id'] = $this->db->transactional(function () use ($id, $month, $previous, $computed) {
                        DutyFields::lockEmployee($this->db, $id, activeOnly: true);
                        // A competing writer may have committed while we were waiting for the employee lock.
                        if ($this->results->existing([$id], $month, true) !== ($previous ? [$id => $previous] : [])) {
                            throw new ApiProblemException('Bảng lương đã thay đổi. Vui lòng xem trước lại.', 409);
                        }

                        return $this->results->write($computed, $previous[0]['id'] ?? null, $this->actorId);
                    });
                    $row['status'] = 'ok';
                } catch (ApiProblemException $error) {
                    $row['errors'][] = $error->getMessage();
                } catch (PDOException | DatabaseException) {
                    $row['errors'][] = 'Lưu bảng lương thất bại. Đã hoàn tác giao dịch của nhân viên.';
                }
            }
            $rows[] = $row;
        }

        return $this->summary($rows, count($tokens), 1);
    }

    /** Block ambiguous periods instead of distributing a monthly total across assignments or salary rates. */
    private function evaluate(array $context, array $existing, bool $writing = false): array
    {
        $row = array_intersect_key($context, array_flip([
            'employee_id', 'employee_code', 'employee_name', 'org_structure_name', 'payroll_group_name',
            'payroll_group_id', 'work_history_id', 'work_histories', 'payroll_month', 'warnings', 'errors',
        ]));
        $row += ['steps' => [], 'totals' => [], 'status' => 'error', 'action' => null, 'token' => null];
        if (count($existing) > 1) {
            $row['errors'][] = 'Có nhiều bảng lương trong kỳ. Cần đối soát trước khi tính.';
        } elseif (
            $existing && (!$this->results->draft($existing[0])
            || (int)$existing[0]['work_history_id'] !== (int)$context['work_history_id'])
        ) {
            $row['errors'][] = 'Bảng lương hiện có không được phép tính lại hoặc khác lịch sử công tác.';
        }
        $row['product_sources'] = $context['product_sources'] ?? [];
        if ($existing && PayrollResultService::productChanged($existing[0]['description'], $row['product_sources'])) {
            $row['warnings'][] = PayrollResultService::PRODUCT_WARNING;
        }
        if ($row['errors']) {
            return $row;
        }
        $needsAttendance = !isset($context['product_sources']) || isset($context['policy_data']);
        foreach ($context['variable_sources'] as $source) {
            if ($source['required'] && in_array($source['group'], ['Chấm công', 'Trực', 'Nghỉ phép', 'Tăng ca'], true)) {
                $needsAttendance = true;
            }
        }
        if (!$context['attendance'] && $needsAttendance) {
            $row['status'] = 'skipped';

            return $row;
        }
        $days = $context['variables'];
        if (
            $needsAttendance && (!$context['attendance']['item_count']
            || !isset($days['PaidWorkDay'], $days['RealWorkDay'], $days['StdWorkDay']))
        ) {
            $row['errors'][] = 'Bảng công thiếu tổng công hoặc chi tiết ngày.';
        }
        if (!$context['can_calculate']) {
            $row['errors'] = [...$row['errors'], ...$this->contexts->missingInputs($context)];
            if (!$row['errors']) {
                $row['errors'][] = 'Thiếu dữ liệu bắt buộc. Kiểm tra cảnh báo của nhân viên.';
            }
        }
        if ($row['errors']) {
            return $row;
        }
        if (isset($context['policy_data']) && !$this->results->snapshot) {
            $row['errors'][] = 'Cần đủ năm cột snapshot để lưu chính sách bảo hiểm và thuế.';

            return $row;
        }
        try {
            $row['steps'] = $this->contexts->calculateElements($context);
        } catch (InvalidArgumentException $error) {
            $row['errors'][] = $error->getMessage();

            return $row;
        }
        $inputs = [];
        foreach ($row['steps'] as $step) {
            if (isset($step['error'])) {
                $row['errors'][] = $step['error'];
            }
            $inputs += $step['inputs'];
        }
        $periods = $context['salary_periods'];
        if (count($periods) > 1 && array_intersect_key($inputs, ['BasicSalaryNew' => true, 'BasicSalaryOld' => true])) {
            $row['errors'][] = 'Lương thay đổi giữa kỳ. Cần công thức phân kỳ được xác nhận cho từng mức lương.';
        }
        if ($row['errors']) {
            return $row;
        }
        $configuration = $this->contexts->monthlyConfiguration((int)$context['payroll_group_id']);
        $products = $row['product_sources'];
        foreach ($context['report_groups'] ?? [] as $key => $metadata) {
            $products[$key] += $metadata;
        }
        unset($context['report_groups']);
        try {
            $projection = PayrollResultService::project(
                $row['steps'], $this->results->snapshot, $products, $configuration,
                $context['variable_sources'],
            );
        } catch (ApiProblemException $error) {
            $row['errors'][] = $error->getMessage();

            return $row;
        }
        $row['action'] = $existing ? 'recalculate' : 'calculate';
        $row['status'] = 'ok';
        $row['totals'] = $projection['master'];
        $row['token'] = hash('sha256', json_encode([
            $this->actorId, $existing, $context, $configuration, $row['steps'],
        ], JSON_THROW_ON_ERROR));
        if ($writing) {
            $row['projection'] = $projection;
            // Presentation labels and unused registry entries are not part of an employee's calculation.
            $context['variable_sources'] = array_filter(
                $context['variable_sources'],
                static fn(array $source): bool => $source['required'],
            );
            $row['source_hash'] = hash('sha256', json_encode([
                $context, $configuration, $row['steps'],
            ], JSON_THROW_ON_ERROR));
        }

        return $row;
    }

    /** Report page counts separately from the total number of matching employees. */
    private function summary(array $rows, int $total, int $page): array
    {
        $counts = array_count_values(array_column($rows, 'status'));

        return [
            'data' => $rows, 'total' => $total, 'page' => $page, 'page_size' => PayrollContextService::BATCH,
            'success_count' => $counts['ok'] ?? 0, 'skipped_count' => $counts['skipped'] ?? 0,
            'error_count' => $counts['error'] ?? 0,
        ];
    }
}
