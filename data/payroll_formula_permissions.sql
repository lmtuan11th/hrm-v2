-- Phase 03. Chỉ đăng ký mã quyền khi được duyệt, không gán quyền cho tài khoản hoặc vai trò.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'payroll_formulas', p.name, NOW(), NOW()
FROM (
    SELECT 'payroll_formulas.view' AS code, 'Xem công thức lương' AS name
    UNION ALL SELECT 'payroll_formulas.create', 'Thêm công thức lương'
    UNION ALL SELECT 'payroll_formulas.edit', 'Sửa công thức lương'
    UNION ALL SELECT 'payroll_formulas.delete', 'Xóa công thức lương'
    UNION ALL SELECT 'payroll_formulas.test', 'Chạy thử công thức lương'
    UNION ALL SELECT 'payroll_formulas.export', 'Xuất Excel công thức lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
