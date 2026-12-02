# BusinessTrips

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Hai bước chấm công. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [business_trips](../migration/database-schema-evidence.md#business_trips). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L56<br>belongsTo `Countries` foreignKey `country_id` L59<br>belongsTo `Provinces` foreignKey `province_id` L62<br>belongsTo `Districts` foreignKey `district_id` L65<br>belongsTo `Wards` foreignKey `ward_id` L68<br>hasMany `BusinessTripCosts` foreignKey `business_trip_id` L71<br>hasMany `BusinessTripEmployees` foreignKey `business_trip_id` L74.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L88, maxLength L89, allowEmptyString L90 |
| `employee_id` | nonNegativeInteger L93, allowEmptyString L94 |
| `business_trip_name` | scalar L97, maxLength L98, allowEmptyString L99 |
| `business_type` | scalar L102, maxLength L103, allowEmptyString L104 |
| `proposed_by` | nonNegativeInteger L107, allowEmptyString L108 |
| `country_id` | nonNegativeInteger L111, allowEmptyString L112 |
| `province_id` | nonNegativeInteger L115, allowEmptyString L116 |
| `district_id` | nonNegativeInteger L119, allowEmptyString L120 |
| `ward_id` | nonNegativeInteger L123, allowEmptyString L124 |
| `address` | scalar L127, maxLength L128, allowEmptyString L129 |
| `inviter` | scalar L132, maxLength L133, allowEmptyString L134 |
| `date_from_plan` | dateTime L137, allowEmptyDateTime L138 |
| `date_end_plan` | dateTime L141, allowEmptyDateTime L142 |
| `date_start_actual` | dateTime L145, allowEmptyDateTime L146 |
| `date_end_actual` | dateTime L149, allowEmptyDateTime L150 |
| `total_business_cost` | decimal L153, allowEmptyString L154 |
| `currency_id` | nonNegativeInteger L157, allowEmptyString L158 |
| `is_required_visa` | boolean L161, allowEmptyString L162 |
| `date_issued` | dateTime L165, allowEmptyDateTime L166 |
| `date_expiry` | dateTime L169, allowEmptyDateTime L170 |
| `status` | scalar L173, maxLength L174, allowEmptyString L175 |
| `is_send_mail` | boolean L178, allowEmptyString L179 |
| `current_approve_by` | nonNegativeInteger L182, allowEmptyString L183 |
| `next_approve_by` | nonNegativeInteger L186, allowEmptyString L187 |
| `feedback_comment` | scalar L190, maxLength L191, allowEmptyString L192 |
| `reject_comment` | scalar L195, maxLength L196, allowEmptyString L197 |
| `description` | scalar L200, maxLength L201, allowEmptyString L202 |
| `created_by` | scalar L205, maxLength L206, allowEmptyString L207 |
| `modified_by` | scalar L210, maxLength L211, allowEmptyString L212 |
| `is_deleted` | boolean L215, allowEmptyString L216 |

Nguồn [src/Model/Table/BusinessTripsTable.php](../../../hrm/src/Model/Table/BusinessTripsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/BusinessTripsTable.php:230](../../../hrm/src/Model/Table/BusinessTripsTable.php#L230) · [src/Model/Table/BusinessTripsTable.php:231](../../../hrm/src/Model/Table/BusinessTripsTable.php#L231) · [src/Model/Table/BusinessTripsTable.php:232](../../../hrm/src/Model/Table/BusinessTripsTable.php#L232) · [src/Model/Table/BusinessTripsTable.php:233](../../../hrm/src/Model/Table/BusinessTripsTable.php#L233) · [src/Model/Table/BusinessTripsTable.php:234](../../../hrm/src/Model/Table/BusinessTripsTable.php#L234).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/BusinessTripsTableTest.php](../../../hrm/tests/TestCase/Model/Table/BusinessTripsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/BusinessTripsTable.php](../../../hrm/src/Model/Table/BusinessTripsTable.php) · [src/Model/Entity/BusinessTrip.php](../../../hrm/src/Model/Entity/BusinessTrip.php) · [tests/Fixture/BusinessTripsFixture.php](../../../hrm/tests/Fixture/BusinessTripsFixture.php)
