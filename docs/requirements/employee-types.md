# EmployeeTypes — Loại nhân viên

## Hợp đồng HRM V2 — Phase 4.2

Trang độc lập `/employee-types` trong **Danh mục nhân sự**. Mở thêm/sửa/xem trong cùng Bootstrap Modal theo Ethnics. Form nhập `code`, `employee_type_name`, `description`, `bonus_rate`. [Mẫu Ethnics](../development/hrm-crud-reference.md)

| Method | Route | Quyền |
| --- | --- | --- |
| GET | `/employee-types`, `/employee-types/get-employee-types`, `/employee-types/view/{id}` | `employee_types.view` |
| POST | `/employee-types/add` | `employee_types.create` |
| PUT | `/employee-types/edit/{id}` | `employee_types.edit` |
| DELETE | `/employee-types/delete/{id}` | `employee_types.delete` |

- Bảng `hrm.employee_types` có PK `id INT UNSIGNED` tự tăng. DDL cho phép NULL ở mã/tên, ứng dụng yêu cầu mã và tên khi tạo, tối đa 32/50 ký tự. Mô tả tối đa 100 ký tự, chuỗi trống được lưu thành NULL. PUT bỏ qua field giữ dữ liệu cũ. Giữ kiểu nullable cho `bonus_rate DECIMAL(18,6)`. [DDL đã đối chiếu](../migration/database-schema-evidence.md#employee_types)
- Tìm keyword theo mã/tên, escape ký tự LIKE. Danh sách sắp mặc định theo ID giảm dần như V1. Grid phân trang client theo Ethnics, kiểm lại khối lượng dữ liệu khi nghiệm thu. Các giá trị DECIMAL gửi dưới dạng chuỗi hoặc số nguyên để bảo toàn precision và scale.
- Danh sách và kiểm trùng dùng `is_deleted=0` hoặc NULL. Trùng mã đang hiệu lực trả 409 `DUPLICATE_CODE`. Mã của dòng đã xóa được dùng lại theo rule V1. Chặn xóa nếu còn tham chiếu hiệu lực ở `employees`, `work_histories`, `job_titles`. Ghi audit bằng ID đăng nhập dạng chuỗi, giữ người tạo khi sửa/xóa.
- Kiểm route/Policy, whitelist, validation, audit và xóa mềm bằng PHPUnit ngoại tuyến. CRUD MySQL/MariaDB, catalog quyền và số liệu thật chưa nghiệm thu. [Ca kiểm và trạng thái](../migration/phase-04-02-master-data-review.md)

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. 

Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/employee-types` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:69](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L69) |
| `getList` | `/employee-types/get-list` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:75](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L75) |
| `view` | `/employee-types/view/{id}` | GET | view | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:138](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L138) |
| `add` | `/employee-types/add` | GET, POST | add | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:148](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L148) |
| `edit` | `/employee-types/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:159](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L159) |
| `getOptions` | `/employee-types/get-options` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:171](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L171) |
| `delete` | `/employee-types/delete/{id}` | DELETE | delete | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L222) |

Mã quyền trong Policy hoặc Controller `employee_types.view`, `employee_types.create`, `employee_types.edit`, `employee_types.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** Tìm qua getList và form nhóm..
- **Cột grid** `code`, `employee_type_name`, `bonus_rate`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/EmployeeMasterCatalogConfig.php](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)

### Thông tin loại nhân viên

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `employee_type_name` | text | — | Có | 50 | — |
| `bonus_rate` | number | — | — | decimal | — |
| `description` | textarea | — | — | 100 | — |

## Dữ liệu, validation và associations

- **Bảng** [employee_types](../migration/database-schema-evidence.md#employee_types). Đối chiếu kiểu vật lý, default, nullable, index và FK tại bằng chứng DDL.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** —.

| Field | Validator trong Table |
| --- | --- |
| `code` | notEmptyString L22, maxLength L24 |
| `employee_type_name` | notEmptyString L23, maxLength L25 |
| `description` | maxLength L26 |

Nguồn [src/Model/Table/EmployeeTypesTable.php](../../../hrm/src/Model/Table/EmployeeTypesTable.php).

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

[src/Controller/EmployeeTypesController.php](../../../hrm/src/Controller/EmployeeTypesController.php) · [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php) · [src/Policy/EmployeeTypesTablePolicy.php](../../../hrm/src/Policy/EmployeeTypesTablePolicy.php) · [templates/EmployeeTypes/add.php](../../../hrm/templates/EmployeeTypes/add.php) · [templates/EmployeeTypes/edit.php](../../../hrm/templates/EmployeeTypes/edit.php) · [templates/EmployeeTypes/index.php](../../../hrm/templates/EmployeeTypes/index.php) · [webroot/js/modules/employee-master-catalog.js](../../../hrm/webroot/js/modules/employee-master-catalog.js) · [src/Model/Table/EmployeeTypesTable.php](../../../hrm/src/Model/Table/EmployeeTypesTable.php) · [src/Model/Entity/EmployeeType.php](../../../hrm/src/Model/Entity/EmployeeType.php)
