# AppContractTypes

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm AppendixContracts. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [app_contract_types](../migration/database-schema-evidence.md#app_contract_types). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `AppendixContracts` foreignKey `appendix_contract_type_id` L20.

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/AppContractTypesTableTest.php](../../../hrm/tests/TestCase/Model/Table/AppContractTypesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/AppContractTypesTable.php](../../../hrm/src/Model/Table/AppContractTypesTable.php) · [src/Model/Entity/AppContractType.php](../../../hrm/src/Model/Entity/AppContractType.php) · [tests/Fixture/AppContractTypesFixture.php](../../../hrm/tests/Fixture/AppContractTypesFixture.php)
