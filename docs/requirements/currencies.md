# Currencies

## Phạm vi

**NEEDS_DATABASE_SCHEMA**. Consumer đã thấy gồm Contracts/AppendixContracts và OptionService. 

Giữ phạm vi alias đến khi có schema và consumer. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php)
