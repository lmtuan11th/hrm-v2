# Contracts — Danh sách hợp đồng

## Triển khai HRM V2 Phase 8

**READY_FOR_MANUAL_ACCEPTANCE**. Danh sách riêng và form thêm/sửa/chi tiết toàn trang dùng chung. Bộ lọc gồm mã/số hợp đồng, Employee Lookup, loại, trạng thái, ngày hiệu lực từ/đến. Chuỗi keyword chỉ lọc mã/số. Điều khoản công việc tham chiếu WorkHistories theo nhân viên. Các nội dung lương và phụ cấp giữ kiểu dữ liệu và độ chính xác của DDL.

Các action JSON phân quyền qua Policy. PUT chỉ cập nhật trường gửi. Số hợp đồng nhập thủ công và duy nhất trong bản ghi cờ 0 khi tạo hoặc đổi số. Audit dùng actor chuỗi. Xóa mềm trả 409 nếu còn phụ lục. Ngày kết thúc tùy chọn, ngày hiệu lực đi theo giá trị đã nhập. Form giữ nhãn và ID lịch sử.

[API và nghiệm thu](../migration/phase-08-contract-management-review.md) · [Field mapping](../migration/contract-field-mapping.md) · [Form chuẩn](../development/contract-form-standard.md)

## Phạm vi V1

**PARTIALLY_IMPLEMENTED**. Template V1 `add`, `edit`, `index`. Kiểm số hợp đồng theo bản ghi hiện hành, nhân viên, loại hợp đồng, mốc ngày, WorkHistory đúng nhân viên, bậc đúng ngạch. Chặn xóa khi còn phụ lục hiện hành (409). Details có action nhưng thiếu template hoặc render thay thế.

