-- The V1 snapshot contains these codes. Apply only for gaps on an approved runtime.
-- Existing IDs and grants are preserved.
INSERT INTO hrm.permissions (code, name, module, description, created, modified)
SELECT candidate.code, candidate.name, candidate.module, candidate.name, NOW(), NOW()
FROM (
    SELECT 'contracts.view' AS code, 'Xem hợp đồng' AS name, 'contracts' AS module
    UNION ALL SELECT 'contracts.create', 'Thêm hợp đồng', 'contracts'
    UNION ALL SELECT 'contracts.edit', 'Sửa hợp đồng', 'contracts'
    UNION ALL SELECT 'contracts.delete', 'Xóa mềm hợp đồng', 'contracts'
    UNION ALL SELECT 'appendix_contracts.view', 'Xem phụ lục hợp đồng', 'appendix_contracts'
    UNION ALL SELECT 'appendix_contracts.create', 'Thêm phụ lục hợp đồng', 'appendix_contracts'
    UNION ALL SELECT 'appendix_contracts.edit', 'Sửa phụ lục hợp đồng', 'appendix_contracts'
    UNION ALL SELECT 'appendix_contracts.delete', 'Xóa mềm phụ lục hợp đồng', 'appendix_contracts'
) AS candidate
WHERE NOT EXISTS (
    SELECT 1 FROM hrm.permissions AS existing WHERE existing.code = candidate.code
);
