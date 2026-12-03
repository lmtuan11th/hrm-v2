# Rewards — Khen thưởng

## Triển khai Phase 7.7

Trang `/rewards` dùng jqxGrid với thao tác ghim đầu, sắp xếp và phân trang server. Bộ lọc gồm mã, nhân viên, loại khen thưởng và khoảng ngày quyết định. Thêm, sửa và xem dùng cùng modal. [Màn hình V2](../../templates/Rewards/index.php)

| URL tương đối dưới `/rewards` | Phương thức | Quyền V2 |
| --- | --- | --- |
| `/`, `/get-list`, `/get-options`, `/view/{id}`, `/download/{id}` | GET | `rewards.view` |
| `/add` | POST JSON hoặc multipart | `rewards.create` |
| `/edit/{id}` | PUT JSON partial hoặc POST multipart có tệp | `rewards.edit` |
| `/delete/{id}` | DELETE | `rewards.delete` |

Mã, số quyết định, nhân viên và loại khen thưởng là bắt buộc khi lưu. Mã đã tồn tại, kể cả ở hàng đã xóa, trả 409. Số quyết định có thể lặp. `department_submit`, `reward_reason` và `reward_material` là văn bản. Khoảng hiệu lực dùng `date_effective/date_expiry`.

Ngày từ form theo ngày lịch. Cột DATETIME cho phép NULL. Khi sửa ngày, V2 giữ giờ đã lưu. Khi xóa ngày, lưu NULL. Cuối kỳ hiệu lực có thể trống hoặc bằng/sau ngày bắt đầu. `reward_value` dùng chuỗi thập phân không âm dài tối đa 16 chữ số nguyên và 2 chữ số lẻ, tương ứng `DECIMAL(18,2)`. Khoảng ngày quyết định bao gồm cả ngày cuối.

