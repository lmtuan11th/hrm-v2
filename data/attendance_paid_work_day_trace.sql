-- Đề xuất đối soát cần duyệt riêng trước khi kích hoạt công thức ngày.
-- Sao lưu và kiểm tra schema trước khi chạy. MySQL tự commit DDL.
ALTER TABLE attendance_items
    ADD COLUMN paid_work_day_formula_result DECIMAL(10,6) NULL
    COMMENT 'Công sau công thức ngày, trước điều chỉnh trực. NULL khi không áp dụng';
