-- Chỉ đọc sau khi áp dụng duty_direct_credit.sql. Một dòng cho mỗi nguồn điều chỉnh.
-- Nếu chưa phát sinh, các cột j và r trống. Không cộng lại paid_work_day theo số dòng.
SELECT e.employee_id, a.id AS attendance_id, a.paid_work_day,
       j.id AS adjustment_id, j.work_date, j.employee_duty_id, j.source_duty_ids,
       j.verified_mask, j.duty_rest_id, j.worked_mask, j.duty_policy_id,
       j.duty_credit_rule_id, r.day_type, r.duty_mask, r.date_effective,
       j.base_paid_days, j.target_paid_days, j.adjustment_paid_days, j.calculated_at
FROM (
    SELECT DISTINCT employee_id FROM employee_duties
    WHERE duty_date = '2026-12-13' AND COALESCE(is_deleted, 0) = 0
) e
LEFT JOIN attendances a ON a.employee_id = e.employee_id AND COALESCE(a.is_deleted, 0) = 0
    AND a.attendance_month >= '2026-12-01' AND a.attendance_month < '2027-01-01'
LEFT JOIN duty_daily_adjustments j ON j.employee_id = e.employee_id AND j.attendance_id = a.id
    AND j.work_date = '2026-12-13' AND j.is_deleted = 0
LEFT JOIN duty_credit_rules r ON r.id = j.duty_credit_rule_id
ORDER BY e.employee_id, a.id, j.id;
