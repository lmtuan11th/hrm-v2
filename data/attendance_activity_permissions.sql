-- Catalog only. Apply after environment approval and backup. No role or user grants.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'reports', p.name, NOW(), NOW()
FROM (
    SELECT 'reports.attendance_overtime.view' AS code, 'Xem báo cáo tăng ca toàn tổ chức' AS name
    UNION ALL SELECT 'reports.attendance_overtime.export' AS code, 'Xuất báo cáo tăng ca toàn tổ chức' AS name
    UNION ALL SELECT 'reports.attendance_leaves.view' AS code, 'Xem báo cáo nghỉ phép toàn tổ chức' AS name
    UNION ALL SELECT 'reports.attendance_leaves.export' AS code, 'Xuất báo cáo nghỉ phép toàn tổ chức' AS name
    UNION ALL SELECT 'reports.attendance_duties.view' AS code, 'Xem báo cáo trực và ra trực toàn tổ chức' AS name
    UNION ALL SELECT 'reports.attendance_duties.export' AS code, 'Xuất báo cáo trực và ra trực toàn tổ chức' AS name
) AS p
WHERE NOT EXISTS (SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = p.code);
