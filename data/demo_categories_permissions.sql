-- Đăng ký mã quyền. Gán vai trò và quyền riêng qua quy trình quản trị hiện có.
INSERT IGNORE INTO `permissions` (`code`, `name`, `module`, `description`, `created`, `modified`)
VALUES
    ('demo_categories.view', 'Xem danh mục mẫu', 'demo_categories', 'Xem và tìm kiếm danh mục mẫu', NOW(), NOW()),
    ('demo_categories.create', 'Thêm mục mẫu', 'demo_categories', 'Tạo bản ghi danh mục mẫu', NOW(), NOW()),
    ('demo_categories.edit', 'Sửa mục mẫu', 'demo_categories', 'Cập nhật bản ghi danh mục mẫu', NOW(), NOW()),
    ('demo_categories.delete', 'Xóa mục mẫu', 'demo_categories', 'Xóa mềm bản ghi danh mục mẫu', NOW(), NOW());
