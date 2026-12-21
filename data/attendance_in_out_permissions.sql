-- Catalog only. Requires environment approval and backup. No role or user grants.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'reports', p.name, NOW(), NOW()
FROM (
    SELECT 'reports.attendance_in_out.view' AS code, 'Xem báo cáo giờ vào/ra toàn đơn vị' AS name
    UNION ALL SELECT 'reports.attendance_in_out.export', 'Xuất báo cáo giờ vào/ra toàn đơn vị'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = p.code);
