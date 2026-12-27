<?php
declare(strict_types=1);

namespace App\Service\Payroll\Provider;

use App\Service\Payroll\PayrollAllowanceResolver;
use App\Service\Payroll\PayrollDecimal;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;

final class AllowanceProvider
{
    private readonly PayrollAllowanceResolver $resolver;

    /** Use the Phase 02 catalog and overlap rules. */
    public function __construct(LocatorInterface $tables)
    {
        $this->resolver = new PayrollAllowanceResolver($tables);
    }

    /** Two queries for the batch, one for each source. */
    public function load(array $ids, string $from, string $to): array
    {
        return [
            'usual' => $this->resolver->resolveBatch($ids, $from, $to, true),
            'unusual' => $this->resolver->resolveBatch($ids, $from, $to, false),
        ];
    }

    /** Only expose an unambiguous amount for the entire month or independent events within it. */
    public function populate(array &$context, array $data): void
    {
        $id = $context['employee_id'];
        $from = $context['date_from'];
        $to = $context['date_to'];
        $context['allowance_periods'] = [];
        foreach ($data as $kind => $records) {
            $source = $records[$id];
            $context['allowance_periods'][$kind] = $source['rows'];
            $context['warnings'] = [...$context['warnings'], ...$source['errors']];
            $groups = [];
            foreach ($source['rows'] as $row) {
                $groups[$row['element']][] = $row;
            }
            foreach ($groups as $name => $rows) {
                $reason = null;
                if ($source['errors']) {
                    $reason = 'Có bản ghi phụ cấp không hợp lệ cần đối soát.';
                } elseif (count(array_unique(array_column($rows, 'amount_currency_id'))) !== 1) {
                    $reason = 'Khoản phụ cấp khác tiền tệ, chưa có quy tắc quy đổi.';
                } elseif (in_array(true, array_column($rows, 'requires_rule'), true)) {
                    $reason = 'Loại phụ cấp cần quy tắc hoặc công thức riêng.';
                } elseif (
                    $kind === 'usual' && (count($rows) !== 1 || $rows[0]['from'] !== $from || $rows[0]['to'] !== $to)
                ) {
                    $reason = 'Phụ cấp thường xuyên thay đổi hoặc chỉ áp dụng một phần kỳ.';
                } elseif ($kind === 'unusual') {
                    foreach ($rows as $row) {
                        if ($row['date_start'] < $from || $row['date_end'] > $to) {
                            $reason = 'Khoản bất thường giao nhiều kỳ, cần xác định kỳ hưởng.';
                            break;
                        }
                    }
                }
                if ($reason !== null) {
                    $context['conflicts'][$name] = $reason;
                    continue;
                }
                $sum = '0';
                foreach ($rows as $row) {
                    $sum = bcadd($sum, $row['amount'], 4);
                }
                try {
                    $context['variables'][$name] = PayrollDecimal::normalize($sum);
                    $context['currency_ids'][$name] = $rows[0]['amount_currency_id'];
                } catch (InvalidArgumentException) {
                    $context['conflicts'][$name] = 'Tổng phụ cấp vượt giới hạn tiền tệ.';
                }
            }
            if ($source['errors']) {
                $context['invalid_allowances'][] = $kind;
            }
        }
    }
}
