<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Service\Payroll\Provider\EmployeeProvider;
use Cake\Database\Connection;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;

/** Plan a whole group before allocating either fund. */
final class ProductGroupService
{
    private readonly EmployeeProvider $employees;
    private readonly Connection $db;
    private readonly PayrollFormulaEngine $engine;

    /** Keep all reads, writes and locks on the same connection. */
    public function __construct(private readonly LocatorInterface $tables, private readonly int $actor, private readonly bool $all)
    {
        $this->employees = new EmployeeProvider($tables, $actor, $all);
        $this->db = $tables->get('Employees')->getConnection();
        $this->engine = new PayrollFormulaEngine();
    }

    /** Load a full group, rejecting partial scopes even when the requested detail is a single employee. */
    public function detail(int $id): array
    {
        $query = $this->db->selectQuery()->from(['g' => 'product_groups'])->useWriteRole()
            ->innerJoin(['t' => 'product_group_types'], 't.id = g.product_group_type_id AND t.is_deleted = 0')
            ->innerJoin(['c' => 'currencies'], 'c.id = g.currency_id AND c.is_deleted = 0')
            ->select(['g.*', 'type_code' => 't.code', 'product_group_type' => 't.product_group_type',
                'formula_work_day' => 't.formula_work_day', 'formula_amount' => 't.formula_amount',
                'formula_amount2' => 't.formula_amount2'])->where(['g.id' => $id, 'g.is_deleted' => 0]);
        foreach (['salary_budget', 'salary_budget2'] as $field) {
            $query->select([$field => $query->expr("CAST(g.$field AS CHAR)")]);
        }
        $group = $query->execute()->fetch('assoc');
        if (!$group) {
            throw new ApiProblemException('Nhóm hoặc danh mục liên quan không còn hiệu lực.', 404);
        }
        $this->employees->requireUnit((int)$group['org_structure_id']);
        $from = substr((string)$group['date_from'], 0, 10);
        $to = substr((string)$group['date_to'], 0, 10);
        [$month, $end] = PayrollContextService::period(substr((string)$group['month_year'], 0, 7));
        if ($from < $month || $to > $end || $to < $from || substr($group['month_year'], 0, 10) !== $month
            || ($group['month_transfer'] !== null && (substr($group['month_transfer'], 0, 10) <= $month
                || substr($group['month_transfer'], 8, 2) !== '01'))) {
            throw new ApiProblemException('Kỳ nhóm hoặc khoảng ngày không hợp lệ.', 422);
        }
        $members = $this->db->selectQuery()->from('product_group_details')->select('*')->useWriteRole()
            ->where(['product_group_id' => $id, 'is_deleted' => 0])->orderByAsc('employee_id');
        foreach (['rate', 'kpi', 'conversed_work_hours', 'amount_salary', 'amount_salary2'] as $field) {
            $members->select([$field => $members->expr("CAST($field AS CHAR)")]);
        }
        $members = $members->execute()->fetchAll('assoc');
        $ids = array_column($members, 'employee_id');
        if (!$ids) {
            return ['group' => $group, 'members' => []];
        }
        $people = $this->employees->people(['employee_ids' => $ids], $from, $to)->execute()->fetchAll('assoc');
        if (count($people) !== count($ids)) {
            throw new ApiProblemException('Thành viên trùng hoặc ngoài phạm vi được phép.', 403);
        }
        $people = array_column($people, null, 'id');
        $histories = $this->employees->assignments($ids, $from, $to);
        // A monthly attendance total can be reused only for a full-month assignment.
        $headers = $this->db->selectQuery()->from('attendances')->useWriteRole()
            ->select(['id', 'employee_id', 'work_history_id', 'paid_work_day'])
            ->where(['employee_id IN' => $ids, 'attendance_month >=' => $month,
                'attendance_month <=' => $end . ' 23:59:59', 'is_deleted' => 0])->execute()->fetchAll('assoc');
        $attendance = array_column($headers, null, 'employee_id');
        if (count($attendance) !== count($headers)) {
            throw new ApiProblemException('Trùng bảng công tháng của thành viên.', 422);
        }
        foreach ($members as &$member) {
            $employee = $member['employee_id'];
            $person = $people[$employee];
            $member['employee_code'] = $person['code'];
            $member['employee_name'] = $person['name'];
            $history = $histories[$employee][0] ?? [];
            $header = $attendance[$employee] ?? [];
            $member['history_id'] = $history['id'] ?? null;
            $member['attendance_id'] = $header['id'] ?? null;
            $member['paid_days'] = null;
            if (count($histories[$employee] ?? []) !== 1 || $history['org_structure_id'] != $group['org_structure_id']
                || $history['from'] !== $from || $history['to'] !== $to || $member['currency_id'] != $group['currency_id']
                || ($person['date_employment'] && substr($person['date_employment'], 0, 10) > $from)
                || ($person['date_quit'] && substr($person['date_quit'], 0, 10) < $to)
                || substr((string)$member['date_from'], 0, 10) !== $from
                || substr((string)$member['date_to'], 0, 10) !== $to) {
                throw new ApiProblemException('Thành viên thay đổi lịch sử, đơn vị hoặc thời gian tham gia.', 422);
            }
            if ($month === $from && $end === $to && isset($header['paid_work_day'])
                && $header['work_history_id'] == $history['id']) {
                $member['paid_days'] = (string)$header['paid_work_day'];
            }
        }
        unset($member);

        return compact('group', 'members');
    }

