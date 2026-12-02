# SalaryRanks

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Contracts, AppendixContracts, Positions, SalaryRankDetails. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Nghiệp vụ](../business/contract-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [salary_ranks](../migration/database-schema-evidence.md#salary_ranks). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `user_create`, `user_update`, `date_create`, `date_update`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `SalaryRankDetails` foreignKey `salary_rank_id` L20.

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/SalaryRanksTable.php](../../../hrm/src/Model/Table/SalaryRanksTable.php) · [src/Model/Entity/SalaryRank.php](../../../hrm/src/Model/Entity/SalaryRank.php)
