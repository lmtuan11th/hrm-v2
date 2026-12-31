-- ESS 01. Chỉ đăng ký mã quyền trên database đã xác nhận trong Navicat.
-- Không gán quyền cho tài khoản hay vai trò.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'portal.access', 'Truy cập cổng nhân viên', 'portal', 'Xem tổng quan cá nhân', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'portal.access');
