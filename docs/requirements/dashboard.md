# Dashboard

## Phạm vi

**PARTIALLY_IMPLEMENTED**. Template V1 `index`. Index render trang đích. View/add/edit/delete là scaffold có action và thiếu template. Nội dung dashboard cần xác nhận.

Giữ Dashboard Starter. Nội dung báo cáo cần xác nhận. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | — | [src/Controller/DashboardController.php:30](../../../hrm/src/Controller/DashboardController.php#L30) |
| `view` | `/dashboard/view/{id}` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | Theo điều kiện trong action | [src/Controller/DashboardController.php:42](../../../hrm/src/Controller/DashboardController.php#L42) |
| `add` | `/dashboard/add` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | Theo điều kiện trong action | [src/Controller/DashboardController.php:54](../../../hrm/src/Controller/DashboardController.php#L54) |
| `edit` | `/dashboard/edit/{id}` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | Theo điều kiện trong action | [src/Controller/DashboardController.php:77](../../../hrm/src/Controller/DashboardController.php#L77) |
| `delete` | `/dashboard/delete/{id}` | POST, DELETE | Theo điều kiện trong action | [src/Controller/DashboardController.php:100](../../../hrm/src/Controller/DashboardController.php#L100) |

Mã quyền trong Policy hoặc Controller —. [Mapping quyền](../migration/permission-mapping.md)

## Quy tắc ghi, transaction và lỗi

Index render trang đích. View/add/edit/delete là scaffold có action và thiếu template. Nội dung dashboard cần xác nhận.

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/DashboardController.php](../../../hrm/src/Controller/DashboardController.php) · [templates/Dashboard/index.php](../../../hrm/templates/Dashboard/index.php)
