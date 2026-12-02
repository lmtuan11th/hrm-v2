# LaborForms — Hình thức lao động

## Hợp đồng HRM V2 — Phase 4.2

Trang độc lập `/labor-forms` trong **Danh mục nhân sự**. Mở thêm/sửa/xem trong cùng Bootstrap Modal theo Ethnics. Form nhập `code`, `labor_form_name`, `description`, `job_title_id`, `bonus_rate`. [Mẫu Ethnics](../development/hrm-crud-reference.md)

| Method | Route | Quyền |
| --- | --- | --- |
| GET | `/labor-forms`, `/labor-forms/get-labor-forms`, `/labor-forms/view/{id}` | `labor_forms.view` |
| POST | `/labor-forms/add` | `labor_forms.create` |
| PUT | `/labor-forms/edit/{id}` | `labor_forms.edit` |
| DELETE | `/labor-forms/delete/{id}` | `labor_forms.delete` |
| GET | `/labor-forms/get-options` | `labor_forms.view` |

- Bảng `hrm.labor_forms` có PK `id INT UNSIGNED` tự tăng. DDL cho phép NULL ở mã/tên, ứng dụng yêu cầu mã và tên khi tạo, tối đa 32/50 ký tự. Mô tả tối đa 100 ký tự, chuỗi trống được lưu thành NULL. PUT bỏ qua field giữ dữ liệu cũ. Giữ kiểu nullable cho `job_title_id INT UNSIGNED`, `bonus_rate DECIMAL(12,4)`. [DDL đã đối chiếu](../migration/database-schema-evidence.md#labor_forms)
- Tìm keyword theo mã/tên, escape ký tự LIKE. Danh sách sắp mặc định theo ID giảm dần như V1. Grid phân trang client theo Ethnics, kiểm lại khối lượng dữ liệu khi nghiệm thu. Lọc và chọn liên kết từ `job_titles` còn hiệu lực, sắp theo tên rồi ID. Endpoint trả `id/name`. Liên kết lịch sử được giữ khi sửa field khác. Các giá trị DECIMAL gửi dưới dạng chuỗi hoặc số nguyên để bảo toàn precision và scale.
- Danh sách và kiểm trùng dùng `is_deleted=0` hoặc NULL. Trùng mã đang hiệu lực trả 409 `DUPLICATE_CODE`. Mã của dòng đã xóa được dùng lại theo rule V1. Chặn xóa nếu còn tham chiếu hiệu lực ở `employees`, `work_histories`, `job_titles`. Ghi audit bằng ID đăng nhập dạng chuỗi, giữ người tạo khi sửa/xóa.
- Kiểm route/Policy, whitelist, validation, audit và xóa mềm bằng PHPUnit ngoại tuyến. CRUD MySQL/MariaDB, catalog quyền và số liệu thật chưa nghiệm thu. [Ca kiểm và trạng thái](../migration/phase-04-02-master-data-review.md)

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. 

Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/labor-forms` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:69](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L69) |
| `getList` | `/labor-forms/get-list` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:75](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L75) |
| `view` | `/labor-forms/view/{id}` | GET | view | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:138](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L138) |
| `add` | `/labor-forms/add` | GET, POST | add | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:148](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L148) |
| `edit` | `/labor-forms/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:159](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L159) |
| `getOptions` | `/labor-forms/get-options` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:171](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L171) |
| `delete` | `/labor-forms/delete/{id}` | DELETE | delete | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L222) |

Mã quyền trong Policy hoặc Controller `labor_forms.view`, `labor_forms.create`, `labor_forms.edit`, `labor_forms.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `job_title_id`.
- **Cột grid** `code`, `labor_form_name`, `job_title_id`, `bonus_rate`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/EmployeeMasterCatalogConfig.php](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)

### Thông tin hình thức lao động

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `labor_form_name` | text | — | Có | 50 | — |
| `job_title_id` | dropdown | `job_titles` | — | — | — |
| `bonus_rate` | number | — | — | decimal | — |
| `description` | textarea | — | — | 100 | — |

## Dữ liệu, validation và associations

- **Bảng** [labor_forms](../migration/database-schema-evidence.md#labor_forms). Đối chiếu kiểu vật lý, default, nullable, index và FK tại bằng chứng DDL.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `RefJobTitle` className `JobTitles`, foreignKey `job_title_id`, joinType `LEFT` L17.

| Field | Validator trong Table |
| --- | --- |
| `code` | notEmptyString L26, maxLength L28 |
| `labor_form_name` | notEmptyString L27, maxLength L29 |
| `description` | maxLength L30 |

Nguồn [src/Model/Table/LaborFormsTable.php](../../../hrm/src/Model/Table/LaborFormsTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Giữ các điều kiện chi tiết trong method được liệt kê và kiểm lại DDL nguồn.

Điểm kiểm dữ liệu `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:258](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L258).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L229) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:234](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L234) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:242](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L242) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:250](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L250) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:252](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L252) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L285) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L296) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L304) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:306](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L306).

Status ghi tại nguồn 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:182](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L182) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:189](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L189) · 500 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:200](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L200) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:235](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L235) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:247](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L247) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L269) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L280) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:301](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L301).

Service liên quan [src/Service/EmployeeMasterCatalogService.php](../../../hrm/src/Service/EmployeeMasterCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử bắt buộc, độ dài, giá trị 0/null, tham chiếu và mã trùng theo rule nguồn.
2. Thử quyền, lọc/reset, giữ dữ liệu khi lưu lỗi, chống gửi lặp và xóa theo trạng thái tham chiếu.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/LaborFormsController.php](../../../hrm/src/Controller/LaborFormsController.php) · [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php) · [src/Policy/LaborFormsTablePolicy.php](../../../hrm/src/Policy/LaborFormsTablePolicy.php) · [templates/LaborForms/add.php](../../../hrm/templates/LaborForms/add.php) · [templates/LaborForms/edit.php](../../../hrm/templates/LaborForms/edit.php) · [templates/LaborForms/index.php](../../../hrm/templates/LaborForms/index.php) · [webroot/js/modules/employee-master-catalog.js](../../../hrm/webroot/js/modules/employee-master-catalog.js) · [src/Model/Table/LaborFormsTable.php](../../../hrm/src/Model/Table/LaborFormsTable.php) · [src/Model/Entity/LaborForm.php](../../../hrm/src/Model/Entity/LaborForm.php)
