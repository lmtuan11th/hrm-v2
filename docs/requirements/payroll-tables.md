# PayrollTables

## Phạm vi

**NOT_IMPLEMENTED**. Consumer đã thấy gồm Employees options. Lookup được Employees sử dụng. Chưa có công thức và màn hình xử lý payroll. Phạm vi thuộc phase sau.

Lookup Employees, nghiệp vụ lương thuộc phase sau. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [payroll_tables](../migration/database-schema-evidence.md#payroll_tables). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `Employees` foreignKey `payroll_table_id` L52<br>hasMany `JobTitles` foreignKey `payroll_table_id` L55<br>hasMany `WorkHistories` foreignKey `payroll_table_id` L58.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L72, maxLength L73, allowEmptyString L74 |
| `payroll_table_name` | scalar L77, maxLength L78, allowEmptyString L79 |
| `export_id` | nonNegativeInteger L82, allowEmptyString L83 |
| `description` | scalar L86, maxLength L87, allowEmptyString L88 |
| `created_by` | scalar L91, maxLength L92, allowEmptyString L93 |
| `modified_by` | scalar L96, maxLength L97, allowEmptyString L98 |
| `is_deleted` | boolean L101, allowEmptyString L102 |

Nguồn [src/Model/Table/PayrollTablesTable.php](../../../hrm/src/Model/Table/PayrollTablesTable.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/PayrollTablesTable.php](../../../hrm/src/Model/Table/PayrollTablesTable.php) · [src/Model/Entity/PayrollTable.php](../../../hrm/src/Model/Entity/PayrollTable.php) · [tests/Fixture/PayrollTablesFixture.php](../../../hrm/tests/Fixture/PayrollTablesFixture.php)
