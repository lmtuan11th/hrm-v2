# EmployeeBankAccounts — Tài khoản ngân hàng

## Triển khai Phase 7

Trang `/employee-bank-accounts` dùng danh sách riêng và cùng một modal để thêm, sửa và xem chi tiết. Grid phân trang server, ghim cột Thao tác và hỗ trợ từ khóa cùng bộ lọc nhân viên, ngân hàng 1. [Màn hình V2](../../templates/EmployeeBankAccounts/index.php)

| Action V2 | HTTP | Quyền |
| --- | --- | --- |
| `/`, `/get-list`, `/view/{id}`, `/get-options` | GET | `employee_bank_accounts.view` |
| `/add` | POST | `employee_bank_accounts.create` |
| `/edit/{id}` | PUT partial | `employee_bank_accounts.edit` |
| `/delete/{id}` | DELETE | `employee_bank_accounts.delete` |

`employee_id` bắt buộc. Mỗi hồ sơ có hai nhóm thông tin ngân hàng tùy chọn, chi nhánh là văn bản. `is_transfer` và `is_cash` độc lập. Cả số tài khoản và IBAN/SWIFT/Sort code là chuỗi. Giá trị đầu `0` được giữ nguyên. Mô hình V1 cho phép nhiều hồ sơ và chưa xác minh cờ tài khoản mặc định hay chọn tài khoản Payroll. Danh sách chỉ trả số đã che, số tối đa bốn ký tự được che toàn bộ. Chi tiết nhận projection đầy đủ qua quyền `view` của module và dùng `Cache-Control: no-store`. [Service V1](../../../hrm/src/Service/EmployeeBankAccountService.php) · [DDL tham chiếu](../../data/reference/hrm.sql#L1274)

`employee_bank_accounts` dùng PK unsigned, audit actor `created_by/modified_by` kiểu chuỗi và mốc `created/modified`. Cờ `is_deleted=0/NULL` là hiệu lực. DDL có index thường, nên mã giống nhau vẫn hợp lệ. Khi lưu, server kiểm tra các liên kết theo nguồn V1. V2 trả 422 cho field không hợp lệ, giữ field bỏ qua trên PUT và ghi riêng row hồ sơ. [Controller V2](../../src/Controller/EmployeeBankAccountsController.php) · [Table V2](../../src/Model/Table/EmployeeBankAccountsTable.php) · [Ca kiểm thử](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php)

## Phạm vi đã khảo sát trong V1

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `details`, `edit`, `index`. Hai nhóm thông tin tài khoản và Banks, cờ chuyển khoản/tiền mặt. Chốt quyền theo field và che dữ liệu nhạy cảm.

V1 có trang riêng và form full-page. Phase 7 chuyển form sang modal theo mẫu nghiệp vụ V2. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/employee-bank-accounts` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/EmployeeBankAccountsController.php:18](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L18) |
| `getList` | `/employee-bank-accounts/get-list` | GET | index | [src/Controller/EmployeeBankAccountsController.php:35](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L35) |
| `getOptions` | `/employee-bank-accounts/get-options` | GET | index | [src/Controller/EmployeeBankAccountsController.php:200](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L200) |
| `view` | `/employee-bank-accounts/view/{id}` | GET | view | [src/Controller/EmployeeBankAccountsController.php:213](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L213) |
| `add` | `/employee-bank-accounts/add` | GET, POST | add | [src/Controller/EmployeeBankAccountsController.php:263](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L263) |
| `edit` | `/employee-bank-accounts/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/EmployeeBankAccountsController.php:277](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L277) |
| `details` | `/employee-bank-accounts/details/{id}` | GET | view | [src/Controller/EmployeeBankAccountsController.php:292](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L292) |
| `delete` | `/employee-bank-accounts/delete/{id}` | DELETE | delete | [src/Controller/EmployeeBankAccountsController.php:301](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L301) |

