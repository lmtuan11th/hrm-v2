# Banks

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm EmployeeBankAccounts. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [banks](../migration/database-schema-evidence.md#banks). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L58, maxLength L59, allowEmptyString L60 |
| `bank_name` | scalar L63, maxLength L64, allowEmptyString L65 |
| `bank_type` | scalar L68, maxLength L69, allowEmptyString L70 |
| `description` | scalar L73, maxLength L74, allowEmptyString L75 |
| `created_by` | scalar L78, maxLength L79, allowEmptyString L80 |
| `modified_by` | scalar L83, maxLength L84, allowEmptyString L85 |
| `is_deleted` | boolean L88, allowEmptyString L89 |

Nguồn [src/Model/Table/BanksTable.php](../../../hrm/src/Model/Table/BanksTable.php).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/BanksTableTest.php](../../../hrm/tests/TestCase/Model/Table/BanksTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/BanksTable.php](../../../hrm/src/Model/Table/BanksTable.php) · [src/Model/Entity/Bank.php](../../../hrm/src/Model/Entity/Bank.php) · [tests/Fixture/BanksFixture.php](../../../hrm/tests/Fixture/BanksFixture.php)
