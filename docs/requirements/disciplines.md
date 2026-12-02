# Disciplines — Kỷ luật

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`, `view`. Quyết định, DisciplineTypes/FaultTypes, tệp và người ký. Kiểm thiếu/thay/tải tệp theo quyền.

Trang riêng, form Full-page theo quy chuẩn Starter. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/disciplines` | GET | view | [src/Controller/DisciplinesController.php:76](../../../hrm/src/Controller/DisciplinesController.php#L76) |
| `add` | `/disciplines/add` | GET | create | [src/Controller/DisciplinesController.php:86](../../../hrm/src/Controller/DisciplinesController.php#L86) |
| `edit` | `/disciplines/edit/{id}` | GET | edit | [src/Controller/DisciplinesController.php:95](../../../hrm/src/Controller/DisciplinesController.php#L95) |
| `view` | `/disciplines/view/{id}` | GET | view | [src/Controller/DisciplinesController.php:105](../../../hrm/src/Controller/DisciplinesController.php#L105) |
| `getList` | `/disciplines/get-list` | GET | view | [src/Controller/DisciplinesController.php:129](../../../hrm/src/Controller/DisciplinesController.php#L129) |
| `getDetail` | `/disciplines/get-detail/{id}` | GET | Kiểm trong action | [src/Controller/DisciplinesController.php:183](../../../hrm/src/Controller/DisciplinesController.php#L183) |
| `getOptions` | `/disciplines/get-options` | GET | Kiểm trong action | [src/Controller/DisciplinesController.php:203](../../../hrm/src/Controller/DisciplinesController.php#L203) |
| `saveAjax` | `/disciplines/save-ajax` | POST | create/edit | [src/Controller/DisciplinesController.php:220](../../../hrm/src/Controller/DisciplinesController.php#L220) |
| `deleteAjax` | `/disciplines/delete-ajax` | POST | delete | [src/Controller/DisciplinesController.php:383](../../../hrm/src/Controller/DisciplinesController.php#L383) |
| `download` | `/disciplines/download/{id}` | GET | view | [src/Controller/DisciplinesController.php:412](../../../hrm/src/Controller/DisciplinesController.php#L412) |

Mã quyền trong Policy hoặc Controller `disciplines.view`, `disciplines.create`, `disciplines.edit`, `disciplines.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `code`.
- **Cột grid** `actions`, `code`, `discipline_no`, `employee_name`, `type_name`, `date_issued`, `discipline_value`.
- **Nút** Thêm/sửa/xem/xóa và chọn/bỏ/tải tệp.
- **Trang con** `add`, `edit`, `view`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `—` | Có | 32 | — | [templates/element/Disciplines/form.php:7](../../../hrm/templates/element/Disciplines/form.php#L7) |
| `discipline_no` | text | `—` | Có | 32 | — | [templates/element/Disciplines/form.php:12](../../../hrm/templates/element/Disciplines/form.php#L12) |
| `discipline_level` | text | `—` | — | 32 | — | [templates/element/Disciplines/form.php:37](../../../hrm/templates/element/Disciplines/form.php#L37) |
| `discipline_reason` | textarea | `—` | — | 200 | — | [templates/element/Disciplines/form.php:67](../../../hrm/templates/element/Disciplines/form.php#L67) |
| `description_fault` | textarea | `—` | — | 1000 | — | [templates/element/Disciplines/form.php:72](../../../hrm/templates/element/Disciplines/form.php#L72) |
| `discipline_value` | number | `—` | — | — | — | [templates/element/Disciplines/form.php:77](../../../hrm/templates/element/Disciplines/form.php#L77) |
| `description` | textarea | `—` | — | 100 | — | [templates/element/Disciplines/form.php:82](../../../hrm/templates/element/Disciplines/form.php#L82) |
| `attachment` | file | `—` | — | — | — | [templates/element/Disciplines/form.php:89](../../../hrm/templates/element/Disciplines/form.php#L89) |
| `remove_attachment` | checkbox | `—` | — | — | — | [templates/element/Disciplines/form.php:92](../../../hrm/templates/element/Disciplines/form.php#L92) |

## Dữ liệu, validation và associations

- **Bảng** [disciplines](../migration/database-schema-evidence.md#disciplines). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L22<br>belongsTo `DisciplineTypes` foreignKey `discipline_type_id`, joinType `LEFT` L27<br>belongsTo `FaultTypes` foreignKey `fault_type_id`, joinType `LEFT` L32<br>belongsTo `SignedEmployees` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L37.

| Field | Validator trong Table |
| --- | --- |
| `code` | requirePresence L47, notEmptyString L48, maxLength L59 |
| `discipline_no` | requirePresence L50, notEmptyString L51, maxLength L61 |
| `discipline_level` | maxLength L63 |
| `employee_id` | requirePresence L53, notEmptyString L54 |
| `discipline_type_id` | requirePresence L56, notEmptyString L57 |
| `discipline_reason` | maxLength L65 |
| `description_fault` | maxLength L67 |
| `discipline_value` | numeric L77, allowEmptyString L78 |
| `description` | maxLength L69 |
| `created_by` | maxLength L71 |
| `modified_by` | maxLength L73 |
| `file_attached` | maxLength L75 |

Nguồn [src/Model/Table/DisciplinesTable.php](../../../hrm/src/Model/Table/DisciplinesTable.php).

## Quy tắc ghi, transaction và lỗi

Quyết định, DisciplineTypes/FaultTypes, tệp và người ký. Kiểm thiếu/thay/tải tệp theo quyền.

Điểm kiểm dữ liệu `requirePermission` [src/Controller/DisciplinesController.php:58](../../../hrm/src/Controller/DisciplinesController.php#L58).

Các điểm gọi transaction/khóa `saveAjax` [src/Controller/DisciplinesController.php:350](../../../hrm/src/Controller/DisciplinesController.php#L350) · `saveAjax` [src/Controller/DisciplinesController.php:354](../../../hrm/src/Controller/DisciplinesController.php#L354) · `saveAjax` [src/Controller/DisciplinesController.php:364](../../../hrm/src/Controller/DisciplinesController.php#L364) · `saveAjax` [src/Controller/DisciplinesController.php:376](../../../hrm/src/Controller/DisciplinesController.php#L376) · `deleteAjax` [src/Controller/DisciplinesController.php:393](../../../hrm/src/Controller/DisciplinesController.php#L393) · `deleteAjax` [src/Controller/DisciplinesController.php:397](../../../hrm/src/Controller/DisciplinesController.php#L397) · `deleteAjax` [src/Controller/DisciplinesController.php:402](../../../hrm/src/Controller/DisciplinesController.php#L402) · `deleteAjax` [src/Controller/DisciplinesController.php:406](../../../hrm/src/Controller/DisciplinesController.php#L406).

Status ghi tại nguồn 422 [src/Controller/DisciplinesController.php:245](../../../hrm/src/Controller/DisciplinesController.php#L245) · 422 [src/Controller/DisciplinesController.php:255](../../../hrm/src/Controller/DisciplinesController.php#L255) · 422 [src/Controller/DisciplinesController.php:271](../../../hrm/src/Controller/DisciplinesController.php#L271) · 422 [src/Controller/DisciplinesController.php:282](../../../hrm/src/Controller/DisciplinesController.php#L282) · 422 [src/Controller/DisciplinesController.php:287](../../../hrm/src/Controller/DisciplinesController.php#L287) · 422 [src/Controller/DisciplinesController.php:292](../../../hrm/src/Controller/DisciplinesController.php#L292) · 422 [src/Controller/DisciplinesController.php:309](../../../hrm/src/Controller/DisciplinesController.php#L309) · 422 [src/Controller/DisciplinesController.php:321](../../../hrm/src/Controller/DisciplinesController.php#L321) · 422 [src/Controller/DisciplinesController.php:339](../../../hrm/src/Controller/DisciplinesController.php#L339) · 500 [src/Controller/DisciplinesController.php:343](../../../hrm/src/Controller/DisciplinesController.php#L343) · 422 [src/Controller/DisciplinesController.php:360](../../../hrm/src/Controller/DisciplinesController.php#L360) · 500 [src/Controller/DisciplinesController.php:379](../../../hrm/src/Controller/DisciplinesController.php#L379) · 422 [src/Controller/DisciplinesController.php:398](../../../hrm/src/Controller/DisciplinesController.php#L398) · 500 [src/Controller/DisciplinesController.php:408](../../../hrm/src/Controller/DisciplinesController.php#L408).

Service liên quan [src/Service/HrmRecordAttachmentService.php](../../../hrm/src/Service/HrmRecordAttachmentService.php) · [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php) · [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử danh mục loại/lỗi đã xóa, quyết định trùng theo rule và quyền tải. Kiểm rollback khi thay tệp.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/DisciplinesController.php](../../../hrm/src/Controller/DisciplinesController.php) · [templates/Disciplines/add.php](../../../hrm/templates/Disciplines/add.php) · [templates/Disciplines/edit.php](../../../hrm/templates/Disciplines/edit.php) · [templates/Disciplines/index.php](../../../hrm/templates/Disciplines/index.php) · [templates/Disciplines/view.php](../../../hrm/templates/Disciplines/view.php) · [templates/element/Disciplines/form.php](../../../hrm/templates/element/Disciplines/form.php) · [templates/element/Disciplines/search.php](../../../hrm/templates/element/Disciplines/search.php) · [webroot/js/modules/disciplines.js](../../../hrm/webroot/js/modules/disciplines.js) · [src/Model/Table/DisciplinesTable.php](../../../hrm/src/Model/Table/DisciplinesTable.php) · [src/Model/Entity/Discipline.php](../../../hrm/src/Model/Entity/Discipline.php)
