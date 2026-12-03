# LeaveTypes

## Phase 10 V2

**READY_FOR_MANUAL_ACCEPTANCE**. Màn hình V2 theo yêu cầu Phase 10 tại `/leave-types`, Modal độc lập. V1 có Table/Entity và consumer, không tìm thấy controller, menu quản trị hoặc quyền riêng cho module này. Mã/tên bắt buộc; DDL và validator nguồn không chứng minh unique code. Giữ mã nhóm và loại chứng từ dạng text. Hạn mức và tỷ lệ giữ DECIMAL của schema. Hai cờ mặc định 0, audit ID số INT UNSIGNED. Kiểm chặn xóa theo LeaveDays, cấu hình loại phương thức, Workdays và các slot phép bảng công còn hiệu lực. [Field mapping](../migration/attendance-configuration-field-mapping.md) · [Báo cáo Phase 10](../migration/phase-10-attendance-configuration-review.md)


## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm LeaveDays, AttGradeTypes và hai bước chấm công. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Nghiệp vụ](../business/leave-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [leave_types](../migration/database-schema-evidence.md#leave_types). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `LeaveDays` foreignKey `leave_type_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, requirePresence L66, notEmptyString L67 |
| `name` | scalar L70, maxLength L71, requirePresence L72, notEmptyString L73 |
| `leave_type` | scalar L76, maxLength L77, allowEmptyString L78 |
| `max_per_time` | decimal L81, allowEmptyString L82 |
| `max_per_year` | decimal L85, allowEmptyString L86 |
| `ins_doc_type` | scalar L89, maxLength L90, allowEmptyString L91 |
| `company_rate` | decimal L94, allowEmptyString L95 |
| `insurance_rate` | decimal L98, allowEmptyString L99 |
| `remove_holiday` | boolean L102, notEmptyString L103 |
| `is_not_show_portal` | boolean L106, notEmptyString L107 |
| `description` | scalar L110, maxLength L111, allowEmptyString L112 |
| `created_by` | nonNegativeInteger L115, allowEmptyString L116 |
| `modified_by` | nonNegativeInteger L119, allowEmptyString L120 |
| `is_deleted` | boolean L123, notEmptyString L124 |

Nguồn [src/Model/Table/LeaveTypesTable.php](../../../hrm/src/Model/Table/LeaveTypesTable.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/LeaveTypesTableTest.php](../../../hrm/tests/TestCase/Model/Table/LeaveTypesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/LeaveTypesTable.php](../../../hrm/src/Model/Table/LeaveTypesTable.php) · [src/Model/Entity/LeaveType.php](../../../hrm/src/Model/Entity/LeaveType.php) · [tests/Fixture/LeaveTypesFixture.php](../../../hrm/tests/Fixture/LeaveTypesFixture.php)
