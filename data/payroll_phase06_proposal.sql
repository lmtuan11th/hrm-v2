-- Phase 06. Đề xuất chờ duyệt. Chỉ chạy trên bản sao được phép sau khi đối chiếu schema.
-- Không tạo lại các bảng hiện có. Không nạp dữ liệu chính sách hay tự gán quyền.
-- Mỗi khoảng ngày gồm cả ngày đầu và ngày cuối. NULL ở ngày cuối là khoảng mở.
-- Chính sách, hồ sơ và đăng ký chồng khoảng phải được chặn trong transaction của service.
-- Dùng LONGTEXT + JSON_VALID để cùng đọc được với MariaDB 10.4 và MySQL 8.0.16 trở lên.
-- Tiền và tỷ lệ trong JSON là chuỗi decimal để tránh chuyển đổi qua float.

CREATE TABLE payroll_policies (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    payroll_group_id INT UNSIGNED NOT NULL,
    policy_kind VARCHAR(16) NOT NULL,
    scope_code VARCHAR(64) NOT NULL,
    date_effective DATE NOT NULL,
    date_expiry DATE NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'Draft',
    legal_reference VARCHAR(500) NOT NULL,
    rules_json LONGTEXT NOT NULL,
    approved_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    modified_by INT UNSIGNED NULL,
    created DATETIME NULL,
    modified DATETIME NULL,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_payroll_policies_scope (payroll_group_id, policy_kind, scope_code, is_deleted, date_effective, date_expiry),
    CONSTRAINT chk_payroll_policies_dates CHECK (date_expiry IS NULL OR date_expiry >= date_effective),
    CONSTRAINT chk_payroll_policies_json CHECK (JSON_VALID(rules_json)),
    CONSTRAINT chk_payroll_policies_status CHECK (status IN ('Draft', 'Approved', 'Retired')),
    CONSTRAINT chk_payroll_policies_approval CHECK (
        status <> 'Approved' OR (approved_by IS NOT NULL AND approved_at IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payroll_employee_profiles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id INT UNSIGNED NOT NULL,
    contract_id INT UNSIGNED NOT NULL,
    date_effective DATE NOT NULL,
    date_expiry DATE NULL,
    social_insured TINYINT(1) NULL,
    health_insured TINYINT(1) NULL,
    unemployment_insured TINYINT(1) NULL,
    insurance_scope VARCHAR(64) NULL,
    tax_scope VARCHAR(64) NULL,
    residency VARCHAR(32) NULL,
    withholding_method VARCHAR(32) NULL,
    confirmed_by INT UNSIGNED NULL,
    confirmed_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    modified_by INT UNSIGNED NULL,
    created DATETIME NULL,
    modified DATETIME NULL,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_payroll_employee_profiles_period (employee_id, is_deleted, date_effective, date_expiry),
    CONSTRAINT chk_payroll_employee_profiles_dates CHECK (date_expiry IS NULL OR date_expiry >= date_effective),
    CONSTRAINT chk_payroll_employee_profiles_flags CHECK (
        social_insured IN (0, 1) AND health_insured IN (0, 1) AND unemployment_insured IN (0, 1)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payroll_dependents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id INT UNSIGNED NOT NULL,
    dependent_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    date_effective DATE NOT NULL,
    date_expiry DATE NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'Pending',
    confirmed_by INT UNSIGNED NULL,
    confirmed_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    modified_by INT UNSIGNED NULL,
    created DATETIME NULL,
    modified DATETIME NULL,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_payroll_dependents_employee (employee_id, is_deleted, date_effective, date_expiry),
    KEY idx_payroll_dependents_identity (dependent_key, is_deleted, date_effective, date_expiry),
    CONSTRAINT chk_payroll_dependents_dates CHECK (date_expiry IS NULL OR date_expiry >= date_effective),
    CONSTRAINT chk_payroll_dependents_status CHECK (status IN ('Pending', 'Confirmed', 'Cancelled')),
    CONSTRAINT chk_payroll_dependents_confirmation CHECK (
        status <> 'Confirmed' OR (confirmed_by IS NOT NULL AND confirmed_at IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payroll_period_confirmations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id INT UNSIGNED NOT NULL,
    payroll_month DATE NOT NULL,
    payment_date DATE NOT NULL,
    conditions_json LONGTEXT NOT NULL,
    deduction_refs_json LONGTEXT NOT NULL,
    confirmed_by INT UNSIGNED NULL,
    confirmed_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    modified_by INT UNSIGNED NULL,
    created DATETIME NULL,
    modified DATETIME NULL,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payroll_period_employee_month (employee_id, payroll_month),
    KEY idx_payroll_period_payment (employee_id, payment_date, is_deleted),
    CONSTRAINT chk_payroll_period_month CHECK (DAYOFMONTH(payroll_month) = 1),
    CONSTRAINT chk_payroll_period_conditions CHECK (JSON_VALID(conditions_json)),
    CONSTRAINT chk_payroll_period_deductions CHECK (JSON_VALID(deduction_refs_json))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Đối chiếu riêng 5 cột snapshot của Phase 05. Chỉ dùng payroll_detail_snapshot_optional.sql
-- khi toàn bộ 5 cột còn thiếu và đã được duyệt. Không chạy lại khi schema đã có cột.
