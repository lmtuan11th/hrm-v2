-- Apply in an approved environment after reviewing existing catalog codes and backup.
-- The reference catalog already includes these codes. This patch only fills gaps.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, candidate.module, candidate.name, NOW(), NOW()
FROM (
    SELECT 'employee_qualifications.view' AS code, 'Xem trình độ chuyên môn' AS name, 'employee_qualifications' AS module
    UNION ALL SELECT 'employee_qualifications.create', 'Thêm trình độ chuyên môn', 'employee_qualifications'
    UNION ALL SELECT 'employee_qualifications.edit', 'Sửa trình độ chuyên môn', 'employee_qualifications'
    UNION ALL SELECT 'employee_qualifications.delete', 'Xóa mềm trình độ chuyên môn', 'employee_qualifications'
    UNION ALL SELECT 'employee_certificates.view', 'Xem chứng chỉ nhân viên', 'employee_certificates'
    UNION ALL SELECT 'employee_certificates.create', 'Thêm chứng chỉ nhân viên', 'employee_certificates'
    UNION ALL SELECT 'employee_certificates.edit', 'Sửa chứng chỉ nhân viên', 'employee_certificates'
    UNION ALL SELECT 'employee_certificates.delete', 'Xóa mềm chứng chỉ nhân viên', 'employee_certificates'
    UNION ALL SELECT 'employee_bank_accounts.view', 'Xem tài khoản ngân hàng', 'employee_bank_accounts'
    UNION ALL SELECT 'employee_bank_accounts.create', 'Thêm tài khoản ngân hàng', 'employee_bank_accounts'
    UNION ALL SELECT 'employee_bank_accounts.edit', 'Sửa tài khoản ngân hàng', 'employee_bank_accounts'
    UNION ALL SELECT 'employee_bank_accounts.delete', 'Xóa mềm tài khoản ngân hàng', 'employee_bank_accounts'
    UNION ALL SELECT 'employee_document_requests.view', 'Xem yêu cầu giấy tờ', 'employee_document_requests'
    UNION ALL SELECT 'employee_document_requests.create', 'Thêm yêu cầu giấy tờ', 'employee_document_requests'
    UNION ALL SELECT 'employee_document_requests.edit', 'Sửa yêu cầu giấy tờ', 'employee_document_requests'
    UNION ALL SELECT 'employee_document_requests.delete', 'Xóa mềm yêu cầu giấy tờ', 'employee_document_requests'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
