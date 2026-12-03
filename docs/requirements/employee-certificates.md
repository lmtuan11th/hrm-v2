# EmployeeCertificates — Chứng chỉ

## Triển khai Phase 7

Trang `/employee-certificates` dùng danh sách riêng và cùng một modal để thêm, sửa và xem chi tiết. Grid phân trang server, ghim cột Thao tác và hỗ trợ từ khóa cùng bộ lọc nhân viên, cờ hành nghề. [Màn hình V2](../../templates/EmployeeCertificates/index.php)

| Action V2 | HTTP | Quyền |
| --- | --- | --- |
| `/`, `/get-list`, `/view/{id}` | GET | `employee_certificates.view` |
| `/add` | POST | `employee_certificates.create` |
| `/edit/{id}` | PUT partial | `employee_certificates.edit` |
| `/delete/{id}` | DELETE | `employee_certificates.delete` |

`employee_id` bắt buộc. `date_issue` và `date_expired` là DATETIME nullable. Giữ giờ khi đọc và ghi, cho phép bỏ trống ngày hết hạn và từ chối hết hạn trước ngày cấp khi cả hai có giá trị. `is_practicing` là `0/1/NULL` và lọc `0` theo giá trị chính xác. Cảnh báo và lịch xử lý chứng chỉ chờ nghiệp vụ tương lai. [Service V1](../../../hrm/src/Service/EmployeeCertificateService.php) · [DDL tham chiếu](../../data/reference/hrm.sql#L1320)

`employee_certificates` dùng PK unsigned, audit actor `created_by/modified_by` kiểu chuỗi và mốc `created/modified`. Cờ `is_deleted=0/NULL` là hiệu lực. DDL có index thường, nên mã giống nhau vẫn hợp lệ. Khi lưu, server kiểm tra các liên kết theo nguồn V1. V2 trả 422 cho field không hợp lệ, giữ field bỏ qua trên PUT và ghi riêng row hồ sơ. [Controller V2](../../src/Controller/EmployeeCertificatesController.php) · [Table V2](../../src/Model/Table/EmployeeCertificatesTable.php) · [Ca kiểm thử](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php)

## Phạm vi đã khảo sát trong V1

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `details`, `edit`, `index`. Giữ chuyên khoa, nơi cấp, ngày cấp/hết hạn và cờ hành nghề.

V1 có trang riêng và form full-page. Phase 7 chuyển form sang modal theo mẫu nghiệp vụ V2. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/employee-certificates` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/EmployeeCertificatesController.php:18](../../../hrm/src/Controller/EmployeeCertificatesController.php#L18) |
| `getList` | `/employee-certificates/get-list` | GET | index | [src/Controller/EmployeeCertificatesController.php:35](../../../hrm/src/Controller/EmployeeCertificatesController.php#L35) |
| `getOptions` | `/employee-certificates/get-options` | GET | index | [src/Controller/EmployeeCertificatesController.php:185](../../../hrm/src/Controller/EmployeeCertificatesController.php#L185) |
| `view` | `/employee-certificates/view/{id}` | GET | view | [src/Controller/EmployeeCertificatesController.php:198](../../../hrm/src/Controller/EmployeeCertificatesController.php#L198) |
| `add` | `/employee-certificates/add` | GET, POST | add | [src/Controller/EmployeeCertificatesController.php:235](../../../hrm/src/Controller/EmployeeCertificatesController.php#L235) |
| `edit` | `/employee-certificates/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/EmployeeCertificatesController.php:249](../../../hrm/src/Controller/EmployeeCertificatesController.php#L249) |
| `details` | `/employee-certificates/details/{id}` | GET | view | [src/Controller/EmployeeCertificatesController.php:264](../../../hrm/src/Controller/EmployeeCertificatesController.php#L264) |
| `delete` | `/employee-certificates/delete/{id}` | DELETE | delete | [src/Controller/EmployeeCertificatesController.php:273](../../../hrm/src/Controller/EmployeeCertificatesController.php#L273) |

Mã quyền trong Policy hoặc Controller `employee_certificates.view`, `employee_certificates.create`, `employee_certificates.edit`, `employee_certificates.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `keyword`, `page`, `pageSize`, `sortBy`, `sortDirection`.
- **Cột grid** Xem template và JS nguồn.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con V1** `add`, `details`, `edit` dùng form full-page.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `—` | — | 32 | — | [templates/element/EmployeeCertificates/form.php:7](../../../hrm/templates/element/EmployeeCertificates/form.php#L7) |
| `employee_id` | dropdown | `employees` | Có | — | — | [templates/element/EmployeeCertificates/form.php:8](../../../hrm/templates/element/EmployeeCertificates/form.php#L8) |
| `speciality` | text | `—` | — | 100 | — | [templates/element/EmployeeCertificates/form.php:9](../../../hrm/templates/element/EmployeeCertificates/form.php#L9) |
| `place_issue` | textarea | `—` | — | 500 | — | [templates/element/EmployeeCertificates/form.php:10](../../../hrm/templates/element/EmployeeCertificates/form.php#L10) |
| `date_issue` | datetime | `—` | — | — | — | [templates/element/EmployeeCertificates/form.php:11](../../../hrm/templates/element/EmployeeCertificates/form.php#L11) |
| `date_expired` | datetime | `—` | — | — | — | [templates/element/EmployeeCertificates/form.php:12](../../../hrm/templates/element/EmployeeCertificates/form.php#L12) |
| `is_practicing` | checkbox | `—` | — | — | — | [templates/element/EmployeeCertificates/form.php:13](../../../hrm/templates/element/EmployeeCertificates/form.php#L13) |
| `description` | textarea | `—` | — | 100 | — | [templates/element/EmployeeCertificates/form.php:14](../../../hrm/templates/element/EmployeeCertificates/form.php#L14) |

## Dữ liệu, validation và associations

- **Bảng** [employee_certificates](../migration/database-schema-evidence.md#employee_certificates). Kiểu vật lý, default, nullable và index đã đối chiếu trên DDL tham chiếu. Runtime chờ đối chiếu riêng.
- **Audit và cờ lưu trữ** `is_deleted`, `created_by`, `modified_by`, `created`, `modified`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L30 |
| `employee_id` | integer L32, requirePresence L33, notEmptyString L34 |
| `date_issue` | dateTime L36 |
| `date_expired` | dateTime L38 |
| `speciality` | scalar L40 |
| `place_issue` | scalar L42 |
| `is_practicing` | boolean L44 |
| `description` | scalar L46 |

Nguồn [src/Model/Table/EmployeeCertificatesTable.php](../../../hrm/src/Model/Table/EmployeeCertificatesTable.php).

## Quy tắc ghi, transaction và lỗi

Giữ chuyên khoa, nơi cấp, ngày cấp/hết hạn và cờ hành nghề.

Điểm kiểm dữ liệu `saveRecord` [src/Controller/EmployeeCertificatesController.php:305](../../../hrm/src/Controller/EmployeeCertificatesController.php#L305) · `validationError` [src/Controller/EmployeeCertificatesController.php:385](../../../hrm/src/Controller/EmployeeCertificatesController.php#L385).

Các điểm gọi transaction/khóa `delete` [src/Controller/EmployeeCertificatesController.php:280](../../../hrm/src/Controller/EmployeeCertificatesController.php#L280) · `delete` [src/Controller/EmployeeCertificatesController.php:288](../../../hrm/src/Controller/EmployeeCertificatesController.php#L288) · `delete` [src/Controller/EmployeeCertificatesController.php:293](../../../hrm/src/Controller/EmployeeCertificatesController.php#L293) · `delete` [src/Controller/EmployeeCertificatesController.php:295](../../../hrm/src/Controller/EmployeeCertificatesController.php#L295) · `saveRecord` [src/Controller/EmployeeCertificatesController.php:334](../../../hrm/src/Controller/EmployeeCertificatesController.php#L334) · `saveRecord` [src/Controller/EmployeeCertificatesController.php:348](../../../hrm/src/Controller/EmployeeCertificatesController.php#L348) · `saveRecord` [src/Controller/EmployeeCertificatesController.php:353](../../../hrm/src/Controller/EmployeeCertificatesController.php#L353) · `saveRecord` [src/Controller/EmployeeCertificatesController.php:355](../../../hrm/src/Controller/EmployeeCertificatesController.php#L355).

Status ghi tại nguồn 422 [src/Controller/EmployeeCertificatesController.php:391](../../../hrm/src/Controller/EmployeeCertificatesController.php#L391).

Service liên quan [src/Service/EmployeeCertificateService.php](../../../hrm/src/Service/EmployeeCertificateService.php) · [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/EmployeeCertificatesController.php](../../../hrm/src/Controller/EmployeeCertificatesController.php) · [src/Policy/EmployeeCertificatesTablePolicy.php](../../../hrm/src/Policy/EmployeeCertificatesTablePolicy.php) · [templates/EmployeeCertificates/add.php](../../../hrm/templates/EmployeeCertificates/add.php) · [templates/EmployeeCertificates/details.php](../../../hrm/templates/EmployeeCertificates/details.php) · [templates/EmployeeCertificates/edit.php](../../../hrm/templates/EmployeeCertificates/edit.php) · [templates/EmployeeCertificates/index.php](../../../hrm/templates/EmployeeCertificates/index.php) · [templates/element/EmployeeCertificates/assets.php](../../../hrm/templates/element/EmployeeCertificates/assets.php) · [templates/element/EmployeeCertificates/form.php](../../../hrm/templates/element/EmployeeCertificates/form.php) · [templates/element/EmployeeCertificates/form_page.php](../../../hrm/templates/element/EmployeeCertificates/form_page.php) · [templates/element/EmployeeCertificates/search.php](../../../hrm/templates/element/EmployeeCertificates/search.php) · [webroot/js/modules/employee-certificates.js](../../../hrm/webroot/js/modules/employee-certificates.js) · [src/Model/Table/EmployeeCertificatesTable.php](../../../hrm/src/Model/Table/EmployeeCertificatesTable.php) · [src/Model/Entity/EmployeeCertificate.php](../../../hrm/src/Model/Entity/EmployeeCertificate.php)
