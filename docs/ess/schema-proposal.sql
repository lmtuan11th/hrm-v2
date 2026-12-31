-- ESS 00. Tài liệu thiết kế MySQL/MariaDB, chưa được phê duyệt thực thi.
-- Đối chiếu metadata, backup và duyệt riêng theo phase. Không chạy trong ESS 00.
-- Cùng database HRM V2. Liên kết logic, không thêm FK vật lý hoặc grant.
-- employees.id INT, users.id BIGINT UNSIGNED, payrolls.id INT UNSIGNED.
-- Mốc DATETIME theo Asia/Ho_Chi_Minh. Server cấp actor, version và thời điểm.

-- ESS 05. Đơn riêng trước khi HR ghi nghiệp vụ chính thức.
-- request_type gồm Leave, Overtime, AttendanceCorrection.
-- status gồm Draft, Pending, Approved, Rejected, Cancelled, Applied.
-- payload chứa dữ liệu đề nghị theo allowlist từng loại, không nhận actor hoặc trạng thái.
-- request_key chống gửi lặp theo chủ đơn. Dùng lại khóa với nội dung khác trả 409.
-- source_table và source_id chỉ do server gắn sau áp dụng.
-- Nguồn hợp lệ là leave_days, overtimes hoặc bản ghi đối soát chấm công đã xác minh.
CREATE TABLE portal_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id INT NOT NULL,
    request_key CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_type VARCHAR(32) NOT NULL,
    status VARCHAR(16) NOT NULL,
    date_from DATETIME NOT NULL,
    date_to DATETIME NOT NULL,
    payload JSON NOT NULL,
    approver_employee_id INT NULL,
    source_table VARCHAR(32) NULL,
    source_id BIGINT UNSIGNED NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NOT NULL,
    modified_by BIGINT UNSIGNED NOT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_portal_request_key (employee_id, request_key),
    UNIQUE KEY uq_portal_request_source (source_table, source_id),
    KEY idx_portal_request_owner (employee_id, modified, id),
    KEY idx_portal_request_approver (approver_employee_id, status, modified, id),
    KEY idx_portal_request_period (employee_id, request_type, date_from, date_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ESS 05–06. Một sự kiện cho mỗi revision, ghi cùng giao dịch với đơn.
-- request_id -> portal_requests.id. actor_user_id -> users.id.
-- actor_employee_id và assigned_employee_id -> employees.id tại lúc thao tác.
-- Lưu phân công và lý do khi đổi người duyệt. Không lưu bản sao thông tin nhạy cảm.
CREATE TABLE portal_request_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id BIGINT UNSIGNED NOT NULL,
    request_version INT UNSIGNED NOT NULL,
    action_type VARCHAR(32) NOT NULL,
    old_status VARCHAR(16) NULL,
    new_status VARCHAR(16) NOT NULL,
    actor_user_id BIGINT UNSIGNED NOT NULL,
    actor_employee_id INT NULL,
    assigned_employee_id INT NULL,
    reason VARCHAR(500) NULL,
    created DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_portal_event_revision (request_id, request_version),
    KEY idx_portal_event_actor (actor_user_id, created)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ESS 07. Chỉ sau khi xử lý P0/P1 và nghiệm thu lương.
-- payroll_id -> payrolls.id. lock_event_id -> payroll_action_logs.id.
-- result_hash lấy từ sự kiện Lock. approved_lines chỉ chứa ID phần tử được duyệt.
-- payroll_month chuẩn hóa thành ngày đầu tháng. Mỗi lần khóa chỉ công bố một lần.
-- Thu hồi là thao tác một chiều, giữ bản ghi. Mở khóa làm mất hiệu lực ngay khi đọc.
-- Nếu cần công bố lại sau thu hồi phải có revision khóa mới và phê duyệt lại.
CREATE TABLE portal_payslip_publications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payroll_id INT UNSIGNED NOT NULL,
    employee_id INT NOT NULL,
    payroll_month DATE NOT NULL,
    lock_event_id BIGINT UNSIGNED NOT NULL,
    result_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    approved_lines JSON NOT NULL,
    published_by BIGINT UNSIGNED NOT NULL,
    published_at DATETIME NOT NULL,
    revoked_by BIGINT UNSIGNED NULL,
    revoked_at DATETIME NULL,
    revoke_reason VARCHAR(500) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_portal_slip_lock (lock_event_id),
    KEY idx_portal_slip_period (employee_id, payroll_month, revoked_at),
    KEY idx_portal_slip_payroll (payroll_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ESS 08 tùy chọn. Chỉ cần khi lưu trạng thái đã đọc hoặc thông báo độc lập.
-- event_type phân biệt nguồn. event_id tham chiếu sự kiện đơn hoặc công bố.
-- Không lưu tiền, nội dung đơn, đường dẫn hay dữ liệu sức khỏe.
-- Người nhận xác định trên server. Mở chi tiết luôn kiểm quyền và hiệu lực nguồn.
CREATE TABLE portal_notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id INT NOT NULL,
    event_type VARCHAR(32) NOT NULL,
    event_id BIGINT UNSIGNED NOT NULL,
    read_at DATETIME NULL,
    created DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_portal_notification (employee_id, event_type, event_id),
    KEY idx_portal_notification_inbox (employee_id, read_at, created, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
