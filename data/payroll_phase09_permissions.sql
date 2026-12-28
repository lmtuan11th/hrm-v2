-- Đăng ký mã quyền còn thiếu. Không gán tài khoản hoặc vai trò.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, p.module, p.name, NOW(), NOW()
FROM (
    SELECT 'payroll_reports.summary_view' AS code, 'Xem báo cáo tổng hợp lương' AS name, 'payroll_reports' AS module
    UNION ALL SELECT 'payroll_reports.detail_view', 'Xem chi tiết lương nhân viên', 'payroll_reports'
    UNION ALL SELECT 'payroll_reports.insurance_view', 'Xem báo cáo bảo hiểm', 'payroll_reports'
    UNION ALL SELECT 'payroll_reports.tax_view', 'Xem báo cáo thuế TNCN', 'payroll_reports'
    UNION ALL SELECT 'payroll_reports.performance_view', 'Xem báo cáo lương thưởng theo kết quả', 'payroll_reports'
    UNION ALL SELECT 'payroll_reports.unlocked_view', 'Xem báo cáo lương chưa khóa', 'payroll_reports'
    UNION ALL SELECT 'payroll_reports.export', 'Xuất Excel báo cáo lương', 'payroll_reports'
    UNION ALL SELECT 'payslips.view', 'Xem phiếu lương nội bộ', 'payslips'
    UNION ALL SELECT 'payslips.preview', 'Xem trước phiếu lương chưa khóa', 'payslips'
    UNION ALL SELECT 'payslips.print', 'In và tải phiếu lương đã khóa', 'payslips'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
