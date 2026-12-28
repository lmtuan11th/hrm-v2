-- Phase 08. Chỉ chạy sau khi đối chiếu schema, sao lưu và phê duyệt.
-- Không tạo lại bảng lương, không chuyển trạng thái cũ, không cấp quyền.
CREATE TABLE payroll_action_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payroll_id INT UNSIGNED NOT NULL,
    action_type VARCHAR(32) NOT NULL,
    old_status VARCHAR(32) NULL,
    new_status VARCHAR(32) NOT NULL,
    reason VARCHAR(500) NULL,
    source_hash CHAR(64) NOT NULL,
    result_hash CHAR(64) NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    created DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_payroll_action_logs_payroll (payroll_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
