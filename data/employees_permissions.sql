-- Phase 6. Apply after review and backup only for missing codes.
-- Preserve existing permission IDs and grants.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, 'employees', candidate.name, NOW(), NOW()
FROM (
    SELECT 'employees.view' AS code, 'Xem hồ sơ nhân viên' AS name
    UNION ALL SELECT 'employees.create', 'Thêm nhân viên'
    UNION ALL SELECT 'employees.edit', 'Sửa hồ sơ nhân viên'
    UNION ALL SELECT 'employees.delete', 'Xóa mềm hồ sơ nhân viên'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
