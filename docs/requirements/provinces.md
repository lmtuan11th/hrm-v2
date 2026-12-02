# Provinces

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Employees, OrgStructures và OptionService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [provinces](../migration/database-schema-evidence.md#provinces). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Countries` foreignKey `country_id` L51<br>hasMany `Districts` foreignKey `province_id` L54.

| Field | Validator trong Table |
| --- | --- |
| `country_id` | integer L68, allowEmptyString L69 |
| `region_id` | integer L72, allowEmptyString L73 |
| `code` | scalar L76, maxLength L77, allowEmptyString L78 |
| `ins_code` | scalar L81, maxLength L82, allowEmptyString L83 |
| `tax_code` | scalar L86, maxLength L87, allowEmptyString L88 |
| `map_code` | scalar L91, maxLength L92, allowEmptyString L93 |
| `name` | scalar L96, maxLength L97, allowEmptyString L98 |
| `description` | scalar L101, maxLength L102, allowEmptyString L103 |
| `order_no` | integer L106, allowEmptyString L107 |
| `created_by` | integer L110, allowEmptyString L111 |
| `modified_by` | integer L114, allowEmptyString L115 |
| `is_deleted` | boolean L118, notEmptyString L119 |

Nguồn [src/Model/Table/ProvincesTable.php](../../../hrm/src/Model/Table/ProvincesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/ProvincesTable.php:133](../../../hrm/src/Model/Table/ProvincesTable.php#L133).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/ProvincesTableTest.php](../../../hrm/tests/TestCase/Model/Table/ProvincesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/ProvincesTable.php](../../../hrm/src/Model/Table/ProvincesTable.php) · [src/Model/Entity/Province.php](../../../hrm/src/Model/Entity/Province.php) · [tests/Fixture/ProvincesFixture.php](../../../hrm/tests/Fixture/ProvincesFixture.php)
