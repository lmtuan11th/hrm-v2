# RolePermissions

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Roles, Permissions và PermissionService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [role_permissions](../migration/database-schema-evidence.md#role_permissions). DDL có trong repo. Cần đối chiếu cấu hình database thật.
- **Audit và cờ lưu trữ** `created`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Roles` foreignKey `role_id`, joinType `INNER` L51<br>belongsTo `Permissions` foreignKey `permission_id`, joinType `INNER` L55.

RulesChecker hoặc rules khai báo tại [src/Model/Table/RolePermissionsTable.php:70](../../../hrm/src/Model/Table/RolePermissionsTable.php#L70) · [src/Model/Table/RolePermissionsTable.php:71](../../../hrm/src/Model/Table/RolePermissionsTable.php#L71).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/RolePermissionsTableTest.php](../../../hrm/tests/TestCase/Model/Table/RolePermissionsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/RolePermissionsTable.php](../../../hrm/src/Model/Table/RolePermissionsTable.php) · [src/Model/Entity/RolePermission.php](../../../hrm/src/Model/Entity/RolePermission.php) · [tests/Fixture/RolePermissionsFixture.php](../../../hrm/tests/Fixture/RolePermissionsFixture.php)
