# DutyCreditRules — Quy tắc quy đổi công trực

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Rule ghép policy, loại nghỉ và worked mask. Engine cần đúng một rule áp dụng.

Trang riêng, form Modal theo quy chuẩn Starter. [Nghiệp vụ](../business/duty-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/duty-credit-rules` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:65](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L65) |
| `getList` | `/duty-credit-rules/get-list` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:71](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L71) |
| `getOptions` | `/duty-credit-rules/get-options` | GET | index | [src/Controller/Concern/DutyCatalogCrudTrait.php:119](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L119) |
| `view` | `/duty-credit-rules/view/{id}` | GET | view | [src/Controller/Concern/DutyCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L175) |
| `add` | `/duty-credit-rules/add` | GET, POST | add | [src/Controller/Concern/DutyCatalogCrudTrait.php:185](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L185) |
| `edit` | `/duty-credit-rules/edit/{id}` | GET, PUT, PATCH, POST | edit | [src/Controller/Concern/DutyCatalogCrudTrait.php:199](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L199) |
| `delete` | `/duty-credit-rules/delete/{id}` | DELETE | delete | [src/Controller/Concern/DutyCatalogCrudTrait.php:312](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L312) |

Mã quyền trong Policy hoặc Controller `duty_credit_rules.view`, `duty_credit_rules.create`, `duty_credit_rules.edit`, `duty_credit_rules.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `duty_policy_id`.
- **Cột grid** `duty_policy_id`, `rest_type`, `worked_mask`, `target_paid_days`, `description`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/DutyCatalogConfig.php](../../../hrm/src/Service/DutyCatalogConfig.php)

### Quy tắc quy đổi công (cần HR xác nhận)

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `duty_policy_id` | dropdown | `duty_policies` | Có | — | — |
| `rest_type` | dropdown | `rest_types` | Có | — | — |
| `worked_mask` | dropdown | `worked_masks` | Có | — | — |
| `target_paid_days` | number | — | Có | — | — |
| `description` | textarea | — | — | 255 | — |

## Dữ liệu, validation và associations

- **Bảng** [duty_credit_rules](../migration/database-schema-evidence.md#duty_credit_rules). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Rule ghép policy, loại nghỉ và worked mask. Engine cần đúng một rule áp dụng.

Điểm kiểm dữ liệu `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:214](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L214) · `changeStatus` [src/Controller/Concern/DutyCatalogCrudTrait.php:371](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371).

Các điểm gọi transaction/khóa `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L222) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L229) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:244](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L244) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:261](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L261) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L288) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L296) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L304) · `saveDuty` [src/Controller/Concern/DutyCatalogCrudTrait.php:307](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L307) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:322](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L322) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:330](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L330) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:340](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L340) · `delete` [src/Controller/Concern/DutyCatalogCrudTrait.php:343](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L343).

Status ghi tại nguồn 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:103](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L103) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:230](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L230) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:249](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L249) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:266](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L266) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:293](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L293) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:305](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L305) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:331](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L331) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:344](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L344) · 422 [src/Controller/Concern/DutyCatalogCrudTrait.php:416](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L416).

Service liên quan [src/Service/DutyCatalogService.php](../../../hrm/src/Service/DutyCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/DutyCreditRulesController.php](../../../hrm/src/Controller/DutyCreditRulesController.php) · [src/Controller/Concern/DutyCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php) · [src/Policy/DutyCreditRulesTablePolicy.php](../../../hrm/src/Policy/DutyCreditRulesTablePolicy.php) · [templates/DutyCreditRules/add.php](../../../hrm/templates/DutyCreditRules/add.php) · [templates/DutyCreditRules/edit.php](../../../hrm/templates/DutyCreditRules/edit.php) · [templates/DutyCreditRules/index.php](../../../hrm/templates/DutyCreditRules/index.php) · [webroot/js/modules/duty-catalog.js](../../../hrm/webroot/js/modules/duty-catalog.js) · [src/Model/Table/DutyCreditRulesTable.php](../../../hrm/src/Model/Table/DutyCreditRulesTable.php) · [src/Model/Entity/DutyCreditRule.php](../../../hrm/src/Model/Entity/DutyCreditRule.php)
