-- Phase 05. Đăng ký mã quyền sau khi duyệt môi trường, không gán vai trò hay tài khoản.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'payrolls', p.name, NOW(), NOW()
FROM (
    SELECT 'payrolls.view' AS code, 'Xem bảng lương nhân viên' AS name
    UNION ALL SELECT 'payrolls.detail', 'Xem chi tiết bảng lương'
    UNION ALL SELECT 'payrolls.preview', 'Xem trước tính lương'
    UNION ALL SELECT 'payrolls.calculate', 'Tính và lưu bảng lương'
    UNION ALL SELECT 'payrolls.recalculate', 'Tính lại bảng lương nháp'
    UNION ALL SELECT 'payrolls.scope_all', 'Phạm vi toàn công ty cho bảng lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
