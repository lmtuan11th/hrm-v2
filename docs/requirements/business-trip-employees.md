# BusinessTripEmployees

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm BusinessTrips ORM. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [business_trip_employees](../migration/database-schema-evidence.md#business_trip_employees). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `BusinessTrips` foreignKey `business_trip_id` L51<br>belongsTo `Employees` foreignKey `employee_id` L54.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L68, maxLength L69, allowEmptyString L70 |
| `business_trip_id` | nonNegativeInteger L73, allowEmptyString L74 |
| `employee_id` | nonNegativeInteger L77, allowEmptyString L78 |
| `is_required_visa` | boolean L81, allowEmptyString L82 |
| `date_issued` | dateTime L85, allowEmptyDateTime L86 |
| `date_expiry` | dateTime L89, allowEmptyDateTime L90 |
| `business_cost` | decimal L93, allowEmptyString L94 |
| `currency_id` | nonNegativeInteger L97, allowEmptyString L98 |
| `description` | scalar L101, maxLength L102, allowEmptyString L103 |
| `created_by` | scalar L106, maxLength L107, allowEmptyString L108 |
| `modified_by` | scalar L111, maxLength L112, allowEmptyString L113 |
| `is_deleted` | boolean L116, allowEmptyString L117 |

Nguồn [src/Model/Table/BusinessTripEmployeesTable.php](../../../hrm/src/Model/Table/BusinessTripEmployeesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/BusinessTripEmployeesTable.php:131](../../../hrm/src/Model/Table/BusinessTripEmployeesTable.php#L131) · [src/Model/Table/BusinessTripEmployeesTable.php:132](../../../hrm/src/Model/Table/BusinessTripEmployeesTable.php#L132).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/BusinessTripEmployeesTableTest.php](../../../hrm/tests/TestCase/Model/Table/BusinessTripEmployeesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/BusinessTripEmployeesTable.php](../../../hrm/src/Model/Table/BusinessTripEmployeesTable.php) · [src/Model/Entity/BusinessTripEmployee.php](../../../hrm/src/Model/Entity/BusinessTripEmployee.php) · [tests/Fixture/BusinessTripEmployeesFixture.php](../../../hrm/tests/Fixture/BusinessTripEmployeesFixture.php)
