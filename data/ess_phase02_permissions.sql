-- ESS 02. Đăng ký mã quyền còn thiếu. Cấp quyền pilot riêng qua Phân quyền.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'portal.profile.view', 'Xem hồ sơ cá nhân', 'portal', 'Xem hồ sơ của nhân viên đang đăng nhập', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'portal.profile.view');

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'portal.contracts.view', 'Xem hợp đồng và phụ lục', 'portal', 'Xem hợp đồng của nhân viên đang đăng nhập', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'portal.contracts.view');
