# Nationalities

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Employees, Candidates. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [nationalities](../migration/database-schema-evidence.md#nationalities). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `Employees` foreignKey `nationality_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66, add L67 |
| `nationality_name` | scalar L70, maxLength L71, allowEmptyString L72 |
| `order_number` | integer L75, allowEmptyString L76 |
| `description` | scalar L79, maxLength L80, allowEmptyString L81 |
| `created_by` | scalar L84, maxLength L85, allowEmptyString L86 |
| `modified_by` | scalar L89, maxLength L90, allowEmptyString L91 |
| `is_deleted` | boolean L94, notEmptyString L95 |

Nguồn [src/Model/Table/NationalitiesTable.php](../../../hrm/src/Model/Table/NationalitiesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/NationalitiesTable.php:109](../../../hrm/src/Model/Table/NationalitiesTable.php#L109).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/NationalitiesTableTest.php](../../../hrm/tests/TestCase/Model/Table/NationalitiesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/NationalitiesTable.php](../../../hrm/src/Model/Table/NationalitiesTable.php) · [src/Model/Entity/Nationality.php](../../../hrm/src/Model/Entity/Nationality.php) · [tests/Fixture/NationalitiesFixture.php](../../../hrm/tests/Fixture/NationalitiesFixture.php)