    /** Insert explicit members or preload a complete eligible unit. Never overwrite manual rows. */
    public function members(int $id, ?int $employee, array $input, bool $remove = false): array
    {
        return $this->tables->get('ProductGroups')->calculate(function () use ($id, $employee, $input, $remove) {
            $detail = $this->detail($id);
            $group = $detail['group'];
            $existing = array_column($detail['members'], null, 'employee_id');
            $from = substr($group['date_from'], 0, 10);
            $to = substr($group['date_to'], 0, 10);
            $now = date('Y-m-d H:i:s');
            $audit = ['modified' => $now, 'modified_by' => $this->actor];
            if ($remove) {
                $row = $existing[$employee] ?? null;
                if (!$row || $row['status'] === 'Manual') {
                    throw new ApiProblemException('Không thể xóa thành viên nhập tay hoặc không tồn tại.', 409);
                }
                $this->db->update('product_group_details', ['is_deleted' => 1] + $audit, ['id' => $row['id']]);

                return ['count' => 1];
            }
            $filters = ['org_structure_id' => $group['org_structure_id']];
            if ($employee) {
                $filters['employee_ids'] = [$employee];
            }
            $people = $this->employees->people($filters, $from, $to)->execute()->fetchAll('assoc');
            if ($employee && !$people) {
                throw new ApiProblemException('Nhân viên ngoài phạm vi hoặc không thuộc đơn vị.', 403);
            }
            $ids = array_column($people, 'id');
            $histories = $ids ? $this->employees->assignments($ids, $from, $to) : [];
            $count = 0;
            foreach ($people as $person) {
                $key = $person['id'];
                $history = $histories[$key][0] ?? [];
                if (count($histories[$key] ?? []) !== 1 || $history['org_structure_id'] != $group['org_structure_id']
                    || $history['from'] !== $from || $history['to'] !== $to
                    || ($person['date_employment'] && substr($person['date_employment'], 0, 10) > $from)
                    || ($person['date_quit'] && substr($person['date_quit'], 0, 10) < $to)) {
                    throw new ApiProblemException('Không đủ dữ liệu phân bổ cho nhân viên thay đổi giữa kỳ.', 422);
                }
                if (isset($existing[$key])) {
                    if (!$employee) {
                        continue;
                    }
                    if ($existing[$key]['status'] === 'Manual') {
                        throw new ApiProblemException('Không thể ghi đè thành viên nhập tay.', 409);
                    }
                }
                $values = ['status' => $employee ? 'AddNew' : 'Machine'];
                foreach (['rate', 'kpi'] as $field) {
                    $value = $input[$field] ?? null;
                    if ($value !== null && $value !== '' && (!is_string($value)
                        || !preg_match('/\A\d{1,14}(?:\.\d{1,6})?\z/', $value))) {
                        throw new ApiProblemException('Hệ số và KPI phải không âm, tối đa 6 chữ số lẻ.', 422);
                    }
                    $values[$field] = $value === '' ? null : $value;
                }
                $values += ['paid_work_days' => null, 'conversed_work_hours' => null,
                    'amount_salary' => null, 'amount_salary2' => null] + $audit;
                if (isset($existing[$key])) {
                    $this->db->update('product_group_details', $values, ['id' => $existing[$key]['id']]);
                } else {
                    $this->db->insert('product_group_details', $values + [
                        'product_group_id' => $id, 'employee_id' => $key, 'currency_id' => $group['currency_id'],
                        'date_from' => $from, 'date_to' => $to, 'code' => bin2hex(random_bytes(16)),
                        'created' => $now, 'created_by' => $this->actor,
                    ]);
                }
                $count++;
            }

            return compact('count');
        });
    }

