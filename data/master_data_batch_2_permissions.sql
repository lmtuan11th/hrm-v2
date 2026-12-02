-- Phase 4.3. Review the target, backup and obtain approval before applying.
-- Register missing codes only. Preserve existing IDs and grants.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, candidate.module, candidate.name, NOW(), NOW()
FROM (
    SELECT 'job_titles.view' AS code, 'Xem chức danh công việc' AS name, 'job_titles' AS module
    UNION ALL SELECT 'job_titles.create', 'Thêm chức danh công việc', 'job_titles'
    UNION ALL SELECT 'job_titles.edit', 'Sửa chức danh công việc', 'job_titles'
    UNION ALL SELECT 'job_titles.delete', 'Xóa chức danh công việc', 'job_titles'
    UNION ALL SELECT 'positions.view', 'Xem vị trí công việc', 'positions'
    UNION ALL SELECT 'positions.create', 'Thêm vị trí công việc', 'positions'
    UNION ALL SELECT 'positions.edit', 'Sửa vị trí công việc', 'positions'
    UNION ALL SELECT 'positions.delete', 'Xóa vị trí công việc', 'positions'
    UNION ALL SELECT 'regions.view', 'Xem vùng', 'regions'
    UNION ALL SELECT 'regions.create', 'Thêm vùng', 'regions'
    UNION ALL SELECT 'regions.edit', 'Sửa vùng', 'regions'
    UNION ALL SELECT 'regions.delete', 'Xóa vùng', 'regions'
    UNION ALL SELECT 'reward_types.view', 'Xem loại khen thưởng', 'reward_types'
    UNION ALL SELECT 'reward_types.create', 'Thêm loại khen thưởng', 'reward_types'
    UNION ALL SELECT 'reward_types.edit', 'Sửa loại khen thưởng', 'reward_types'
    UNION ALL SELECT 'reward_types.delete', 'Xóa loại khen thưởng', 'reward_types'
    UNION ALL SELECT 'discipline_types.view', 'Xem loại kỷ luật', 'discipline_types'
    UNION ALL SELECT 'discipline_types.create', 'Thêm loại kỷ luật', 'discipline_types'
    UNION ALL SELECT 'discipline_types.edit', 'Sửa loại kỷ luật', 'discipline_types'
    UNION ALL SELECT 'discipline_types.delete', 'Xóa loại kỷ luật', 'discipline_types'
    UNION ALL SELECT 'fault_types.view', 'Xem loại vi phạm', 'fault_types'
    UNION ALL SELECT 'fault_types.create', 'Thêm loại vi phạm', 'fault_types'
    UNION ALL SELECT 'fault_types.edit', 'Sửa loại vi phạm', 'fault_types'
    UNION ALL SELECT 'fault_types.delete', 'Xóa loại vi phạm', 'fault_types'
    UNION ALL SELECT 'contract_types.view', 'Xem loại hợp đồng', 'contract_types'
    UNION ALL SELECT 'contract_types.create', 'Thêm loại hợp đồng', 'contract_types'
    UNION ALL SELECT 'contract_types.edit', 'Sửa loại hợp đồng', 'contract_types'
    UNION ALL SELECT 'contract_types.delete', 'Xóa loại hợp đồng', 'contract_types'
    UNION ALL SELECT 'app_contract_types.view', 'Xem loại phụ lục hợp đồng', 'app_contract_types'
    UNION ALL SELECT 'app_contract_types.create', 'Thêm loại phụ lục hợp đồng', 'app_contract_types'
    UNION ALL SELECT 'app_contract_types.edit', 'Sửa loại phụ lục hợp đồng', 'app_contract_types'
    UNION ALL SELECT 'app_contract_types.delete', 'Xóa loại phụ lục hợp đồng', 'app_contract_types'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1
    FROM hrm.permissions AS existing
    WHERE existing.code = candidate.code
);
