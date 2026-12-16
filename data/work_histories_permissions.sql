-- Only after environment approval and backup. ADMIN uses PermissionService.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, 'work_histories', candidate.name, NOW(), NOW()
FROM (
    SELECT 'work_histories.view' AS code, 'Xem lịch sử công tác' AS name
    UNION ALL SELECT 'work_histories.create', 'Thêm lịch sử công tác'
    UNION ALL SELECT 'work_histories.edit', 'Sửa lịch sử công tác'
    UNION ALL SELECT 'work_histories.delete', 'Xóa mềm lịch sử công tác'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
