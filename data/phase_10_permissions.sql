-- Add only missing permission codes; preserve existing IDs and grants.
-- The snapshot has the 12 V1 codes for AttGradeTypes, AttGrades and Shifts.
-- The LeaveTypes group is new for the requested V2 screen.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, candidate.module, candidate.name, NOW(), NOW()
FROM (
    SELECT 'att_grade_types.view' AS code, 'Xem phương thức tính công' AS name, 'att_grade_types' AS module
    UNION ALL SELECT 'att_grade_types.create', 'Thêm phương thức tính công', 'att_grade_types'
    UNION ALL SELECT 'att_grade_types.edit', 'Sửa phương thức tính công', 'att_grade_types'
    UNION ALL SELECT 'att_grade_types.delete', 'Xóa phương thức tính công', 'att_grade_types'
    UNION ALL SELECT 'shifts.view', 'Xem ca làm việc', 'shifts'
    UNION ALL SELECT 'shifts.create', 'Thêm ca làm việc', 'shifts'
    UNION ALL SELECT 'shifts.edit', 'Sửa ca làm việc', 'shifts'
    UNION ALL SELECT 'shifts.delete', 'Xóa ca làm việc', 'shifts'
    UNION ALL SELECT 'att_grades.view', 'Xem phân công phương thức tính công', 'att_grades'
    UNION ALL SELECT 'att_grades.create', 'Thêm phân công phương thức tính công', 'att_grades'
    UNION ALL SELECT 'att_grades.edit', 'Sửa phân công phương thức tính công', 'att_grades'
    UNION ALL SELECT 'att_grades.delete', 'Xóa phân công phương thức tính công', 'att_grades'
    UNION ALL SELECT 'leave_types.view', 'Xem loại nghỉ phép', 'leave_types'
    UNION ALL SELECT 'leave_types.create', 'Thêm loại nghỉ phép', 'leave_types'
    UNION ALL SELECT 'leave_types.edit', 'Sửa loại nghỉ phép', 'leave_types'
    UNION ALL SELECT 'leave_types.delete', 'Xóa loại nghỉ phép', 'leave_types'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
