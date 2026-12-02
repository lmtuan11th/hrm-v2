# DutyPolicies — Chính sách trực

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Ngày hiệu lực, khung thời gian trực và scope đơn vị/grade. Kiểm qua đêm và thứ tự hiệu lực.

Trang riêng, form Full-page theo quy chuẩn Starter. [Nghiệp vụ](../business/duty-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/duty-policies` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:65](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L65) |
| `getList` | `/duty-policies/get-list` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:71](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L71) |
| `getOptions` | `/duty-policies/get-options` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:119](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L119) |
| `view` | `/duty-policies/view/{id}` | GET | view | [src/Controller/Concern/DutyCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L175) |
| `add` | `/duty-policies/add` | GET, POST | add | [src/Controller/Concern/DutyCatalogCrudTrait.php:185](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L185) |
| `edit` | `/duty-policies/edit/{id}` | GET, PUT, PATCH, POST | edit | [src/Controller/Concern/DutyCatalogCrudTrait.php:199](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L199) |
| `delete` | `/duty-policies/delete/{id}` | DELETE | delete | [src/Controller/Concern/DutyCatalogCrudTrait.php:312](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L312) |

Mã quyền trong Policy hoặc Controller `duty_policies.view`, `duty_policies.create`, `duty_policies.edit`, `duty_policies.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `org_structure_id`.
- **Cột grid** `code`, `policy_name`, `date_effective`, `org_structure_id`, `att_grade_type_id`, `is_active`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/DutyCatalogConfig.php](../../../hrm/src/Service/DutyCatalogConfig.php)

### Thông tin và phạm vi áp dụng

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `policy_name` | text | — | Có | 100 | — |
| `org_structure_id` | dropdown | `org_structures` | — | — | — |
| `att_grade_type_id` | dropdown | `att_grade_types` | — | — | — |
| `date_effective` | date | — | Có | — | — |
| `is_active` | checkbox | — | — | — | true |

### Khung giờ trực (HH:mm hoặc HH:mm:ss)

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `morning_start` | text | — | — | 8 | — |
| `morning_end` | text | — | — | 8 | — |
| `afternoon_start` | text | — | — | 8 | — |
| `afternoon_end` | text | — | — | 8 | — |
| `night_start` | text | — | — | 8 | — |
| `night_end` | text | — | — | 8 | — |
| `night_end_next_day` | checkbox | — | — | — | true |

### Quy tắc xử lý

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `auto_suggest_rest` | checkbox | — | — | — | true |
| `default_rest_type` | dropdown | `rest_types` | — | — | — |
| `overtime_handling` | dropdown | `overtime_handlings` | Có | — | — |
| `description` | textarea | — | — | 500 | — |

## Dữ liệu, validation và associations

- **Bảng** [duty_policies](../migration/database-schema-evidence.md#duty_policies). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Ngày hiệu lực, khung thời gian trực và scope đơn vị/grade. Kiểm qua đêm và thứ tự hiệu lực.

Điểm kiểm dữ liệu `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:214](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L214) · `changeStatus` [src/Controller/Concern/DutyCatalogCrudTrait.php:371](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371).

Các điểm gọi transaction/khóa `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L222) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L229) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:244](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L244) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:261](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L261) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L288) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L296) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L304) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:307](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L307) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:322](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L322) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:330](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L330) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:340](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L340) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:343](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L343).

Status ghi tại nguồn 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:103](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L103) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:230](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L230) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:249](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L249) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:266](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L266) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:293](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L293) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:305](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L305) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:331](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L331) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:344](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L344) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:416](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L416).

Service liên quan [src/Service/DutyCatalogService.php](../../../hrm/src/Service/DutyCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/DutyPoliciesController.php](../../../hrm/src/Controller/DutyPoliciesController.php) · [src/Controller/Concern/DutyCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php) · [src/Policy/DutyPoliciesTablePolicy.php](../../../hrm/src/Policy/DutyPoliciesTablePolicy.php) · [templates/DutyPolicies/add.php](../../../hrm/templates/DutyPolicies/add.php) · [templates/DutyPolicies/edit.php](../../../hrm/templates/DutyPolicies/edit.php) · [templates/DutyPolicies/index.php](../../../hrm/templates/DutyPolicies/index.php) · [webroot/js/modules/duty-catalog.js](../../../hrm/webroot/js/modules/duty-catalog.js) · [src/Model/Table/DutyPoliciesTable.php](../../../hrm/src/Model/Table/DutyPoliciesTable.php) · [src/Model/Entity/DutyPolicy.php](../../../hrm/src/Model/Entity/DutyPolicy.php)
