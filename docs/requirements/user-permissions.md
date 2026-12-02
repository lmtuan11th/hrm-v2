# UserPermissions — Quyền ghi đè theo tài khoản

## Phạm vi

**VERIFIED_FROM_SOURCE**. Consumer đã thấy gồm Permissions và PermissionService. Override Allow/Deny do Permissions quản lý. Table cấu hình PK ghép, DDL V1 chưa có. Bảo toàn override và hành vi kế thừa role khi xóa override.

Tích hợp override theo user ở Permissions. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [user_permissions](../migration/database-schema-evidence.md#user_permissions). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Users` foreignKey `user_id`, joinType `INNER` L51<br>belongsTo `Permissions` foreignKey `permission_id`, joinType `INNER` L55.

| Field | Validator trong Table |
| --- | --- |
| `is_allowed` | boolean L70, notEmptyString L71 |

Nguồn [src/Model/Table/UserPermissionsTable.php](../../../hrm/src/Model/Table/UserPermissionsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/UserPermissionsTable.php:85](../../../hrm/src/Model/Table/UserPermissionsTable.php#L85) · [src/Model/Table/UserPermissionsTable.php:86](../../../hrm/src/Model/Table/UserPermissionsTable.php#L86).

Service liên quan [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/UserPermissionsTableTest.php](../../../hrm/tests/TestCase/Model/Table/UserPermissionsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/UserPermissionsTable.php](../../../hrm/src/Model/Table/UserPermissionsTable.php) · [src/Model/Entity/UserPermission.php](../../../hrm/src/Model/Entity/UserPermission.php) · [tests/Fixture/UserPermissionsFixture.php](../../../hrm/tests/Fixture/UserPermissionsFixture.php)
