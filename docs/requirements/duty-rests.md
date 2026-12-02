# DutyRests — Đăng ký ra trực

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Nghỉ gắn phiếu trực đã duyệt và ngày nghỉ; kiểm policy, trùng lịch và trạng thái. Cancel chỉ hỗ trợ Draft, Pending và Rejected. Phiếu trực có đăng ký ra trực bị chặn xóa.

Trang riêng, form Full-page theo quy chuẩn Starter. [Nghiệp vụ](../business/duty-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/duty-rests` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:65](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L65) |
| `getList` | `/duty-rests/get-list` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:71](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L71) |
| `getOptions` | `/duty-rests/get-options` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:119](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L119) |
| `view` | `/duty-rests/view/{id}` | GET | view | [src/Controller/Concern/DutyCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L175) |
| `add` | `/duty-rests/add` | GET, POST | add | [src/Controller/Concern/DutyCatalogCrudTrait.php:185](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L185) |
| `edit` | `/duty-rests/edit/{id}` | GET, PUT, PATCH, POST | edit | [src/Controller/Concern/DutyCatalogCrudTrait.php:199](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L199) |
| `delete` | `/duty-rests/delete/{id}` | DELETE | delete | [src/Controller/Concern/DutyCatalogCrudTrait.php:312](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L312) |
| `submit` | `/duty-rests/submit/{id}` | POST | submit qua changeStatus | [src/Controller/Concern/DutyCatalogCrudTrait.php:351](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L351) |
| `approve` | `/duty-rests/approve/{id}` | POST | approve qua changeStatus | [src/Controller/Concern/DutyCatalogCrudTrait.php:356](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L356) |
| `reject` | `/duty-rests/reject/{id}` | POST | reject qua changeStatus | [src/Controller/Concern/DutyCatalogCrudTrait.php:361](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L361) |
| `cancel` | `/duty-rests/cancel/{id}` | POST | cancel qua changeStatus | [src/Controller/Concern/DutyCatalogCrudTrait.php:366](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L366) |

Mã quyền trong Policy hoặc Controller `duty_rests.view`, `duty_rests.create`, `duty_rests.edit`, `duty_rests.delete`, `duty_rests.submit`, `duty_rests.approve`, `duty_rests.reject`, `duty_rests.cancel`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `employee_id`, `status`, `date_from`, `date_to`.
- **Cột grid** `employee_id`, `employee_duty_id`, `rest_date`, `rest_type`, `status`, `is_suggested`.
- **Nút** Thêm/sửa/xóa, submit, approve, reject, cancel.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/DutyCatalogConfig.php](../../../hrm/src/Service/DutyCatalogConfig.php)

### Đăng ký ra trực

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `employee_duty_id` | dropdown | `approved_night_duties` | Có | — | — |
| `rest_type` | dropdown | `rest_types` | Có | — | — |
| `description` | textarea | — | — | 500 | — |

## Dữ liệu, validation và associations

- **Bảng** [duty_rests](../migration/database-schema-evidence.md#duty_rests). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Nghỉ gắn phiếu trực đã duyệt và ngày nghỉ; kiểm policy, trùng lịch và trạng thái. Cancel chỉ hỗ trợ Draft, Pending và Rejected. Phiếu trực có đăng ký ra trực bị chặn xóa.

Điểm kiểm dữ liệu `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:214](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L214) · `changeStatus` [src/Controller/Concern/DutyCatalogCrudTrait.php:371](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371).

Các điểm gọi transaction/khóa `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L222) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L229) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:244](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L244) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:261](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L261) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L288) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L296) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L304) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:307](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L307) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:322](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L322) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:330](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L330) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:340](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L340) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:343](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L343).

Status ghi tại nguồn 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:103](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L103) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:230](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L230) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:249](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L249) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:266](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L266) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:293](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L293) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:305](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L305) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:331](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L331) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:344](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L344) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:416](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L416).

Service liên quan [src/Service/DutyCatalogService.php](../../../hrm/src/Service/DutyCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Kiểm phiếu chưa duyệt, ngày/loại nghỉ sai, trùng, hai request và hủy nguồn đang có nghỉ duyệt.
2. Kiểm snapshot theo rest_date và giữ dữ liệu gốc.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/DutyRestsController.php](../../../hrm/src/Controller/DutyRestsController.php) · [src/Controller/Concern/DutyCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php) · [src/Policy/DutyRestsTablePolicy.php](../../../hrm/src/Policy/DutyRestsTablePolicy.php) · [templates/DutyRests/add.php](../../../hrm/templates/DutyRests/add.php) · [templates/DutyRests/edit.php](../../../hrm/templates/DutyRests/edit.php) · [templates/DutyRests/index.php](../../../hrm/templates/DutyRests/index.php) · [webroot/js/modules/duty-catalog.js](../../../hrm/webroot/js/modules/duty-catalog.js) · [src/Model/Table/DutyRestsTable.php](../../../hrm/src/Model/Table/DutyRestsTable.php) · [src/Model/Entity/DutyRest.php](../../../hrm/src/Model/Entity/DutyRest.php)
