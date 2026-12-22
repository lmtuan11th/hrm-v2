<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\OvertimePaymentType;
use App\Enum\OvertimeType;
use App\Service\DutyFields;

/** Reconcile approved requests with the four daily slots, never the monthly header totals. */
final class AttendanceOvertimeReportService extends AttendanceActivityReport
{
    public const DESCRIPTION = 'Đối chiếu theo ngày và loại. Chênh lệch là giờ đã tính trừ giờ duyệt phân bổ.';
    protected const TABLE = 'overtimes';
    protected const CATALOG = 'overtime_types';
    protected const TYPE_NAME = 'overtime_type_name';
    protected const TYPE_FIELDS = 'id code overtime_type_name overtime_type overtime_rate payment_type';
    private const METRICS = [
        'requested' => 'Giờ đăng ký',
        'approved' => 'Giờ duyệt phân bổ',
        'calculated' => 'Giờ đã tính',
        'delta' => 'Chênh lệch (giờ)',
    ];
    private array $byType = [];
    private int $orders = 0;
    private ?float $approvedHours = null;
    private int $unpaid = 0;

    /** Main controls precede the advanced filters. */
    public static function fields(): array
    {
        return [
            'type_id' => 'Loại tăng ca',
            'status' => 'Trạng thái đăng ký',
            ...self::STAFF_FIELDS,
            'payment' => 'Hình thức thanh toán',
            'state' => 'Trạng thái tính công',
            'difference' => 'Chênh lệch',
            'only_unpaid' => 'Chưa tính công',
        ];
    }

    /** Payment methods come from the existing enum. */
    protected function choices(): array
    {
        return parent::choices() + [
            'payment' => array_column(OvertimePaymentType::options(), 'name', 'id'),
            'difference' => [1 => 'Chỉ có chênh lệch'],
            'only_unpaid' => [1 => 'Chỉ chưa tính công'],
        ];
    }

    /** Workday has no typed overtime analysis or converted amount. */
    protected function prepare(): void
    {
        $this->warnings[] = 'Chưa lưu giờ phân tích theo loại và giờ quy đổi. Cột loại ở tổng hợp là giờ đã tính.';
        $this->sheet('detail', 'Chi tiết tăng ca', self::STAFF + [
            'date' => 'Ngày tăng ca',
            'type' => 'Loại tăng ca',
            'start' => 'Từ giờ',
            'end' => 'Đến giờ',
            'requested' => 'Giờ đăng ký',
            'approved' => 'Giờ duyệt phân bổ',
            'analyzed' => 'Giờ phân tích',
            'calculated' => 'Giờ đã tính',
            'delta' => 'Chênh lệch (giờ)',
            'rate' => 'Hệ số hiện tại',
            'payment' => 'Thanh toán',
            'status' => 'Trạng thái đăng ký',
            'state' => 'Tính công',
            'reason' => 'Lý do',
            'note' => 'Ghi chú',
        ]);
        $this->sheet('employees', 'Tổng hợp theo nhân viên');
        $this->sheet('types', 'Tổng hợp theo loại tăng ca', [
            'code' => 'Mã loại',
            'name' => 'Tên loại',
            'category' => 'Nhóm tăng ca',
            'payment' => 'Thanh toán',
        ] + self::METRICS);
    }

    /** Allocate a request cap in slot order, as in AttendanceLegacyEngine. */
    private function allocate(array $order): array
    {
        $remaining = $order['status'] === 'Approved' && $order['approved_hours'] !== null
            ? (float)$order['approved_hours'] : null;
        $parts = [];
        for ($slot = 1; $slot <= 4; $slot++) {
            $type = (int)$order['overtime_type_id' . $slot];
            $hours = $order['register_hours' . $slot];
            if (!$type && $hours === null) {
                continue;
            }
            $hours = $hours === null ? null : (float)$hours;
            $allocated = null;
            if ($remaining !== null && $hours !== null) {
                $allocated = min($hours, max(0, $remaining));
                $remaining = round($remaining - $allocated, 6);
            }
            $parts[$type] ??= [];
            $this->sum($parts[$type], 'requested', $hours);
            $this->sum($parts[$type], 'approved', $allocated);
        }

        return $parts ?: [0 => ['requested' => null, 'approved' => null]];
    }

    /** A day can have several approved orders, repeated types and multiple shift results. */
    protected function batch(array $ids): void
    {
        $fields = 'id code employee_id work_date in_time out_time approved_hours status reason_ot description';
        $slots = [];
        for ($i = 1; $i <= 4; $i++) {
            $fields .= " overtime_type_id$i register_hours$i";
            array_push($slots, 'overtime_type_id' . $i, 'overtime_hours' . $i);
        }
        $orders = $this->grouped($this->query('overtimes', $fields)
            ->where($this->range($ids, 'work_date'))->orderByAsc('id'), 'work_date');
        $items = $this->items($ids, $slots);
        foreach ($ids as $id) {
            $days = ($orders[$id] ?? []) + ($items[$id] ?? []);
            ksort($days);
            foreach ($days as $date => $_) {
                $person = $this->person($id, $date);
                if (!$person) {
                    continue;
                }
                $day = $items[$id][$date] ?? [];
                $conflict = $this->ambiguous($day);
                $values = $groups = [];
                foreach ($day as $item) {
                    foreach ($this->buckets($item, 'overtime', 4) as $type => $hours) {
                        $this->sum($values, $type, $hours);
                    }
                }
                foreach ($orders[$id][$date] ?? [] as $order) {
                    $key = $order['status'] === 'Approved' ? 'approved' : 'order-' . $order['id'];
                    foreach ($this->allocate($order) as $type => $part) {
                        $groups[$type][$key][] = $order + $part;
                    }
                }
                foreach ($values as $type => $hours) {
                    $groups[$type]['approved'] ??= [];
                }
                $counted = [];
                foreach ($groups as $type => $sets) {
                    foreach ($sets as $key => $requests) {
                        $this->project(
                            $person,
                            $date,
                            $type,
                            $key,
                            $requests,
                            $day,
                            $conflict ? null : ($values[$type] ?? null),
                            $conflict,
                            $counted,
                        );
                    }
                }
                $this->orders += count($counted);
            }
        }
    }

