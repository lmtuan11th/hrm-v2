-- Sau duty_direct_credit.sql. Kiểm tra SHOW CREATE TABLE, sao lưu và duyệt trước khi chạy.
-- Dừng ghi cho tới khi cả hai ALTER hoàn tất. Mỗi DDL tự commit trên MySQL.
ALTER TABLE duty_daily_adjustments
    ADD COLUMN verification_snapshot TEXT NULL
    COMMENT 'JSON lưu loại ngày, chính sách và từng lượt trực đã xác nhận khi tính công',
    DROP CONSTRAINT chk_duty_adjustment_source,
    ADD CONSTRAINT chk_duty_adjustment_verification CHECK (
        (duty_rest_id IS NOT NULL AND worked_mask IS NOT NULL AND employee_duty_id IS NULL
            AND source_duty_ids IS NULL AND verified_mask IS NULL)
        OR (duty_rest_id IS NULL AND worked_mask IS NULL AND employee_duty_id IS NOT NULL
            AND source_duty_ids IS NOT NULL AND verified_mask IS NOT NULL AND verified_mask BETWEEN 1 AND 7
            AND (duty_credit_rule_id IS NOT NULL OR
                (verification_snapshot IS NOT NULL AND adjustment_paid_days = 0 AND target_paid_days = base_paid_days)))
    );

ALTER TABLE duty_policies
    ADD COLUMN requires_attendance_log TINYINT(1) NOT NULL DEFAULT 1
    COMMENT 'Yêu cầu chấm công khi xác nhận trực: 1=Có, 0=Không';
