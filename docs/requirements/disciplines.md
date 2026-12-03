# Disciplines — Kỷ luật

## Triển khai Phase 7.7

Trang `/disciplines` dùng jqxGrid với thao tác ghim đầu, sắp xếp và phân trang server. Bộ lọc gồm mã, nhân viên, loại kỷ luật và khoảng ngày quyết định. Thêm, sửa và xem dùng cùng modal. [Màn hình V2](../../templates/Disciplines/index.php)

| URL tương đối dưới `/disciplines` | Phương thức | Quyền V2 |
| --- | --- | --- |
| `/`, `/get-list`, `/get-options`, `/view/{id}`, `/download/{id}` | GET | `disciplines.view` |
| `/add` | POST JSON hoặc multipart | `disciplines.create` |
| `/edit/{id}` | PUT JSON partial hoặc POST multipart có tệp | `disciplines.edit` |
| `/delete/{id}` | DELETE | `disciplines.delete` |

Mã, số quyết định, nhân viên và loại kỷ luật là bắt buộc khi lưu. Mã đã tồn tại, kể cả ở hàng đã xóa, trả 409. Số quyết định có thể lặp. Người ký và loại vi phạm là tùy chọn. Loại vi phạm và loại kỷ luật có nguồn riêng, không lọc danh mục này theo danh mục kia. `discipline_level` là chuỗi và thời hạn dùng `date_start/date_end`.

Ngày từ form theo ngày lịch. Cột DATETIME cho phép NULL. Khi sửa ngày, V2 giữ giờ đã lưu. Khi xóa ngày, lưu NULL. Cuối kỳ hiệu lực có thể trống hoặc bằng/sau ngày bắt đầu. `discipline_value` dùng chuỗi thập phân không âm dài tối đa 16 chữ số nguyên và 2 chữ số lẻ, tương ứng `DECIMAL(18,2)`. Khoảng ngày quyết định bao gồm cả ngày cuối.

PK và ID liên kết là INT signed. Bản ghi chính hiệu lực khi `is_deleted=0`. Ghi giữ audit actor chuỗi và `created_by` cũ. Lựa chọn mới yêu cầu liên kết `is_deleted=0`. Chi tiết ghép nhãn từ bản ghi đã lưu để hiện danh mục/người lịch sử, và PUT giữ giá trị cũ khi sửa trường khác. [DDL](../../data/reference/hrm.sql#L933) · [Table V2](../../src/Model/Table/DisciplinesTable.php)

Tệp cho phép PDF, JPG, PNG hoặc DOCX tối đa 10 MB. Giữ path do server sinh, read/download qua quyền `.view`. Tệp cũ chỉ được dọn sau khi lưu thành công và xác nhận không còn hàng cùng module tham chiếu. Xóa mềm giữ tệp. [Quy trình và kho tệp](../business/employee-rewards-disciplines.md)

## Khảo sát HRM V1

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`, `view`. Quyết định, DisciplineTypes/FaultTypes, tệp và người ký. Kiểm thiếu/thay/tải tệp theo quyền.

V1 có trang danh sách riêng và form full-page. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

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

- **Tìm kiếm** `code`, `employee_id`, `discipline_type_id`, `date_from`, `date_to`.
- **Cột grid** `actions`, `code`, `discipline_no`, `employee_name`, `type_name`, `date_issued`, `discipline_value`.
- **Nút** Thêm/sửa/xem/xóa và chọn/bỏ/tải tệp.
- **Trang con V1** `add`, `edit`, `view` dùng form full-page.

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

- **Bảng** [disciplines](../migration/database-schema-evidence.md#disciplines). Kiểu vật lý, nullable, default và indexes đã đối chiếu DDL tham chiếu. Metadata runtime chờ kiểm riêng.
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
