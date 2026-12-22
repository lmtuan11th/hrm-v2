<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\AttendanceMissingLogStatus as Status;
use App\Enum\LeaveDurationType;
use App\Service\AttendanceLegacyRoster;
use App\Service\DutyEvidenceService;
use DateTimeImmutable;
use Exception;

final class AttendanceMissingLogClassifier
{
    /** One application-local instant for the entire request, including overnight shifts. */
    public function __construct(private readonly DateTimeImmutable $now)
    {
    }

    /** Shift windows describe the current catalog. Never fill a processed or original punch from them. */
    private function times(array $context): array
    {
        if (!$context['shift']) {
            return [];
        }
        $shift = $context['shift'];
        try {
            $times = (new AttendanceLegacyRoster())->getShiftTimes($context['day'], $shift);
            $before = (int)round((float)$shift['before_hours'] * 3600);
            $after = (int)round((float)$shift['after_hours'] * 3600);
            $times['low'] = (new DateTimeImmutable($times['shift_start']))
                ->modify("-$before seconds")->format('Y-m-d H:i:s');
            $times['high'] = (new DateTimeImmutable($times['shift_end']))
                ->modify("+$after seconds")->format('Y-m-d H:i:s');

            return $times;
        } catch (Exception) {
            return [];
        }
    }

    /** A duty warning is attached once. A policy exemption never cancels the regular shift. */
    private function duty(array $context, string $now): array
    {
        $notes = [];
        $review = $pending = false;
        foreach ($context['duty']['turns'] ?? [] as $turn) {
            if ($turn['status'] !== 'Approved') {
                continue;
            }
            $label = $turn['duty_type_name'] ?: 'Trực';
            $ends = array_column($turn['windows'], 'end');
            $target = (int)$turn['night_shift_id'];
            $assigned = $target && in_array($target, $context['shift_ids'], true)
                ? $target === $context['shift_id'] : $context['first_shift'];
            if (isset($turn['warning'])) {
                if ($ends && max($ends) > $now) {
                    $notes[] = $label . ' chưa kết thúc.';
                    $pending = $pending || $assigned;
                } else {
                    $notes[] = $label . ' · ' . $turn['warning'];
                    $review = $review || $assigned;
                }
            } else {
                $notes[] = $label . ' · ' . match ($turn['evidence']) {
                    'approved_schedule' => 'Chính sách miễn log trực.',
                    'approved_rest' => 'Đã xác nhận qua đơn ra trực.',
                    default => 'Đã có bằng chứng trực.',
                };
            }
        }

        return [$notes, $review, $pending];
    }

    /** Respect approved half-day leave and linked rests when deciding which interval is still due. */
    private function obligation(array $c, array $times): array
    {
        $day = $c['day'];
        $start = $times['shift_start'] ?? null;
        $end = $times['shift_end'] ?? null;
        $notes = [];
        $issue = $exemption = null;
        $mask = 0;
        foreach ($c['leaves'] as $leave) {
            $type = $leave['duration_type'];
            $notes[] = LeaveDurationType::labelOf($type);
            $mask |= match ($type) {
                'Full' => 3,
                'FirstHalfShift' => 1,
                'LastHalfShift' => 2,
                default => 0,
            };
            if (!LeaveDurationType::tryFrom((string)$type)) {
                $issue = 'Chưa xác định thời lượng nghỉ.';
            }
        }
        if ($mask === 3) {
            $exemption = 'Nghỉ đủ ngày đã duyệt.';
        } elseif ($times && $mask) {
            if ($times['break_start'] <= $start || $times['break_end'] >= $end) {
                $issue = 'Chưa xác định được biên nửa ca.';
            } elseif ($mask === 1) {
                $start = $times['break_end'];
            } else {
                $end = $times['break_start'];
            }
        }
        foreach ($c['trips'] as $trip) {
            $from = $trip['date_start_actual'];
            $to = $trip['date_end_actual'];
            $notes[] = "Công tác đã duyệt $from – $to.";
            if ($times && $from <= $times['shift_start'] && $to >= $times['shift_end']) {
                $exemption = 'Công tác thực tế phủ toàn ca.';
            }
        }
        if ($c['maternity']) {
            $exemption = 'Trong thời gian nghỉ thai sản.';
        }
        $rests = $c['duty']['rests'] ?? [];
        foreach ($rests as $rest) {
            $notes[] = ($rest['rest_type_label'] ?: 'Ra trực') . ' đã duyệt.';
            $policy = $rest['policy'];
            if (
                !$rest['linked'] || count($rests) !== 1 || !empty($policy['outside_scope'])
                || empty($policy['type_active']) || empty($policy['policy_active'])
            ) {
                $issue = 'Cần kiểm tra liên kết ra trực và chính sách.';
                continue;
            }
            $type = (int)$rest['rest_type'];
            if ($type === DutyEvidenceService::DAY || ($mask | $type) === 3) {
                $exemption = 'Ra trực hoặc nghỉ đã duyệt phủ cả ngày.';
            } elseif ($type && $times) {
                $bound = $type === 1 ? $policy['afternoon_start'] : $policy['morning_end'];
                if (!$bound || $times['shift_end'] > "$day 23:59:59") {
                    $issue = 'Chưa xác định được thời gian còn phải làm sau ra trực.';
                } elseif ($type === 1) {
                    $start = max($start, "$day $bound");
                } else {
                    $end = min($end, "$day $bound");
                }
                if ($start >= $end) {
                    $issue = 'Khung ra trực và ca làm việc cần đối soát.';
                }
            }
        }

        return compact('start', 'end', 'notes', 'issue', 'exemption');
    }

