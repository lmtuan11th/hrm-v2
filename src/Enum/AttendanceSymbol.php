<?php
declare(strict_types=1);

namespace App\Enum;

/** Reference values for reporting only. They never replace the stored attendance. */
enum AttendanceSymbol: string
{
    case MorningWork = 'X/Nc';
    case AfternoonWork = 'Ns/X';
    case WorkUnpaid = 'X/O';
    case UnpaidWork = 'O/X';
    case HalfWork = 'X/2';
    case WorkLeave = 'X/P';
    case LeaveWork = 'P/X';
    case Compensatory = 'B';
    case Work = 'X';
    case Annual = 'P';
    case HalfLeave = 'P/2';
    case AfternoonLeave = 'Ns/P';
    case MorningLeave = 'P/Nc';
    case Special = 'CĐ';
    case Rest = 'RT';
    case Study = 'Ho';
    case StudyWork = 'Ho/X';
    case WorkStudy = 'X/Ho';
    case Trip = 'CT';
    case TripWork = 'CT/X';
    case WorkTrip = 'X/CT';
    case WorkRest = 'X/RT';
    case WorkDuty = 'X/T';
    case RestDuty = 'RT/T';
    case WorkComp = 'X/B';
    case CompWork = 'B/X';
    case MorningComp = 'B/Nc';
    case AfternoonComp = 'Ns/B';
    case Online = 'I';
    case OnlineWork = 'I/X';
    case WorkOnline = 'X/I';
    case LeaveOnline = 'P/I';
    case OnlineLeave = 'I/P';
    case AfternoonOnline = 'Ns/I';
    case MorningOnline = 'I/Nc';
    case RestWork = 'RT/X';
    case RestHoliday = 'RT/L';
    case DayNightDuty = 'Tn/T';
    case TripLeave = 'CT/P';
    case LeaveTrip = 'P/CT';
    case StudyLeave = 'Ho/P';
    case LeaveStudy = 'P/Ho';
    case WorkSpecial = 'X/CĐ';
    case SpecialWork = 'CĐ/X';
    case Holiday = 'L';
    case HolidayWork = 'TL';
    case HolidayThenWork = 'L/TL';
    case WorkThenHoliday = 'TL/L';

