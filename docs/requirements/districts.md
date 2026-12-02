# Districts

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Employees, OrgStructures và OptionService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [districts](../migration/database-schema-evidence.md#districts). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Provinces` foreignKey `province_id` L51<br>hasMany `Wards` foreignKey `district_id` L54.

| Field | Validator trong Table |
| --- | --- |
| `province_id` | integer L68, allowEmptyString L69 |
| `code` | scalar L72, maxLength L73, allowEmptyString L74 |
| `ins_code` | scalar L77, maxLength L78, allowEmptyString L79 |
| `tax_code` | scalar L82, maxLength L83, allowEmptyString L84 |
| `name` | scalar L87, maxLength L88, allowEmptyString L89 |
| `description` | scalar L92, maxLength L93, allowEmptyString L94 |
| `order_no` | integer L97, allowEmptyString L98 |
| `created_by` | integer L101, allowEmptyString L102 |
| `modified_by` | integer L105, allowEmptyString L106 |
| `is_deleted` | boolean L109, notEmptyString L110 |

Nguồn [src/Model/Table/DistrictsTable.php](../../../hrm/src/Model/Table/DistrictsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/DistrictsTable.php:124](../../../hrm/src/Model/Table/DistrictsTable.php#L124).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/DistrictsTableTest.php](../../../hrm/tests/TestCase/Model/Table/DistrictsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/DistrictsTable.php](../../../hrm/src/Model/Table/DistrictsTable.php) · [src/Model/Entity/District.php](../../../hrm/src/Model/Entity/District.php) · [tests/Fixture/DistrictsFixture.php](../../../hrm/tests/Fixture/DistrictsFixture.php)
