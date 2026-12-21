-- Catalog only. Requires environment approval and backup. No role or user grants.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'reports', p.name, NOW(), NOW()
FROM (
    SELECT 'reports.attendance_late_early.view' AS code, 'Xem báo cáo đi trễ, về sớm toàn đơn vị' AS name
    UNION ALL SELECT 'reports.attendance_late_early.export', 'Xuất báo cáo đi trễ, về sớm toàn đơn vị'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = p.code);
