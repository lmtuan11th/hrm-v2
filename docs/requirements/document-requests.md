# DocumentRequests

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm EmployeeDocumentRequests. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [document_requests](../migration/database-schema-evidence.md#document_requests). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L58, maxLength L59, allowEmptyString L60 |
| `paper_type_name` | scalar L63, maxLength L64, allowEmptyString L65 |
| `order_number` | integer L68, allowEmptyString L69 |
| `description` | scalar L72, maxLength L73, allowEmptyString L74 |
| `created_by` | scalar L77, maxLength L78, allowEmptyString L79 |
| `modified_by` | scalar L82, maxLength L83, allowEmptyString L84 |
| `is_deleted` | boolean L87, allowEmptyString L88 |

Nguồn [src/Model/Table/DocumentRequestsTable.php](../../../hrm/src/Model/Table/DocumentRequestsTable.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/DocumentRequestsTableTest.php](../../../hrm/tests/TestCase/Model/Table/DocumentRequestsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/DocumentRequestsTable.php](../../../hrm/src/Model/Table/DocumentRequestsTable.php) · [src/Model/Entity/DocumentRequest.php](../../../hrm/src/Model/Entity/DocumentRequest.php) · [tests/Fixture/DocumentRequestsFixture.php](../../../hrm/tests/Fixture/DocumentRequestsFixture.php)
