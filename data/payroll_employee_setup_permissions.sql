-- Phase 01. Đăng ký mã quyền sau khi duyệt môi trường. Không gán role hoặc quyền người dùng.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'payroll_groups', p.name, NOW(), NOW()
FROM (
    SELECT 'payroll_groups.view' AS code, 'Xem nhóm lương' AS name
    UNION ALL SELECT 'payroll_groups.create', 'Thêm nhóm lương'
    UNION ALL SELECT 'payroll_groups.edit', 'Sửa nhóm lương'
    UNION ALL SELECT 'payroll_groups.delete', 'Xóa nhóm lương'
    UNION ALL SELECT 'payroll_groups.export', 'Xuất Excel nhóm lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'sal_grades', p.name, NOW(), NOW()
FROM (
    SELECT 'sal_grades.view' AS code, 'Xem phương thức lương nhân viên' AS name
    UNION ALL SELECT 'sal_grades.create', 'Thêm phương thức lương nhân viên'
    UNION ALL SELECT 'sal_grades.edit', 'Sửa phương thức lương nhân viên'
    UNION ALL SELECT 'sal_grades.delete', 'Xóa phương thức lương nhân viên'
    UNION ALL SELECT 'sal_grades.export', 'Xuất Excel phương thức lương nhân viên'
    UNION ALL SELECT 'sal_grades.scope_all', 'Phạm vi toàn công ty cho phương thức lương nhân viên'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'basic_salaries', p.name, NOW(), NOW()
FROM (
    SELECT 'basic_salaries.view' AS code, 'Xem mức lương cơ bản' AS name
    UNION ALL SELECT 'basic_salaries.create', 'Thêm mức lương cơ bản'
    UNION ALL SELECT 'basic_salaries.edit', 'Sửa mức lương cơ bản'
    UNION ALL SELECT 'basic_salaries.delete', 'Xóa mức lương cơ bản'
    UNION ALL SELECT 'basic_salaries.export', 'Xuất Excel mức lương cơ bản'
    UNION ALL SELECT 'basic_salaries.scope_all', 'Phạm vi toàn công ty cho mức lương cơ bản'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'insurance_salaries', p.name, NOW(), NOW()
FROM (
    SELECT 'insurance_salaries.view' AS code, 'Xem mức lương bảo hiểm' AS name
    UNION ALL SELECT 'insurance_salaries.create', 'Thêm mức lương bảo hiểm'
    UNION ALL SELECT 'insurance_salaries.edit', 'Sửa mức lương bảo hiểm'
    UNION ALL SELECT 'insurance_salaries.delete', 'Xóa mức lương bảo hiểm'
    UNION ALL SELECT 'insurance_salaries.export', 'Xuất Excel mức lương bảo hiểm'
    UNION ALL SELECT 'insurance_salaries.scope_all', 'Phạm vi toàn công ty cho mức lương bảo hiểm'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