    /** Evaluate all weights first, then each configured fund. */
    public function preview(int $id, bool $verifySaved = false): array
    {
        $data = $this->detail($id);
        $group = $data['group'];
        $members = $data['members'];
        if (!$members) {
            throw new ApiProblemException('Nhóm chưa có thành viên.', 422);
        }
        $total = '0';
        $warnings = [];
        try {
            $work = $this->compile($group['formula_work_day'], ['PaidWorkDay', 'PersonalRate', 'FinalResult', 'Point']);
            foreach ($members as &$member) {
                if (!in_array($member['status'], ['Manual', 'AddNew', 'Machine'], true)) {
                    throw new InvalidArgumentException('Trạng thái thành viên chưa xác nhận.');
                }
                if ($member['status'] === 'Manual') {
                    $weight = PayrollDecimal::input($member['conversed_work_hours']);
                } else {
                    $weight = $this->engine->evaluate($work, [
                        'PaidWorkDay' => $member['paid_days'], 'PersonalRate' => $member['rate'],
                        'FinalResult' => $member['kpi'], 'Point' => $member['kpi'],
                    ]);
                    $member['conversed_work_hours'] = $weight;
                    $member['paid_work_days'] = $member['paid_days'];
                }
                if (bccomp($weight, '0', 6) < 0 || strlen(explode('.', $weight)[0]) > 14) {
                    throw new InvalidArgumentException('Công quy đổi âm hoặc vượt giới hạn.');
                }
                $total = bcadd($total, $weight, 6);
            }
            unset($member);
            if (bccomp($total, '0', 6) === 0) {
                throw new InvalidArgumentException('Tổng trọng số bằng 0.');
            }
            $funds = [];
            foreach (['', '2'] as $suffix) {
                $funds[$suffix ?: '1'] = $this->allocate($group, $members, $total, $suffix);
            }
        } catch (InvalidArgumentException $error) {
            throw new ApiProblemException($error->getMessage(), 422);
        }
        [$from, $to] = PayrollContextService::period(substr($group['month_transfer'] ?: $group['month_year'], 0, 7));
        $used = $this->db->selectQuery()->from('payrolls')->select('id')->useWriteRole()->where([
            'employee_id IN' => array_column($members, 'employee_id'), 'is_deleted' => 0,
            'payroll_month >=' => $from, 'payroll_month <=' => $to . ' 23:59:59',
        ])->limit(1)->execute()->fetch('assoc');
        if ($used) {
            $warnings[] = 'Đã có bảng lương trong kỳ nhận quỹ. Cần đối soát và tính lại bản nháp nếu đã dùng kết quả cũ.';
        }
        $source = [];
        foreach ($members as $member) {
            $source[] = array_intersect_key($member, array_flip([
                'id', 'employee_id', 'history_id', 'attendance_id', 'paid_days', 'rate', 'kpi', 'status',
                'date_from', 'date_to', 'conversed_work_hours', 'amount_salary', 'amount_salary2',
            ]));
        }
        $revision = hash('sha256', json_encode([$group, $source, $funds], JSON_THROW_ON_ERROR));
        $token = hash('sha256', json_encode([$this->actor, $revision, $data['members']], JSON_THROW_ON_ERROR));

        if ($verifySaved) {
            foreach ($members as $index => $member) {
                $stored = $data['members'][$index];
                $marked = str_starts_with((string)$stored['description'], 'HRM_V2_07C:');
                if ($stored['status'] !== 'Manual' && (!$stored['description'] || $marked)
                    && $stored['description'] !== 'HRM_V2_07C:' . $revision) {
                    throw new ApiProblemException('Cần lưu lại phân bổ nhóm theo nguồn hiện hành.', 409);
                }
                foreach (['conversed_work_hours', 'amount_salary', 'amount_salary2'] as $field) {
                    if (($stored[$field] === null) !== ($member[$field] === null)
                        || ($stored[$field] !== null && bccomp($stored[$field], $member[$field], 6) !== 0)) {
                        throw new ApiProblemException('Phân bổ đã lưu khác kết quả kiểm tra.', 409);
                    }
                }
            }
            $members = $data['members'];
        }

        return compact('group', 'members', 'total', 'funds', 'warnings', 'revision', 'token');
    }

    /** Disallow dependencies on other funds or other groups unless explicitly available. */
    private function compile(?string $formula, array $variables): array
    {
        $plan = $this->engine->compile((string)$formula, array_fill_keys($variables, 'Number'));
        if ($plan['type'] !== 'Number') {
            throw new InvalidArgumentException('Công thức phân bổ phải trả số.');
        }

        return $plan;
    }

