-- HRM V2. Đối soát chỉ đọc trên schema trước khi bổ sung công thực hiện trực.
-- Chỉ chạy trên nguồn đã xác nhận. Không nhập tên, mã thẻ hay ID nhân viên.
-- Mỗi truy vấn trả về một cấp dữ liệu. Không cộng các dòng khi có nhiều lượt trực.
-- Ngày mẫu thuộc kỳ 01/12–31/12/2026. Khi đổi ngày cần kiểm tra lại tháng đại diện kỳ.

-- 1. Lịch, các khung phải xác nhận và chính sách gắn với lượt trực.
SELECT d.employee_id, d.id AS employee_duty_id, d.duty_date, d.status, d.approved_at,
       t.code AS duty_type, t.period_mask, t.is_active AS type_active, d.night_shift_id,
       d.duty_policy_id, p.code AS policy_code, p.date_effective, p.is_active AS policy_active,
       p.morning_start, p.morning_end, p.afternoon_start, p.afternoon_end,
       p.night_start, p.night_end, p.night_end_next_day, p.overtime_handling
FROM employee_duties d
LEFT JOIN duty_types t ON t.id = d.duty_type_id AND t.is_deleted = 0
LEFT JOIN duty_policies p ON p.id = d.duty_policy_id AND p.is_deleted = 0
WHERE d.duty_date = '2026-12-13' AND d.is_deleted = 0
ORDER BY d.employee_id, d.id;

-- 2. Phương thức tính, ngày lễ và lịch. Với 13/12, xem cột Chủ nhật theo tuần ISO.
-- Kiểm tra lịch cá nhân trước, sau đó lịch đơn vị theo lịch sử công tác.
SELECT a.employee_id, a.date_effective, g.method_count_type, g.tracking_method_type,
       g.w_from, g.w_end, g.std_work_day
FROM att_grades a
JOIN att_grade_types g ON g.id = a.att_grade_type_id AND COALESCE(g.is_deleted, 0) = 0
WHERE a.employee_id IN (SELECT employee_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND COALESCE(a.is_deleted, 0) = 0 AND a.date_effective < '2027-01-01'
ORDER BY a.employee_id, a.date_effective DESC;

SELECT holiday_date, holiday_type
FROM holidays WHERE holiday_date = '2026-12-13 00:00:00' AND COALESCE(is_deleted, 0) = 0;

SELECT employee_id, roster_type, date_start, date_end, sun_shift_id
FROM rosters
WHERE employee_id IN (SELECT employee_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND date_start <= '2026-12-13' AND (date_end IS NULL OR date_end >= '2026-12-13')
  AND COALESCE(is_deleted, 0) = 0;

SELECT h.employee_id, h.date_effective AS history_from, o.date_effective AS roster_from,
       o.sun_shift_id1, o.sun_shift_id2, WEEK('2026-12-13', 3) AS iso_week
FROM work_histories h
LEFT JOIN org_rosters o ON o.org_structure_id = h.org_structure_id AND COALESCE(o.is_deleted, 0) = 0
    AND o.date_effective <= '2026-12-13'
WHERE h.employee_id IN (SELECT employee_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND COALESCE(h.is_deleted, 0) = 0 AND h.date_effective <= '2026-12-13'
ORDER BY h.employee_id, h.date_effective DESC, o.date_effective DESC;

-- 3. Đọc cả ngày kế để đối chiếu ca đêm, không dùng log hôm sau để xác nhận trực ngày.
SELECT employee_id, time_log, log_type, status_type
FROM attendance_logs
WHERE employee_id IN (SELECT employee_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND time_log >= '2026-12-13' AND time_log < '2026-12-15' AND COALESCE(is_deleted, 0) = 0
ORDER BY employee_id, time_log;

SELECT employee_id, work_date, workday_type, status, data_type, shift_id, in_time_root, out_time_root,
       in_time, out_time, work_hours, weekend_hours, weekend_night_hours, holiday_hours, holiday_night_hours
FROM workdays
WHERE employee_id IN (SELECT employee_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND work_date >= '2026-12-13' AND work_date < '2026-12-14' AND COALESCE(is_deleted, 0) = 0;

-- 4. Các quy tắc dưới đây chỉ dành cho ra trực. Không ánh xạ worked_mask thành verified_mask.
SELECT id, duty_policy_id, rest_type, worked_mask, target_paid_days
FROM duty_credit_rules
WHERE duty_policy_id IN (SELECT duty_policy_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND is_deleted = 0;

SELECT employee_id, id AS duty_rest_id, employee_duty_id, rest_date, rest_type, status
FROM duty_rests
WHERE employee_id IN (SELECT employee_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND rest_date IN ('2026-12-13', '2026-12-14') AND is_deleted = 0;

-- 5. Công hưởng tháng và chi tiết ngày. base_addition là đóng góp của một dòng, chỉ dùng cho Addition.
SELECT a.employee_id, a.id AS attendance_id, a.attendance_month, a.real_work_day, a.paid_work_day,
       i.id AS item_id, i.attendance_date, i.workday_type, i.shift_id, i.first_time_in, i.last_time_out,
       i.work_hours, i.work_paid_hours, i.weekend_hours, i.holiday_hours,
       CASE WHEN i.id IS NOT NULL THEN COALESCE(i.work_paid_hours, 0) /
           NULLIF(CASE WHEN s.id IS NULL THEN 8 ELSE COALESCE(s.paid_hours, s.work_hours) END, 0)
       END AS base_addition
FROM attendances a
LEFT JOIN attendance_items i ON i.attendance_id = a.id AND COALESCE(i.is_deleted, 0) = 0
    AND i.attendance_date >= '2026-12-13' AND i.attendance_date < '2026-12-14'
LEFT JOIN shifts s ON s.id = i.shift_id
WHERE a.employee_id IN (SELECT employee_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND a.attendance_month >= '2026-12-01' AND a.attendance_month < '2027-01-01'
  AND COALESCE(a.is_deleted, 0) = 0;

SELECT employee_id, attendance_id, work_date, duty_rest_id, duty_policy_id, worked_mask,
       base_paid_days, target_paid_days, adjustment_paid_days, calculated_at
FROM duty_daily_adjustments
WHERE employee_id IN (SELECT employee_id FROM employee_duties WHERE duty_date = '2026-12-13' AND is_deleted = 0)
  AND work_date = '2026-12-13' AND is_deleted = 0;
