-- Chọn đúng database HRM, kiểm tra và sao lưu trước khi thay đổi.
SELECT DATABASE() AS database_name;
SHOW COLUMNS FROM app_contract_types LIKE 'app_contract_type';

-- Chỉ chạy câu ALTER khi cột chưa tồn tại. Các bản ghi cũ giữ NULL.
ALTER TABLE app_contract_types
    ADD COLUMN app_contract_type VARCHAR(32) NULL COMMENT 'Phân loại phụ lục hợp đồng';
