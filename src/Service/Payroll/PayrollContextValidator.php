<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;

/** Validate only the inputs needed by the configured formula set, without running it. */
final class PayrollContextValidator
{
    private readonly PayrollFormulaEngine $engine;
    private array $metadata;

    /** Keep a shared read-only dictionary for all employees in the report. */
    public function __construct(private readonly PayrollFormulaRegistry $registry)
    {
        $this->engine = new PayrollFormulaEngine();
        $this->metadata = array_column($registry->metadata()['variables'], null, 'name');
    }

    /** Normalize values, preserve source evidence and distinguish missing data from zero. */
    public function validate(array &$context, array $required): void
    {
        $sources = $this->metadata + array_column($required, null, 'name');
        $needed = array_fill_keys(array_column($required, 'name'), true);
        $values = $context['variables'];
        $context['variables'] = [];
        $context['variable_sources'] = [];
        $context['missing_variables'] = [];
        foreach (array_keys($values + $context['conflicts']) as $name) {
            if (!isset($sources[$name])) {
                $source = $this->registry->variable($name);
                if ($source) {
                    $sources[$name] = $source;
                }
            }
        }
        $states = [];
        foreach ($sources as $name => $source) {
            $requiredInput = isset($needed[$name]);
            if (in_array($name, ['DateEmployment', 'DateEndProbation'], true)) {
                $source['source'] = $name === 'DateEmployment'
                    ? 'employees.date_employment' : 'employees.date_end_probation';
            }
            if ($name === 'DateQuit') {
                $source['source'] = 'work_histories.date_quit / employees.date_quit';
            }
            if (str_starts_with($name, 'LeaveCount_')) {
                $source['source'] = 'attendance_items.attendance_date, leave_type_id1…3, leave_hours1…3';
                $source['description'] = 'Số ngày nghỉ khác nhau có giờ nghỉ dương theo loại.';
            }
            $value = $values[$name] ?? null;
            $status = 'available';
            $note = '';
            if (isset($context['conflicts'][$name])) {
                $status = 'conflict';
                $note = $context['conflicts'][$name];
            } elseif ($value === null || $value === '') {
                [$status, $note] = $this->absence($context, $name, $source);
            } else {
                try {
                    $value = $this->engine->input($source['type'], $value);
                    $context['variables'][$name] = $value;
                } catch (InvalidArgumentException $error) {
                    $status = 'conflict';
                    $note = $error->getMessage();
                }
            }
            $deferred = $source['availability'] === 'service' && isset($context['policy_data']);
            if ($status !== 'available' && $requiredInput && !$deferred) {
                $context['missing_variables'][] = $name;
                $states[$status] = true;
            }
            if ($status === 'conflict') {
                $context['warnings'][] = "$name: $note";
            }
            unset($source['example']);
            $context['variable_sources'][$name] = $source + [
                'status' => $status, 'required' => $requiredInput, 'note' => $note,
                'value' => $context['variables'][$name] ?? null,
                'currency_id' => $context['currency_ids'][$name] ?? null,
            ];
        }
        $context['status'] = match (true) {
            $context['errors'] !== [] || isset($states['conflict']) => 'conflict',
            $context['missing'] !== [] || isset($states['missing']) || isset($states['not_applicable']) => 'missing',
            isset($states['unsupported']) => 'unsupported',
            default => 'available',
        };
        $context['can_calculate'] = $context['status'] === 'available';
        $context['warnings'] = array_values(array_unique([...$context['warnings'], ...$context['missing']]));
        unset($context['missing'], $context['conflicts'], $context['currency_ids'], $context['invalid_allowances']);
    }

    /** Explain absence without supplying a sample, a zero or a value from another source. */
    private function absence(array $context, string $name, array $source): array
    {
        if ($source['availability'] === 'service') {
            return ['unsupported', 'Cần chính sách bảo hiểm, thuế và xác nhận kỳ phù hợp.'];
        }
        if ($source['group'] === 'Năng suất' && $source['availability'] === 'source') {
            $reason = match (true) {
                $name === 'ProductBonus' => 'Chưa có thưởng tháng hoặc thưởng chuyển đến đã lưu.',
                $name === 'KPIMonthFinalResult' => 'Chưa có điểm KPI cá nhân hợp lệ.',
                str_starts_with($name, 'ProductGroup'), str_starts_with($name, 'TotalAmoutSalaryTransfer_')
                    => 'Chưa có khoản phân bổ nhóm phù hợp trong kỳ.',
                str_starts_with($name, 'Efficiency') => 'Thiếu giờ hưởng lương, sản lượng hoặc mức hiệu suất hợp lệ.',
                default => 'Chưa có sản lượng phù hợp trong kỳ.',
            };

            return ['missing', $reason];
        }
        if (str_starts_with($name, 'previous:')) {
            return ['unsupported', 'Chưa có nguồn kết quả kỳ trước đã xác nhận.'];
        }
        if (str_starts_with($name, 'UsualAllowance_') || str_starts_with($name, 'UnusualAllowance_')) {
            $kind = str_starts_with($name, 'UsualAllowance_') ? 'usual' : 'unusual';

            return in_array($kind, $context['invalid_allowances'], true)
                ? ['conflict', 'Có dữ liệu phụ cấp không hợp lệ.']
                : ['not_applicable', 'Không có khoản phụ cấp loại này giao với kỳ.'];
        }
        $attendance = in_array($source['group'], ['Chấm công', 'Trực', 'Nghỉ phép', 'Tăng ca'], true);
        if ($attendance && !$context['attendance']) {
            return ['missing', 'Chưa có bảng công tháng hợp lệ.'];
        }
        $mapped = in_array($name, [
            'DateEmployment', 'DateEndProbation', 'IsProbation', 'IsTerminal', 'IsFirstMonth', 'SeniorityMonth',
            'IsAfter15Terminal', 'IsNextWFromTerminal',
        ], true) || str_starts_with($name, 'LeaveCount_')
            || ($source['group'] === 'Lương' && preg_match('/_\d+$/', $name));
        if ($source['availability'] === 'future' || ($source['availability'] === 'sample' && !$mapped)) {
            return ['unsupported', 'Chưa có nguồn nghiệp vụ được xác nhận cho phần tử này.'];
        }

        return ['missing', 'Chưa có giá trị hợp lệ trong kỳ.'];
    }
}
