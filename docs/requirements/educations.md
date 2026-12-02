# Educations — Trình độ học vấn

## Hợp đồng HRM V2 — Phase 4.2

Trang độc lập `/educations` trong **Danh mục nhân sự**. Mở thêm/sửa/xem trong cùng Bootstrap Modal theo Ethnics. Form nhập `code`, `education_name`, `description`, `order_no`, `graduation_id`. [Mẫu Ethnics](../development/hrm-crud-reference.md)

| Method | Route | Quyền |
| --- | --- | --- |
| GET | `/educations`, `/educations/get-educations`, `/educations/view/{id}` | `educations.view` |
| POST | `/educations/add` | `educations.create` |
| PUT | `/educations/edit/{id}` | `educations.edit` |
| DELETE | `/educations/delete/{id}` | `educations.delete` |
| GET | `/educations/get-options` | `educations.view` |

- Bảng `hrm.educations` có PK `id INT UNSIGNED` tự tăng. DDL cho phép NULL ở mã/tên, ứng dụng yêu cầu mã và tên khi tạo, tối đa 32/50 ký tự. Mô tả tối đa 100 ký tự, chuỗi trống được lưu thành NULL. PUT bỏ qua field giữ dữ liệu cũ. Giữ kiểu nullable cho `order_no INT signed`, `graduation_id INT UNSIGNED`. [DDL đã đối chiếu](../migration/database-schema-evidence.md#educations)
- Tìm keyword theo mã/tên, escape ký tự LIKE. Danh sách sắp mặc định theo ID giảm dần như V1. Grid phân trang client theo Ethnics, kiểm lại khối lượng dữ liệu khi nghiệm thu. Lọc và chọn liên kết từ `graduations` còn hiệu lực, sắp theo tên rồi ID. Endpoint trả `id/name`. Liên kết lịch sử được giữ khi sửa field khác.
- Danh sách và kiểm trùng dùng `is_deleted=0` hoặc NULL. Trùng mã đang hiệu lực trả 409 `DUPLICATE_CODE`. Mã của dòng đã xóa được dùng lại theo rule V1. Chặn xóa nếu còn tham chiếu hiệu lực ở `employees`. Ghi audit bằng ID đăng nhập dạng chuỗi, giữ người tạo khi sửa/xóa.
- Kiểm route/Policy, whitelist, validation, audit và xóa mềm bằng PHPUnit ngoại tuyến. CRUD MySQL/MariaDB, catalog quyền và số liệu thật chưa nghiệm thu. [Ca kiểm và trạng thái](../migration/phase-04-02-master-data-review.md)

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Graduation là danh mục cha. Giữ lọc/nạp option theo graduation_id.

Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/educations` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:69](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L69) |
| `getList` | `/educations/get-list` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:75](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L75) |
| `view` | `/educations/view/{id}` | GET | view | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:138](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L138) |
| `add` | `/educations/add` | GET, POST | add | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:148](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L148) |
| `edit` | `/educations/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:159](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L159) |
| `getOptions` | `/educations/get-options` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:171](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L171) |
| `delete` | `/educations/delete/{id}` | DELETE | delete | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L222) |

Mã quyền trong Policy hoặc Controller `educations.view`, `educations.create`, `educations.edit`, `educations.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `graduation_id`.
- **Cột grid** `code`, `education_name`, `graduation_id`, `order_no`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/EmployeeMasterCatalogConfig.php](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)

### Thông tin trình độ học vấn

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `order_no` | number | — | — | integer | — |
| `education_name` | text | — | Có | 50 | — |
| `graduation_id` | dropdown | `graduations` | — | — | — |
| `description` | textarea | — | — | 100 | — |

## Dữ liệu, validation và associations

- **Bảng** [educations](../migration/database-schema-evidence.md#educations). Đối chiếu kiểu vật lý, default, nullable, index và FK tại bằng chứng DDL.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `RefGraduation` className `Graduations`, foreignKey `graduation_id`, joinType `LEFT` L17.

| Field | Validator trong Table |
| --- | --- |
| `code` | notEmptyString L26, maxLength L28 |
| `education_name` | notEmptyString L27, maxLength L29 |
| `description` | maxLength L30 |

Nguồn [src/Model/Table/EducationsTable.php](../../../hrm/src/Model/Table/EducationsTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Graduation là danh mục cha. Giữ lọc/nạp option theo graduation_id.

Điểm kiểm dữ liệu `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:258](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L258).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L229) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:234](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L234) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:242](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L242) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:250](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L250) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:252](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L252) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L285) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L296) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L304) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:306](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L306).

Status ghi tại nguồn 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:182](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L182) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:189](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L189) · 500 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:200](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L200) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:235](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L235) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:247](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L247) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L269) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L280) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:301](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L301).

Service liên quan [src/Service/EmployeeMasterCatalogService.php](../../../hrm/src/Service/EmployeeMasterCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử bắt buộc, độ dài, giá trị 0/null, tham chiếu và mã trùng theo rule nguồn.
2. Thử quyền, lọc/reset, giữ dữ liệu khi lưu lỗi, chống gửi lặp và xóa theo trạng thái tham chiếu.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/EducationsController.php](../../../hrm/src/Controller/EducationsController.php) · [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php) · [src/Policy/EducationsTablePolicy.php](../../../hrm/src/Policy/EducationsTablePolicy.php) · [templates/Educations/add.php](../../../hrm/templates/Educations/add.php) · [templates/Educations/edit.php](../../../hrm/templates/Educations/edit.php) · [templates/Educations/index.php](../../../hrm/templates/Educations/index.php) · [webroot/js/modules/employee-master-catalog.js](../../../hrm/webroot/js/modules/employee-master-catalog.js) · [src/Model/Table/EducationsTable.php](../../../hrm/src/Model/Table/EducationsTable.php) · [src/Model/Entity/Education.php](../../../hrm/src/Model/Entity/Education.php)