    /** Only a saved, required shift can contribute missing punches. */
    private function decide(array $c, array $times, array $due, string $now): array
    {
        $saved = $c['records'];
        $w = $saved[0] ?? [];
        $in = $w['in_time'] ?? null;
        $out = $w['out_time'] ?? null;
        if (count($saved) > 1) {
            return [Status::NeedsReview, 'Có nhiều bản ghi cùng ngày và ca. Xem từng bản ghi trong chi tiết.'];
        }
        if ($in && $out && $out <= $in) {
            return [Status::InvalidTime, 'Ngày giờ ra không sau ngày giờ vào.'];
        }
        if ($due['issue']) {
            return [Status::NeedsReview, $due['issue']];
        }
        if ($c['assignment']['tracking'] === 'NoInOut') {
            return [Status::NotRequired, 'Phương thức công miễn vào/ra. Mốc gốc có thể do lịch sinh.'];
        }
        if ($due['exemption']) {
            return [Status::NotRequired, $due['exemption']];
        }
        $type = $w['workday_type'] ?? null;
        if (
            $type === 'Weekend'
            || ($type === 'Holiday' && (!$c['shift_id'] || ($w['data_type'] ?? 'Valid') === 'Valid'))
            || (!$saved && (!$c['shift_id'] || $c['holiday']))
        ) {
            return [Status::NotRequired, $type === 'Holiday' || $c['holiday'] ? 'Ngày lễ.' : 'Nghỉ theo lịch.'];
        }
        if (!$times || !in_array($c['assignment']['tracking'], [null, '', 'InOut'], true)) {
            return [Status::NeedsReview, 'Thiếu ca, giờ ca hoặc phương thức chấm công phù hợp.'];
        }
        if ($now < $due['start']) {
            return [Status::Pending, 'Chưa bắt đầu phần ca phải làm việc.'];
        }
        $overnight = substr($times['shift_end'], 0, 10) !== $c['day'];
        if ($now < $due['end'] && ($overnight || $in || !$out || $out > $now)) {
            return [Status::Pending, 'Chưa kết thúc phần ca phải làm việc.'];
        }
        if (!$saved) {
            return [Status::NotAnalyzed, 'Có lịch làm việc nhưng chưa có kết quả ngày công.'];
        }
        if (!in_array($type, ['Workday', 'Holiday'], true)) {
            return [Status::NeedsReview, 'Chưa xác định loại ngày công.'];
        }
        if ((!$in || !$out) && (float)$w['work_hours'] > 0) {
            return [Status::NeedsReview, 'Có giờ làm đã lưu nhưng thiếu mốc vào hoặc ra.'];
        }
        foreach ([$in, $out] as $time) {
            if ($time && ($time < $times['low'] || $time > $times['high'])) {
                return [Status::InvalidTime, 'Giờ đã xử lý nằm ngoài cửa nhận log theo ca hiện có.'];
            }
        }
        if (
            ($due['start'] > $times['shift_start'] && $out && $out <= $due['start'])
            || ($due['end'] < $times['shift_end'] && $in && $in >= $due['end'])
        ) {
            return [Status::NeedsReview, 'Giờ đã lưu không khớp với phần ca còn phải làm việc.'];
        }
        if ($w['status'] === 'Machine') {
            $conflict = match ($w['data_type']) {
                'MissIn' => $in || !$out,
                'MissOut' => !$in || $out,
                'MissInOut' => $in || $out,
                'Valid', 'Extraordinary' => !$in || !$out,
                default => false,
            };
            $reversed = $w['in_time_root'] && $w['out_time_root'] && $w['out_time_root'] <= $w['in_time_root'];
            if ($conflict || $reversed) {
                return [Status::NeedsReview, 'Kết quả phân tích và các mốc chấm công không nhất quán.'];
            }
        }
        if (!$in || !$out) {
            if ($c['trips'] || (!$c['leaves'] && $w['leave_type_id'] && $w['data_type'] === 'Valid')) {
                return [Status::NeedsReview, 'Cần kiểm tra phần ca phải chấm công theo công tác hoặc loại nghỉ.'];
            }
            if ($in) {
                return [Status::MissingOut, 'Đã hết ca, có giờ vào nhưng chưa có giờ ra.'];
            }
            if ($out) {
                return [Status::MissingIn, 'Có giờ ra nhưng chưa có giờ vào.'];
            }

            return [Status::MissingBoth, 'Đã hết ca và chưa có cả hai mốc trong kết quả phân tích.'];
        }

        return [Status::Valid, 'Đủ giờ vào và ra đã xử lý.'];
    }

