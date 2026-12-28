-- Tùy chọn Phase 05. DBA kiểm tra schema, sao lưu và duyệt trước khi chạy.
-- Dữ liệu cũ giữ NULL. Không dựng lại công thức lịch sử từ cấu hình hiện thời.
ALTER TABLE payroll_detail_items
    ADD COLUMN formula_name_snapshot VARCHAR(500) NULL,
    ADD COLUMN formula_type_snapshot VARCHAR(32) NULL,
    ADD COLUMN formula_snapshot VARCHAR(1000) NULL,
    ADD COLUMN order_no_snapshot INT NULL,
    ADD COLUMN inputs_snapshot TEXT NULL;
