-- The eight V1 codes already exist in the reference snapshot.
-- Apply only if approved and the verified runtime catalog is missing codes.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, candidate.module, candidate.description, NOW(), NOW()
FROM (
    SELECT 'rosters.view' AS code, 'Xem lịch làm việc nhân viên' AS name, 'rosters' AS module, 'Xem và tìm kiếm lịch làm việc của nhân viên' AS description
    UNION ALL SELECT 'rosters.create', 'Thêm lịch làm việc nhân viên', 'rosters', 'Phân ca và tạo lịch làm việc cho nhân viên'
    UNION ALL SELECT 'rosters.edit', 'Sửa lịch làm việc nhân viên', 'rosters', 'Cập nhật lịch làm việc và thay đổi ca của nhân viên'
    UNION ALL SELECT 'rosters.delete', 'Xóa lịch làm việc nhân viên', 'rosters', 'Xóa mềm lịch làm việc nhân viên'
    UNION ALL SELECT 'org_rosters.view', 'Xem lịch làm việc đơn vị', 'org_rosters', 'Xem lịch làm việc theo đơn vị tổ chức'
    UNION ALL SELECT 'org_rosters.create', 'Thêm lịch làm việc đơn vị', 'org_rosters', 'Thiết lập lịch làm việc và ca luân phiên cho đơn vị'
    UNION ALL SELECT 'org_rosters.edit', 'Sửa lịch làm việc đơn vị', 'org_rosters', 'Cập nhật lịch làm việc và cấu hình ca của đơn vị'
    UNION ALL SELECT 'org_rosters.delete', 'Xóa lịch làm việc đơn vị', 'org_rosters', 'Xóa mềm lịch làm việc đơn vị'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