    /** Keep the legend and the four reference measures in one place. */
    public function metadata(): array
    {
        [$label, $category, $work, $leave, $holiday, $workedHoliday] = match ($this) {
            self::MorningWork => ['Làm sáng, nghỉ chiều', 'Đi làm', 0.5, 0, 0, 0],
            self::AfternoonWork => ['Nghỉ sáng, làm chiều', 'Đi làm', 0.5, 0, 0, 0],
            self::WorkUnpaid => ['Sáng làm, chiều nghỉ không lương', 'Nghỉ không lương', 0.5, 0, 0, 0],
            self::UnpaidWork => ['Sáng nghỉ không lương, chiều làm', 'Nghỉ không lương', 0.5, 0, 0, 0],
            self::HalfWork => ['Làm nửa ngày', 'Đi làm', 0.5, 0, 0, 0],
            self::WorkLeave => ['Làm sáng, chiều nghỉ phép', 'Nghỉ phép', 0.5, 0.5, 0, 0],
            self::LeaveWork => ['Sáng nghỉ phép, chiều làm', 'Nghỉ phép', 0.5, 0.5, 0, 0],
            self::Compensatory => ['Nghỉ bù', 'Nghỉ bù', 1, 0, 0, 0],
            self::Work => ['Đi làm', 'Đi làm', 1, 0, 0, 0],
            self::Annual => ['Nghỉ phép', 'Nghỉ phép', 0, 1, 0, 0],
            self::HalfLeave => ['Nghỉ phép nửa ngày', 'Nghỉ phép', 0, 0.5, 0, 0],
            self::AfternoonLeave => ['Sáng off, chiều nghỉ phép', 'Nghỉ phép', 0, 0.5, 0, 0],
            self::MorningLeave => ['Sáng nghỉ phép, chiều off', 'Nghỉ phép', 0, 0.5, 0, 0],
            self::Special => ['Nghỉ chế độ', 'Nghỉ chế độ', 1, 0, 0, 0],
            self::Rest => ['Ra trực', 'Trực và ra trực', 1, 0, 0, 0],
            self::Study => ['Công ty cử đi học', 'Công tác và đi học', 1, 0, 0, 0],
            self::StudyWork => ['Sáng đi học, chiều làm', 'Công tác và đi học', 1, 0, 0, 0],
            self::WorkStudy => ['Sáng làm, chiều đi học', 'Công tác và đi học', 1, 0, 0, 0],
            self::Trip => ['Công ty cử đi công tác', 'Công tác và đi học', 1, 0, 0, 0],
            self::TripWork => ['Sáng đi công tác, chiều làm', 'Công tác và đi học', 1, 0, 0, 0],
            self::WorkTrip => ['Sáng làm, chiều đi công tác', 'Công tác và đi học', 1, 0, 0, 0],
            self::WorkRest => ['Sáng làm, chiều ra trực', 'Trực và ra trực', 1.5, 0, 0, 0],
            self::WorkDuty => ['Làm cả ngày, tối trực', 'Trực và ra trực', 1, 0, 0, 0],
            self::RestDuty => ['Ngày ra trực, tối trực', 'Trực và ra trực', 1, 0, 0, 0],
            self::WorkComp => ['Sáng làm, chiều nghỉ bù', 'Nghỉ bù', 1, 0, 0, 0],
            self::CompWork => ['Sáng nghỉ bù, chiều làm', 'Nghỉ bù', 1, 0, 0, 0],
            self::MorningComp => ['Sáng nghỉ bù, chiều off', 'Nghỉ bù', 0.5, 0, 0, 0],
            self::AfternoonComp => ['Sáng off, chiều nghỉ bù', 'Nghỉ bù', 0.5, 0, 0, 0],
            self::Online => ['Làm online', 'Làm online', 1, 0, 0, 0],
            self::OnlineWork => ['Sáng làm online, chiều làm offline', 'Làm online', 1, 0, 0, 0],
            self::WorkOnline => ['Sáng làm offline, chiều làm online', 'Làm online', 1, 0, 0, 0],
            self::LeaveOnline => ['Sáng nghỉ phép, chiều làm online', 'Làm online', 0.5, 0.5, 0, 0],
            self::OnlineLeave => ['Sáng làm online, chiều nghỉ phép', 'Làm online', 0.5, 0.5, 0, 0],
            self::AfternoonOnline => ['Sáng nghỉ, chiều làm online', 'Làm online', 0.5, 0, 0, 0],
            self::MorningOnline => ['Sáng làm online, chiều nghỉ', 'Làm online', 0.5, 0, 0, 0],
            self::RestWork => ['Ra trực nhưng ở lại làm', 'Trực và ra trực', 2, 0, 0, 0],
            self::RestHoliday => ['Ra trực nhưng ở lại trực lễ', 'Trực và ra trực', 1, 0, 0, 1],
            self::DayNightDuty => ['Trực cả ngày, tối trực', 'Trực và ra trực', 1, 0, 0, 0],
            self::TripLeave => ['Sáng đi công tác, chiều nghỉ phép', 'Công tác và đi học', 0.5, 0.5, 0, 0],
            self::LeaveTrip => ['Sáng nghỉ phép, chiều đi công tác', 'Công tác và đi học', 0.5, 0.5, 0, 0],
            self::StudyLeave => ['Sáng đi học, chiều nghỉ phép', 'Công tác và đi học', 0.5, 0.5, 0, 0],
            self::LeaveStudy => ['Sáng nghỉ phép, chiều đi học', 'Công tác và đi học', 0.5, 0.5, 0, 0],
            self::WorkSpecial => ['Sáng làm, chiều nghỉ chế độ', 'Nghỉ chế độ', 1, 0, 0, 0],
            self::SpecialWork => ['Sáng nghỉ chế độ, chiều làm', 'Nghỉ chế độ', 1, 0, 0, 0],
            self::Holiday => ['Nghỉ lễ', 'Ngày lễ', 0, 0, 1, 0],
            self::HolidayWork => ['Làm lễ', 'Ngày lễ', 0, 0, 0, 1],
            self::HolidayThenWork => ['Sáng nghỉ lễ, chiều làm lễ', 'Ngày lễ', 0, 0, 0.5, 0.5],
            self::WorkThenHoliday => ['Sáng làm lễ, chiều nghỉ lễ', 'Ngày lễ', 0, 0, 0.5, 0.5],
        };

        return [
            'code' => $this->value,
            'label' => $label,
            'category' => $category,
            'work_days' => $work,
            'leave_days' => $leave,
            'holiday_days' => $holiday,
            'holiday_work_days' => $workedHoliday,
        ];
    }

    /** All standard symbols in the original order. */
    public static function options(): array
    {
        return array_map(static fn(self $symbol): array => $symbol->metadata(), self::cases());
    }
}
