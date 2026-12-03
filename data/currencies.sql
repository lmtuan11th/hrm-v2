-- Target mapping of data/reference/C03_Currency.sql (SQL Server, schema only).
-- Source GUIDs require a separate verified crosswalk to the existing unsigned numeric references.
CREATE TABLE IF NOT EXISTS hrm.currencies (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID tiền tệ, tương thích các cột tham chiếu legacy',
    code VARCHAR(32) NULL DEFAULT NULL COMMENT 'Mã tiền tệ',
    currency_name VARCHAR(50) NULL DEFAULT NULL COMMENT 'Tên tiền tệ',
    is_default TINYINT(1) NULL DEFAULT NULL COMMENT 'Cờ tiền tệ mặc định',
    description VARCHAR(100) NULL DEFAULT NULL COMMENT 'Mô tả',
    created_by VARCHAR(32) NULL DEFAULT NULL COMMENT 'Mã người tạo từ hệ thống nguồn',
    modified_by VARCHAR(32) NULL DEFAULT NULL COMMENT 'Mã người cập nhật từ hệ thống nguồn',
    created DATETIME NULL DEFAULT NULL COMMENT 'Thời điểm tạo',
    modified DATETIME NULL DEFAULT NULL COMMENT 'Thời điểm cập nhật',
    is_deleted TINYINT(1) NULL DEFAULT NULL COMMENT 'Cờ xóa mềm',
    PRIMARY KEY (id),
    INDEX idx_currencies_code (code)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
COMMENT='Danh mục tiền tệ HRM';
