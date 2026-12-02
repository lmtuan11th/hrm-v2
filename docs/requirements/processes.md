# Processes

## Phạm vi

**NOT_IMPLEMENTED**. Consumer đã thấy gồm ORM/fixture, process_id trả null trong xử lý công. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [processes](../migration/database-schema-evidence.md#processes). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created`, `modified`, `created_by`, `modified_by`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Users` foreignKey `user_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `user_id` | nonNegativeInteger L64, allowEmptyString L65 |
| `code` | scalar L68, maxLength L69, allowEmptyString L70 |
| `process_type` | scalar L73, maxLength L74, allowEmptyString L75 |
| `process_name` | scalar L78, maxLength L79, allowEmptyString L80 |
| `process_content` | scalar L83, maxLength L84, allowEmptyString L85 |
| `process_percent` | decimal L88, allowEmptyString L89 |
| `sub_process_percent` | decimal L92, allowEmptyString L93 |
| `process_result` | scalar L96, maxLength L97, allowEmptyString L98 |
| `process_error` | scalar L101, maxLength L102, allowEmptyString L103 |
| `time_start` | dateTime L106, allowEmptyDateTime L107 |
| `time_end` | dateTime L110, allowEmptyDateTime L111 |
| `status` | scalar L114, maxLength L115, allowEmptyString L116 |
| `description` | scalar L119, maxLength L120, allowEmptyString L121 |
| `created_by` | scalar L124, maxLength L125, allowEmptyString L126 |
| `modified_by` | scalar L129, maxLength L130, allowEmptyString L131 |
| `is_deleted` | boolean L134, allowEmptyString L135 |

Nguồn [src/Model/Table/ProcessesTable.php](../../../hrm/src/Model/Table/ProcessesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/ProcessesTable.php:149](../../../hrm/src/Model/Table/ProcessesTable.php#L149).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/ProcessesTableTest.php](../../../hrm/tests/TestCase/Model/Table/ProcessesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/ProcessesTable.php](../../../hrm/src/Model/Table/ProcessesTable.php) · [src/Model/Entity/Process.php](../../../hrm/src/Model/Entity/Process.php) · [tests/Fixture/ProcessesFixture.php](../../../hrm/tests/Fixture/ProcessesFixture.php)
