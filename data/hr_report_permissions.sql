-- Chạy thủ công để đăng ký quyền. Phân quyền cho người dùng hoặc vai trò trong HRM.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'reports', p.name, NOW(), NOW()
FROM (
    SELECT 'reports.probation.view' AS code, 'Xem báo cáo thử việc' AS name
    UNION ALL
    SELECT 'reports.probation.export' AS code, 'Xuất Excel báo cáo thử việc' AS name
    UNION ALL
    SELECT 'reports.birthdays.view' AS code, 'Xem báo cáo sinh nhật' AS name
    UNION ALL
    SELECT 'reports.birthdays.export' AS code, 'Xuất Excel báo cáo sinh nhật' AS name
    UNION ALL
    SELECT 'reports.seniority.view' AS code, 'Xem báo cáo thâm niên' AS name
    UNION ALL
    SELECT 'reports.seniority.export' AS code, 'Xuất Excel báo cáo thâm niên' AS name
    UNION ALL
    SELECT 'reports.resignations.view' AS code, 'Xem báo cáo nghỉ việc' AS name
    UNION ALL
    SELECT 'reports.resignations.export' AS code, 'Xuất Excel báo cáo nghỉ việc' AS name
    UNION ALL
    SELECT 'reports.probation_contract_expiry.view' AS code, 'Xem báo cáo hợp đồng hết hạn thử việc' AS name
    UNION ALL
    SELECT 'reports.probation_contract_expiry.export' AS code, 'Xuất Excel báo cáo hợp đồng hết hạn thử việc' AS name
    UNION ALL
    SELECT 'reports.contract_expiry.view' AS code, 'Xem báo cáo hợp đồng hết hạn' AS name
    UNION ALL
    SELECT 'reports.contract_expiry.export' AS code, 'Xuất Excel báo cáo hợp đồng hết hạn' AS name
    UNION ALL
    SELECT 'reports.employee_movements.view' AS code, 'Xem báo cáo biến động nhân sự' AS name
    UNION ALL
    SELECT 'reports.employee_movements.export' AS code, 'Xuất Excel báo cáo biến động nhân sự' AS name
    UNION ALL
    SELECT 'reports.workforce_structure.view' AS code, 'Xem báo cáo cơ cấu nhân sự' AS name
    UNION ALL
    SELECT 'reports.workforce_structure.export' AS code, 'Xuất Excel báo cáo cơ cấu nhân sự' AS name
    UNION ALL
    SELECT 'reports.work_histories.view' AS code, 'Xem báo cáo quá trình công tác' AS name
    UNION ALL
    SELECT 'reports.work_histories.export' AS code, 'Xuất Excel báo cáo quá trình công tác' AS name
) AS p
WHERE NOT EXISTS (SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = p.code);
