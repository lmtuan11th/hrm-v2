-- Catalog only. Approval and backup required. Both grants are organization-wide.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'reports', p.name, NOW(), NOW()
FROM (
    SELECT 'reports.attendance_timesheet.view' AS code, 'Xem bảng chấm công toàn đơn vị' AS name
    UNION ALL SELECT 'reports.attendance_timesheet.export', 'Xuất bảng chấm công toàn đơn vị'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = p.code);
