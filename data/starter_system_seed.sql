-- Seed System trên schema Starter. Không tạo tài khoản.
START TRANSACTION;

INSERT INTO roles (code, name, description, is_active, created, modified)
VALUES ('ADMIN', 'Quản trị hệ thống', 'Vai trò quản trị dành riêng của Starter', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE code = roles.code;

INSERT INTO permissions (code, name, module, description, created, modified)
VALUES
    ('users.view', 'Xem tài khoản', 'users', 'Xem danh sách và chi tiết tài khoản', NOW(), NOW()),
    ('users.create', 'Tạo tài khoản', 'users', 'Tạo tài khoản và gán vai trò', NOW(), NOW()),
    ('users.edit', 'Sửa tài khoản', 'users', 'Cập nhật thông tin và vai trò', NOW(), NOW()),
    ('users.change_status', 'Đổi trạng thái tài khoản', 'users', 'Khóa hoặc mở khóa tài khoản', NOW(), NOW()),
    ('users.reset_password', 'Đặt lại mật khẩu', 'users', 'Đặt lại mật khẩu tài khoản', NOW(), NOW()),
    ('roles.view', 'Xem vai trò', 'roles', 'Xem danh sách và chi tiết vai trò', NOW(), NOW()),
    ('roles.create', 'Tạo vai trò', 'roles', 'Tạo vai trò', NOW(), NOW()),
    ('roles.update', 'Sửa vai trò', 'roles', 'Cập nhật thông tin vai trò', NOW(), NOW()),
    ('roles.delete', 'Xóa vai trò', 'roles', 'Xóa vai trò theo điều kiện hệ thống', NOW(), NOW()),
    ('permissions.view', 'Xem phân quyền', 'permissions', 'Xem quyền theo vai trò và tài khoản', NOW(), NOW()),
    ('permissions.assign', 'Gán quyền', 'permissions', 'Cập nhật quyền theo vai trò và tài khoản', NOW(), NOW())
ON DUPLICATE KEY UPDATE code = permissions.code;

-- Ghi bốn quyền được controller bảo vệ cho ADMIN, tra ID theo code.
INSERT INTO role_permissions (role_id, permission_id, created)
SELECT r.id, p.id, NOW()
FROM roles AS r
CROSS JOIN permissions AS p
WHERE r.code = 'ADMIN' AND p.code IN ('roles.view', 'roles.update', 'permissions.view', 'permissions.assign')
ON DUPLICATE KEY UPDATE created = role_permissions.created;

COMMIT;
