# FaultTypes — Loại vi phạm

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `index`. 

Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/fault-types` | GET | view | [src/Controller/FaultTypesController.php:36](../../../hrm/src/Controller/FaultTypesController.php#L36) |
| `getList` | `/fault-types/get-list` | GET | view | [src/Controller/FaultTypesController.php:47](../../../hrm/src/Controller/FaultTypesController.php#L47) |
| `getDetail` | `/fault-types/get-detail/{id}` | GET | view | [src/Controller/FaultTypesController.php:78](../../../hrm/src/Controller/FaultTypesController.php#L78) |
| `saveAjax` | `/fault-types/save-ajax` | POST | create/edit | [src/Controller/FaultTypesController.php:102](../../../hrm/src/Controller/FaultTypesController.php#L102) |
| `deleteAjax` | `/fault-types/delete-ajax` | POST | delete | [src/Controller/FaultTypesController.php:182](../../../hrm/src/Controller/FaultTypesController.php#L182) |

Mã quyền trong Policy hoặc Controller `fault_types.view`, `fault_types.create`, `fault_types.edit`, `fault_types.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `code`, `name`.
- **Cột grid** `actions`, `code`, `description`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** —. Thêm/sửa V1 Modal, dự kiến V2 Modal.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | native | `—` | Có | 32 | — | [templates/element/FaultTypes/form.php:3](../../../hrm/templates/element/FaultTypes/form.php#L3) |
| `fault_type_name` | native | `—` | Có | 150 | — | [templates/element/FaultTypes/form.php:7](../../../hrm/templates/element/FaultTypes/form.php#L7) |
| `description` | textarea | `—` | — | 100 | — | [templates/element/FaultTypes/form.php:11](../../../hrm/templates/element/FaultTypes/form.php#L11) |

## Dữ liệu, validation và associations

- **Bảng** [fault_types](../migration/database-schema-evidence.md#fault_types). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

| Field | Validator trong Table |
| --- | --- |
| `code` | requirePresence L26, notEmptyString L27, maxLength L32 |
| `fault_type_name` | requirePresence L29, notEmptyString L30, maxLength L34 |
| `description` | maxLength L36 |
| `created_by` | maxLength L38 |
| `modified_by` | maxLength L40 |

Nguồn [src/Model/Table/FaultTypesTable.php](../../../hrm/src/Model/Table/FaultTypesTable.php).

## Quy tắc ghi, transaction và lỗi

Giữ các điều kiện chi tiết trong method được liệt kê và kiểm lại DDL nguồn.

Điểm kiểm dữ liệu `requirePermission` [src/Controller/FaultTypesController.php:18](../../../hrm/src/Controller/FaultTypesController.php#L18).

Các điểm gọi transaction/khóa `saveAjax` [src/Controller/FaultTypesController.php:151](../../../hrm/src/Controller/FaultTypesController.php#L151) · `saveAjax` [src/Controller/FaultTypesController.php:155](../../../hrm/src/Controller/FaultTypesController.php#L155) · `saveAjax` [src/Controller/FaultTypesController.php:164](../../../hrm/src/Controller/FaultTypesController.php#L164) · `saveAjax` [src/Controller/FaultTypesController.php:172](../../../hrm/src/Controller/FaultTypesController.php#L172) · `deleteAjax` [src/Controller/FaultTypesController.php:211](../../../hrm/src/Controller/FaultTypesController.php#L211) · `deleteAjax` [src/Controller/FaultTypesController.php:215](../../../hrm/src/Controller/FaultTypesController.php#L215) · `deleteAjax` [src/Controller/FaultTypesController.php:220](../../../hrm/src/Controller/FaultTypesController.php#L220) · `deleteAjax` [src/Controller/FaultTypesController.php:223](../../../hrm/src/Controller/FaultTypesController.php#L223).

Status ghi tại nguồn 422 [src/Controller/FaultTypesController.php:129](../../../hrm/src/Controller/FaultTypesController.php#L129) · 422 [src/Controller/FaultTypesController.php:144](../../../hrm/src/Controller/FaultTypesController.php#L144) · 422 [src/Controller/FaultTypesController.php:160](../../../hrm/src/Controller/FaultTypesController.php#L160) · 500 [src/Controller/FaultTypesController.php:178](../../../hrm/src/Controller/FaultTypesController.php#L178) · 422 [src/Controller/FaultTypesController.php:204](../../../hrm/src/Controller/FaultTypesController.php#L204) · 422 [src/Controller/FaultTypesController.php:216](../../../hrm/src/Controller/FaultTypesController.php#L216) · 500 [src/Controller/FaultTypesController.php:225](../../../hrm/src/Controller/FaultTypesController.php#L225).

Service liên quan [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử bắt buộc, độ dài, giá trị 0/null, tham chiếu và mã trùng theo rule nguồn.
2. Thử quyền, lọc/reset, giữ dữ liệu khi lưu lỗi, chống gửi lặp và xóa theo trạng thái tham chiếu.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/FaultTypesController.php](../../../hrm/src/Controller/FaultTypesController.php) · [templates/FaultTypes/index.php](../../../hrm/templates/FaultTypes/index.php) · [templates/element/FaultTypes/form.php](../../../hrm/templates/element/FaultTypes/form.php) · [templates/element/FaultTypes/search.php](../../../hrm/templates/element/FaultTypes/search.php) · [webroot/js/modules/reward-discipline-catalogs.js](../../../hrm/webroot/js/modules/reward-discipline-catalogs.js) · [src/Model/Table/FaultTypesTable.php](../../../hrm/src/Model/Table/FaultTypesTable.php) · [src/Model/Entity/FaultType.php](../../../hrm/src/Model/Entity/FaultType.php)
