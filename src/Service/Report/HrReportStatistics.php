<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use App\Service\DutyFields;

final class HrReportStatistics
{
    public const MOVEMENTS = [
        'opening' => 'Đầu kỳ',
        'hired' => 'Vào làm',
        'quit' => 'Nghỉ việc',
        'incoming' => 'Chuyển đến',
        'outgoing' => 'Chuyển đi',
        'closing' => 'Cuối kỳ',
        'change' => 'Tăng / giảm',
        'rate' => 'Tỷ lệ nghỉ (%)',
    ];
    public const STRUCTURE = ['dimension' => 'Tiêu chí', 'group_name' => 'Nhóm', 'count' => 'Số lượng', 'rate' => 'Tỷ trọng (%)'];
    private const DIMENSIONS = [
        'org_structure' => 'Đơn vị',
        'location' => 'Địa điểm',
        'gender' => 'Giới tính',
        'age' => 'Độ tuổi',
        'position' => 'Vị trí',
        'job_title' => 'Chức danh',
        'employee_type' => 'Loại nhân viên',
        'tenure' => 'Thâm niên',
    ];

    public array $totals = [];
    public array $kpis = [];
    public array $warnings = [];
    private array $groups = [];
    private array $details = [];
    private bool $detail;

    public function __construct(private readonly HrReportSource $source, private readonly HrReportFilters $filters)
    {
    }

    public function calculate(array $people, bool $movement, bool $detail): array
    {
        $this->detail = $detail;
        if ($movement) {
            $this->movements($people);
        } else {
            $this->structure($people);
        }
        if (!$detail) {
            return array_values($this->groups);
        }
        $key = $this->filters->drill;
        $metric = $this->filters->metric;
        if ((!isset($this->groups[$key]) && $key !== 'total')
            || !isset(($movement ? self::MOVEMENTS : ['count' => true, 'rate' => true])[$metric])
        ) {
            throw new ApiProblemException('Chỉ tiêu chi tiết không hợp lệ.', 422);
        }
        $this->kpis = $this->totals = [];

        return $this->details;
    }

    private function structure(array $people): void
    {
        $day = $this->filters->day;
        $count = 0;
        foreach ($people as $person) {
            $hire = $person['date_employment'];
            if (!$hire || $hire > $day || ($person['date_quit'] && $person['date_quit'] <= $day)) {
                continue;
            }
            $assignment = $this->source->at($person['id'], $day);
            if (!$this->source->matches($assignment, $this->filters->values)) {
                continue;
            }
            $count++;
            $row = HrReportService::person($person, $assignment);
            $row['age'] = $person['dob'] && $person['dob'] <= $day
                ? HrReportService::tenure($person['dob'], $day)['years'] : null;
            $row += HrReportService::tenure($hire, $day);
            foreach (self::DIMENSIONS as $dimension => $title) {
                $label = match ($dimension) {
                    'gender' => $row['gender'],
                    'age' => self::ageGroup($row['age']),
                    'tenure' => $row['group_name'],
                    default => $assignment[$dimension . '_name'] ?? null,
                };
                $key = $dimension . ':' . ($assignment[$dimension . '_id'] ?? $label ?? '');
                $this->groups[$key] ??= [
                    'drill' => $key, 'dimension' => $title, 'group_name' => $label ?? 'Chưa xác định', 'count' => 0,
                ];
                $this->groups[$key]['count']++;
                if ($this->detail && $this->filters->drill === $key) {
                    $this->details[] = $row;
                }
            }
            if ($this->detail && $this->filters->drill === 'total') {
                $this->details[] = $row;
            }
        }
        $this->kpis = ['Tổng nhân viên' => $count];
        foreach ($this->groups as &$group) {
            $group['rate'] = round($group['count'] * 100 / $count, 2);
            if ($group['dimension'] === 'Giới tính') {
                $this->kpis[$group['group_name']] = $group['count'];
            }
        }
        unset($group);
        $this->totals = [['count' => $count, 'rate' => $count ? 100 : null]];
    }

    private static function ageGroup(?int $age): ?string
    {
        return match (true) {
            $age === null => null,
            $age < 25 => 'Dưới 25 tuổi',
            $age < 35 => '25–34 tuổi',
            $age < 45 => '35–44 tuổi',
            $age < 55 => '45–54 tuổi',
            default => 'Từ 55 tuổi',
        };
    }

