# Pregnancies

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm WorkdayAnalysisService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [pregnancies](../migration/database-schema-evidence.md#pregnancies). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `employee_id` | nonNegativeInteger L69, allowEmptyString L70 |
| `date_start` | dateTime L73, allowEmptyDateTime L74 |
| `date_end` | dateTime L77, allowEmptyDateTime L78 |
| `pregnancy_type` | scalar L81, maxLength L82, allowEmptyString L83 |
| `early_type` | scalar L86, maxLength L87, allowEmptyString L88 |
| `relative_id` | nonNegativeInteger L91, allowEmptyString L92 |
| `children_name` | scalar L95, maxLength L96, allowEmptyString L97 |
| `children_birthday` | dateTime L100, allowEmptyDateTime L101 |
| `is_pregnant` | boolean L104, allowEmptyString L105 |
| `description` | scalar L108, maxLength L109, allowEmptyString L110 |
| `created_by` | scalar L113, maxLength L114, allowEmptyString L115 |
| `modified_by` | scalar L118, maxLength L119, allowEmptyString L120 |
| `is_deleted` | boolean L123, allowEmptyString L124 |

Nguồn [src/Model/Table/PregnanciesTable.php](../../../hrm/src/Model/Table/PregnanciesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/PregnanciesTable.php:138](../../../hrm/src/Model/Table/PregnanciesTable.php#L138).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/PregnanciesTableTest.php](../../../hrm/tests/TestCase/Model/Table/PregnanciesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/PregnanciesTable.php](../../../hrm/src/Model/Table/PregnanciesTable.php) · [src/Model/Entity/Pregnancy.php](../../../hrm/src/Model/Entity/Pregnancy.php) · [tests/Fixture/PregnanciesFixture.php](../../../hrm/tests/Fixture/PregnanciesFixture.php)
