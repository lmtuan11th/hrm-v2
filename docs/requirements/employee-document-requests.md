# EmployeeDocumentRequests — Danh sách giấy tờ

## Triển khai Phase 7

Trang `/employee-document-requests` dùng danh sách riêng và cùng một modal để thêm, sửa và xem chi tiết. Grid phân trang server, ghim cột Thao tác và hỗ trợ từ khóa cùng bộ lọc nhân viên, loại giấy tờ, tình trạng nộp. [Màn hình V2](../../templates/EmployeeDocumentRequests/index.php)

| Action V2 | HTTP | Quyền |
| --- | --- | --- |
| `/`, `/get-list`, `/view/{id}`, `/get-options` | GET | `employee_document_requests.view` |
| `/add` | POST | `employee_document_requests.create` |
| `/edit/{id}` | PUT partial | `employee_document_requests.edit` |
| `/delete/{id}` | DELETE | `employee_document_requests.delete` |

Theo dõi giấy tờ yêu cầu đối với nhân viên. `employee_id` và `document_request_id` bắt buộc. Tạo mặc định `is_submit=0` nếu bỏ field. `1` là đã nộp, `0/NULL` được tính là chưa nộp trong bộ lọc. Chuyển `0 ↔ 1` dùng quyền sửa hiện hành. Cờ này biểu thị tình trạng giấy tờ, còn phê duyệt, xử lý và tệp chờ đặc tả riêng. [Service V1](../../../hrm/src/Service/EmployeeDocumentRequestService.php) · [DDL tham chiếu](../../data/reference/hrm.sql#L1350)

`employee_document_requests` dùng PK unsigned, audit actor `created_by/modified_by` kiểu chuỗi và mốc `created/modified`. Cờ `is_deleted=0/NULL` là hiệu lực. DDL có index thường, nên mã giống nhau vẫn hợp lệ. Khi lưu, server kiểm tra các liên kết theo nguồn V1. V2 trả 422 cho field không hợp lệ, giữ field bỏ qua trên PUT và ghi riêng row hồ sơ. [Controller V2](../../src/Controller/EmployeeDocumentRequestsController.php) · [Table V2](../../src/Model/Table/EmployeeDocumentRequestsTable.php) · [Ca kiểm thử](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php)

## Phạm vi đã khảo sát trong V1

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `details`, `edit`, `index`. Gắn Employees và DocumentRequests. Kiểm tham chiếu, chi tiết và phạm vi bản ghi.

V1 có trang riêng và form full-page. Phase 7 chuyển form sang modal theo mẫu nghiệp vụ V2. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/employee-document-requests` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/EmployeeDocumentRequestsController.php:20](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L20) |
| `getList` | `/employee-document-requests/get-list` | GET | index | [src/Controller/EmployeeDocumentRequestsController.php:40](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L40) |
| `getOptions` | `/employee-document-requests/get-options` | GET | index | [src/Controller/EmployeeDocumentRequestsController.php:193](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L193) |
| `view` | `/employee-document-requests/view/{id}` | GET | view | [src/Controller/EmployeeDocumentRequestsController.php:206](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L206) |
| `add` | `/employee-document-requests/add` | GET, POST | add | [src/Controller/EmployeeDocumentRequestsController.php:232](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L232) |
| `edit` | `/employee-document-requests/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/EmployeeDocumentRequestsController.php:247](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L247) |
| `details` | `/employee-document-requests/details/{id}` | GET | view | [src/Controller/EmployeeDocumentRequestsController.php:263](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L263) |
| `delete` | `/employee-document-requests/delete/{id}` | DELETE | delete | [src/Controller/EmployeeDocumentRequestsController.php:273](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L273) |