Mã quyền trong Policy hoặc Controller `employee_bank_accounts.view`, `employee_bank_accounts.create`, `employee_bank_accounts.edit`, `employee_bank_accounts.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `keyword`, `page`, `pageSize`, `sortBy`, `sortDirection`.
- **Cột grid** Xem template và JS nguồn.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con V1** `add`, `details`, `edit` dùng form full-page.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `—` | — | 32 | — | [templates/element/EmployeeBankAccounts/form.php:7](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L7) |
| `employee_id` | dropdown | `employees` | Có | — | — | [templates/element/EmployeeBankAccounts/form.php:8](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L8) |
| `is_transfer` | checkbox | `—` | — | — | — | [templates/element/EmployeeBankAccounts/form.php:9](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L9) |
| `is_cash` | checkbox | `—` | — | — | — | [templates/element/EmployeeBankAccounts/form.php:10](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L10) |
| `description` | textarea | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:11](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L11) |
| `bank_id_1` | dropdown | `banks` | — | — | — | [templates/element/EmployeeBankAccounts/form.php:15](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L15) |
| `bank_branch_1` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:16](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L16) |
| `account_name` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:17](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L17) |
| `account_no` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:18](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L18) |
| `iban` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:19](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L19) |
| `swift_code` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:20](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L20) |
| `sort_code` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:21](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L21) |
| `date_expiry_1` | datetime | `—` | — | — | — | [templates/element/EmployeeBankAccounts/form.php:22](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L22) |
| `bank_id_2` | dropdown | `banks` | — | — | — | [templates/element/EmployeeBankAccounts/form.php:26](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L26) |
| `bank_branch_2` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:27](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L27) |
| `account_name_2` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:28](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L28) |
| `account_no_2` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:29](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L29) |
| `iban_2` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:30](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L30) |
| `swift_code_2` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:31](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L31) |
| `sort_code_2` | text | `—` | — | 100 | — | [templates/element/EmployeeBankAccounts/form.php:32](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L32) |
| `date_expiry_2` | datetime | `—` | — | — | — | [templates/element/EmployeeBankAccounts/form.php:33](../../../hrm/templates/element/EmployeeBankAccounts/form.php#L33) |

## Dữ liệu, validation và associations

- **Bảng** [employee_bank_accounts](../migration/database-schema-evidence.md#employee_bank_accounts). Kiểu vật lý, default, nullable và index đã đối chiếu trên DDL tham chiếu. Runtime chờ đối chiếu riêng.
- **Audit và cờ lưu trữ** `is_deleted`, `created_by`, `modified_by`, `created`, `modified`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `PrimaryBanks` className `Banks`, foreignKey `bank_id_1`, joinType `LEFT` L24<br>belongsTo `SecondaryBanks` className `Banks`, foreignKey `bank_id_2`, joinType `LEFT` L30.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L41 |
| `employee_id` | integer L43, requirePresence L44, notEmptyString L45 |
| `is_transfer` | boolean L47 |
| `is_cash` | boolean L49 |
| `bank_id_1` | integer L51 |
| `bank_branch_1` | scalar L53 |
| `account_name` | scalar L55 |
| `account_no` | scalar L57 |
| `iban` | scalar L59 |
| `swift_code` | scalar L61 |
| `sort_code` | scalar L63 |
| `date_expiry_1` | dateTime L65 |
| `bank_id_2` | integer L67 |
| `bank_branch_2` | scalar L69 |
| `account_name_2` | scalar L71 |
| `account_no_2` | scalar L73 |
| `iban_2` | scalar L75 |
| `swift_code_2` | scalar L77 |
| `sort_code_2` | scalar L79 |
| `date_expiry_2` | dateTime L81 |
| `description` | scalar L83 |

Nguồn [src/Model/Table/EmployeeBankAccountsTable.php](../../../hrm/src/Model/Table/EmployeeBankAccountsTable.php).

## Quy tắc ghi, transaction và lỗi

Hai nhóm thông tin tài khoản và Banks, cờ chuyển khoản/tiền mặt. Chốt quyền theo field và che dữ liệu nhạy cảm.

Điểm kiểm dữ liệu `saveRecord` [src/Controller/EmployeeBankAccountsController.php:333](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L333) · `validationError` [src/Controller/EmployeeBankAccountsController.php:427](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L427).

Các điểm gọi transaction/khóa `delete` [src/Controller/EmployeeBankAccountsController.php:308](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L308) · `delete` [src/Controller/EmployeeBankAccountsController.php:316](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L316) · `delete` [src/Controller/EmployeeBankAccountsController.php:321](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L321) · `delete` [src/Controller/EmployeeBankAccountsController.php:323](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L323) · `saveRecord` [src/Controller/EmployeeBankAccountsController.php:362](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L362) · `saveRecord` [src/Controller/EmployeeBankAccountsController.php:376](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L376) · `saveRecord` [src/Controller/EmployeeBankAccountsController.php:381](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L381) · `saveRecord` [src/Controller/EmployeeBankAccountsController.php:383](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L383).

Status ghi tại nguồn 422 [src/Controller/EmployeeBankAccountsController.php:433](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L433).

Service liên quan [src/Service/EmployeeBankAccountService.php](../../../hrm/src/Service/EmployeeBankAccountService.php) · [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/EmployeeBankAccountsController.php](../../../hrm/src/Controller/EmployeeBankAccountsController.php) · [src/Policy/EmployeeBankAccountsTablePolicy.php](../../../hrm/src/Policy/EmployeeBankAccountsTablePolicy.php) · [templates/EmployeeBankAccounts/add.php](../../../hrm/templates/EmployeeBankAccounts/add.php) · [templates/EmployeeBankAccounts/details.php](../../../hrm/templates/EmployeeBankAccounts/details.php) · [templates/EmployeeBankAccounts/edit.php](../../../hrm/templates/EmployeeBankAccounts/edit.php) · [templates/EmployeeBankAccounts/index.php](../../../hrm/templates/EmployeeBankAccounts/index.php) · [templates/element/EmployeeBankAccounts/assets.php](../../../hrm/templates/element/EmployeeBankAccounts/assets.php) · [templates/element/EmployeeBankAccounts/form.php](../../../hrm/templates/element/EmployeeBankAccounts/form.php) · [templates/element/EmployeeBankAccounts/form_page.php](../../../hrm/templates/element/EmployeeBankAccounts/form_page.php) · [templates/element/EmployeeBankAccounts/search.php](../../../hrm/templates/element/EmployeeBankAccounts/search.php) · [webroot/js/modules/employee-bank-accounts.js](../../../hrm/webroot/js/modules/employee-bank-accounts.js) · [src/Model/Table/EmployeeBankAccountsTable.php](../../../hrm/src/Model/Table/EmployeeBankAccountsTable.php) · [src/Model/Entity/EmployeeBankAccount.php](../../../hrm/src/Model/Entity/EmployeeBankAccount.php)
