# PayrollGroups

## Phạm vi

**NOT_IMPLEMENTED**. Consumer đã thấy gồm Employees options. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [payroll_groups](../migration/database-schema-evidence.md#payroll_groups). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `Employees` foreignKey `payroll_group_id` L53<br>hasMany `JobTitles` foreignKey `payroll_group_id` L56<br>hasMany `Positions` foreignKey `payroll_group_id` L59<br>hasMany `WorkHistories` foreignKey `payroll_group_id` L62.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L76, maxLength L77, allowEmptyString L78 |
| `payroll_group_name` | scalar L81, maxLength L82, allowEmptyString L83 |
| `description` | scalar L86, maxLength L87, allowEmptyString L88 |
| `created_by` | scalar L91, maxLength L92, allowEmptyString L93 |
| `modified_by` | scalar L96, maxLength L97, allowEmptyString L98 |
| `is_deleted` | boolean L101, allowEmptyString L102 |

Nguồn [src/Model/Table/PayrollGroupsTable.php](../../../hrm/src/Model/Table/PayrollGroupsTable.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/PayrollGroupsTableTest.php](../../../hrm/tests/TestCase/Model/Table/PayrollGroupsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/PayrollGroupsTable.php](../../../hrm/src/Model/Table/PayrollGroupsTable.php) · [src/Model/Entity/PayrollGroup.php](../../../hrm/src/Model/Entity/PayrollGroup.php) · [tests/Fixture/PayrollGroupsFixture.php](../../../hrm/tests/Fixture/PayrollGroupsFixture.php)
