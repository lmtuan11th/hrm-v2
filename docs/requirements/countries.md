# Countries

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Employees địa chỉ và OptionService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [countries](../migration/database-schema-evidence.md#countries). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `Provinces` foreignKey `country_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `ins_code` | scalar L69, maxLength L70, allowEmptyString L71 |
| `tax_code` | scalar L74, maxLength L75, allowEmptyString L76 |
| `name` | scalar L79, maxLength L80, allowEmptyString L81 |
| `name_en` | scalar L84, maxLength L85, allowEmptyString L86 |
| `is_default` | boolean L89, notEmptyString L90 |
| `description` | scalar L93, maxLength L94, allowEmptyString L95 |
| `order_no` | integer L98, allowEmptyString L99 |
| `created_by` | integer L102, allowEmptyString L103 |
| `modified_by` | integer L106, allowEmptyString L107 |
| `is_deleted` | boolean L110, notEmptyString L111 |

Nguồn [src/Model/Table/CountriesTable.php](../../../hrm/src/Model/Table/CountriesTable.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/CountriesTableTest.php](../../../hrm/tests/TestCase/Model/Table/CountriesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/CountriesTable.php](../../../hrm/src/Model/Table/CountriesTable.php) · [src/Model/Entity/Country.php](../../../hrm/src/Model/Entity/Country.php) · [tests/Fixture/CountriesFixture.php](../../../hrm/tests/Fixture/CountriesFixture.php)