    /** Do not silently force an arbitrary formula to consume its budget. */
    private function allocate(array $group, array &$members, string $weight, string $suffix): ?array
    {
        $budget = $group['salary_budget' . $suffix];
        $expression = $group['formula_amount' . $suffix];
        if ($budget === null && !$expression && $suffix === '2') {
            return null;
        }
        $budget = PayrollDecimal::input($budget);
        if (bccomp($budget, '0', 4) < 0) {
            throw new InvalidArgumentException('Quỹ lương không được âm.');
        }
        $plan = $this->compile($expression, [
            'SalaryBudget', 'SalaryBudget2', 'ConversedWorkHours', 'TotalConversedWorkHours',
            'PersonalRate', 'FinalResult', 'Point', 'PaidWorkDay', ...($suffix ? ['AmountSalary'] : []),
        ]);
        $field = 'amount_salary' . $suffix;
        $total = $unrounded = '0';
        $eligible = [];
        foreach ($members as $index => &$member) {
            if ($member['status'] !== 'Manual') {
                $inputs = [
                    'SalaryBudget' => $group['salary_budget'], 'SalaryBudget2' => $group['salary_budget2'],
                    'ConversedWorkHours' => $member['conversed_work_hours'], 'TotalConversedWorkHours' => $weight,
                    'PaidWorkDay' => $member['paid_days'], 'PersonalRate' => $member['rate'],
                    'Point' => $member['kpi'], 'FinalResult' => $member['kpi'], 'AmountSalary' => $member['amount_salary'],
                ];
                $raw = $this->engine->decimalResult($plan, $inputs);
                $member[$field] = PayrollDecimal::round($raw, '4');
                if (bccomp((string)$member['conversed_work_hours'], '0', 6) > 0) {
                    $eligible[] = $index;
                }
            }
            $amount = PayrollDecimal::input($member[$field]);
            if (bccomp($amount, '0', 4) < 0) {
                throw new InvalidArgumentException('Khoản phân bổ không được âm.');
            }
            $total = bcadd($total, $amount, 4);
            $unrounded = bcadd($unrounded, $member['status'] === 'Manual' ? $amount : $raw, PayrollDecimal::SCALE);
        }
        unset($member);
        $balance = bcsub($budget, $total, 4);
        $adjustments = [];
        if ($group['product_group_type'] === 'Full' && bccomp($balance, '0', 4) !== 0) {
            $delta = (int)bcmul($balance, '10000', 0);
            if (bccomp(PayrollDecimal::round($unrounded, '4'), $budget, 4) !== 0
                || abs($delta) > intdiv(count($eligible), 2)) {
                throw new InvalidArgumentException('Tổng phân bổ khác quỹ ngoài sai số làm tròn.');
            }
            $step = $delta > 0 ? '0.0001' : '-0.0001';
            foreach (array_slice($eligible, 0, abs($delta)) as $index) {
                $amount = bcadd($members[$index][$field], $step, 4);
                if (bccomp($amount, '0', 4) < 0) {
                    throw new InvalidArgumentException('Không thể điều chỉnh làm tròn cho khoản bằng 0.');
                }
                $members[$index][$field] = $amount;
                $adjustments[$members[$index]['employee_id']] = $step;
            }
            $total = $budget;
            $balance = '0';
        } elseif ($group['product_group_type'] !== 'Full' && $group['product_group_type'] !== 'Partial') {
            throw new InvalidArgumentException('Cần xác nhận loại phân bổ Full hoặc Partial.');
        }

        return compact('budget', 'total', 'balance', 'adjustments');
    }

    /** Recompute under the write lock, preserving all manually supplied member fields. */
    public function save(int $id, string $token): array
    {
        return $this->tables->get('ProductGroups')->calculate(function () use ($id, $token) {
            $data = $this->preview($id);
            if (!hash_equals($data['token'], $token)) {
                throw new ApiProblemException('Nhóm đã thay đổi. Vui lòng xem trước lại.', 409);
            }
            foreach ($data['members'] as $member) {
                if ($member['status'] === 'Manual') {
                    continue;
                }
                $fields = array_intersect_key($member, array_flip([
                    'conversed_work_hours', 'paid_work_days', 'amount_salary', 'amount_salary2',
                ]));
                if (!$member['description'] || str_starts_with($member['description'], 'HRM_V2_07C:')) {
                    $fields['description'] = 'HRM_V2_07C:' . $data['revision'];
                }
                $this->db->update('product_group_details', $fields + [
                    'modified_by' => $this->actor, 'modified' => date('Y-m-d H:i:s'),
                ], ['id' => $member['id'], 'product_group_id' => $id, 'is_deleted' => 0]);
            }

            return ['count' => count($data['members']), 'warnings' => $data['warnings']];
        });
    }
}