Trang riêng, form Full-page theo quy chuẩn Starter. [Nghiệp vụ](../business/contract-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/contracts` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/ContractsController.php:15](../../../hrm/src/Controller/ContractsController.php#L15) |
| `getList` | `/contracts/getList` | GET | index | [src/Controller/ContractsController.php:38](../../../hrm/src/Controller/ContractsController.php#L38) |
| `view` | `/contracts/view/{id}` | GET | view | [src/Controller/ContractsController.php:122](../../../hrm/src/Controller/ContractsController.php#L122) |
| `add` | `/contracts/add` | GET, POST | add | [src/Controller/ContractsController.php:137](../../../hrm/src/Controller/ContractsController.php#L137) |
| `edit` | `/contracts/edit/{id}` | GET, PUT, PATCH, POST | edit | [src/Controller/ContractsController.php:152](../../../hrm/src/Controller/ContractsController.php#L152) |
| `details` | `/contracts/details/{id}` | GET | view | [src/Controller/ContractsController.php:168](../../../hrm/src/Controller/ContractsController.php#L168) |
| `delete` | `/contracts/delete/{id}` | DELETE | delete | [src/Controller/ContractsController.php:178](../../../hrm/src/Controller/ContractsController.php#L178) |
| `getOptions` | `/contracts/getOptions` | GET | index | [src/Controller/ContractsController.php:234](../../../hrm/src/Controller/ContractsController.php#L234) |

Mã quyền trong Policy hoặc Controller `contracts.view`, `contracts.create`, `contracts.edit`, `contracts.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `keyword`, `status`, `date_from`, `date_to`, `employee_id`, `contract_type_id`.
- **Cột grid** `actions`, `contract_no`, `code`, `employee_name`, `contract_type_name`, `date_signed`, `date_start`, `date_end`, `salary_rank_name`, `basic_salary`, `status`. [Cột Master](../../../hrm/webroot/js/modules/contracts.js#L267)
- **Nút** Tìm/reset, thêm/sửa/xem/xóa, Grid phụ lục.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `—` | — | 32 | — | [templates/element/Contracts/form.php:17](../../../hrm/templates/element/Contracts/form.php#L17) |
| `contract_no` | text | `—` | Có | 100 | — | [templates/element/Contracts/form.php:18](../../../hrm/templates/element/Contracts/form.php#L18) |
| `employee_id` | dropdown | `employees` | Có | — | — | [templates/element/Contracts/form.php:19](../../../hrm/templates/element/Contracts/form.php#L19) |
| `contract_type_id` | dropdown | `contract_types` | Có | — | — | [templates/element/Contracts/form.php:20](../../../hrm/templates/element/Contracts/form.php#L20) |
| `employee_signed_id` | dropdown | `employees` | — | — | — | [templates/element/Contracts/form.php:21](../../../hrm/templates/element/Contracts/form.php#L21) |
| `date_signed` | date | `—` | — | — | — | [templates/element/Contracts/form.php:22](../../../hrm/templates/element/Contracts/form.php#L22) |
| `date_start` | date | `—` | Có | — | — | [templates/element/Contracts/form.php:23](../../../hrm/templates/element/Contracts/form.php#L23) |
| `date_end` | date | `—` | — | — | — | [templates/element/Contracts/form.php:24](../../../hrm/templates/element/Contracts/form.php#L24) |
| `status` | text | `—` | — | 32 | — | [templates/element/Contracts/form.php:25](../../../hrm/templates/element/Contracts/form.php#L25) |
| `description` | text | `—` | — | 100 | — | [templates/element/Contracts/form.php:26](../../../hrm/templates/element/Contracts/form.php#L26) |
| `file_attached` | text | `—` | — | 500 | — | [templates/element/Contracts/form.php:27](../../../hrm/templates/element/Contracts/form.php#L27) |
| `work_history_id` | dropdown | `work_histories` | — | — | — | [templates/element/Contracts/form.php:28](../../../hrm/templates/element/Contracts/form.php#L28) |
| `salary_rank_id` | dropdown | `salary_ranks` | — | — | — | [templates/element/Contracts/form.php:34](../../../hrm/templates/element/Contracts/form.php#L34) |
| `salary_rank_detail_id` | dropdown | `salary_rank_details` | — | — | — | [templates/element/Contracts/form.php:35](../../../hrm/templates/element/Contracts/form.php#L35) |
| `basic_salary` | text | `—` | — | 100 | — | [templates/element/Contracts/form.php:36](../../../hrm/templates/element/Contracts/form.php#L36) |
| `salary_currency_id` | dropdown | `currencies` | — | — | — | [templates/element/Contracts/form.php:37](../../../hrm/templates/element/Contracts/form.php#L37) |
| `insurance_salary` | text | `—` | — | 100 | — | [templates/element/Contracts/form.php:38](../../../hrm/templates/element/Contracts/form.php#L38) |
| `ins_sal_currency_id` | dropdown | `currencies` | — | — | — | [templates/element/Contracts/form.php:39](../../../hrm/templates/element/Contracts/form.php#L39) |
| `personal_rate` | number | `—` | — | — | — | [templates/element/Contracts/form.php:40](../../../hrm/templates/element/Contracts/form.php#L40) |

## Dữ liệu, validation và associations

- **Bảng** [contracts](../../data/reference/hrm.sql#L743). Snapshot và mapping Phase 8 xác định kiểu vật lý, default, nullable, indexes và quan hệ logic. [Mapping](../migration/contract-field-mapping.md)
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `ContractTypes` className `ContractTypes`, foreignKey `contract_type_id`, joinType `LEFT` L25<br>belongsTo `WorkHistories` className `WorkHistories`, foreignKey `work_history_id`, joinType `LEFT` L30<br>belongsTo `Signers` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L35<br>belongsTo `SalaryRanks` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L40<br>belongsTo `SalaryRankDetails` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L45<br>hasMany `AppendixContracts` foreignKey `contract_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `employee_id` | requirePresence L60, notEmptyString L61 |
| `contract_type_id` | requirePresence L63, notEmptyString L64 |
| `date_signed` | allowEmptyDateTime L69 |
| `date_start` | requirePresence L66, notEmptyDateTime L67 |
| `date_end` | allowEmptyDateTime L68 |

Nguồn [src/Model/Table/ContractsTable.php](../../../hrm/src/Model/Table/ContractsTable.php).

## Quy tắc ghi, transaction và lỗi

Kiểm số hợp đồng theo bản ghi hiện hành, nhân viên, loại hợp đồng, mốc ngày, WorkHistory đúng nhân viên, bậc đúng ngạch. Chặn xóa khi còn phụ lục hiện hành (409). Details có action nhưng thiếu template hoặc render thay thế.

Điểm kiểm dữ liệu `saveContract` [src/Controller/ContractsController.php:285](../../../hrm/src/Controller/ContractsController.php#L285) · `validateReferences` [src/Controller/ContractsController.php:347](../../../hrm/src/Controller/ContractsController.php#L347) · `validationError` [src/Controller/ContractsController.php:450](../../../hrm/src/Controller/ContractsController.php#L450) · `validDate` [src/Controller/ContractsController.php:494](../../../hrm/src/Controller/ContractsController.php#L494).

Các điểm gọi transaction/khóa `delete` [src/Controller/ContractsController.php:188](../../../hrm/src/Controller/ContractsController.php#L188) · `delete` [src/Controller/ContractsController.php:197](../../../hrm/src/Controller/ContractsController.php#L197) · `delete` [src/Controller/ContractsController.php:211](../../../hrm/src/Controller/ContractsController.php#L211) · `delete` [src/Controller/ContractsController.php:221](../../../hrm/src/Controller/ContractsController.php#L221) · `delete` [src/Controller/ContractsController.php:223](../../../hrm/src/Controller/ContractsController.php#L223) · `saveContract` [src/Controller/ContractsController.php:314](../../../hrm/src/Controller/ContractsController.php#L314) · `saveContract` [src/Controller/ContractsController.php:328](../../../hrm/src/Controller/ContractsController.php#L328) · `saveContract` [src/Controller/ContractsController.php:334](../../../hrm/src/Controller/ContractsController.php#L334) · `saveContract` [src/Controller/ContractsController.php:336](../../../hrm/src/Controller/ContractsController.php#L336).

Status ghi tại nguồn 422 [src/Controller/ContractsController.php:66](../../../hrm/src/Controller/ContractsController.php#L66) · 422 [src/Controller/ContractsController.php:96](../../../hrm/src/Controller/ContractsController.php#L96) · 409 [src/Controller/ContractsController.php:201](../../../hrm/src/Controller/ContractsController.php#L201) · 422 [src/Controller/ContractsController.php:216](../../../hrm/src/Controller/ContractsController.php#L216) · 422 [src/Controller/ContractsController.php:250](../../../hrm/src/Controller/ContractsController.php#L250) · 422 [src/Controller/ContractsController.php:263](../../../hrm/src/Controller/ContractsController.php#L263) · 422 [src/Controller/ContractsController.php:456](../../../hrm/src/Controller/ContractsController.php#L456).

Service liên quan [src/Service/ContractInputService.php](../../../hrm/src/Service/ContractInputService.php) · [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php) · [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử hạn rỗng, mốc bằng nhau, bậc sai ngạch, WorkHistory khác nhân viên, số hợp đồng trùng và chặn xóa khi còn phụ lục.
2. Thử 2 yêu cầu tạo Detail và xóa Master đồng thời. Kiểm lookup theo cha và quyền đọc lương.

Kết quả ngoại tuyến và các ca runtime còn mở được ghi trong báo cáo Phase 8. [Báo cáo](../migration/phase-08-contract-management-review.md) · [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/ContractsController.php](../../../hrm/src/Controller/ContractsController.php) · [src/Policy/ContractsTablePolicy.php](../../../hrm/src/Policy/ContractsTablePolicy.php) · [templates/Contracts/add.php](../../../hrm/templates/Contracts/add.php) · [templates/Contracts/edit.php](../../../hrm/templates/Contracts/edit.php) · [templates/Contracts/index.php](../../../hrm/templates/Contracts/index.php) · [templates/element/Contracts/appendix_form.php](../../../hrm/templates/element/Contracts/appendix_form.php) · [templates/element/Contracts/common_field_examples.php](../../../hrm/templates/element/Contracts/common_field_examples.php) · [templates/element/Contracts/form.php](../../../hrm/templates/element/Contracts/form.php) · [templates/element/Contracts/search.php](../../../hrm/templates/element/Contracts/search.php) · [webroot/js/modules/contracts.js](../../../hrm/webroot/js/modules/contracts.js) · [src/Model/Table/ContractsTable.php](../../../hrm/src/Model/Table/ContractsTable.php) · [src/Model/Entity/Contract.php](../../../hrm/src/Model/Entity/Contract.php) · [tests/Fixture/ContractsFixture.php](../../../hrm/tests/Fixture/ContractsFixture.php)

## Tinh chỉnh Phase 8.9

Form thống nhất ba tab thông tin hợp đồng, lương và phụ cấp, phụ lục hợp đồng. Add hiển thị tab phụ lục với hướng dẫn lưu hợp đồng. Edit mở grid và popup theo quyền. Details xem phụ lục ở chế độ chỉ đọc.

Mười một cặp tiền–tiền tệ hiển thị cùng hàng. API lưu ID `INT UNSIGNED` riêng, nullable. Edit giữ ID đã lưu và hiển thị nhãn từ record hoặc cảnh báo chưa đối chiếu. Khi bảng currencies chưa cài, phần chọn tiền tệ khóa và các trường còn lại vẫn dùng được. Dữ liệu tiền tiếp tục lưu dạng chuỗi theo Phase 8. [Báo cáo Phase 8.9](../migration/phase-08-09-contract-refinement-review.md)
