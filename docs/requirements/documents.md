# Documents

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Cây Documents trong ORM. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [documents](../migration/database-schema-evidence.md#documents). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `ParentDocuments` className `Documents`, foreignKey `parent_id` L51<br>hasMany `ChildDocuments` className `Documents`, foreignKey `parent_id` L55.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L70, maxLength L71, allowEmptyString L72 |
| `document_name` | scalar L75, maxLength L76, allowEmptyString L77 |
| `parent_id` | nonNegativeInteger L80, allowEmptyString L81 |
| `org_structure` | scalar L84, maxLength L85, allowEmptyString L86 |
| `employee` | scalar L89, maxLength L90, allowEmptyString L91 |
| `description` | scalar L94, maxLength L95, allowEmptyString L96 |
| `created_by` | scalar L99, maxLength L100, allowEmptyString L101 |
| `modified_by` | scalar L104, maxLength L105, allowEmptyString L106 |
| `is_deleted` | boolean L109, allowEmptyString L110 |

Nguồn [src/Model/Table/DocumentsTable.php](../../../hrm/src/Model/Table/DocumentsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/DocumentsTable.php:124](../../../hrm/src/Model/Table/DocumentsTable.php#L124).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/DocumentsTableTest.php](../../../hrm/tests/TestCase/Model/Table/DocumentsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/DocumentsTable.php](../../../hrm/src/Model/Table/DocumentsTable.php) · [src/Model/Entity/Document.php](../../../hrm/src/Model/Entity/Document.php) · [tests/Fixture/DocumentsFixture.php](../../../hrm/tests/Fixture/DocumentsFixture.php)
