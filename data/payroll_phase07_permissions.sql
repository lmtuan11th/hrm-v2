-- Phase 07. Đăng ký quyền còn thiếu, không gán vai trò.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT p.code, p.name, p.module, p.name, NOW(), NOW()
FROM (
    SELECT 'efficiencies.view' AS code, 'Xem cấu hình hiệu suất' AS name, 'efficiencies' AS module
    UNION ALL SELECT 'efficiencies.create' AS code, 'Thêm cấu hình hiệu suất' AS name, 'efficiencies' AS module
    UNION ALL SELECT 'efficiencies.edit' AS code, 'Sửa cấu hình hiệu suất' AS name, 'efficiencies' AS module
    UNION ALL SELECT 'efficiencies.delete' AS code, 'Xóa cấu hình hiệu suất' AS name, 'efficiencies' AS module
    UNION ALL SELECT 'product_bonus_rates.view' AS code, 'Xem đơn giá thưởng sản phẩm' AS name, 'product_bonus_rates' AS module
    UNION ALL SELECT 'product_bonus_rates.create' AS code, 'Thêm đơn giá thưởng sản phẩm' AS name, 'product_bonus_rates' AS module
    UNION ALL SELECT 'product_bonus_rates.edit' AS code, 'Sửa đơn giá thưởng sản phẩm' AS name, 'product_bonus_rates' AS module
    UNION ALL SELECT 'product_bonus_rates.delete' AS code, 'Xóa đơn giá thưởng sản phẩm' AS name, 'product_bonus_rates' AS module
    UNION ALL SELECT 'product_bonus_rates.scope_all' AS code, 'Toàn công ty đơn giá thưởng sản phẩm' AS name, 'product_bonus_rates' AS module
    UNION ALL SELECT 'product_personals.view' AS code, 'Xem sản lượng cá nhân' AS name, 'product_personals' AS module
    UNION ALL SELECT 'product_personals.create' AS code, 'Thêm sản lượng cá nhân' AS name, 'product_personals' AS module
    UNION ALL SELECT 'product_personals.edit' AS code, 'Sửa sản lượng cá nhân' AS name, 'product_personals' AS module
    UNION ALL SELECT 'product_personals.delete' AS code, 'Xóa sản lượng cá nhân' AS name, 'product_personals' AS module
    UNION ALL SELECT 'product_personals.scope_all' AS code, 'Toàn công ty sản lượng cá nhân' AS name, 'product_personals' AS module
    UNION ALL SELECT 'product_analyses.view', 'Xem phân tích sản lượng', 'product_analyses'
    UNION ALL SELECT 'product_analyses.scope_all', 'Toàn công ty phân tích sản lượng', 'product_analyses'
    UNION ALL SELECT 'product_analyses.preview', 'Xem trước phân tích sản lượng', 'product_analyses'
    UNION ALL SELECT 'product_analyses.calculate', 'Tính và lưu phân tích sản lượng', 'product_analyses'
    UNION ALL SELECT 'product_groups.view', 'Xem lương sản phẩm nhóm', 'product_groups'
    UNION ALL SELECT 'product_groups.scope_all', 'Toàn công ty lương sản phẩm nhóm', 'product_groups'
    UNION ALL SELECT 'product_groups.preview', 'Xem trước lương sản phẩm nhóm', 'product_groups'
    UNION ALL SELECT 'product_groups.calculate', 'Tính và lưu lương sản phẩm nhóm', 'product_groups'
    UNION ALL SELECT 'product_groups.create', 'Thêm lương sản phẩm nhóm', 'product_groups'
    UNION ALL SELECT 'product_groups.edit', 'Sửa lương sản phẩm nhóm', 'product_groups'
    UNION ALL SELECT 'product_groups.delete', 'Xóa lương sản phẩm nhóm', 'product_groups'
    UNION ALL SELECT 'payroll_bonuses.view', 'Xem bảng thưởng nhân viên', 'payroll_bonuses'
    UNION ALL SELECT 'payroll_bonuses.scope_all', 'Toàn công ty bảng thưởng nhân viên', 'payroll_bonuses'
    UNION ALL SELECT 'payroll_bonuses.preview', 'Xem trước bảng thưởng nhân viên', 'payroll_bonuses'
    UNION ALL SELECT 'payroll_bonuses.calculate', 'Tính và lưu bảng thưởng nhân viên', 'payroll_bonuses'
) AS p
WHERE NOT EXISTS (SELECT 1 FROM permissions AS existing WHERE existing.code = p.code);
