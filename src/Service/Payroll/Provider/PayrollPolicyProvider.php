<?php
declare(strict_types=1);

namespace App\Service\Payroll\Provider;

use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\Payroll\PayrollInsuranceService;
use App\Service\Payroll\PayrollPolicyRules;
use Cake\Database\Connection;
use InvalidArgumentException;

/** Load confirmed data only for an already authorized payroll batch. */
final class PayrollPolicyProvider
{
    private const TABLES = [
        'payroll_policies', 'payroll_employee_profiles', 'payroll_period_confirmations', 'payroll_dependents',
    ];

    /** Use the same connection as the payroll sources and result transaction. */
    public function __construct(private readonly Connection $db)
    {
    }

    /** Leave legacy groups untouched. An incomplete rollout must fail closed for approved policies. */
    public function load(array $ids, array $histories, string $from, string $to): array
    {
        $tables = $this->db->getSchemaCollection()->listTables();
        if (!in_array('payroll_policies', $tables, true)) {
            return [];
        }
        $groups = [];
        foreach ($histories as $rows) {
            foreach ($rows as $history) {
                if ($history['payroll_group_id']) {
                    $groups[$history['payroll_group_id']] = true;
                }
            }
        }
        if (!$groups) {
            return [];
        }
        $data = [];
        $query = $this->db->selectQuery()->from('payroll_policies')->select('*')->useWriteRole()->where([
            'payroll_group_id IN' => array_keys($groups), 'is_deleted' => 0, 'status' => 'Approved',
        ])->orderByAsc('id');
        foreach ($query->execute()->fetchAll('assoc') as $row) {
            $data['policies'][$row['payroll_group_id']][] = $row;
        }
        if (!$data) {
            return [];
        }
        if (array_diff(self::TABLES, $tables)) {
            return $data + ['incomplete' => true];
        }
        $periods = $this->db->selectQuery()->from('payroll_period_confirmations')->select('*')->useWriteRole()
            ->where(['employee_id IN' => $ids, 'payroll_month' => $from, 'is_deleted' => 0]);
        $days = [$from, $to];
        foreach ($periods->execute()->fetchAll('assoc') as $row) {
            $data['periods'][$row['employee_id']] = $row;
            $days[] = $row['payment_date'];
        }
        $payments = $this->db->selectQuery()->from('payroll_period_confirmations')->useWriteRole()
            ->select(['employee_id', 'payment_date', 'payroll_month'])->where([
                'employee_id IN' => $ids, 'is_deleted' => 0, 'confirmed_at IS NOT' => null,
                'payment_date >=' => substr(min($days), 0, 7) . '-01',
                'payment_date <=' => date('Y-m-t', strtotime(max($days))),
            ]);
        foreach ($payments->execute()->fetchAll('assoc') as $row) {
            $key = substr($row['payment_date'], 0, 7);
            $data['payments'][$row['employee_id']][$key][] = $row['payroll_month'];
        }
        $profiles = $this->db->selectQuery()->from(['p' => 'payroll_employee_profiles'])->useWriteRole()
            ->leftJoin(['c' => 'contracts'], 'c.id = p.contract_id AND c.employee_id = p.employee_id')
            ->leftJoin(['t' => 'contract_types'], 't.id = c.contract_type_id')
            ->select([
                'p.*', 'contract_type' => 't.id', 'history' => 'c.work_history_id', 'contract_status' => 'c.status',
                'start' => 'c.date_start', 'end' => 'c.date_end',
                ...array_values(PayrollInsuranceService::CONTRACT_FLAGS),
            ])
            ->where(['p.employee_id IN' => $ids, 'p.is_deleted' => 0, 'p.date_effective <=' => max($days),
                'OR' => ['p.date_expiry IS' => null, 'p.date_expiry >=' => min($days)]])
            ->where(Rules::active('c'))->where(Rules::active('t'))->orderByAsc('p.id');
        foreach ($profiles->execute()->fetchAll('assoc') as $row) {
            $data['profiles'][$row['employee_id']][] = $row;
        }
        // Only return a count and conflict flag. Never expose the identity of another employee's dependant.
        $dependants = $this->db->selectQuery()->from(['d' => 'payroll_dependents'])->useWriteRole()
            ->innerJoin(['p' => 'payroll_period_confirmations'], 'p.employee_id = d.employee_id')
            ->leftJoin(['other' => 'payroll_dependents'], [
                'other.dependent_key = d.dependent_key', 'other.id <> d.id', 'other.is_deleted' => 0,
                'other.status' => 'Confirmed', 'other.date_effective <= p.payment_date',
                'OR' => ['other.date_expiry IS' => null, 'other.date_expiry >= p.payment_date'],
            ])->select([
                'd.employee_id', 'd.id', 'd.status', 'd.confirmed_by', 'd.confirmed_at', 'conflict' => 'other.id',
            ])
            ->where(['d.employee_id IN' => $ids, 'p.payroll_month' => $from, 'p.is_deleted' => 0,
                'd.is_deleted' => 0, 'd.status !=' => 'Cancelled', 'd.date_effective <= p.payment_date',
                'OR' => ['d.date_expiry IS' => null, 'd.date_expiry >= p.payment_date']])
            ->orderByAsc('d.id');
        foreach ($dependants->execute()->fetchAll('assoc') as $row) {
            $data['dependants'][$row['employee_id']][] = $row;
        }

        return $data;
    }