    /** All consumers receive the same reason, review flag, displayed times and count. */
    public function classify(array $c): array
    {
        $now = $this->now->format('Y-m-d H:i:s');
        $times = $this->times($c);
        $due = $this->obligation($c, $times);
        [$status, $reason] = $this->decide($c, $times, $due, $now);
        if ($status === Status::NotRequired || $due['issue'] || $due['exemption']) {
            $due['start'] = $due['end'] = null;
        }
        [$dutyNotes, $dutyReview, $pending] = $this->duty($c, $now);
        if ($dutyReview && in_array($status, [Status::Valid, Status::NotRequired, Status::NotAnalyzed], true)) {
            $status = Status::NeedsReview;
            $reason = 'Cần đối soát xác nhận trực. ' . $reason;
        } elseif ($pending && $status === Status::NotRequired) {
            $status = Status::Pending;
            $reason = 'Chưa hết thời gian xác nhận trực.';
        }
        $w = count($c['records']) === 1 ? $c['records'][0] : [];
        $manual = in_array('Manual', array_column($c['records'], 'status'), true);
        $notes = [$reason, ...$due['notes'], ...$dutyNotes];
        if ($manual) {
            $notes[] = 'Đã chỉnh sửa thủ công.';
        } elseif ($status === Status::Valid && (!$w['in_time_root'] || !$w['out_time_root'])) {
            $notes[] = 'Giờ xử lý đầy đủ nhưng thiếu mốc gốc.';
        }
        if ($c['assignment']['history_issue']) {
            $notes[] = 'Lịch sử công tác thiếu hoặc chồng lấn.';
        }
        $leaves = [];
        $leaveIds = [...array_column($c['records'], 'leave_type_id'), ...array_column($c['leaves'], 'leave_type_id')];
        foreach ($leaveIds as $id) {
            if ($id) {
                $leaves[$id] = $c['types'][$id]['code'] ?? $c['types'][$id]['name'] ?? 'Loại nghỉ #' . $id;
            }
        }
        $review = $dutyReview || in_array($status, [Status::NeedsReview, Status::InvalidTime], true);
        $fields = ['org_structure_name', 'position_name', 'job_title_name', 'location_name', 'history_issue'];
        $row = $c['person'] + array_intersect_key($c['assignment'], array_flip($fields)) + [
            'work_date' => $c['day'],
            'shift_id' => $c['shift_id'],
            'shift_label' => $c['shift']['code'] ?? $c['shift']['shift_name'] ?? null,
            'shift_name' => $c['shift']['shift_name'] ?? null,
            'shift_start' => $times['shift_start'] ?? null,
            'shift_end' => $times['shift_end'] ?? null,
            'in_time' => $w['in_time'] ?? null,
            'out_time' => $w['out_time'] ?? null,
            'in_time_root' => $w['in_time_root'] ?? null,
            'out_time_root' => $w['out_time_root'] ?? null,
            'leave_code' => $leaves ? implode(', ', $leaves) : null,
            'status' => $status->value,
            'status_label' => $status->label(),
            'missing_count' => $status->countMissing(),
            'manual' => $manual,
            'review' => $review,
            'note' => implode(' ', array_unique($notes)),
        ];

        return [$row, $times, $due];
    }
}
