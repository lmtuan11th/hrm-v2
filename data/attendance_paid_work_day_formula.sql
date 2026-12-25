-- Sao lưu, kiểm tra schema và duyệt theo môi trường trước khi chạy. MySQL tự commit DDL.
-- Giá trị NULL giữ cách tính cũ cho mọi cấu hình đang có.
ALTER TABLE att_grade_types
    ADD COLUMN paid_work_day_formula VARCHAR(500) NULL
    COMMENT 'Công thức công hưởng lương theo ngày';