    /** Unapproved orders never receive an approved group's calculated hours. */
    private function project(
        array $person,
        string $date,
        int $type,
        string $key,
        array $requests,
        array $items,
        ?float $calculated,
        bool $conflict,
        array &$counted,
    ): void {
        $catalog = $this->types[$type] ?? [];
        $first = $requests[0] ?? [];
        $status = $first['status'] ?? '';
        $method = $catalog['payment_type'] ?? null;
        if (
            !$this->matches('payment', $method) || !$this->matches('type_id', $type)
            || !$this->matches('status', $status)
        ) {
            return;
        }
        $metrics = ['requested' => null, 'approved' => null];
        $notes = $sources = [];
        $unknown = false;
        foreach ($requests as $request) {
            $this->sum($metrics, 'requested', $request['requested']);
            $this->sum($metrics, 'approved', $request['approved']);
            $unknown = $unknown || $request['approved'] === null;
            $sources[] = [
                'Đơn' => $request['code'] ?: '#' . $request['id'],
                'Ngày công' => $request['work_date'],
                'Từ' => $request['in_time'],
                'Đến' => $request['out_time'],
                'Đăng ký theo loại' => $request['requested'],
                'Duyệt toàn đơn' => $request['approved_hours'],
                'Phân bổ theo loại' => $request['approved'],
                'Lý do' => $request['reason_ot'],
                'Ghi chú' => $request['description'],
            ];
        }
        if ($unknown) {
            $metrics['approved'] = null;
        }
        if ($key !== 'approved') {
            $calculated = null;
        }
        $state = match (true) {
            $key !== 'approved' => 'Excluded',
            !$requests, $conflict, !$type, $unknown => 'Review',
            !$items => 'Uncalculated',
            $calculated === null => 'Review',
            default => 'Calculated',
        };
        $delta = $state === 'Calculated' ? round($calculated - $metrics['approved'], 6) : null;
        if (!$this->passes($state, $delta)) {
            return;
        }
        foreach ($requests as $request) {
            if (!isset($counted[$request['id']]) && $status === 'Approved' && $request['approved_hours'] !== null) {
                $this->approvedHours = round(($this->approvedHours ?? 0) + (float)$request['approved_hours'], 6);
            }
            $counted[$request['id']] = true;
        }
        if (!$requests) {
            $notes[] = 'Có giờ đã tính, không tìm thấy đơn duyệt cùng loại.';
        } elseif (count($requests) > 1) {
            $notes[] = count($requests) . ' đơn. Xem từng khoảng giờ trong chi tiết.';
        }
        if ($state === 'Review') {
            $notes[] = $conflict ? 'Trùng kỳ hoặc ca tính công.' : 'Thiếu dữ liệu đối chiếu theo loại.';
        }
        foreach ($items as $item) {
            $sources[] = [
                'Kỳ công' => $item['attendance_month'],
                'Chi tiết công' => '#' . $item['id'],
                'Giờ lưu theo loại' => $this->buckets($item, 'overtime', 4)[$type] ?? null,
            ];
        }
        $metrics += ['calculated' => $calculated, 'delta' => $delta];
        $single = count($requests) === 1;
        $payment = OvertimePaymentType::labelOf($method);
        $row = $person + $metrics + [
            'date' => $date,
            'type' => $this->typeName($type),
            'start' => $single ? $first['in_time'] : null,
            'end' => $single ? $first['out_time'] : null,
            'analyzed' => null,
            'rate' => isset($catalog['overtime_rate']) ? (float)$catalog['overtime_rate'] : null,
            'payment' => $payment,
            'status' => DutyFields::LABELS['status'][$status] ?? ($status ?: null),
            'state' => self::STATES[$state],
            'reason' => implode(' · ', array_unique(array_filter(array_column($requests, 'reason_ot')))),
            'note' => implode(' ', $notes) ?: ($first['description'] ?? null),
        ];
        $this->unpaid += (int)($state === 'Uncalculated');
        $this->append('detail', $row, "$date-$type-$key", $sources);
        $this->employee($row, $metrics, $type, $calculated);
        $this->byType[$type] ??= [
            'code' => $catalog['code'] ?? "#$type",
            'name' => $catalog[self::TYPE_NAME] ?? null,
            'category' => OvertimeType::labelOf($catalog['overtime_type'] ?? null),
            'payment' => $payment,
        ];
        foreach ($metrics as $field => $number) {
            $this->sum($this->byType[$type], $field, $number);
        }
    }

    /** Distinct request count is independent of the number of types per request. */
    protected function finish(): void
    {
        $this->employees(self::METRICS);
        foreach ($this->byType as $row) {
            $this->append('types', $row);
        }
        $totals = $this->sheets['detail']['totals'];
        $this->summary = [
            'Nhân viên' => count($this->groups),
            'Đơn đăng ký' => $this->orders,
            'Giờ đăng ký' => $totals['requested'] ?? null,
            'Giờ duyệt toàn đơn' => $this->approvedHours,
            'Giờ duyệt phân bổ' => $totals['approved'] ?? null,
            'Giờ phân tích' => null,
            'Giờ đã tính' => $totals['calculated'] ?? null,
            'Chênh lệch (giờ)' => $totals['delta'] ?? null,
            'Nhóm chưa tính' => $this->unpaid,
        ];
    }
}
