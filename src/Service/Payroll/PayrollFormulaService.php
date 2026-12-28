<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;

/** Compose group-specific formula sets and evaluate only the supplied inputs. */
final class PayrollFormulaService
{
    private readonly PayrollFormulaValidator $validator;
    private readonly PayrollFormulaEngine $engine;

    /** Reuse a single registry snapshot for the whole configuration check. */
    public function __construct(private readonly PayrollFormulaRegistry $registry)
    {
        $this->engine = new PayrollFormulaEngine();
        $this->validator = new PayrollFormulaValidator($registry, $this->engine);
    }

    /** Select active formulas for the requested group, including all shared formulas. */
    public function forGroup(array $rows, ?int $groupId): array
    {
        $selected = [];
        foreach ($rows as $row) {
            if (!empty($row['is_deleted'])) {
                continue;
            }
            if (
                !empty($row['is_all_payroll_group'])
                || ($groupId !== null && (int)($row['payroll_group_id'] ?? 0) === $groupId)
            ) {
                $selected[] = $row;
            }
        }

        return $selected;
    }

    /** Validate the shared set and each affected group before any write reaches the database. */
    public function checkAll(array $rows): void
    {
        $groups = [];
        foreach ($rows as $row) {
            if (!empty($row['is_deleted'])) {
                continue;
            }
            $group = $row['payroll_group_id'] ?? null;
            if (!empty($row['is_all_payroll_group'])) {
                if ($group !== null) {
                    throw new InvalidArgumentException('Công thức dùng chung phải để trống nhóm lương.');
                }
            } elseif ((int)$group <= 0) {
                throw new InvalidArgumentException('Cần chọn nhóm lương cho công thức riêng.');
            } else {
                $groups[(int)$group] = true;
            }
        }
        $this->validator->validate($this->forGroup($rows, null));
        foreach (array_keys($groups) as $id) {
            $this->validator->validate($this->forGroup($rows, $id));
        }
    }

    /** Describe direct dependencies and the external inputs needed for the selected run. */
    public function inspect(array $rows, ?int $groupId, ?string $target = null): array
    {
        $prepared = $this->prepare($rows, $groupId, $target);
        unset($prepared['plans']);

        return $prepared;
    }

    /** Compile once per applicable group and keep the executable plans private to the server. */
    public function prepare(array $rows, ?int $groupId, ?string $target = null): array
    {
        $plans = $this->plans($rows, $groupId, $target);
        $inputs = [];
        $steps = [];
        foreach ($plans as $code => $plan) {
            foreach ($plan['inputs'] as $input) {
                $inputs[$input['name']] = $input;
            }
            $steps[] = [
                'code' => $code,
                'type' => $plan['type'],
                'dependencies' => $plan['dependencies'],
                'variables' => array_column($plan['inputs'], 'name'),
                'order_no' => $plan['row']['order_no'],
            ];
        }

        return ['inputs' => array_values($inputs), 'steps' => $steps, 'plans' => $plans];
    }

    /** Keep all values local to this call. Only a successful result can feed a later formula. */
    public function trial(array $rows, ?int $groupId, array $values, ?string $target = null): array
    {
        return $this->execute($this->plans($rows, $groupId, $target), $values);
    }

    /** Evaluate prepared plans with a fresh result dictionary for each employee. */
    public function execute(array $plans, array $values, ?callable $resolve = null): array
    {
        $allowed = [];
        foreach ($plans as $plan) {
            foreach ($plan['inputs'] as $input) {
                $allowed[$input['name']] = true;
            }
        }
        if (array_diff_key($values, $allowed)) {
            throw new InvalidArgumentException('Có giá trị không thuộc bộ biến đầu vào của lần chạy thử.');
        }
        $results = [];
        $steps = [];
        foreach ($plans as $code => $plan) {
            $step = [
                'code' => $code,
                'formula' => $plan['row']['formula'],
                'name' => $plan['row']['formula_name'] ?? $code,
                'save' => !empty($plan['row']['is_save_payroll']),
                'order_no' => $plan['row']['order_no'],
                'type' => $plan['type'],
                'inputs' => [],
                'result' => null,
            ];
            try {
                foreach ($plan['dependencies'] as $dependency) {
                    if (!isset($results[$dependency])) {
                        throw new InvalidArgumentException("Dừng do công thức $dependency chưa có kết quả hợp lệ.");
                    }
                    $step['inputs'][$dependency] = $results[$dependency];
                }
                foreach ($plan['inputs'] as $input) {
                    $name = $input['name'];
                    if ($resolve !== null && $input['availability'] === 'service' && !isset($values[$name])) {
                        $values += $resolve($results);
                    }
                    if (!isset($values[$name])) {
                        throw new InvalidArgumentException("Thiếu giá trị cho $name.");
                    }
                    $step['inputs'][$name] = $this->engine->input($input['type'], $values[$name]);
                }
                $step['result'] = isset($plan['compiled'])
                    ? $this->engine->evaluate($plan['compiled'], $step['inputs'])
                    : $step['inputs'][$plan['inputs'][0]['name']];
                $results[$code] = $step['result'];
                $step['status'] = 'ok';
            } catch (InvalidArgumentException $e) {
                $step['status'] = 'error';
                $step['error'] = "$code: " . $e->getMessage();
            }
            $steps[] = $step;
        }

        return $steps;
    }

    /** A single trial includes only its transitive prerequisites, in configured order. */
    private function plans(array $rows, ?int $groupId, ?string $target): array
    {
        $plans = $this->validator->validate($this->forGroup($rows, $groupId));
        if ($target === null) {
            return $plans;
        }
        if (!isset($plans[$target])) {
            throw new InvalidArgumentException('Công thức không thuộc nhóm đang chọn.');
        }
        $needed = [$target => true];
        foreach (array_reverse($plans, true) as $code => $plan) {
            if (isset($needed[$code])) {
                foreach ($plan['dependencies'] as $dependency) {
                    $needed[$dependency] = true;
                }
            }
        }

        return array_intersect_key($plans, $needed);
    }
}
