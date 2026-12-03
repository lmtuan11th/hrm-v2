-- Phase 5. Apply after review and backup only if the authorized catalog is missing a code.
-- Preserve all existing IDs and grants.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, 'org_structures', candidate.name, NOW(), NOW()
FROM (
    SELECT 'org_structures.view' AS code, 'Xem cơ cấu tổ chức' AS name
    UNION ALL SELECT 'org_structures.create', 'Thêm đơn vị tổ chức'
    UNION ALL SELECT 'org_structures.edit', 'Sửa đơn vị tổ chức'
    UNION ALL SELECT 'org_structures.delete', 'Xóa đơn vị tổ chức'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
