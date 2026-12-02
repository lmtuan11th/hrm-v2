# DutyTypes — Loại trực

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Legacy value ánh xạ period mask. Kiểm catalog trùng, nguồn tham chiếu và cờ is_active.

Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. [Nghiệp vụ](../business/duty-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/duty-types` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:65](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L65) |
| `getList` | `/duty-types/get-list` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:71](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L71) |
| `getOptions` | `/duty-types/get-options` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:119](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L119) |
| `view` | `/duty-types/view/{id}` | GET | view | [src/Controller/Concern/DutyCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L175) |
| `add` | `/duty-types/add` | GET, POST | add | [src/Controller/Concern/DutyCatalogCrudTrait.php:185](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L185) |
| `edit` | `/duty-types/edit/{id}` | GET, PUT, PATCH, POST | edit | [src/Controller/Concern/DutyCatalogCrudTrait.php:199](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L199) |
| `delete` | `/duty-types/delete/{id}` | DELETE | delete | [src/Controller/Concern/DutyCatalogCrudTrait.php:312](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L312) |

Mã quyền trong Policy hoặc Controller `duty_types.view`, `duty_types.create`, `duty_types.edit`, `duty_types.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** Tìm qua getList và form nhóm..
- **Cột grid** `code`, `duty_type_name`, `legacy_value`, `period_mask`, `is_active`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/DutyCatalogConfig.php](../../../hrm/src/Service/DutyCatalogConfig.php)

### Thông tin loại trực

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `duty_type_name` | text | — | Có | 100 | — |
| `legacy_value` | dropdown | `legacy_duty_values` | Có | — | — |
| `is_active` | checkbox | — | — | — | true |
| `description` | textarea | — | — | 255 | — |

## Dữ liệu, validation và associations

- **Bảng** [duty_types](../migration/database-schema-evidence.md#duty_types). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Legacy value ánh xạ period mask. Kiểm catalog trùng, nguồn tham chiếu và cờ is_active.

Điểm kiểm dữ liệu `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:214](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L214) · `changeStatus` [src/Controller/Concern/DutyCatalogCrudTrait.php:371](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371).

Các điểm gọi transaction/khóa `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L222) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L229) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:244](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L244) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:261](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L261) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L288) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L296) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L304) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:307](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L307) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:322](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L322) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:330](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L330) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:340](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L340) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:343](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L343).

Status ghi tại nguồn 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:103](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L103) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:230](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L230) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:249](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L249) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:266](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L266) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:293](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L293) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:305](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L305) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:331](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L331) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:344](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L344) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:416](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L416).

Service liên quan [src/Service/DutyCatalogService.php](../../../hrm/src/Service/DutyCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử bắt buộc, độ dài, giá trị 0/null, tham chiếu và mã trùng theo rule nguồn.
2. Thử quyền, lọc/reset, giữ dữ liệu khi lưu lỗi, chống gửi lặp và xóa theo trạng thái tham chiếu.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/DutyTypesController.php](../../../hrm/src/Controller/DutyTypesController.php) · [src/Controller/Concern/DutyCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php) · [src/Policy/DutyTypesTablePolicy.php](../../../hrm/src/Policy/DutyTypesTablePolicy.php) · [templates/DutyTypes/add.php](../../../hrm/templates/DutyTypes/add.php) · [templates/DutyTypes/edit.php](../../../hrm/templates/DutyTypes/edit.php) · [templates/DutyTypes/index.php](../../../hrm/templates/DutyTypes/index.php) · [webroot/js/modules/duty-catalog.js](../../../hrm/webroot/js/modules/duty-catalog.js) · [src/Model/Table/DutyTypesTable.php](../../../hrm/src/Model/Table/DutyTypesTable.php) · [src/Model/Entity/DutyType.php](../../../hrm/src/Model/Entity/DutyType.php)
