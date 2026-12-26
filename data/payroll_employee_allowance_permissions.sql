-- Phase 02. Chỉ đăng ký mã quyền sau khi duyệt môi trường. Không gán role hoặc quyền người dùng.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'employee_usual_allowances', p.name, NOW(), NOW()
FROM (
    SELECT 'employee_usual_allowances.view' AS code, 'Xem phụ cấp thường xuyên' AS name
    UNION ALL SELECT 'employee_usual_allowances.create', 'Thêm phụ cấp thường xuyên'
    UNION ALL SELECT 'employee_usual_allowances.edit', 'Sửa phụ cấp thường xuyên'
    UNION ALL SELECT 'employee_usual_allowances.delete', 'Xóa phụ cấp thường xuyên'
    UNION ALL SELECT 'employee_usual_allowances.export', 'Xuất Excel phụ cấp thường xuyên'
    UNION ALL SELECT 'employee_usual_allowances.scope_all', 'Phạm vi toàn công ty cho phụ cấp thường xuyên'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'employee_unusual_allowances', p.name, NOW(), NOW()
FROM (
    SELECT 'employee_unusual_allowances.view' AS code, 'Xem phụ cấp bất thường' AS name
    UNION ALL SELECT 'employee_unusual_allowances.create', 'Thêm phụ cấp bất thường'
    UNION ALL SELECT 'employee_unusual_allowances.edit', 'Sửa phụ cấp bất thường'
    UNION ALL SELECT 'employee_unusual_allowances.delete', 'Xóa phụ cấp bất thường'
    UNION ALL SELECT 'employee_unusual_allowances.export', 'Xuất Excel phụ cấp bất thường'
    UNION ALL SELECT 'employee_unusual_allowances.scope_all', 'Phạm vi toàn công ty cho phụ cấp bất thường'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
