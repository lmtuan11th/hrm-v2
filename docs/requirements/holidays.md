# Holidays

## Phase 10 V2

**LOOKUP_ONLY**. Holidays là nguồn đọc; màn hình quản lý độc lập `NOT_APPLICABLE` trong Phase 10. Có Table/Entity và DDL `holidays` nhưng chưa tìm thấy Controller/Policy/menu quản lý nguồn. Reader V1 nhận ngày lễ có `holiday_date` lúc 00:00:00, không dùng `country_id` để lọc trong nhánh đã đối chiếu. Không tạo lịch lễ mới. [Field mapping](../migration/attendance-configuration-field-mapping.md) · [Báo cáo Phase 10](../migration/phase-10-attendance-configuration-review.md)


## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm WorkdayAnalysisService, AttendanceLegacyEngine. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [holidays](../migration/database-schema-evidence.md#holidays). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Countries` foreignKey `country_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `holiday_name` | scalar L69, maxLength L70, allowEmptyString L71 |
| `holiday_type` | scalar L74, maxLength L75, allowEmptyString L76 |
| `country_id` | nonNegativeInteger L79, allowEmptyString L80 |
| `holiday_date` | dateTime L83, allowEmptyDateTime L84 |
| `description` | scalar L87, maxLength L88, allowEmptyString L89 |
| `created_by` | scalar L92, maxLength L93, allowEmptyString L94 |
| `modified_by` | scalar L97, maxLength L98, allowEmptyString L99 |
| `is_deleted` | boolean L102, allowEmptyString L103 |

Nguồn [src/Model/Table/HolidaysTable.php](../../../hrm/src/Model/Table/HolidaysTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/HolidaysTable.php:117](../../../hrm/src/Model/Table/HolidaysTable.php#L117).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/HolidaysTableTest.php](../../../hrm/tests/TestCase/Model/Table/HolidaysTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/HolidaysTable.php](../../../hrm/src/Model/Table/HolidaysTable.php) · [src/Model/Entity/Holiday.php](../../../hrm/src/Model/Entity/Holiday.php) · [tests/Fixture/HolidaysFixture.php](../../../hrm/tests/Fixture/HolidaysFixture.php)
