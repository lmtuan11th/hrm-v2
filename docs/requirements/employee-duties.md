# EmployeeDuties — Lịch trực nhân viên

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `calendar`, `edit`, `index`. Danh sách, lịch tháng và workflow duyệt. Kiểm trùng theo employee_id/duty_date, kiểm period mask và khóa employee. Duyệt trực đêm có thể gợi ý nghỉ bù Draft.

Trang quản lý và lịch tháng riêng cùng module. Giữ workflow. [Nghiệp vụ](../business/duty-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/employee-duties` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:65](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L65) |
| `getList` | `/employee-duties/get-list` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:71](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L71) |
| `getOptions` | `/employee-duties/get-options` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:119](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L119) |
| `view` | `/employee-duties/view/{id}` | GET | view | [src/Controller/Concern/DutyCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L175) |
| `add` | `/employee-duties/add` | GET, POST | add | [src/Controller/Concern/DutyCatalogCrudTrait.php:185](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L185) |
| `edit` | `/employee-duties/edit/{id}` | GET, PUT, PATCH, POST | edit | [src/Controller/Concern/DutyCatalogCrudTrait.php:199](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L199) |
| `delete` | `/employee-duties/delete/{id}` | DELETE | delete | [src/Controller/Concern/DutyCatalogCrudTrait.php:312](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L312) |
| `submit` | `/employee-duties/submit/{id}` | POST | submit qua changeStatus | [src/Controller/Concern/DutyCatalogCrudTrait.php:351](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L351) |
| `approve` | `/employee-duties/approve/{id}` | POST | approve qua changeStatus | [src/Controller/Concern/DutyCatalogCrudTrait.php:356](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L356) |
| `reject` | `/employee-duties/reject/{id}` | POST | reject qua changeStatus | [src/Controller/Concern/DutyCatalogCrudTrait.php:361](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L361) |
| `cancel` | `/employee-duties/cancel/{id}` | POST | cancel qua changeStatus | [src/Controller/Concern/DutyCatalogCrudTrait.php:366](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L366) |
| `calendar` | `/employee-duties/calendar` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/EmployeeDutiesController.php:17](../../../hrm/src/Controller/EmployeeDutiesController.php#L17) |
| `getCalendar` | `/employee-duties/get-calendar` | GET | index | [src/Controller/EmployeeDutiesController.php:24](../../../hrm/src/Controller/EmployeeDutiesController.php#L24) |

Mã quyền trong Policy hoặc Controller `employee_duties.view`, `employee_duties.create`, `employee_duties.edit`, `employee_duties.delete`, `employee_duties.submit`, `employee_duties.approve`, `employee_duties.reject`, `employee_duties.cancel`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `keyword`, `employee_id`, `status`, `date_from`, `date_to`.
- **Cột grid** `code`, `employee_id`, `duty_date`, `duty_type_id`, `duty_policy_id`, `status`.
- **Nút** Thêm/sửa/xóa, submit, approve, reject, cancel, lịch tháng.
- **Trang con** `add`, `calendar`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

### Lịch tháng

Lịch là trang đọc theo employee_duties.view. Chọn tháng, mặc định tháng hiện tại, và nhân viên tùy chọn. GET get-calendar trả danh sách duty theo ngày và số ngày tháng, tối đa 5.000 dòng. Grid có một cột nhân viên và một cột mỗi ngày, hiển thị loại trực và trạng thái. Tháng sai trả 422. Giữ trang lịch riêng của module, kiểm tháng nhuận và đối chiếu scope với list. [Controller::getCalendar](../../../hrm/src/Controller/EmployeeDutiesController.php#L24) · [Calendar JS](../../../hrm/webroot/js/modules/duty-calendar.js#L67)

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/DutyCatalogConfig.php](../../../hrm/src/Service/DutyCatalogConfig.php)

### Thông tin phân công trực

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | — | 32 | — |
| `employee_id` | dropdown | `employees` | Có | — | — |
| `duty_date` | date | — | Có | — | — |
| `duty_type_id` | dropdown | `duty_types` | Có | — | — |
| `duty_policy_id` | dropdown | `duty_policies` | Có | — | — |
| `night_shift_id` | dropdown | `shifts` | — | — | — |
| `description` | textarea | — | — | 500 | — |

## Dữ liệu, validation và associations

- **Bảng** [employee_duties](../migration/database-schema-evidence.md#employee_duties). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Danh sách, lịch tháng và workflow duyệt. Kiểm trùng period mask, khóa dòng employee. Duyệt trực đêm có thể gợi ý nghỉ bù Draft.

Điểm kiểm dữ liệu `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:214](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L214) · `changeStatus` [src/Controller/Concern/DutyCatalogCrudTrait.php:371](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371).

Các điểm gọi transaction/khóa `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L222) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L229) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:244](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L244) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:261](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L261) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L288) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L296) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L304) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:307](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L307) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:322](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L322) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:330](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L330) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:340](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L340) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:343](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L343).

Status ghi tại nguồn 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:103](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L103) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:230](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L230) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:249](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L249) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:266](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L266) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:293](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L293) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:305](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L305) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:331](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L331) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:344](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L344) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:416](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L416) · 422 [src/Controller/EmployeeDutiesController.php:31](../../../hrm/src/Controller/EmployeeDutiesController.php#L31).

Service liên quan [src/Service/DutyCatalogService.php](../../../hrm/src/Service/DutyCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Kiểm trùng/ngày/period mask, chuyển trạng thái trái phép, duyệt đêm tạo Draft, tháng vắt và race.
2. Kiểm lịch tháng cùng dữ liệu đã duyệt và scope như danh sách.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/EmployeeDutiesController.php](../../../hrm/src/Controller/EmployeeDutiesController.php) · [src/Controller/Concern/DutyCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php) · [src/Policy/EmployeeDutiesTablePolicy.php](../../../hrm/src/Policy/EmployeeDutiesTablePolicy.php) · [templates/EmployeeDuties/add.php](../../../hrm/templates/EmployeeDuties/add.php) · [templates/EmployeeDuties/calendar.php](../../../hrm/templates/EmployeeDuties/calendar.php) · [templates/EmployeeDuties/edit.php](../../../hrm/templates/EmployeeDuties/edit.php) · [templates/EmployeeDuties/index.php](../../../hrm/templates/EmployeeDuties/index.php) · [webroot/js/modules/duty-catalog.js](../../../hrm/webroot/js/modules/duty-catalog.js) · [webroot/js/modules/duty-calendar.js](../../../hrm/webroot/js/modules/duty-calendar.js) · [src/Model/Table/EmployeeDutiesTable.php](../../../hrm/src/Model/Table/EmployeeDutiesTable.php) · [src/Model/Entity/EmployeeDuty.php](../../../hrm/src/Model/Entity/EmployeeDuty.php)