    /** Select coverage by the payroll period and tax rules by the confirmed payment date. */
    public function populate(array &$context, array $batch): void
    {
        $id = $context['employee_id'];
        $group = $context['payroll_group_id'];
        $policies = $batch['policies'][$group] ?? [];
        if (!$policies) {
            return;
        }
        $from = $context['date_from'];
        $to = $context['date_to'];
        $period = $batch['periods'][$id] ?? [];
        $payment = $period['payment_date'] ?? $to;
        $active = array_filter($policies, static function (array $policy) use ($from, $to, $payment): bool {
            $tax = $policy['policy_kind'] === 'Tax';

            return $policy['date_effective'] <= ($tax ? $payment : $to)
                && ($policy['date_expiry'] === null || $policy['date_expiry'] >= ($tax ? $payment : $from));
        });
        if (!$active) {
            return;
        }
        try {
            if (isset($batch['incomplete']) || !isset($period['confirmed_by'], $period['confirmed_at'])) {
                throw new InvalidArgumentException('Thiếu cấu hình hoặc xác nhận kỳ và ngày chi trả.');
            }
            if (count($batch['payments'][$id][substr($payment, 0, 7)] ?? []) > 1) {
                throw new InvalidArgumentException('Nhiều kỳ trả cùng tháng. Cần đối soát giảm trừ trước khi tính.');
            }
            $conditions = PayrollPolicyRules::conditions($period['conditions_json']);
            $references = PayrollPolicyRules::references($period['deduction_refs_json']);
            $profiles = $batch['profiles'][$id] ?? [];
            $history = $context['work_histories'][0] ?? [];
            $start = max($history['from'] ?? $from, $context['variables']['DateEmployment'] ?? $from);
            $end = min($history['to'] ?? $to, $context['variables']['DateQuit'] ?? $to);
            $profile = $this->profile($profiles, $start, $end, $context['work_history_id']);
            $conditions['coverage'] = ['from' => $start, 'to' => $end];
            $selected = [];
            foreach ($active as $row) {
                $kind = $row['policy_kind'];
                $scope = $kind === 'Tax' ? $profile['tax_scope'] : $profile['insurance_scope'];
                if ($scope !== $row['scope_code']) {
                    continue;
                }
                if (
                    isset($selected[$kind]) || !isset($row['approved_by'], $row['approved_at'])
                    || ($kind !== 'Tax' && ($row['date_effective'] > $start
                    || ($row['date_expiry'] !== null && $row['date_expiry'] < $end)))
                ) {
                    throw new InvalidArgumentException("$kind: Chính sách trùng hoặc thay đổi trong kỳ.");
                }
                $selected[$kind] = [
                    'id' => $row['id'], 'from' => $row['date_effective'], 'to' => $row['date_expiry'],
                    'scope' => $scope, 'reference' => $row['legal_reference'],
                    'rules' => PayrollPolicyRules::policy($kind, $row['rules_json']),
                ];
            }
            $tax = $selected['Tax']['rules'] ?? null;
            if (
                !$tax || $tax['method'] !== $profile['withholding_method']
                || $tax['residency'] !== $profile['residency']
                || !in_array((int)$profile['contract_type'], $tax['contract_types'], true)
            ) {
                throw new InvalidArgumentException('Thiếu chính sách thuế phù hợp cư trú, hợp đồng hoặc phương pháp.');
            }
            $contractStatus = $profile['contract_status'];
            if (
                $contractStatus !== null && $contractStatus !== ''
                && !in_array($contractStatus, $tax['contract_statuses'] ?? [], true)
            ) {
                throw new InvalidArgumentException('Trạng thái hợp đồng chưa được xác nhận trong chính sách.');
            }
            foreach ($selected as $policy) {
                if ($policy['rules']['currency_id'] !== $tax['currency_id']) {
                    throw new InvalidArgumentException('Chính sách khác tiền tệ, chưa có quy tắc quy đổi.');
                }
            }
            if (!$conditions['dependents_reviewed']) {
                throw new InvalidArgumentException('Chưa xác nhận hồ sơ người phụ thuộc.');
            }
            $dependants = $batch['dependants'][$id] ?? [];
            foreach ($dependants as $row) {
                if (
                    $row['status'] !== 'Confirmed' || $row['conflict'] !== null
                    || !isset($row['confirmed_by'], $row['confirmed_at'])
                ) {
                    throw new InvalidArgumentException('Người phụ thuộc chưa xác nhận hoặc trùng đăng ký trong kỳ.');
                }
            }
            if ($payment < $from) {
                throw new InvalidArgumentException('Ngày chi trả trước kỳ lương cần đối soát.');
            }
            $context['policy_data'] = [
                'profile' => $profile, 'policies' => $selected, 'conditions' => $conditions,
                'references' => $references, 'payment_date' => $payment, 'dependent_count' => count($dependants),
                'registration_ids' => array_column($dependants, 'id'), 'confirmation_id' => $period['id'],
            ];
        } catch (InvalidArgumentException $error) {
            $context['errors'][] = $error->getMessage();
        }
    }

