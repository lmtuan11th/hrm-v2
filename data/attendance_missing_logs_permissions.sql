-- Catalog only. Requires environment approval and backup. No role or user grants.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'reports', p.name, NOW(), NOW()
FROM (
    SELECT 'reports.attendance_missing_logs.view' AS code, 'Xem báo cáo thiếu chấm công toàn đơn vị' AS name
    UNION ALL SELECT 'reports.attendance_missing_logs.export', 'Xuất báo cáo thiếu chấm công toàn đơn vị'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = p.code);
