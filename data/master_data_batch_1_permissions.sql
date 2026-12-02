-- Phase 4.2. Đăng ký mã quyền Batch 1 còn thiếu trên schema hrm đã duyệt.
-- Đối chiếu catalog trước khi áp dụng. Giữ nguyên ID, metadata và grant hiện có.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, candidate.module, candidate.name, NOW(), NOW()
FROM (
    SELECT 'religions.view' AS code, 'Xem tôn giáo' AS name, 'religions' AS module
    UNION ALL SELECT 'religions.create', 'Thêm tôn giáo', 'religions'
    UNION ALL SELECT 'religions.edit', 'Sửa tôn giáo', 'religions'
    UNION ALL SELECT 'religions.delete', 'Xóa mềm tôn giáo', 'religions'
    UNION ALL SELECT 'educations.view', 'Xem trình độ học vấn', 'educations'
    UNION ALL SELECT 'educations.create', 'Thêm trình độ học vấn', 'educations'
    UNION ALL SELECT 'educations.edit', 'Sửa trình độ học vấn', 'educations'
    UNION ALL SELECT 'educations.delete', 'Xóa mềm trình độ học vấn', 'educations'
    UNION ALL SELECT 'graduations.view', 'Xem trình độ tốt nghiệp', 'graduations'
    UNION ALL SELECT 'graduations.create', 'Thêm trình độ tốt nghiệp', 'graduations'
    UNION ALL SELECT 'graduations.edit', 'Sửa trình độ tốt nghiệp', 'graduations'
    UNION ALL SELECT 'graduations.delete', 'Xóa mềm trình độ tốt nghiệp', 'graduations'
    UNION ALL SELECT 'labor_types.view', 'Xem loại lao động', 'labor_types'
    UNION ALL SELECT 'labor_types.create', 'Thêm loại lao động', 'labor_types'
    UNION ALL SELECT 'labor_types.edit', 'Sửa loại lao động', 'labor_types'
    UNION ALL SELECT 'labor_types.delete', 'Xóa mềm loại lao động', 'labor_types'
    UNION ALL SELECT 'labor_forms.view', 'Xem hình thức lao động', 'labor_forms'
    UNION ALL SELECT 'labor_forms.create', 'Thêm hình thức lao động', 'labor_forms'
    UNION ALL SELECT 'labor_forms.edit', 'Sửa hình thức lao động', 'labor_forms'
    UNION ALL SELECT 'labor_forms.delete', 'Xóa mềm hình thức lao động', 'labor_forms'
    UNION ALL SELECT 'reason_resigns.view', 'Xem lý do nghỉ việc', 'reason_resigns'
    UNION ALL SELECT 'reason_resigns.create', 'Thêm lý do nghỉ việc', 'reason_resigns'
    UNION ALL SELECT 'reason_resigns.edit', 'Sửa lý do nghỉ việc', 'reason_resigns'
    UNION ALL SELECT 'reason_resigns.delete', 'Xóa mềm lý do nghỉ việc', 'reason_resigns'
    UNION ALL SELECT 'employee_levels.view', 'Xem cấp bậc nhân viên', 'employee_levels'
    UNION ALL SELECT 'employee_levels.create', 'Thêm cấp bậc nhân viên', 'employee_levels'
    UNION ALL SELECT 'employee_levels.edit', 'Sửa cấp bậc nhân viên', 'employee_levels'
    UNION ALL SELECT 'employee_levels.delete', 'Xóa mềm cấp bậc nhân viên', 'employee_levels'
    UNION ALL SELECT 'employee_groups.view', 'Xem nhóm nhân viên', 'employee_groups'
    UNION ALL SELECT 'employee_groups.create', 'Thêm nhóm nhân viên', 'employee_groups'
    UNION ALL SELECT 'employee_groups.edit', 'Sửa nhóm nhân viên', 'employee_groups'
    UNION ALL SELECT 'employee_groups.delete', 'Xóa mềm nhóm nhân viên', 'employee_groups'
    UNION ALL SELECT 'employee_types.view', 'Xem loại nhân viên', 'employee_types'
    UNION ALL SELECT 'employee_types.create', 'Thêm loại nhân viên', 'employee_types'
    UNION ALL SELECT 'employee_types.edit', 'Sửa loại nhân viên', 'employee_types'
    UNION ALL SELECT 'employee_types.delete', 'Xóa mềm loại nhân viên', 'employee_types'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
