<?php
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Service\Portal\PortalAttendanceService;
use Cake\Http\Exception\BadRequestException;
use DateTimeImmutable;

final class MyAttendanceController extends PortalController
{
    public function index(): void
    {
        $service = new PortalAttendanceService($this->attendancePage('portal.attendance.view', ['month']));
        $month = $this->month();
        $this->set('sheet', $service->attendance($month));
    }

    public function schedules(): void
    {
        $service = new PortalAttendanceService($this->attendancePage('portal.work_schedule.view', ['date', 'view']));
        $view = $this->request->getQuery('view', 'month');
        if (!in_array($view, ['week', 'month'], true)) {
            throw new BadRequestException('Chọn lịch tuần hoặc tháng.');
        }
        $date = $this->date('date', date('Y-m-d'));
        $start = $date->modify($view === 'week' ? 'monday this week' : 'first day of this month');
        $end = $start->modify($view === 'week' ? '+6 days' : 'last day of this month');
        $unit = $view === 'week' ? 'week' : 'month';
        $this->set([
            'view' => $view,
            'date' => $date->format('Y-m-d'),
            'previous' => $start->modify("-1 $unit")->format('Y-m-d'),
            'next' => $start->modify("+1 $unit")->format('Y-m-d'),
            'days' => $service->schedule($start, $end),
        ]);
    }

    public function logs(): void
    {
        $service = new PortalAttendanceService($this->attendancePage('portal.attendance_logs.view', ['from', 'to', 'type']));
        $from = $this->date('from', date('Y-m-01'));
        $to = $this->date('to', date('Y-m-t'));
        $type = $this->request->getQuery('type', '');
        if ($from > $to || $from->diff($to)->days >= 93 || !in_array($type, ['', 'In', 'Out'], true)) {
            throw new BadRequestException('Kiểm tra loại log và khoảng ngày tối đa 93 ngày.');
        }
        $this->set([
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'type' => $type,
            'logs' => $service->logs($from, $to, $type),
        ]);
    }

    public function overtimes(): void
    {
        $service = new PortalAttendanceService($this->attendancePage('portal.overtime.view', ['month']));
        $this->set('overtimes', $service->overtimes($this->month()));
    }

    private function date(string $field, string $fallback): DateTimeImmutable
    {
        $value = $this->request->getQuery($field, $fallback);
        $date = is_string($value) && preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $value)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new BadRequestException('Ngày hoặc tháng không hợp lệ.');
        }

        return $date;
    }
}
