-- ESS 03. Chỉ đăng ký quyền còn thiếu. Cấp quyền cho tài khoản pilot riêng.
INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'portal.work_schedule.view', 'Lịch làm việc', 'portal', 'Xem lịch làm việc của nhân viên đang đăng nhập', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'portal.work_schedule.view');

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'portal.attendance_logs.view', 'Giờ vào ra', 'portal', 'Xem giờ vào ra của nhân viên đang đăng nhập', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'portal.attendance_logs.view');

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'portal.attendance.view', 'Bảng công', 'portal', 'Xem bảng công của nhân viên đang đăng nhập', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'portal.attendance.view');

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'portal.duties.view', 'Lịch trực', 'portal', 'Xem lịch trực của nhân viên đang đăng nhập', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'portal.duties.view');

INSERT INTO permissions (code, name, module, description, created, modified)
SELECT 'portal.overtime.view', 'Lịch sử tăng ca', 'portal', 'Xem lịch sử tăng ca của nhân viên đang đăng nhập', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'portal.overtime.view');
