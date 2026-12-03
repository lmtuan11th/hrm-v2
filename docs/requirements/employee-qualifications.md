# EmployeeQualifications — Trình độ chuyên môn

## Triển khai Phase 7

Trang `/employee-qualifications` dùng danh sách riêng và cùng một modal để thêm, sửa và xem chi tiết. Grid phân trang server, ghim cột Thao tác và hỗ trợ từ khóa cùng bộ lọc nhân viên, trình độ tốt nghiệp. [Màn hình V2](../../templates/EmployeeQualifications/index.php)

| Action V2 | HTTP | Quyền |
| --- | --- | --- |
| `/`, `/get-list`, `/view/{id}`, `/get-options` | GET | `employee_qualifications.view` |
| `/add` | POST | `employee_qualifications.create` |
| `/edit/{id}` | PUT partial | `employee_qualifications.edit` |
| `/delete/{id}` | DELETE | `employee_qualifications.delete` |

`employee_id` bắt buộc. `graduation_id` tùy chọn và lấy từ Graduations. Năm tốt nghiệp là số nguyên dương; chuyên ngành, cơ sở đào tạo và xếp loại là văn bản. Các bản ghi chuyên môn giữ riêng với `Employees.graduation_id` và `Employees.education_id`. [Service V1](../../../hrm/src/Service/EmployeeQualificationService.php) · [DDL tham chiếu](../../data/reference/hrm.sql#L1485)

`employee_qualifications` dùng PK unsigned, audit actor `created_by/modified_by` kiểu chuỗi và mốc `created/modified`. Cờ `is_deleted=0/NULL` là hiệu lực. DDL có index thường, nên mã giống nhau vẫn hợp lệ. Khi lưu, server kiểm tra các liên kết theo nguồn V1. V2 trả 422 cho field không hợp lệ, giữ field bỏ qua trên PUT và ghi riêng row hồ sơ. [Controller V2](../../src/Controller/EmployeeQualificationsController.php) · [Table V2](../../src/Model/Table/EmployeeQualificationsTable.php) · [Ca kiểm thử](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php)

## Phạm vi đã khảo sát trong V1

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `details`, `edit`, `index`. Giữ Employees và Graduations, các field bằng cấp, ngày/giá trị nguồn theo form.

V1 có trang riêng và form full-page. Phase 7 chuyển form sang modal theo mẫu nghiệp vụ V2. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/employee-qualifications` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/EmployeeQualificationsController.php:18](../../../hrm/src/Controller/EmployeeQualificationsController.php#L18) |
| `getList` | `/employee-qualifications/get-list` | GET | index | [src/Controller/EmployeeQualificationsController.php:35](../../../hrm/src/Controller/EmployeeQualificationsController.php#L35) |
| `getOptions` | `/employee-qualifications/get-options` | GET | index | [src/Controller/EmployeeQualificationsController.php:179](../../../hrm/src/Controller/EmployeeQualificationsController.php#L179) |
| `view` | `/employee-qualifications/view/{id}` | GET | view | [src/Controller/EmployeeQualificationsController.php:192](../../../hrm/src/Controller/EmployeeQualificationsController.php#L192) |
| `add` | `/employee-qualifications/add` | GET, POST | add | [src/Controller/EmployeeQualificationsController.php:226](../../../hrm/src/Controller/EmployeeQualificationsController.php#L226) |
| `edit` | `/employee-qualifications/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/EmployeeQualificationsController.php:240](../../../hrm/src/Controller/EmployeeQualificationsController.php#L240) |
| `details` | `/employee-qualifications/details/{id}` | GET | view | [src/Controller/EmployeeQualificationsController.php:255](../../../hrm/src/Controller/EmployeeQualificationsController.php#L255) |
| `delete` | `/employee-qualifications/delete/{id}` | DELETE | delete | [src/Controller/EmployeeQualificationsController.php:264](../../../hrm/src/Controller/EmployeeQualificationsController.php#L264) |

Mã quyền trong Policy hoặc Controller `employee_qualifications.view`, `employee_qualifications.create`, `employee_qualifications.edit`, `employee_qualifications.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `keyword`, `page`, `pageSize`, `sortBy`, `sortDirection`.
- **Cột grid** Xem template và JS nguồn.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con V1** `add`, `details`, `edit` dùng form full-page.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `—` | — | 32 | — | [templates/element/EmployeeQualifications/form.php:7](../../../hrm/templates/element/EmployeeQualifications/form.php#L7) |
| `employee_id` | dropdown | `employees` | Có | — | — | [templates/element/EmployeeQualifications/form.php:8](../../../hrm/templates/element/EmployeeQualifications/form.php#L8) |
| `graduation_id` | dropdown | `graduations` | — | — | — | [templates/element/EmployeeQualifications/form.php:9](../../../hrm/templates/element/EmployeeQualifications/form.php#L9) |
| `subject` | text | `—` | — | 100 | — | [templates/element/EmployeeQualifications/form.php:10](../../../hrm/templates/element/EmployeeQualifications/form.php#L10) |
| `academy` | text | `—` | — | 100 | — | [templates/element/EmployeeQualifications/form.php:11](../../../hrm/templates/element/EmployeeQualifications/form.php#L11) |
| `grade` | text | `—` | — | 50 | — | [templates/element/EmployeeQualifications/form.php:12](../../../hrm/templates/element/EmployeeQualifications/form.php#L12) |
| `year` | number | `—` | — | — | — | [templates/element/EmployeeQualifications/form.php:13](../../../hrm/templates/element/EmployeeQualifications/form.php#L13) |
| `description` | textarea | `—` | — | 100 | — | [templates/element/EmployeeQualifications/form.php:14](../../../hrm/templates/element/EmployeeQualifications/form.php#L14) |

## Dữ liệu, validation và associations

- **Bảng** [employee_qualifications](../migration/database-schema-evidence.md#employee_qualifications). Kiểu vật lý, default, nullable và index đã đối chiếu trên DDL tham chiếu. Runtime chờ đối chiếu riêng.
- **Audit và cờ lưu trữ** `is_deleted`, `created_by`, `modified_by`, `created`, `modified`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `Graduations` foreignKey `graduation_id`, joinType `LEFT` L24.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L34 |
| `employee_id` | integer L36, requirePresence L37, notEmptyString L38 |
| `graduation_id` | integer L40 |
| `subject` | scalar L42 |
| `academy` | scalar L44 |
| `grade` | scalar L46 |
| `year` | integer L48 |
| `description` | scalar L50 |

Nguồn [src/Model/Table/EmployeeQualificationsTable.php](../../../hrm/src/Model/Table/EmployeeQualificationsTable.php).

## Quy tắc ghi, transaction và lỗi

Giữ Employees và Graduations, các field bằng cấp, ngày/giá trị nguồn theo form.

Điểm kiểm dữ liệu `saveRecord` [src/Controller/EmployeeQualificationsController.php:296](../../../hrm/src/Controller/EmployeeQualificationsController.php#L296) · `validationError` [src/Controller/EmployeeQualificationsController.php:376](../../../hrm/src/Controller/EmployeeQualificationsController.php#L376).

Các điểm gọi transaction/khóa `delete` [src/Controller/EmployeeQualificationsController.php:271](../../../hrm/src/Controller/EmployeeQualificationsController.php#L271) · `delete` [src/Controller/EmployeeQualificationsController.php:279](../../../hrm/src/Controller/EmployeeQualificationsController.php#L279) · `delete` [src/Controller/EmployeeQualificationsController.php:284](../../../hrm/src/Controller/EmployeeQualificationsController.php#L284) · `delete` [src/Controller/EmployeeQualificationsController.php:286](../../../hrm/src/Controller/EmployeeQualificationsController.php#L286) · `saveRecord` [src/Controller/EmployeeQualificationsController.php:325](../../../hrm/src/Controller/EmployeeQualificationsController.php#L325) · `saveRecord` [src/Controller/EmployeeQualificationsController.php:339](../../../hrm/src/Controller/EmployeeQualificationsController.php#L339) · `saveRecord` [src/Controller/EmployeeQualificationsController.php:344](../../../hrm/src/Controller/EmployeeQualificationsController.php#L344) · `saveRecord` [src/Controller/EmployeeQualificationsController.php:346](../../../hrm/src/Controller/EmployeeQualificationsController.php#L346).

Status ghi tại nguồn 422 [src/Controller/EmployeeQualificationsController.php:382](../../../hrm/src/Controller/EmployeeQualificationsController.php#L382).

Service liên quan [src/Service/EmployeeQualificationService.php](../../../hrm/src/Service/EmployeeQualificationService.php) · [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/EmployeeQualificationsController.php](../../../hrm/src/Controller/EmployeeQualificationsController.php) · [src/Policy/EmployeeQualificationsTablePolicy.php](../../../hrm/src/Policy/EmployeeQualificationsTablePolicy.php) · [templates/EmployeeQualifications/add.php](../../../hrm/templates/EmployeeQualifications/add.php) · [templates/EmployeeQualifications/details.php](../../../hrm/templates/EmployeeQualifications/details.php) · [templates/EmployeeQualifications/edit.php](../../../hrm/templates/EmployeeQualifications/edit.php) · [templates/EmployeeQualifications/index.php](../../../hrm/templates/EmployeeQualifications/index.php) · [templates/element/EmployeeQualifications/assets.php](../../../hrm/templates/element/EmployeeQualifications/assets.php) · [templates/element/EmployeeQualifications/form.php](../../../hrm/templates/element/EmployeeQualifications/form.php) · [templates/element/EmployeeQualifications/form_page.php](../../../hrm/templates/element/EmployeeQualifications/form_page.php) · [templates/element/EmployeeQualifications/search.php](../../../hrm/templates/element/EmployeeQualifications/search.php) · [webroot/js/modules/employee-qualifications.js](../../../hrm/webroot/js/modules/employee-qualifications.js) · [src/Model/Table/EmployeeQualificationsTable.php](../../../hrm/src/Model/Table/EmployeeQualificationsTable.php) · [src/Model/Entity/EmployeeQualification.php](../../../hrm/src/Model/Entity/EmployeeQualification.php)
