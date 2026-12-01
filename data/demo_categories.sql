-- Tạo bảng độc lập của DemoCategories trên database được duyệt.
CREATE TABLE demo_categories (
    id INT NOT NULL AUTO_INCREMENT,
    code VARCHAR(45) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description VARCHAR(500) NULL DEFAULT NULL,
    order_no INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NOT NULL,
    modified_by BIGINT UNSIGNED NOT NULL,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified DATETIME NULL DEFAULT NULL,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,

    PRIMARY KEY (id),
    UNIQUE KEY uq_demo_categories_code (code),
    INDEX idx_demo_categories_visible_order (is_deleted, order_no, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
