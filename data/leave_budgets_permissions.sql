-- Apply catalog only after environment approval and backup. No user or role grants.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'leave_budgets', p.name, NOW(), NOW()
FROM (
    SELECT 'leave_budgets.view' AS code, 'Xem quỹ phép năm toàn tổ chức' AS name
    UNION ALL SELECT 'leave_budgets.analyse', 'Phân tích quỹ phép năm'
    UNION ALL SELECT 'leave_budgets.edit', 'Quản lý phép tồn và hạn dùng'
    UNION ALL SELECT 'leave_budgets.export', 'Xuất quỹ phép năm'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM hrm.permissions existing WHERE existing.code = p.code);
