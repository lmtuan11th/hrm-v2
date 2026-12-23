-- Phase Payroll 01. Register catalog permissions after environment approval. No role grants.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'payroll_tables', p.name, NOW(), NOW()
FROM (
    SELECT 'payroll_tables.view' AS code, 'Xem bảng lương' AS name
    UNION ALL SELECT 'payroll_tables.create', 'Thêm bảng lương'
    UNION ALL SELECT 'payroll_tables.edit', 'Sửa bảng lương'
    UNION ALL SELECT 'payroll_tables.delete', 'Xóa bảng lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'sal_grade_types', p.name, NOW(), NOW()
FROM (
    SELECT 'sal_grade_types.view' AS code, 'Xem phương thức tính lương' AS name
    UNION ALL SELECT 'sal_grade_types.create', 'Thêm phương thức tính lương'
    UNION ALL SELECT 'sal_grade_types.edit', 'Sửa phương thức tính lương'
    UNION ALL SELECT 'sal_grade_types.delete', 'Xóa phương thức tính lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'salary_ranks', p.name, NOW(), NOW()
FROM (
    SELECT 'salary_ranks.view' AS code, 'Xem ngạch lương' AS name
    UNION ALL SELECT 'salary_ranks.create', 'Thêm ngạch lương'
    UNION ALL SELECT 'salary_ranks.edit', 'Sửa ngạch lương'
    UNION ALL SELECT 'salary_ranks.delete', 'Xóa ngạch lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'salary_rank_details', p.name, NOW(), NOW()
FROM (
    SELECT 'salary_rank_details.view' AS code, 'Xem chi tiết ngạch lương' AS name
    UNION ALL SELECT 'salary_rank_details.create', 'Thêm chi tiết ngạch lương'
    UNION ALL SELECT 'salary_rank_details.edit', 'Sửa chi tiết ngạch lương'
    UNION ALL SELECT 'salary_rank_details.delete', 'Xóa chi tiết ngạch lương'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'usual_allowances', p.name, NOW(), NOW()
FROM (
    SELECT 'usual_allowances.view' AS code, 'Xem phụ cấp thường xuyên' AS name
    UNION ALL SELECT 'usual_allowances.create', 'Thêm phụ cấp thường xuyên'
    UNION ALL SELECT 'usual_allowances.edit', 'Sửa phụ cấp thường xuyên'
    UNION ALL SELECT 'usual_allowances.delete', 'Xóa phụ cấp thường xuyên'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'unusual_allowances', p.name, NOW(), NOW()
FROM (
    SELECT 'unusual_allowances.view' AS code, 'Xem phụ cấp không thường xuyên' AS name
    UNION ALL SELECT 'unusual_allowances.create', 'Thêm phụ cấp không thường xuyên'
    UNION ALL SELECT 'unusual_allowances.edit', 'Sửa phụ cấp không thường xuyên'
    UNION ALL SELECT 'unusual_allowances.delete', 'Xóa phụ cấp không thường xuyên'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'product_group_types', p.name, NOW(), NOW()
FROM (
    SELECT 'product_group_types.view' AS code, 'Xem loại nhóm sản phẩm' AS name
    UNION ALL SELECT 'product_group_types.create', 'Thêm loại nhóm sản phẩm'
    UNION ALL SELECT 'product_group_types.edit', 'Sửa loại nhóm sản phẩm'
    UNION ALL SELECT 'product_group_types.delete', 'Xóa loại nhóm sản phẩm'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'products', p.name, NOW(), NOW()
FROM (
    SELECT 'products.view' AS code, 'Xem sản phẩm' AS name
    UNION ALL SELECT 'products.create', 'Thêm sản phẩm'
    UNION ALL SELECT 'products.edit', 'Sửa sản phẩm'
    UNION ALL SELECT 'products.delete', 'Xóa sản phẩm'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, 'procedures', p.name, NOW(), NOW()
FROM (
    SELECT 'procedures.view' AS code, 'Xem đơn giá sản phẩm/công đoạn' AS name
    UNION ALL SELECT 'procedures.create', 'Thêm đơn giá sản phẩm/công đoạn'
    UNION ALL SELECT 'procedures.edit', 'Sửa đơn giá sản phẩm/công đoạn'
    UNION ALL SELECT 'procedures.delete', 'Xóa đơn giá sản phẩm/công đoạn'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
