# Wards

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Employees, OrgStructures và OptionService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [wards](../migration/database-schema-evidence.md#wards). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Districts` foreignKey `district_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `district_id` | integer L64, allowEmptyString L65 |
| `code` | scalar L68, maxLength L69, allowEmptyString L70 |
| `ins_code` | scalar L73, maxLength L74, allowEmptyString L75 |
| `tax_code` | scalar L78, maxLength L79, allowEmptyString L80 |
| `name` | scalar L83, maxLength L84, allowEmptyString L85 |
| `description` | scalar L88, maxLength L89, allowEmptyString L90 |
| `full_address` | scalar L93, maxLength L94, allowEmptyString L95 |
| `order_no` | integer L98, allowEmptyString L99 |
| `created_by` | integer L102, allowEmptyString L103 |
| `modified_by` | integer L106, allowEmptyString L107 |
| `is_deleted` | boolean L110, notEmptyString L111 |

Nguồn [src/Model/Table/WardsTable.php](../../../hrm/src/Model/Table/WardsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/WardsTable.php:125](../../../hrm/src/Model/Table/WardsTable.php#L125).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/WardsTableTest.php](../../../hrm/tests/TestCase/Model/Table/WardsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/WardsTable.php](../../../hrm/src/Model/Table/WardsTable.php) · [src/Model/Entity/Ward.php](../../../hrm/src/Model/Entity/Ward.php) · [tests/Fixture/WardsFixture.php](../../../hrm/tests/Fixture/WardsFixture.php)
