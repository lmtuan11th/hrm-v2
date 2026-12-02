# AttendanceLogs — Log thiết bị

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm WorkdayAnalysisService. Workday Analysis đọc theo employee_id/time_log. Chưa thấy writer thiết bị, lịch chạy, watermark, dedup hay màn hình quản trị.

Nguồn đọc cho Workday Analysis, chờ xác minh tích hợp thiết bị. [Nghiệp vụ](../business/workday-analysis.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [attendance_logs](../migration/database-schema-evidence.md#attendance_logs). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `employee_id` | nonNegativeInteger L69, allowEmptyString L70 |
| `card_code` | scalar L73, maxLength L74, allowEmptyString L75 |
| `machine_no` | scalar L78, maxLength L79, allowEmptyString L80 |
| `location` | scalar L83, maxLength L84, allowEmptyString L85 |
| `time_log` | dateTime L88, allowEmptyDateTime L89 |
| `log_type` | scalar L92, maxLength L93, allowEmptyString L94 |
| `status_type` | scalar L97, maxLength L98, allowEmptyString L99 |
| `miss_scan_reason_id` | nonNegativeInteger L102, allowEmptyString L103 |
| `description` | scalar L106, maxLength L107, allowEmptyString L108 |
| `created_by` | scalar L111, maxLength L112, allowEmptyString L113 |
| `modified_by` | scalar L116, maxLength L117, allowEmptyString L118 |
| `is_deleted` | boolean L121, allowEmptyString L122 |

Nguồn [src/Model/Table/AttendanceLogsTable.php](../../../hrm/src/Model/Table/AttendanceLogsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/AttendanceLogsTable.php:136](../../../hrm/src/Model/Table/AttendanceLogsTable.php#L136).

Service liên quan [src/Service/WorkdayAnalysisService.php](../../../hrm/src/Service/WorkdayAnalysisService.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/AttendanceLogsTableTest.php](../../../hrm/tests/TestCase/Model/Table/AttendanceLogsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/AttendanceLogsTable.php](../../../hrm/src/Model/Table/AttendanceLogsTable.php) · [src/Model/Entity/AttendanceLog.php](../../../hrm/src/Model/Entity/AttendanceLog.php) · [tests/Fixture/AttendanceLogsFixture.php](../../../hrm/tests/Fixture/AttendanceLogsFixture.php)