    /** A single confirmed assignment must cover the actual employment interval. */
    private function profile(array $rows, string $start, string $end, mixed $history): array
    {
        $valid = array_values(array_filter($rows, static function (array $row) use ($start, $end): bool {
            return $row['date_effective'] <= $end && ($row['date_expiry'] === null || $row['date_expiry'] >= $start);
        }));
        $row = $valid[0] ?? [];
        if (
            count($valid) !== 1
            || !isset($row['confirmed_by'], $row['confirmed_at'], $row['start'], $row['contract_type'])
            || $row['date_effective'] > $start || ($row['date_expiry'] && $row['date_expiry'] < $end)
            || substr($row['start'], 0, 10) > $start || ($row['end'] && substr($row['end'], 0, 10) < $end)
            || (int)$row['history'] !== (int)$history || $start > $end
        ) {
            throw new InvalidArgumentException('Thiếu hồ sơ, hợp đồng hoặc thay đổi đối tượng trong kỳ.');
        }
        foreach (PayrollInsuranceService::CONTRACT_FLAGS as $kind => $field) {
            if ($row[$field] !== null && (int)$row[$field] !== (int)$row[PayrollInsuranceService::FLAGS[$kind]]) {
                throw new InvalidArgumentException("$kind: Hợp đồng và hồ sơ tham gia không khớp.");
            }
        }

        return $row;
    }
}