PK và ID liên kết là INT signed. Bản ghi chính hiệu lực khi `is_deleted=0`. Ghi giữ audit actor chuỗi và `created_by` cũ. Lựa chọn mới yêu cầu liên kết `is_deleted=0`. Chi tiết ghép nhãn từ bản ghi đã lưu để hiện danh mục/người lịch sử, và PUT giữ giá trị cũ khi sửa trường khác. [DDL](../../data/reference/hrm.sql#L2958) · [Table V2](../../src/Model/Table/RewardsTable.php)

Tệp cho phép PDF, JPG, PNG hoặc DOCX tối đa 10 MB. Giữ path do server sinh, read/download qua quyền `.view`. Tệp cũ chỉ được dọn sau khi lưu thành công và xác nhận không còn hàng cùng module tham chiếu. Xóa mềm giữ tệp. [Quy trình và kho tệp](../business/employee-rewards-disciplines.md)

## Khảo sát HRM V1

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`, `view`. Quyết định, tệp, saveAjax và deleteAjax POST. Giữ tải theo quyền, thay/xóa tệp và khôi phục khi lỗi IO hoặc DB.

V1 có trang danh sách riêng và form full-page. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/rewards` | GET | view | [src/Controller/RewardsController.php:68](../../../hrm/src/Controller/RewardsController.php#L68) |
| `add` | `/rewards/add` | GET | create | [src/Controller/RewardsController.php:78](../../../hrm/src/Controller/RewardsController.php#L78) |
| `edit` | `/rewards/edit/{id}` | GET | edit | [src/Controller/RewardsController.php:87](../../../hrm/src/Controller/RewardsController.php#L87) |
| `view` | `/rewards/view/{id}` | GET | view | [src/Controller/RewardsController.php:97](../../../hrm/src/Controller/RewardsController.php#L97) |
| `getList` | `/rewards/get-list` | GET | view | [src/Controller/RewardsController.php:121](../../../hrm/src/Controller/RewardsController.php#L121) |
| `getDetail` | `/rewards/get-detail/{id}` | GET | Kiểm trong action | [src/Controller/RewardsController.php:174](../../../hrm/src/Controller/RewardsController.php#L174) |
| `getOptions` | `/rewards/get-options` | GET | Kiểm trong action | [src/Controller/RewardsController.php:194](../../../hrm/src/Controller/RewardsController.php#L194) |
| `saveAjax` | `/rewards/save-ajax` | POST | create/edit | [src/Controller/RewardsController.php:211](../../../hrm/src/Controller/RewardsController.php#L211) |
| `deleteAjax` | `/rewards/delete-ajax` | POST | delete | [src/Controller/RewardsController.php:373](../../../hrm/src/Controller/RewardsController.php#L373) |
| `download` | `/rewards/download/{id}` | GET | view | [src/Controller/RewardsController.php:402](../../../hrm/src/Controller/RewardsController.php#L402) |

Mã quyền trong Policy hoặc Controller `rewards.view`, `rewards.create`, `rewards.edit`, `rewards.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `code`, `employee_id`, `reward_type_id`, `date_from`, `date_to`.
- **Cột grid** `actions`, `code`, `reward_no`, `employee_name`, `type_name`, `date_issued`, `reward_value`.
- **Nút** Thêm/sửa/xem/xóa và chọn/bỏ/tải tệp.
- **Trang con V1** `add`, `edit`, `view` dùng form full-page.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `—` | Có | 32 | — | [templates/element/Rewards/form.php:7](../../../hrm/templates/element/Rewards/form.php#L7) |
| `reward_no` | text | `—` | Có | 32 | — | [templates/element/Rewards/form.php:12](../../../hrm/templates/element/Rewards/form.php#L12) |
| `department_submit` | text | `—` | — | 100 | — | [templates/element/Rewards/form.php:27](../../../hrm/templates/element/Rewards/form.php#L27) |
| `reward_reason` | textarea | `—` | — | 200 | — | [templates/element/Rewards/form.php:47](../../../hrm/templates/element/Rewards/form.php#L47) |
| `reward_material` | text | `—` | — | 100 | — | [templates/element/Rewards/form.php:52](../../../hrm/templates/element/Rewards/form.php#L52) |
| `reward_value` | number | `—` | — | — | — | [templates/element/Rewards/form.php:57](../../../hrm/templates/element/Rewards/form.php#L57) |
| `description` | textarea | `—` | — | 100 | — | [templates/element/Rewards/form.php:62](../../../hrm/templates/element/Rewards/form.php#L62) |
| `attachment` | file | `—` | — | — | — | [templates/element/Rewards/form.php:69](../../../hrm/templates/element/Rewards/form.php#L69) |
| `remove_attachment` | checkbox | `—` | — | — | — | [templates/element/Rewards/form.php:72](../../../hrm/templates/element/Rewards/form.php#L72) |

## Dữ liệu, validation và associations

- **Bảng** [rewards](../migration/database-schema-evidence.md#rewards). Kiểu vật lý, nullable, default và indexes đã đối chiếu DDL tham chiếu. Metadata runtime chờ kiểm riêng.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L22<br>belongsTo `RewardTypes` foreignKey `reward_type_id`, joinType `LEFT` L27.

| Field | Validator trong Table |
| --- | --- |
| `code` | requirePresence L36, notEmptyString L37, maxLength L48 |
| `reward_no` | requirePresence L39, notEmptyString L40, maxLength L50 |
| `employee_id` | requirePresence L42, notEmptyString L43 |
| `reward_type_id` | requirePresence L45, notEmptyString L46 |
| `department_submit` | maxLength L52 |
| `reward_reason` | maxLength L54 |
| `reward_material` | maxLength L56 |
| `reward_value` | numeric L66, allowEmptyString L67 |
| `description` | maxLength L58 |
| `created_by` | maxLength L60 |
| `modified_by` | maxLength L62 |
| `file_attached` | maxLength L64 |

Nguồn [src/Model/Table/RewardsTable.php](../../../hrm/src/Model/Table/RewardsTable.php).

## Quy tắc ghi, transaction và lỗi

Quyết định, tệp, saveAjax và deleteAjax POST. Giữ tải theo quyền, thay/xóa tệp và khôi phục khi lỗi IO hoặc DB.

Điểm kiểm dữ liệu `requirePermission` [src/Controller/RewardsController.php:50](../../../hrm/src/Controller/RewardsController.php#L50).

Các điểm gọi transaction/khóa `saveAjax` [src/Controller/RewardsController.php:340](../../../hrm/src/Controller/RewardsController.php#L340) · `saveAjax` [src/Controller/RewardsController.php:344](../../../hrm/src/Controller/RewardsController.php#L344) · `saveAjax` [src/Controller/RewardsController.php:354](../../../hrm/src/Controller/RewardsController.php#L354) · `saveAjax` [src/Controller/RewardsController.php:366](../../../hrm/src/Controller/RewardsController.php#L366) · `deleteAjax` [src/Controller/RewardsController.php:383](../../../hrm/src/Controller/RewardsController.php#L383) · `deleteAjax` [src/Controller/RewardsController.php:387](../../../hrm/src/Controller/RewardsController.php#L387) · `deleteAjax` [src/Controller/RewardsController.php:392](../../../hrm/src/Controller/RewardsController.php#L392) · `deleteAjax` [src/Controller/RewardsController.php:396](../../../hrm/src/Controller/RewardsController.php#L396).

Status ghi tại nguồn 422 [src/Controller/RewardsController.php:236](../../../hrm/src/Controller/RewardsController.php#L236) · 422 [src/Controller/RewardsController.php:246](../../../hrm/src/Controller/RewardsController.php#L246) · 422 [src/Controller/RewardsController.php:262](../../../hrm/src/Controller/RewardsController.php#L262) · 422 [src/Controller/RewardsController.php:273](../../../hrm/src/Controller/RewardsController.php#L273) · 422 [src/Controller/RewardsController.php:278](../../../hrm/src/Controller/RewardsController.php#L278) · 422 [src/Controller/RewardsController.php:283](../../../hrm/src/Controller/RewardsController.php#L283) · 422 [src/Controller/RewardsController.php:299](../../../hrm/src/Controller/RewardsController.php#L299) · 422 [src/Controller/RewardsController.php:311](../../../hrm/src/Controller/RewardsController.php#L311) · 422 [src/Controller/RewardsController.php:329](../../../hrm/src/Controller/RewardsController.php#L329) · 500 [src/Controller/RewardsController.php:333](../../../hrm/src/Controller/RewardsController.php#L333) · 422 [src/Controller/RewardsController.php:350](../../../hrm/src/Controller/RewardsController.php#L350) · 500 [src/Controller/RewardsController.php:369](../../../hrm/src/Controller/RewardsController.php#L369) · 422 [src/Controller/RewardsController.php:388](../../../hrm/src/Controller/RewardsController.php#L388) · 500 [src/Controller/RewardsController.php:398](../../../hrm/src/Controller/RewardsController.php#L398).

Service liên quan [src/Service/HrmRecordAttachmentService.php](../../../hrm/src/Service/HrmRecordAttachmentService.php) · [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php) · [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử tệp sai loại/quá cỡ, thay/xóa/tải phạm vi đúng, ảnh hưởng khi lỗi DB hoặc IO và xóa mềm.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/RewardsController.php](../../../hrm/src/Controller/RewardsController.php) · [templates/Rewards/add.php](../../../hrm/templates/Rewards/add.php) · [templates/Rewards/edit.php](../../../hrm/templates/Rewards/edit.php) · [templates/Rewards/index.php](../../../hrm/templates/Rewards/index.php) · [templates/Rewards/view.php](../../../hrm/templates/Rewards/view.php) · [templates/element/Rewards/form.php](../../../hrm/templates/element/Rewards/form.php) · [templates/element/Rewards/search.php](../../../hrm/templates/element/Rewards/search.php) · [webroot/js/modules/rewards.js](../../../hrm/webroot/js/modules/rewards.js) · [src/Model/Table/RewardsTable.php](../../../hrm/src/Model/Table/RewardsTable.php) · [src/Model/Entity/Reward.php](../../../hrm/src/Model/Entity/Reward.php)
