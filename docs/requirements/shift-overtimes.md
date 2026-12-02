# ShiftOvertimes

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Shifts ORM. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [shift_overtimes](../migration/database-schema-evidence.md#shift_overtimes). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Shifts` foreignKey `shift_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `shift_id` | integer L64, allowEmptyString L65 |
| `code` | scalar L68, maxLength L69, allowEmptyString L70 |
| `shift_overtime_name` | scalar L73, maxLength L74, allowEmptyString L75 |
| `description` | scalar L78, maxLength L79, allowEmptyString L80 |
| `created_by` | scalar L83, maxLength L84, allowEmptyString L85 |
| `modified_by` | scalar L88, maxLength L89, allowEmptyString L90 |
| `is_deleted` | boolean L93, notEmptyString L94 |

Nguồn [src/Model/Table/ShiftOvertimesTable.php](../../../hrm/src/Model/Table/ShiftOvertimesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/ShiftOvertimesTable.php:108](../../../hrm/src/Model/Table/ShiftOvertimesTable.php#L108).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/ShiftOvertimesTableTest.php](../../../hrm/tests/TestCase/Model/Table/ShiftOvertimesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/ShiftOvertimesTable.php](../../../hrm/src/Model/Table/ShiftOvertimesTable.php) · [src/Model/Entity/ShiftOvertime.php](../../../hrm/src/Model/Entity/ShiftOvertime.php) · [tests/Fixture/ShiftOvertimesFixture.php](../../../hrm/tests/Fixture/ShiftOvertimesFixture.php)
