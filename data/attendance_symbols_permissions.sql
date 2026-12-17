-- Catalog only. No role or user grants. Verify target and backup before applying.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'attendance_symbols', p.name, NOW(), NOW()
FROM (
    SELECT 'attendance_symbols.view' AS code, 'Xem ký hiệu công' AS name
    UNION ALL SELECT 'attendance_symbols.create', 'Thêm ký hiệu công'
    UNION ALL SELECT 'attendance_symbols.edit', 'Sửa ký hiệu công'
    UNION ALL SELECT 'attendance_symbols.delete', 'Xóa ký hiệu công'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
