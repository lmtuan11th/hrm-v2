# DisciplineTypes — Loại kỷ luật

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `index`. 

Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/discipline-types` | GET | view | [src/Controller/DisciplineTypesController.php:36](../../../hrm/src/Controller/DisciplineTypesController.php#L36) |
| `getList` | `/discipline-types/get-list` | GET | view | [src/Controller/DisciplineTypesController.php:47](../../../hrm/src/Controller/DisciplineTypesController.php#L47) |
| `getDetail` | `/discipline-types/get-detail/{id}` | GET | view | [src/Controller/DisciplineTypesController.php:78](../../../hrm/src/Controller/DisciplineTypesController.php#L78) |
| `saveAjax` | `/discipline-types/save-ajax` | POST | create/edit | [src/Controller/DisciplineTypesController.php:102](../../../hrm/src/Controller/DisciplineTypesController.php#L102) |
| `deleteAjax` | `/discipline-types/delete-ajax` | POST | delete | [src/Controller/DisciplineTypesController.php:182](../../../hrm/src/Controller/DisciplineTypesController.php#L182) |

Mã quyền trong Policy hoặc Controller `discipline_types.view`, `discipline_types.create`, `discipline_types.edit`, `discipline_types.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `code`, `name`.
- **Cột grid** `actions`, `code`, `description`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** —. Thêm/sửa V1 Modal, dự kiến V2 Modal.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | native | `—` | Có | 32 | — | [templates/element/DisciplineTypes/form.php:3](../../../hrm/templates/element/DisciplineTypes/form.php#L3) |
| `discipline_type_name` | native | `—` | Có | 50 | — | [templates/element/DisciplineTypes/form.php:7](../../../hrm/templates/element/DisciplineTypes/form.php#L7) |
| `description` | textarea | `—` | — | 100 | — | [templates/element/DisciplineTypes/form.php:11](../../../hrm/templates/element/DisciplineTypes/form.php#L11) |

## Dữ liệu, validation và associations

- **Bảng** [discipline_types](../migration/database-schema-evidence.md#discipline_types). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

| Field | Validator trong Table |
| --- | --- |
| `code` | requirePresence L26, notEmptyString L27, maxLength L32 |
| `discipline_type_name` | requirePresence L29, notEmptyString L30, maxLength L34 |
| `description` | maxLength L36 |
| `created_by` | maxLength L38 |
| `modified_by` | maxLength L40 |

Nguồn [src/Model/Table/DisciplineTypesTable.php](../../../hrm/src/Model/Table/DisciplineTypesTable.php).

## Quy tắc ghi, transaction và lỗi

Giữ các điều kiện chi tiết trong method được liệt kê và kiểm lại DDL nguồn.

Điểm kiểm dữ liệu `requirePermission` [src/Controller/DisciplineTypesController.php:18](../../../hrm/src/Controller/DisciplineTypesController.php#L18).

Các điểm gọi transaction/khóa `saveAjax` [src/Controller/DisciplineTypesController.php:151](../../../hrm/src/Controller/DisciplineTypesController.php#L151) · `saveAjax` [src/Controller/DisciplineTypesController.php:155](../../../hrm/src/Controller/DisciplineTypesController.php#L155) · `saveAjax` [src/Controller/DisciplineTypesController.php:164](../../../hrm/src/Controller/DisciplineTypesController.php#L164) · `saveAjax` [src/Controller/DisciplineTypesController.php:172](../../../hrm/src/Controller/DisciplineTypesController.php#L172) · `deleteAjax` [src/Controller/DisciplineTypesController.php:211](../../../hrm/src/Controller/DisciplineTypesController.php#L211) · `deleteAjax` [src/Controller/DisciplineTypesController.php:215](../../../hrm/src/Controller/DisciplineTypesController.php#L215) · `deleteAjax` [src/Controller/DisciplineTypesController.php:220](../../../hrm/src/Controller/DisciplineTypesController.php#L220) · `deleteAjax` [src/Controller/DisciplineTypesController.php:223](../../../hrm/src/Controller/DisciplineTypesController.php#L223).

Status ghi tại nguồn 422 [src/Controller/DisciplineTypesController.php:129](../../../hrm/src/Controller/DisciplineTypesController.php#L129) · 422 [src/Controller/DisciplineTypesController.php:144](../../../hrm/src/Controller/DisciplineTypesController.php#L144) · 422 [src/Controller/DisciplineTypesController.php:160](../../../hrm/src/Controller/DisciplineTypesController.php#L160) · 500 [src/Controller/DisciplineTypesController.php:178](../../../hrm/src/Controller/DisciplineTypesController.php#L178) · 422 [src/Controller/DisciplineTypesController.php:204](../../../hrm/src/Controller/DisciplineTypesController.php#L204) · 422 [src/Controller/DisciplineTypesController.php:216](../../../hrm/src/Controller/DisciplineTypesController.php#L216) · 500 [src/Controller/DisciplineTypesController.php:225](../../../hrm/src/Controller/DisciplineTypesController.php#L225).

Service liên quan [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử bắt buộc, độ dài, giá trị 0/null, tham chiếu và mã trùng theo rule nguồn.
2. Thử quyền, lọc/reset, giữ dữ liệu khi lưu lỗi, chống gửi lặp và xóa theo trạng thái tham chiếu.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/DisciplineTypesController.php](../../../hrm/src/Controller/DisciplineTypesController.php) · [templates/DisciplineTypes/index.php](../../../hrm/templates/DisciplineTypes/index.php) · [templates/element/DisciplineTypes/form.php](../../../hrm/templates/element/DisciplineTypes/form.php) · [templates/element/DisciplineTypes/search.php](../../../hrm/templates/element/DisciplineTypes/search.php) · [webroot/js/modules/reward-discipline-catalogs.js](../../../hrm/webroot/js/modules/reward-discipline-catalogs.js) · [src/Model/Table/DisciplineTypesTable.php](../../../hrm/src/Model/Table/DisciplineTypesTable.php) · [src/Model/Entity/DisciplineType.php](../../../hrm/src/Model/Entity/DisciplineType.php)
