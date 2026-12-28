-- Phase 06. Chỉ đăng ký mã chưa có, không gán vai trò hay bật chính sách.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, p.module, p.name, NOW(), NOW()
FROM (
    SELECT 'payroll_policies.view' AS code, 'Xem chính sách bảo hiểm và thuế' AS name, 'payroll_policies' AS module
    UNION ALL SELECT 'payroll_policies.create' AS code, 'Thêm chính sách bảo hiểm và thuế' AS name, 'payroll_policies' AS module
    UNION ALL SELECT 'payroll_policies.edit' AS code, 'Sửa chính sách bảo hiểm và thuế' AS name, 'payroll_policies' AS module
    UNION ALL SELECT 'payroll_policies.delete' AS code, 'Xóa chính sách bảo hiểm và thuế' AS name, 'payroll_policies' AS module
    UNION ALL SELECT 'payroll_policies.confirm' AS code, 'Xác nhận chính sách bảo hiểm và thuế' AS name, 'payroll_policies' AS module
    UNION ALL SELECT 'payroll_employee_profiles.view' AS code, 'Xem hồ sơ bảo hiểm và thuế' AS name, 'payroll_employee_profiles' AS module
    UNION ALL SELECT 'payroll_employee_profiles.create' AS code, 'Thêm hồ sơ bảo hiểm và thuế' AS name, 'payroll_employee_profiles' AS module
    UNION ALL SELECT 'payroll_employee_profiles.edit' AS code, 'Sửa hồ sơ bảo hiểm và thuế' AS name, 'payroll_employee_profiles' AS module
    UNION ALL SELECT 'payroll_employee_profiles.delete' AS code, 'Xóa hồ sơ bảo hiểm và thuế' AS name, 'payroll_employee_profiles' AS module
    UNION ALL SELECT 'payroll_employee_profiles.confirm' AS code, 'Xác nhận hồ sơ bảo hiểm và thuế' AS name, 'payroll_employee_profiles' AS module
    UNION ALL SELECT 'payroll_employee_profiles.scope_all' AS code, 'Phạm vi toàn công ty hồ sơ bảo hiểm và thuế' AS name, 'payroll_employee_profiles' AS module
    UNION ALL SELECT 'payroll_dependents.view' AS code, 'Xem người phụ thuộc' AS name, 'payroll_dependents' AS module
    UNION ALL SELECT 'payroll_dependents.create' AS code, 'Thêm người phụ thuộc' AS name, 'payroll_dependents' AS module
    UNION ALL SELECT 'payroll_dependents.edit' AS code, 'Sửa người phụ thuộc' AS name, 'payroll_dependents' AS module
    UNION ALL SELECT 'payroll_dependents.delete' AS code, 'Xóa người phụ thuộc' AS name, 'payroll_dependents' AS module
    UNION ALL SELECT 'payroll_dependents.confirm' AS code, 'Xác nhận người phụ thuộc' AS name, 'payroll_dependents' AS module
    UNION ALL SELECT 'payroll_dependents.scope_all' AS code, 'Phạm vi toàn công ty người phụ thuộc' AS name, 'payroll_dependents' AS module
    UNION ALL SELECT 'payroll_period_confirmations.view' AS code, 'Xem xác nhận kỳ lương' AS name, 'payroll_period_confirmations' AS module
    UNION ALL SELECT 'payroll_period_confirmations.create' AS code, 'Thêm xác nhận kỳ lương' AS name, 'payroll_period_confirmations' AS module
    UNION ALL SELECT 'payroll_period_confirmations.edit' AS code, 'Sửa xác nhận kỳ lương' AS name, 'payroll_period_confirmations' AS module
    UNION ALL SELECT 'payroll_period_confirmations.delete' AS code, 'Xóa xác nhận kỳ lương' AS name, 'payroll_period_confirmations' AS module
    UNION ALL SELECT 'payroll_period_confirmations.confirm' AS code, 'Xác nhận xác nhận kỳ lương' AS name, 'payroll_period_confirmations' AS module
    UNION ALL SELECT 'payroll_period_confirmations.scope_all' AS code, 'Phạm vi toàn công ty xác nhận kỳ lương' AS name, 'payroll_period_confirmations' AS module
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
