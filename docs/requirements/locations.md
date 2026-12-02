# Locations

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Employees, OrgStructures. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [locations](../migration/database-schema-evidence.md#locations). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Countries` foreignKey `country_id` L56<br>belongsTo `Provinces` foreignKey `province_id` L59<br>belongsTo `Districts` foreignKey `district_id` L62<br>belongsTo `Wards` foreignKey `ward_id` L65<br>hasMany `Employees` foreignKey `location_id` L68<br>hasMany `OrgStructures` foreignKey `location_id` L71<br>hasMany `WorkHistories` foreignKey `location_id` L74.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L88, maxLength L89, allowEmptyString L90 |
| `location_name` | scalar L93, maxLength L94, allowEmptyString L95 |
| `region_type` | scalar L98, maxLength L99, allowEmptyString L100 |
| `country_id` | nonNegativeInteger L103, allowEmptyString L104 |
| `province_id` | nonNegativeInteger L107, allowEmptyString L108 |
| `district_id` | nonNegativeInteger L111, allowEmptyString L112 |
| `ward_id` | nonNegativeInteger L115, allowEmptyString L116 |
| `address` | scalar L119, maxLength L120, allowEmptyString L121 |
| `description` | scalar L124, maxLength L125, allowEmptyString L126 |
| `created_by` | scalar L129, maxLength L130, allowEmptyString L131 |
| `modified_by` | scalar L134, maxLength L135, allowEmptyString L136 |
| `is_deleted` | boolean L139, allowEmptyString L140 |

Nguồn [src/Model/Table/LocationsTable.php](../../../hrm/src/Model/Table/LocationsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/LocationsTable.php:154](../../../hrm/src/Model/Table/LocationsTable.php#L154) · [src/Model/Table/LocationsTable.php:155](../../../hrm/src/Model/Table/LocationsTable.php#L155) · [src/Model/Table/LocationsTable.php:156](../../../hrm/src/Model/Table/LocationsTable.php#L156) · [src/Model/Table/LocationsTable.php:157](../../../hrm/src/Model/Table/LocationsTable.php#L157).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/LocationsTableTest.php](../../../hrm/tests/TestCase/Model/Table/LocationsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/LocationsTable.php](../../../hrm/src/Model/Table/LocationsTable.php) · [src/Model/Entity/Location.php](../../../hrm/src/Model/Entity/Location.php) · [tests/Fixture/LocationsFixture.php](../../../hrm/tests/Fixture/LocationsFixture.php)
