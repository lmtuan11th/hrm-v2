# AttendanceItems — Chi tiết bảng công

## Phạm vi

**VERIFIED_FROM_SOURCE**. Consumer đã thấy gồm Attendances, AttendanceCalculationService, DutyCreditEngine. Chi tiết xem qua Attendances/view và ghi/xóa cùng header. Đối chiếu từng bucket và dữ liệu giờ khi chạy engine.

Grid đọc theo header, thao tác ghi nằm trong engine. [Nghiệp vụ](../business/attendance-calculation.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [attendance_items](../migration/database-schema-evidence.md#attendance_items). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Attendances` foreignKey `attendance_id` L51<br>belongsTo `Shifts` foreignKey `shift_id` L54.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L68, maxLength L69, allowEmptyString L70 |
| `attendance_id` | nonNegativeInteger L73, allowEmptyString L74 |
| `attendance_date` | dateTime L77, allowEmptyDateTime L78 |
| `workday_type` | scalar L81, maxLength L82, allowEmptyString L83 |
| `first_time_in` | dateTime L86, allowEmptyDateTime L87 |
| `last_time_out` | dateTime L90, allowEmptyDateTime L91 |
| `break_time_start` | dateTime L94, allowEmptyDateTime L95 |
| `break_time_end` | dateTime L98, allowEmptyDateTime L99 |
| `shift_id` | nonNegativeInteger L102, allowEmptyString L103 |
| `late_min` | decimal L106, allowEmptyString L107 |
| `early_min` | decimal L110, allowEmptyString L111 |
| `late_min_round` | decimal L114, allowEmptyString L115 |
| `early_min_round` | decimal L118, allowEmptyString L119 |
| `work_hours` | decimal L122, allowEmptyString L123 |
| `un_paid_leave_hours` | decimal L126, allowEmptyString L127 |
| `paid_leave_hours` | decimal L130, allowEmptyString L131 |
| `work_paid_hours` | decimal L134, allowEmptyString L135 |
| `night_shift_hours` | decimal L138, allowEmptyString L139 |
| `weekend_hours` | decimal L142, allowEmptyString L143 |
| `weekend_night_hours` | decimal L146, allowEmptyString L147 |
| `holiday_hours` | decimal L150, allowEmptyString L151 |
| `holiday_night_hours` | decimal L154, allowEmptyString L155 |
| `is_holiday` | boolean L158, allowEmptyString L159 |
| `late_early_count` | integer L162, allowEmptyString L163 |
| `leave_type_id1` | nonNegativeInteger L166, allowEmptyString L167 |
| `leave_type_id2` | nonNegativeInteger L170, allowEmptyString L171 |
| `leave_type_id3` | nonNegativeInteger L174, allowEmptyString L175 |
| `leave_hours1` | decimal L178, allowEmptyString L179 |
| `leave_hours2` | decimal L182, allowEmptyString L183 |
| `leave_hours3` | decimal L186, allowEmptyString L187 |
| `overtime_type_id1` | nonNegativeInteger L190, allowEmptyString L191 |
| `overtime_type_id2` | nonNegativeInteger L194, allowEmptyString L195 |
| `overtime_type_id3` | nonNegativeInteger L198, allowEmptyString L199 |
| `overtime_type_id4` | nonNegativeInteger L202, allowEmptyString L203 |
| `overtime_hours1` | decimal L206, allowEmptyString L207 |
| `overtime_hours2` | decimal L210, allowEmptyString L211 |
| `overtime_hours3` | decimal L214, allowEmptyString L215 |
| `overtime_hours4` | decimal L218, allowEmptyString L219 |
| `pregnancy_hours` | decimal L222, allowEmptyString L223 |
| `description` | scalar L226, maxLength L227, allowEmptyString L228 |
| `created_by` | scalar L231, maxLength L232, allowEmptyString L233 |
| `modified_by` | scalar L236, maxLength L237, allowEmptyString L238 |
| `is_deleted` | boolean L241, allowEmptyString L242 |

Nguồn [src/Model/Table/AttendanceItemsTable.php](../../../hrm/src/Model/Table/AttendanceItemsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/AttendanceItemsTable.php:256](../../../hrm/src/Model/Table/AttendanceItemsTable.php#L256) · [src/Model/Table/AttendanceItemsTable.php:257](../../../hrm/src/Model/Table/AttendanceItemsTable.php#L257).

Service liên quan [src/Service/AttendanceCalculationService.php](../../../hrm/src/Service/AttendanceCalculationService.php) · [src/Service/AttendanceLegacyEngine.php](../../../hrm/src/Service/AttendanceLegacyEngine.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/AttendanceItemsTableTest.php](../../../hrm/tests/TestCase/Model/Table/AttendanceItemsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/AttendanceItemsTable.php](../../../hrm/src/Model/Table/AttendanceItemsTable.php) · [src/Model/Entity/AttendanceItem.php](../../../hrm/src/Model/Entity/AttendanceItem.php) · [tests/Fixture/AttendanceItemsFixture.php](../../../hrm/tests/Fixture/AttendanceItemsFixture.php)
