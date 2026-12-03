-- Phase 7.7. Apply only to an approved runtime that is missing these verified codes.
-- Preserve existing IDs and grants. No role or user assignments.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, candidate.module, candidate.name, NOW(), NOW()
FROM (
    SELECT 'rewards.view' AS code, 'Xem khen thưởng' AS name, 'rewards' AS module
    UNION ALL SELECT 'rewards.create', 'Thêm khen thưởng', 'rewards'
    UNION ALL SELECT 'rewards.edit', 'Sửa khen thưởng', 'rewards'
    UNION ALL SELECT 'rewards.delete', 'Xóa mềm khen thưởng', 'rewards'
    UNION ALL SELECT 'disciplines.view', 'Xem kỷ luật', 'disciplines'
    UNION ALL SELECT 'disciplines.create', 'Thêm kỷ luật', 'disciplines'
    UNION ALL SELECT 'disciplines.edit', 'Sửa kỷ luật', 'disciplines'
    UNION ALL SELECT 'disciplines.delete', 'Xóa mềm kỷ luật', 'disciplines'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
