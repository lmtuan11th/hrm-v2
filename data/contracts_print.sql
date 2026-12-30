-- Chọn đúng database HRM trong Navicat. Kiểm tra schema, sao lưu và đối chiếu mã trước khi chạy.
SELECT id, code, contract_type_name, contract_type, is_deleted
FROM contract_types
WHERE code IN ('HDTV2M', 'HDXD1Y', 'HDXD2Y', 'HDXD3Y', 'HDKXD')
ORDER BY code, id;

-- Đăng ký quyền, không gán role hoặc tài khoản.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'contracts.print', 'In hợp đồng lao động', 'contracts',
       'Xem trước và in hợp đồng trong phạm vi quản lý', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'contracts.print');
