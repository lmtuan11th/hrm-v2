-- Phase 04. Đăng ký mã quyền sau khi duyệt môi trường. Không gán quyền cho tài khoản hoặc vai trò.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'payroll_contexts', p.name, NOW(), NOW()
FROM (
    SELECT 'payroll_contexts.view' AS code, 'Xem danh sách kiểm tra dữ liệu lương' AS name
    UNION ALL SELECT 'payroll_contexts.detail', 'Xem chi tiết dữ liệu đầu vào lương'
    UNION ALL SELECT 'payroll_contexts.export', 'Xuất Excel dữ liệu đầu vào lương'
    UNION ALL SELECT 'payroll_contexts.scope_all', 'Phạm vi toàn công ty cho kiểm tra dữ liệu lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
