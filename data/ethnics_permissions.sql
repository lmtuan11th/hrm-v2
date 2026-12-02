-- Đăng ký mã quyền Ethnics sau khi có System Core. Cấp quyền theo quy trình quản trị.
INSERT INTO permissions (code, name, module, description, created, modified)
VALUES
    ('ethnics.view', 'Xem dân tộc', 'ethnics', 'Xem danh sách và chi tiết dân tộc', NOW(), NOW()),
    ('ethnics.create', 'Thêm dân tộc', 'ethnics', 'Tạo bản ghi dân tộc', NOW(), NOW()),
    ('ethnics.edit', 'Sửa dân tộc', 'ethnics', 'Cập nhật bản ghi dân tộc', NOW(), NOW()),
    ('ethnics.delete', 'Xóa dân tộc', 'ethnics', 'Xóa mềm bản ghi dân tộc', NOW(), NOW())
ON DUPLICATE KEY UPDATE code = permissions.code;
