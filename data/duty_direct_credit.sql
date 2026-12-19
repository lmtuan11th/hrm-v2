-- HRM V2, phương án B. Chỉ chạy một lần sau khi sao lưu và duyệt theo môi trường.
-- Dừng các tiến trình ghi trong lúc áp dụng. MySQL tự commit từng ALTER.
-- Kiểm tra trước và sau bằng SHOW CREATE TABLE và đối chiếu số dòng theo is_deleted.
-- Không thay đổi các khóa unique của ra trực. Các cột mới để NULL cho dữ liệu cũ.
ALTER TABLE duty_daily_adjustments
    MODIFY duty_rest_id INT UNSIGNED NULL COMMENT 'Nguồn ra trực, chỉ áp dụng cho RT',
    MODIFY worked_mask TINYINT UNSIGNED NULL COMMENT 'Buổi thực làm ngày ra trực',
    ADD employee_duty_id INT UNSIGNED NULL COMMENT 'Lượt trực chính, ID nhỏ nhất khi ghép buổi',
    ADD source_duty_ids VARCHAR(64) NULL COMMENT 'Các ID lịch đã ghép, theo thứ tự tăng dần',
    ADD verified_mask TINYINT UNSIGNED NULL COMMENT 'Phần trực đã xác nhận, sáng 1, chiều 2, đêm 4',
    ADD duty_credit_rule_id INT UNSIGNED NULL COMMENT 'Phiên bản quy tắc áp dụng',
    ADD UNIQUE KEY uq_duty_adjustment_turn (employee_duty_id),
    ADD CONSTRAINT chk_duty_adjustment_source CHECK (
        (duty_rest_id IS NOT NULL AND worked_mask IS NOT NULL AND employee_duty_id IS NULL
            AND source_duty_ids IS NULL AND verified_mask IS NULL)
        OR (duty_rest_id IS NULL AND worked_mask IS NULL AND employee_duty_id IS NOT NULL
            AND source_duty_ids IS NOT NULL AND verified_mask IS NOT NULL AND verified_mask BETWEEN 1 AND 7 AND duty_credit_rule_id IS NOT NULL)
    );

ALTER TABLE duty_credit_rules
    MODIFY rest_type TINYINT UNSIGNED NULL COMMENT 'Kiểu ra trực, chỉ áp dụng cho RT',
    MODIFY worked_mask TINYINT UNSIGNED NULL COMMENT 'Buổi thực làm ngày ra trực',
    MODIFY target_paid_days DECIMAL(6,2) NOT NULL COMMENT 'Tổng công mục tiêu trong ngày',
    ADD day_type VARCHAR(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL COMMENT 'Workday, Weekend, Holiday. NULL cho ra trực',
    ADD duty_mask TINYINT UNSIGNED NULL COMMENT 'Tổ hợp buổi trực cần xác nhận',
    ADD date_effective DATE NULL COMMENT 'Bắt đầu áp dụng cho ngày trực',
    ADD UNIQUE KEY uq_duty_direct_rule (duty_policy_id, day_type, duty_mask, date_effective),
    ADD CONSTRAINT chk_duty_rule_scope CHECK (
        (rest_type IS NOT NULL AND worked_mask IS NOT NULL AND day_type IS NULL
            AND duty_mask IS NULL AND date_effective IS NULL)
        OR (rest_type IS NULL AND worked_mask IS NULL AND day_type IS NOT NULL
            AND day_type IN ('Workday','Weekend','Holiday') AND duty_mask IS NOT NULL
            AND duty_mask BETWEEN 1 AND 7 AND date_effective IS NOT NULL)
    );
