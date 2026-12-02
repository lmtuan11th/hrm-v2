# CostCenters

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Employees, WorkHistories. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [cost_centers](../migration/database-schema-evidence.md#cost_centers). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `Employees` foreignKey `cost_center_id` L52<br>hasMany `JobTitles` foreignKey `cost_center_id` L55<br>hasMany `WorkHistories` foreignKey `cost_center_id` L58.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L72, maxLength L73, allowEmptyString L74 |
| `cost_center_name` | scalar L77, maxLength L78, allowEmptyString L79 |
| `cost_center_group` | scalar L82, maxLength L83, allowEmptyString L84 |
| `description` | scalar L87, maxLength L88, allowEmptyString L89 |
| `created_by` | scalar L92, maxLength L93, allowEmptyString L94 |
| `modified_by` | scalar L97, maxLength L98, allowEmptyString L99 |
| `is_deleted` | boolean L102, notEmptyString L103 |

Nguồn [src/Model/Table/CostCentersTable.php](../../../hrm/src/Model/Table/CostCentersTable.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/CostCentersTableTest.php](../../../hrm/tests/TestCase/Model/Table/CostCentersTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/CostCentersTable.php](../../../hrm/src/Model/Table/CostCentersTable.php) · [src/Model/Entity/CostCenter.php](../../../hrm/src/Model/Entity/CostCenter.php) · [tests/Fixture/CostCentersFixture.php](../../../hrm/tests/Fixture/CostCentersFixture.php)
