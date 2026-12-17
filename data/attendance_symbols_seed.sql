-- Initialize an empty catalog only. Review partial catalogs manually. Use UTF-8 (utf8mb4).
INSERT INTO `attendance_symbols`
(
    `rule_key`,
    `code`,
    `label`,
    `category`,
    `work_days`,
    `leave_days`,
    `holiday_days`,
    `holiday_work_days`,
    `sort_order`,
    `date_effective`,
    `created_by`,
    `modified_by`,
    `created`,
    `modified`,
    `is_deleted`
)
SELECT seed.*, 'admin', 'admin', NOW(), NOW(), 0
FROM (
    SELECT 'MorningWork' AS `rule_key`, 'X/Nc' AS `code`, 'Làm sáng, nghỉ chiều' AS `label`, 'Đi làm' AS `category`, 0.5 AS `work_days`, 0 AS `leave_days`, 0 AS `holiday_days`, 0 AS `holiday_work_days`, 1 AS `sort_order`, '1900-01-01' AS `date_effective`
    UNION ALL
    SELECT 'AfternoonWork', 'Ns/X', 'Nghỉ sáng, làm chiều', 'Đi làm', 0.5, 0, 0, 0, 2, '1900-01-01'
    UNION ALL
    SELECT 'WorkUnpaid', 'X/O', 'Sáng làm, chiều nghỉ không lương', 'Nghỉ không lương', 0.5, 0, 0, 0, 3, '1900-01-01'
    UNION ALL
    SELECT 'UnpaidWork', 'O/X', 'Sáng nghỉ không lương, chiều làm', 'Nghỉ không lương', 0.5, 0, 0, 0, 4, '1900-01-01'
    UNION ALL
    SELECT 'HalfWork', 'X/2', 'Làm nửa ngày', 'Đi làm', 0.5, 0, 0, 0, 5, '1900-01-01'
    UNION ALL
    SELECT 'WorkLeave', 'X/P', 'Làm sáng, chiều nghỉ phép', 'Nghỉ phép', 0.5, 0.5, 0, 0, 6, '1900-01-01'
    UNION ALL
    SELECT 'LeaveWork', 'P/X', 'Sáng nghỉ phép, chiều làm', 'Nghỉ phép', 0.5, 0.5, 0, 0, 7, '1900-01-01'
    UNION ALL
    SELECT 'Compensatory', 'B', 'Nghỉ bù', 'Nghỉ bù', 1, 0, 0, 0, 8, '1900-01-01'
    UNION ALL
    SELECT 'Work', 'X', 'Đi làm', 'Đi làm', 1, 0, 0, 0, 9, '1900-01-01'
    UNION ALL
    SELECT 'Annual', 'P', 'Nghỉ phép', 'Nghỉ phép', 0, 1, 0, 0, 10, '1900-01-01'
    UNION ALL
    SELECT 'HalfLeave', 'P/2', 'Nghỉ phép nửa ngày', 'Nghỉ phép', 0, 0.5, 0, 0, 11, '1900-01-01'
    UNION ALL
    SELECT 'AfternoonLeave', 'Ns/P', 'Sáng off, chiều nghỉ phép', 'Nghỉ phép', 0, 0.5, 0, 0, 12, '1900-01-01'
    UNION ALL
    SELECT 'MorningLeave', 'P/Nc', 'Sáng nghỉ phép, chiều off', 'Nghỉ phép', 0, 0.5, 0, 0, 13, '1900-01-01'
    UNION ALL
    SELECT 'Special', 'CĐ', 'Nghỉ chế độ', 'Nghỉ chế độ', 1, 0, 0, 0, 14, '1900-01-01'
    UNION ALL
    SELECT 'Rest', 'RT', 'Ra trực', 'Trực và ra trực', 1, 0, 0, 0, 15, '1900-01-01'
    UNION ALL
    SELECT 'Study', 'Ho', 'Công ty cử đi học', 'Công tác và đi học', 1, 0, 0, 0, 16, '1900-01-01'
    UNION ALL
    SELECT 'StudyWork', 'Ho/X', 'Sáng đi học, chiều làm', 'Công tác và đi học', 1, 0, 0, 0, 17, '1900-01-01'
    UNION ALL
    SELECT 'WorkStudy', 'X/Ho', 'Sáng làm, chiều đi học', 'Công tác và đi học', 1, 0, 0, 0, 18, '1900-01-01'
    UNION ALL
    SELECT 'Trip', 'CT', 'Công ty cử đi công tác', 'Công tác và đi học', 1, 0, 0, 0, 19, '1900-01-01'
    UNION ALL
    SELECT 'TripWork', 'CT/X', 'Sáng đi công tác, chiều làm', 'Công tác và đi học', 1, 0, 0, 0, 20, '1900-01-01'
    UNION ALL
    SELECT 'WorkTrip', 'X/CT', 'Sáng làm, chiều đi công tác', 'Công tác và đi học', 1, 0, 0, 0, 21, '1900-01-01'
    UNION ALL
    SELECT 'WorkRest', 'X/RT', 'Sáng làm, chiều ra trực', 'Trực và ra trực', 1.5, 0, 0, 0, 22, '1900-01-01'
    UNION ALL
    SELECT 'WorkDuty', 'X/T', 'Làm cả ngày, tối trực', 'Trực và ra trực', 1, 0, 0, 0, 23, '1900-01-01'
    UNION ALL
    SELECT 'RestDuty', 'RT/T', 'Ngày ra trực, tối trực', 'Trực và ra trực', 1, 0, 0, 0, 24, '1900-01-01'
    UNION ALL
    SELECT 'WorkComp', 'X/B', 'Sáng làm, chiều nghỉ bù', 'Nghỉ bù', 1, 0, 0, 0, 25, '1900-01-01'
    UNION ALL
    SELECT 'CompWork', 'B/X', 'Sáng nghỉ bù, chiều làm', 'Nghỉ bù', 1, 0, 0, 0, 26, '1900-01-01'
    UNION ALL
    SELECT 'MorningComp', 'B/Nc', 'Sáng nghỉ bù, chiều off', 'Nghỉ bù', 0.5, 0, 0, 0, 27, '1900-01-01'
    UNION ALL
    SELECT 'AfternoonComp', 'Ns/B', 'Sáng off, chiều nghỉ bù', 'Nghỉ bù', 0.5, 0, 0, 0, 28, '1900-01-01'
    UNION ALL
    SELECT 'Online', 'I', 'Làm online', 'Làm online', 1, 0, 0, 0, 29, '1900-01-01'
    UNION ALL
    SELECT 'OnlineWork', 'I/X', 'Sáng làm online, chiều làm offline', 'Làm online', 1, 0, 0, 0, 30, '1900-01-01'
    UNION ALL
    SELECT 'WorkOnline', 'X/I', 'Sáng làm offline, chiều làm online', 'Làm online', 1, 0, 0, 0, 31, '1900-01-01'
    UNION ALL
    SELECT 'LeaveOnline', 'P/I', 'Sáng nghỉ phép, chiều làm online', 'Làm online', 0.5, 0.5, 0, 0, 32, '1900-01-01'
    UNION ALL
    SELECT 'OnlineLeave', 'I/P', 'Sáng làm online, chiều nghỉ phép', 'Làm online', 0.5, 0.5, 0, 0, 33, '1900-01-01'
    UNION ALL
    SELECT 'AfternoonOnline', 'Ns/I', 'Sáng nghỉ, chiều làm online', 'Làm online', 0.5, 0, 0, 0, 34, '1900-01-01'
    UNION ALL
    SELECT 'MorningOnline', 'I/Nc', 'Sáng làm online, chiều nghỉ', 'Làm online', 0.5, 0, 0, 0, 35, '1900-01-01'
    UNION ALL
    SELECT 'RestWork', 'RT/X', 'Ra trực nhưng ở lại làm', 'Trực và ra trực', 2, 0, 0, 0, 36, '1900-01-01'
    UNION ALL
    SELECT 'RestHoliday', 'RT/L', 'Ra trực nhưng ở lại trực lễ', 'Trực và ra trực', 1, 0, 0, 1, 37, '1900-01-01'
    UNION ALL
    SELECT 'DayNightDuty', 'Tn/T', 'Trực cả ngày, tối trực', 'Trực và ra trực', 1, 0, 0, 0, 38, '1900-01-01'
    UNION ALL
    SELECT 'TripLeave', 'CT/P', 'Sáng đi công tác, chiều nghỉ phép', 'Công tác và đi học', 0.5, 0.5, 0, 0, 39, '1900-01-01'
    UNION ALL
    SELECT 'LeaveTrip', 'P/CT', 'Sáng nghỉ phép, chiều đi công tác', 'Công tác và đi học', 0.5, 0.5, 0, 0, 40, '1900-01-01'
    UNION ALL
    SELECT 'StudyLeave', 'Ho/P', 'Sáng đi học, chiều nghỉ phép', 'Công tác và đi học', 0.5, 0.5, 0, 0, 41, '1900-01-01'
    UNION ALL
    SELECT 'LeaveStudy', 'P/Ho', 'Sáng nghỉ phép, chiều đi học', 'Công tác và đi học', 0.5, 0.5, 0, 0, 42, '1900-01-01'
    UNION ALL
    SELECT 'WorkSpecial', 'X/CĐ', 'Sáng làm, chiều nghỉ chế độ', 'Nghỉ chế độ', 1, 0, 0, 0, 43, '1900-01-01'
    UNION ALL
    SELECT 'SpecialWork', 'CĐ/X', 'Sáng nghỉ chế độ, chiều làm', 'Nghỉ chế độ', 1, 0, 0, 0, 44, '1900-01-01'
    UNION ALL
    SELECT 'Holiday', 'L', 'Nghỉ lễ', 'Ngày lễ', 0, 0, 1, 0, 45, '1900-01-01'
    UNION ALL
    SELECT 'HolidayWork', 'TL', 'Làm lễ', 'Ngày lễ', 0, 0, 0, 1, 46, '1900-01-01'
    UNION ALL
    SELECT 'HolidayThenWork', 'L/TL', 'Sáng nghỉ lễ, chiều làm lễ', 'Ngày lễ', 0, 0, 0.5, 0.5, 47, '1900-01-01'
    UNION ALL
    SELECT 'WorkThenHoliday', 'TL/L', 'Sáng làm lễ, chiều nghỉ lễ', 'Ngày lễ', 0, 0, 0.5, 0.5, 48, '1900-01-01'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `attendance_symbols`)
ORDER BY seed.sort_order;
