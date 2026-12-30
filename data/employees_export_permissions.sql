-- Chạy sau khi kiểm tra môi trường và sao lưu. Cấp quyền riêng qua quản trị phân quyền.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT 'employees.export', 'Xuất Excel danh sách nhân viên', 'employees',
       'Xuất hồ sơ nhân viên trong phạm vi quản lý', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM hrm.permissions WHERE code = 'employees.export');
