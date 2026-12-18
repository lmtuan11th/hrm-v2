-- Catalog only. No role or user grants. Verify target and backup before applying.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'attendance_logs', p.name, NOW(), NOW()
FROM (
    SELECT 'attendance_logs.view' AS code, 'Xem nhật ký chấm công' AS name
    UNION ALL SELECT 'attendance_logs.create', 'Thêm nhật ký chấm công'
    UNION ALL SELECT 'attendance_logs.edit', 'Sửa nhật ký chấm công'
    UNION ALL SELECT 'attendance_logs.delete', 'Xóa nhật ký chấm công'
    UNION ALL SELECT 'attendance_logs.sync', 'Tải log từ máy chấm công'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
