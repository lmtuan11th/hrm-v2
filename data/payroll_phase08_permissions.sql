-- Đăng ký quyền còn thiếu. Việc gán quyền do quản trị viên thực hiện riêng.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'payrolls', p.name, NOW(), NOW()
FROM (
    SELECT 'payrolls.approve' AS code, 'Duyệt bảng lương' AS name
    UNION ALL SELECT 'payrolls.revoke_approval', 'Hủy duyệt bảng lương'
    UNION ALL SELECT 'payrolls.lock', 'Khóa bảng lương'
    UNION ALL SELECT 'payrolls.unlock', 'Mở khóa bảng lương'
    UNION ALL SELECT 'payrolls.audit_view', 'Xem lịch sử thao tác bảng lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
