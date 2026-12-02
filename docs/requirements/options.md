# Options — API danh mục theo loại

## Phạm vi

**PARTIALLY_IMPLEMENTED**. API JSON. GET theo type, action tổng V1 bỏ Authorization. Xác minh lookup, danh sách caller và quyền từng consumer khi chuyển.

API lookup theo consumer và scope đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/options` | GET | skipAuthorization | [src/Controller/OptionsController.php:12](../../../hrm/src/Controller/OptionsController.php#L12) |

Mã quyền trong Policy hoặc Controller —. [Mapping quyền](../migration/permission-mapping.md)

## Quy tắc ghi, transaction và lỗi

GET theo type, action tổng V1 bỏ Authorization. Xác minh lookup, danh sách caller và quyền từng consumer khi chuyển.

Service liên quan [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử type hợp lệ/không hợp lệ, parent sai cấp hoặc ngoài scope, lookup không tồn tại và riêng hai nguồn bậc/lịch sử hợp đồng.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/OptionsController.php](../../../hrm/src/Controller/OptionsController.php)
