-- Chọn đúng database HRM trong Navicat. Kiểm tra schema, sao lưu và đối chiếu mã trước khi chạy.
SELECT id, code, contract_type_name, is_deleted
FROM contract_types
WHERE code IN ('HDTV2M', 'HDXD1Y', 'HDXD2Y', 'HDXD3Y', 'HDKXD')
ORDER BY code, id;

-- Chỉ chạy ALTER một lần nếu cột chưa có. Không tự gán mẫu theo mã loại.
SHOW COLUMNS FROM contract_types LIKE 'print_template_key';
ALTER TABLE contract_types ADD COLUMN print_template_key VARCHAR(64) NULL;

-- Đăng ký quyền, không gán role hoặc tài khoản.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'contracts.print', 'In hợp đồng lao động', 'contracts',
       'Xem trước và in hợp đồng trong phạm vi quản lý', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'contracts.print');
