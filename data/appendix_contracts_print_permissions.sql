-- Chọn đúng database HRM. Chỉ đăng ký mã quyền, cấp riêng bằng màn hình phân quyền.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'appendix_contracts.print', 'In phụ lục hợp đồng', 'appendix_contracts',
       'In phụ lục hợp đồng trong phạm vi quản lý', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'appendix_contracts.print');
