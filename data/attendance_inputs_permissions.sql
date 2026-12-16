-- Catalog only. Review and back up the target environment before applying.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, candidate.module, candidate.name, NOW(), NOW()
FROM (
    SELECT 'pregnancies.view' AS code, 'Xem thai kỳ' AS name, 'pregnancies' AS module
    UNION ALL SELECT 'pregnancies.create', 'Thêm thai kỳ', 'pregnancies'
    UNION ALL SELECT 'pregnancies.edit', 'Sửa thai kỳ', 'pregnancies'
    UNION ALL SELECT 'pregnancies.delete', 'Xóa mềm thai kỳ', 'pregnancies'
    UNION ALL SELECT 'maternities.view', 'Xem thai sản', 'maternities'
    UNION ALL SELECT 'maternities.create', 'Thêm thai sản', 'maternities'
    UNION ALL SELECT 'maternities.edit', 'Sửa thai sản', 'maternities'
    UNION ALL SELECT 'maternities.delete', 'Xóa mềm thai sản', 'maternities'
    UNION ALL SELECT 'business_trips.view', 'Xem công tác', 'business_trips'
    UNION ALL SELECT 'business_trips.create', 'Thêm công tác', 'business_trips'
    UNION ALL SELECT 'business_trips.edit', 'Sửa công tác', 'business_trips'
    UNION ALL SELECT 'business_trips.delete', 'Xóa mềm công tác', 'business_trips'
    UNION ALL SELECT 'business_trips.approve', 'Duyệt công tác', 'business_trips'
    UNION ALL SELECT 'holidays.view', 'Xem ngày lễ, ngày nghỉ', 'holidays'
    UNION ALL SELECT 'holidays.create', 'Thêm ngày lễ, ngày nghỉ', 'holidays'
    UNION ALL SELECT 'holidays.edit', 'Sửa ngày lễ, ngày nghỉ', 'holidays'
    UNION ALL SELECT 'holidays.delete', 'Xóa mềm ngày lễ, ngày nghỉ', 'holidays'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
