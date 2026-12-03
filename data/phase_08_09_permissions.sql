-- Only add missing permissions on the approved target. Existing IDs and grants are preserved.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, 'currencies', candidate.name, NOW(), NOW()
FROM (
    SELECT 'currencies.view' AS code, 'Xem tiền tệ' AS name
    UNION ALL SELECT 'currencies.create', 'Thêm tiền tệ'
    UNION ALL SELECT 'currencies.edit', 'Sửa tiền tệ'
    UNION ALL SELECT 'currencies.delete', 'Xóa tiền tệ'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