    private function movements(array $people): void
    {
        $from = $this->filters->values['from'];
        $to = $this->filters->day;
        $prior = date('Y-m-d', strtotime($from . ' -1 day'));
        $this->groups['total'] = $this->newUnit('total', 'Tổng cộng');
        foreach ($people as $person) {
            $hire = $person['date_employment'];
            $quit = $person['date_quit'];
            if (!$hire || $hire > $to || ($quit && ($quit < $from || $quit < $hire))) {
                continue;
            }
            $id = $person['id'];
            if ($hire < $from) {
                $this->event('opening', $person, $this->source->at($id, $prior), $prior);
            } else {
                $this->event('hired', $person, $this->source->at($id, $hire, $hire === $quit), $hire);
            }
            $changes = [];
            foreach ($this->source->histories($id) as $history) {
                foreach ([$history['date_effective'], $history['date_quit'],
                    $history['date_expiry'] ? DutyFields::nextDay($history['date_expiry']) : null] as $date
                ) {
                    if ($date && $date >= $from && $date <= $to && $date > $hire && (!$quit || $date < $quit)) {
                        $changes[$date] = true;
                    }
                }
            }
            ksort($changes);
            foreach (array_keys($changes) as $date) {
                $before = $this->source->at($id, date('Y-m-d', strtotime($date . ' -1 day')));
                $after = $this->source->at($id, $date);
                if (!$before || !$after) {
                    // A missing assignment is a reconciliation issue, not evidence of a transfer.
                    continue;
                }
                $old = $this->source->matches($before, $this->filters->values);
                $new = $this->source->matches($after, $this->filters->values);
                if ($old === $new && ($before['org_structure_id'] ?? null) === ($after['org_structure_id'] ?? null)) {
                    continue;
                }
                $this->event('outgoing', $person, $before, $date);
                $this->event('incoming', $person, $after, $date);
            }
            if ($quit && $quit <= $to) {
                $lastDay = $hire === $quit ? $quit : date('Y-m-d', strtotime($quit . ' -1 day'));
                $this->event('quit', $person, $this->source->at($id, $lastDay, $hire === $quit), $quit);
            } else {
                $this->event('closing', $person, $this->source->at($id, $to), $to);
            }
        }
        foreach ($this->groups as &$group) {
            $group['change'] = $group['closing'] - $group['opening'];
            $average = ($group['opening'] + $group['closing']) / 2;
            $group['rate'] = $average ? round($group['quit'] * 100 / $average, 2) : null;
            if ($group['change'] !== $group['hired'] - $group['quit'] + $group['incoming'] - $group['outgoing']) {
                $this->warnings['balance'] = 'Số liệu đầu kỳ và cuối kỳ chưa cân đối. Cần kiểm tra lịch sử công tác.';
            }
        }
        unset($group);
        $total = $this->groups['total'];
        unset($this->groups['total']);
        $this->totals = [$total];
        foreach (['opening', 'hired', 'quit', 'closing', 'change'] as $metric) {
            $this->kpis[self::MOVEMENTS[$metric]] = $total[$metric];
        }
    }

    private function newUnit(string $key, string $name): array
    {
        return ['drill' => $key, 'org_structure_name' => $name] + array_fill_keys(array_keys(self::MOVEMENTS), 0);
    }

    private function event(string $metric, array $person, array $assignment, string $date): void
    {
        if (!$this->source->matches($assignment, $this->filters->values)) {
            return;
        }
        $key = 'unit:' . ($assignment['org_structure_id'] ?? '');
        $this->groups[$key] ??= $this->newUnit($key, $assignment['org_structure_name'] ?? 'Chưa xác định');
        $this->groups[$key][$metric]++;
        $this->groups['total'][$metric]++;
        if (!$this->detail || !in_array($this->filters->drill, [$key, 'total'], true)) {
            return;
        }
        $selected = match ($this->filters->metric) {
            'rate' => ['quit'],
            'change' => ['hired', 'quit', 'incoming', 'outgoing'],
            default => [$this->filters->metric],
        };
        if (in_array($metric, $selected, true)) {
            $this->details[] = HrReportService::person($person, $assignment) + [
                'day' => $date, 'event' => self::MOVEMENTS[$metric],
            ];
        }
    }
}
