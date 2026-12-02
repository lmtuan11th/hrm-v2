# OvertimeTypes

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Overtimes, AttendanceLegacyEngine. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Nghiệp vụ](../business/overtime-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [overtime_types](../migration/database-schema-evidence.md#overtime_types). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L58, maxLength L59, allowEmptyString L60 |
| `overtime_type_name` | scalar L63, maxLength L64, allowEmptyString L65 |
| `overtime_type` | scalar L68, maxLength L69, allowEmptyString L70 |
| `overtime_rate` | decimal L73, allowEmptyString L74 |
| `payment_type` | scalar L77, maxLength L78, allowEmptyString L79 |
| `cash_rate` | decimal L82, allowEmptyString L83 |
| `compensatory_rate` | decimal L86, allowEmptyString L87 |
| `tax_rate` | decimal L90, allowEmptyString L91 |
| `description` | scalar L94, maxLength L95, allowEmptyString L96 |
| `created_by` | scalar L99, maxLength L100, allowEmptyString L101 |
| `modified_by` | scalar L104, maxLength L105, allowEmptyString L106 |
| `is_deleted` | boolean L109, notEmptyString L110 |

Nguồn [src/Model/Table/OvertimeTypesTable.php](../../../hrm/src/Model/Table/OvertimeTypesTable.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/OvertimeTypesTableTest.php](../../../hrm/tests/TestCase/Model/Table/OvertimeTypesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/OvertimeTypesTable.php](../../../hrm/src/Model/Table/OvertimeTypesTable.php) · [src/Model/Entity/OvertimeType.php](../../../hrm/src/Model/Entity/OvertimeType.php) · [tests/Fixture/OvertimeTypesFixture.php](../../../hrm/tests/Fixture/OvertimeTypesFixture.php)
