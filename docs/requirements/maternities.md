# Maternities

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Hai bước chấm công. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [maternities](../migration/database-schema-evidence.md#maternities). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `employee_id` | nonNegativeInteger L69, allowEmptyString L70 |
| `date_start` | dateTime L73, allowEmptyDateTime L74 |
| `date_end` | dateTime L77, allowEmptyDateTime L78 |
| `date_end_real` | dateTime L81, allowEmptyDateTime L82 |
| `is_pregnant` | boolean L85, allowEmptyString L86 |
| `description` | scalar L89, maxLength L90, allowEmptyString L91 |
| `created_by` | scalar L94, maxLength L95, allowEmptyString L96 |
| `modified_by` | scalar L99, maxLength L100, allowEmptyString L101 |
| `is_deleted` | boolean L104, allowEmptyString L105 |

Nguồn [src/Model/Table/MaternitiesTable.php](../../../hrm/src/Model/Table/MaternitiesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/MaternitiesTable.php:119](../../../hrm/src/Model/Table/MaternitiesTable.php#L119).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/MaternitiesTableTest.php](../../../hrm/tests/TestCase/Model/Table/MaternitiesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/MaternitiesTable.php](../../../hrm/src/Model/Table/MaternitiesTable.php) · [src/Model/Entity/Maternity.php](../../../hrm/src/Model/Entity/Maternity.php) · [tests/Fixture/MaternitiesFixture.php](../../../hrm/tests/Fixture/MaternitiesFixture.php)
