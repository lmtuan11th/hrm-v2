-- Kiểm tra database đang chọn, sao lưu và triển khai phiên bản dùng contract_type trước khi xóa.
SELECT DATABASE() AS database_name;
SHOW COLUMNS FROM contract_types LIKE 'print_template_key';

-- Chỉ chạy các câu dưới đây nếu cột tồn tại. Đối chiếu cấu hình trước khi xóa.
SELECT id, code, contract_type, print_template_key, is_deleted
FROM contract_types
ORDER BY id;

-- Chạy riêng sau khi xác nhận dữ liệu. Làm mới cache schema CakePHP sau khi thực hiện.
ALTER TABLE contract_types DROP COLUMN print_template_key;
