# UserRoles

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Users, Roles và PermissionService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [user_roles](../migration/database-schema-evidence.md#user_roles). DDL có trong repo. Cần đối chiếu cấu hình database thật.
- **Audit và cờ lưu trữ** `created`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Users` foreignKey `user_id`, joinType `INNER` L51<br>belongsTo `Roles` foreignKey `role_id`, joinType `INNER` L55.

RulesChecker hoặc rules khai báo tại [src/Model/Table/UserRolesTable.php:70](../../../hrm/src/Model/Table/UserRolesTable.php#L70) · [src/Model/Table/UserRolesTable.php:71](../../../hrm/src/Model/Table/UserRolesTable.php#L71).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/UserRolesTableTest.php](../../../hrm/tests/TestCase/Model/Table/UserRolesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/UserRolesTable.php](../../../hrm/src/Model/Table/UserRolesTable.php) · [src/Model/Entity/UserRole.php](../../../hrm/src/Model/Entity/UserRole.php) · [tests/Fixture/UserRolesFixture.php](../../../hrm/tests/Fixture/UserRolesFixture.php)
