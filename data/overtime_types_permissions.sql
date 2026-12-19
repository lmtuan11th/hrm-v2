-- Catalog only. Apply after environment approval. No role or user grants.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'overtime_types', p.name, NOW(), NOW()
FROM (
    SELECT 'overtime_types.view' AS code, 'Xem loại tăng ca' AS name
    UNION ALL SELECT 'overtime_types.create', 'Thêm loại tăng ca'
    UNION ALL SELECT 'overtime_types.edit', 'Sửa loại tăng ca'
    UNION ALL SELECT 'overtime_types.delete', 'Xóa loại tăng ca'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
