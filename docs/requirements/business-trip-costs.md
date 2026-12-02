# BusinessTripCosts

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm BusinessTrips ORM. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [business_trip_costs](../migration/database-schema-evidence.md#business_trip_costs). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `BusinessTrips` foreignKey `business_trip_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `business_trip_id` | nonNegativeInteger L69, allowEmptyString L70 |
| `business_cost_id` | nonNegativeInteger L73, allowEmptyString L74 |
| `cost_submited` | decimal L77, allowEmptyString L78 |
| `cost_approved` | decimal L81, allowEmptyString L82 |
| `cost_payment` | decimal L85, allowEmptyString L86 |
| `currency_id` | nonNegativeInteger L89, allowEmptyString L90 |
| `description` | scalar L93, maxLength L94, allowEmptyString L95 |
| `created_by` | scalar L98, maxLength L99, allowEmptyString L100 |
| `modified_by` | scalar L103, maxLength L104, allowEmptyString L105 |
| `is_deleted` | boolean L108, allowEmptyString L109 |

Nguồn [src/Model/Table/BusinessTripCostsTable.php](../../../hrm/src/Model/Table/BusinessTripCostsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/BusinessTripCostsTable.php:123](../../../hrm/src/Model/Table/BusinessTripCostsTable.php#L123).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/BusinessTripCostsTableTest.php](../../../hrm/tests/TestCase/Model/Table/BusinessTripCostsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/BusinessTripCostsTable.php](../../../hrm/src/Model/Table/BusinessTripCostsTable.php) · [src/Model/Entity/BusinessTripCost.php](../../../hrm/src/Model/Entity/BusinessTripCost.php) · [tests/Fixture/BusinessTripCostsFixture.php](../../../hrm/tests/Fixture/BusinessTripCostsFixture.php)