Mã quyền trong Policy hoặc Controller `employee_document_requests.view`, `employee_document_requests.create`, `employee_document_requests.edit`, `employee_document_requests.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `is_submit`, `keyword`, `page`, `pageSize`, `sortBy`, `sortDirection`.
- **Cột grid** `is_submit`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con V1** `add`, `details`, `edit` dùng form full-page.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `—` | — | — | — | [templates/element/EmployeeDocumentRequests/form.php:10](../../../hrm/templates/element/EmployeeDocumentRequests/form.php#L10) |
| `employee_id` | dropdown | `employees` | — | — | — | [templates/element/EmployeeDocumentRequests/form.php:14](../../../hrm/templates/element/EmployeeDocumentRequests/form.php#L14) |
| `document_request_id` | dropdown | `document_requests` | — | — | — | [templates/element/EmployeeDocumentRequests/form.php:18](../../../hrm/templates/element/EmployeeDocumentRequests/form.php#L18) |
| `is_submit` | checkbox | `—` | — | — | — | [templates/element/EmployeeDocumentRequests/form.php:24](../../../hrm/templates/element/EmployeeDocumentRequests/form.php#L24) |
| `description` | textarea | `—` | — | — | — | [templates/element/EmployeeDocumentRequests/form.php:27](../../../hrm/templates/element/EmployeeDocumentRequests/form.php#L27) |

## Dữ liệu, validation và associations

- **Bảng** [employee_document_requests](../migration/database-schema-evidence.md#employee_document_requests). Kiểu vật lý, default, nullable và index đã đối chiếu trên DDL tham chiếu. Runtime chờ đối chiếu riêng.
- **Audit và cờ lưu trữ** `is_deleted`, `created`, `modified`, `created_by`, `modified_by`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `DocumentRequests` foreignKey `document_request_id`, joinType `LEFT` L25.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L38, maxLength L39, allowEmptyString L40 |
| `employee_id` | integer L43, requirePresence L44, notEmptyString L45 |
| `document_request_id` | integer L48, requirePresence L49, notEmptyString L50 |
| `is_submit` | boolean L53, allowEmptyString L54 |
| `description` | scalar L57, maxLength L58, allowEmptyString L59 |

Nguồn [src/Model/Table/EmployeeDocumentRequestsTable.php](../../../hrm/src/Model/Table/EmployeeDocumentRequestsTable.php).

## Quy tắc ghi, transaction và lỗi

Gắn Employees và DocumentRequests. Kiểm tham chiếu, chi tiết và phạm vi bản ghi.

Điểm kiểm dữ liệu `saveRecord` [src/Controller/EmployeeDocumentRequestsController.php:308](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L308) · `validationError` [src/Controller/EmployeeDocumentRequestsController.php:372](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L372).

Các điểm gọi transaction/khóa `delete` [src/Controller/EmployeeDocumentRequestsController.php:282](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L282) · `delete` [src/Controller/EmployeeDocumentRequestsController.php:290](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L290) · `delete` [src/Controller/EmployeeDocumentRequestsController.php:296](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L296) · `delete` [src/Controller/EmployeeDocumentRequestsController.php:298](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L298) · `saveRecord` [src/Controller/EmployeeDocumentRequestsController.php:338](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L338) · `saveRecord` [src/Controller/EmployeeDocumentRequestsController.php:352](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L352) · `saveRecord` [src/Controller/EmployeeDocumentRequestsController.php:358](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L358) · `saveRecord` [src/Controller/EmployeeDocumentRequestsController.php:360](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L360).

Status ghi tại nguồn 422 [src/Controller/EmployeeDocumentRequestsController.php:378](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L378).

Service liên quan [src/Service/EmployeeDocumentRequestService.php](../../../hrm/src/Service/EmployeeDocumentRequestService.php) · [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/EmployeeDocumentRequestsController.php](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php) · [src/Policy/EmployeeDocumentRequestsTablePolicy.php](../../../hrm/src/Policy/EmployeeDocumentRequestsTablePolicy.php) · [templates/EmployeeDocumentRequests/add.php](../../../hrm/templates/EmployeeDocumentRequests/add.php) · [templates/EmployeeDocumentRequests/details.php](../../../hrm/templates/EmployeeDocumentRequests/details.php) · [templates/EmployeeDocumentRequests/edit.php](../../../hrm/templates/EmployeeDocumentRequests/edit.php) · [templates/EmployeeDocumentRequests/index.php](../../../hrm/templates/EmployeeDocumentRequests/index.php) · [templates/element/EmployeeDocumentRequests/assets.php](../../../hrm/templates/element/EmployeeDocumentRequests/assets.php) · [templates/element/EmployeeDocumentRequests/form.php](../../../hrm/templates/element/EmployeeDocumentRequests/form.php) · [templates/element/EmployeeDocumentRequests/form_page.php](../../../hrm/templates/element/EmployeeDocumentRequests/form_page.php) · [templates/element/EmployeeDocumentRequests/search.php](../../../hrm/templates/element/EmployeeDocumentRequests/search.php) · [webroot/js/modules/employee-document-requests.js](../../../hrm/webroot/js/modules/employee-document-requests.js) · [src/Model/Table/EmployeeDocumentRequestsTable.php](../../../hrm/src/Model/Table/EmployeeDocumentRequestsTable.php) · [src/Model/Entity/EmployeeDocumentRequest.php](../../../hrm/src/Model/Entity/EmployeeDocumentRequest.php)
