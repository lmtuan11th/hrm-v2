# AppendixContracts — Phụ lục hợp đồng

## Triển khai HRM V2 Phase 8

**READY_FOR_MANUAL_ACCEPTANCE**. Grid trong hợp đồng đã lưu và một popup cho xem/thêm/sửa. API theo `/contracts/{contractId}/appendices`, sử dụng quyền `appendix_contracts.*` riêng và kiểm thuộc cha cho mọi ID phụ lục. Hợp đồng cha phải có cờ 0. Tạo lấy Employee ID của cha và mặc định lịch sử gốc nếu có. Loại phụ lục và ngày hiệu lực bắt buộc, ngày kết thúc tùy chọn.

Phụ lục lưu độc lập trong transaction, giữ điều khoản hợp đồng gốc và các bản ghi con khác. V1 có mã phụ lục `code`; cả snapshot và form đều dùng mã này. Dữ liệu tiền, hệ số và tiền tệ áp dụng cùng mapping với hợp đồng.

[API và nghiệm thu](../migration/phase-08-contract-management-review.md) · [Field mapping](../migration/contract-field-mapping.md) · [Hiệu lực](../business/contract-effective-dates.md)

## In phụ lục

Nút **In phụ lục** trên grid và modal xem/sửa gọi `GET /app-contracts/print/{id}` theo dữ liệu đã lưu. Yêu cầu `appendix_contracts.print`, `appendix_contracts.view`, `contracts.view` và phạm vi đơn vị. Mẫu tăng lương cần thêm `basic_salaries.view`. [Cấu hình và dữ liệu in](../development/appendix-printing.md)

## Phạm vi V1

**VERIFIED_FROM_SOURCE**. Chi tiết trong form Contracts. Giữ contract_id/employee theo cha, lịch sử mặc định từ hợp đồng khi tạo nếu có. Kiểm ngày hiệu lực và bậc đúng ngạch. Có association WorkHistories, cần xác nhận ràng buộc lịch sử thuộc cùng nhân viên khi cho phép ghi đè. Cha được kiểm lại trong transaction; cần thử tạo Detail đồng thời xóa Master.

Grid Detail và Modal theo cha. Giữ Controller, routes, Policy và quyền riêng. [Nghiệp vụ](../business/contract-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `getList` | `/appendix-contracts/getList` | GET | index | [src/Controller/AppendixContractsController.php:13](../../../hrm/src/Controller/AppendixContractsController.php#L13) |
| `view` | `/appendix-contracts/view/{id}` | GET | view | [src/Controller/AppendixContractsController.php:52](../../../hrm/src/Controller/AppendixContractsController.php#L52) |
| `add` | `/appendix-contracts/add` | POST | add | [src/Controller/AppendixContractsController.php:65](../../../hrm/src/Controller/AppendixContractsController.php#L65) |
| `edit` | `/appendix-contracts/edit/{id}` | PUT, PATCH, POST | edit | [src/Controller/AppendixContractsController.php:75](../../../hrm/src/Controller/AppendixContractsController.php#L75) |
| `delete` | `/appendix-contracts/delete/{id}` | DELETE | delete | [src/Controller/AppendixContractsController.php:85](../../../hrm/src/Controller/AppendixContractsController.php#L85) |

Mã quyền trong Policy hoặc Controller `appendix_contracts.view`, `appendix_contracts.create`, `appendix_contracts.edit`, `appendix_contracts.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `contract_id`.
- **Cột grid** `actions`, `code`, `type_name`, `date_effect`, `date_end`, `basic_salary`, `description`. [Grid phụ lục](../../../hrm/webroot/js/modules/contracts.js#L514)
- **Nút** Xem/thêm/sửa/xóa từ Grid theo cha.
- **Trang con** —. Thêm/sửa V1 Modal, dự kiến V2 Modal.

## Form và lookup

| Field | Control | Options | Bắt buộc UI | Maxlength | Mặc định UI | Nguồn |
| --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `—` | — | 32 | — | [templates/element/Contracts/appendix_form.php:8](../../../hrm/templates/element/Contracts/appendix_form.php#L8) |
| `appendix_contract_type_id` | dropdown | `app_contract_types` | Có | — | — | [templates/element/Contracts/appendix_form.php:9](../../../hrm/templates/element/Contracts/appendix_form.php#L9) |
| `date_signed` | date | `—` | — | — | — | [templates/element/Contracts/appendix_form.php:10](../../../hrm/templates/element/Contracts/appendix_form.php#L10) |
| `date_effect` | date | `—` | Có | — | — | [templates/element/Contracts/appendix_form.php:11](../../../hrm/templates/element/Contracts/appendix_form.php#L11) |
| `date_end` | date | `—` | — | — | — | [templates/element/Contracts/appendix_form.php:12](../../../hrm/templates/element/Contracts/appendix_form.php#L12) |
| `employee_signed_id` | dropdown | `employees` | — | — | — | [templates/element/Contracts/appendix_form.php:13](../../../hrm/templates/element/Contracts/appendix_form.php#L13) |
| `salary_rank_id` | dropdown | `salary_ranks` | — | — | — | [templates/element/Contracts/appendix_form.php:14](../../../hrm/templates/element/Contracts/appendix_form.php#L14) |
| `salary_rank_detail_id` | dropdown | `salary_rank_details` | — | — | — | [templates/element/Contracts/appendix_form.php:15](../../../hrm/templates/element/Contracts/appendix_form.php#L15) |
| `basic_salary` | text | `—` | — | 100 | — | [templates/element/Contracts/appendix_form.php:16](../../../hrm/templates/element/Contracts/appendix_form.php#L16) |
| `salary_currency_id` | dropdown | `currencies` | — | — | — | [templates/element/Contracts/appendix_form.php:17](../../../hrm/templates/element/Contracts/appendix_form.php#L17) |
| `insurance_salary` | text | `—` | — | 100 | — | [templates/element/Contracts/appendix_form.php:18](../../../hrm/templates/element/Contracts/appendix_form.php#L18) |
| `ins_sal_currency_id` | dropdown | `currencies` | — | — | — | [templates/element/Contracts/appendix_form.php:19](../../../hrm/templates/element/Contracts/appendix_form.php#L19) |
| `personal_rate` | number | `—` | — | — | — | [templates/element/Contracts/appendix_form.php:20](../../../hrm/templates/element/Contracts/appendix_form.php#L20) |
| `description` | text | `—` | — | 100 | — | [templates/element/Contracts/appendix_form.php:21](../../../hrm/templates/element/Contracts/appendix_form.php#L21) |
| `file_attached` | text | `—` | — | 500 | — | [templates/element/Contracts/appendix_form.php:22](../../../hrm/templates/element/Contracts/appendix_form.php#L22) |

## Dữ liệu, validation và associations

- **Bảng** [appendix_contracts](../../data/reference/hrm.sql#L48). Snapshot và mapping Phase 8 xác định kiểu vật lý, default, nullable, indexes và quan hệ logic. [Mapping](../migration/contract-field-mapping.md)
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Contracts` className `Contracts`, foreignKey `contract_id`, joinType `LEFT` L20<br>belongsTo `Employees` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L25<br>belongsTo `AppContractTypes` className `AppContractTypes`, foreignKey `appendix_contract_type_id`, joinType `LEFT` L30<br>belongsTo `WorkHistories` className `WorkHistories`, foreignKey `work_history_id`, joinType `LEFT` L35<br>belongsTo `Signers` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L40<br>belongsTo `SalaryRanks` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L45<br>belongsTo `SalaryRankDetails` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L50.

| Field | Validator trong Table |
| --- | --- |
| `contract_id` | requirePresence L62, notEmptyString L63 |
| `appendix_contract_type_id` | requirePresence L65, notEmptyString L66 |
| `date_effect` | requirePresence L68, notEmptyDateTime L69 |
| `date_end` | allowEmptyDateTime L70 |
| `date_signed` | allowEmptyDateTime L71 |

Nguồn [src/Model/Table/AppendixContractsTable.php](../../../hrm/src/Model/Table/AppendixContractsTable.php).

## Quy tắc ghi, transaction và lỗi

Giữ contract_id/employee theo cha, lịch sử mặc định từ hợp đồng khi tạo nếu có. Kiểm ngày hiệu lực và bậc đúng ngạch. Có association WorkHistories, cần xác nhận ràng buộc lịch sử thuộc cùng nhân viên khi cho phép ghi đè. Cha được kiểm lại trong transaction; cần thử tạo Detail đồng thời xóa Master.

Điểm kiểm dữ liệu `saveAppendix` [src/Controller/AppendixContractsController.php:120](../../../hrm/src/Controller/AppendixContractsController.php#L120) · `validateReferences` [src/Controller/AppendixContractsController.php:227](../../../hrm/src/Controller/AppendixContractsController.php#L227) · `validContract` [src/Controller/AppendixContractsController.php:302](../../../hrm/src/Controller/AppendixContractsController.php#L302) · `validDate` [src/Controller/AppendixContractsController.php:310](../../../hrm/src/Controller/AppendixContractsController.php#L310) · `validationError` [src/Controller/AppendixContractsController.php:321](../../../hrm/src/Controller/AppendixContractsController.php#L321).

Các điểm gọi transaction/khóa `delete` [src/Controller/AppendixContractsController.php:94](../../../hrm/src/Controller/AppendixContractsController.php#L94) · `delete` [src/Controller/AppendixContractsController.php:102](../../../hrm/src/Controller/AppendixContractsController.php#L102) · `delete` [src/Controller/AppendixContractsController.php:108](../../../hrm/src/Controller/AppendixContractsController.php#L108) · `delete` [src/Controller/AppendixContractsController.php:110](../../../hrm/src/Controller/AppendixContractsController.php#L110) · `saveAppendix` [src/Controller/AppendixContractsController.php:178](../../../hrm/src/Controller/AppendixContractsController.php#L178) · `saveAppendix` [src/Controller/AppendixContractsController.php:188](../../../hrm/src/Controller/AppendixContractsController.php#L188) · `saveAppendix` [src/Controller/AppendixContractsController.php:208](../../../hrm/src/Controller/AppendixContractsController.php#L208) · `saveAppendix` [src/Controller/AppendixContractsController.php:214](../../../hrm/src/Controller/AppendixContractsController.php#L214) · `saveAppendix` [src/Controller/AppendixContractsController.php:216](../../../hrm/src/Controller/AppendixContractsController.php#L216).

Status ghi tại nguồn 422 [src/Controller/AppendixContractsController.php:28](../../../hrm/src/Controller/AppendixContractsController.php#L28) · 422 [src/Controller/AppendixContractsController.php:141](../../../hrm/src/Controller/AppendixContractsController.php#L141) · 409 [src/Controller/AppendixContractsController.php:192](../../../hrm/src/Controller/AppendixContractsController.php#L192) · 422 [src/Controller/AppendixContractsController.php:327](../../../hrm/src/Controller/AppendixContractsController.php#L327).

Service liên quan [src/Service/ContractInputService.php](../../../hrm/src/Service/ContractInputService.php) · [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php).

## Ca kiểm thử và nghiệm thu

1. Kiểm create lấy employee từ hợp đồng; sửa qua payload cha/employee khác không làm đổi parent. Kiểm nguồn cha đã xóa và trạng thái khi hai request cạnh tranh.
2. Kiểm không có quyền phụ lục dù có quyền Contracts và không được xem Detail của hợp đồng ngoài scope.

Kết quả ngoại tuyến và các ca runtime còn mở được ghi trong báo cáo Phase 8. [Báo cáo](../migration/phase-08-contract-management-review.md) · [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/AppendixContractsController.php](../../../hrm/src/Controller/AppendixContractsController.php) · [src/Policy/AppendixContractsTablePolicy.php](../../../hrm/src/Policy/AppendixContractsTablePolicy.php) · [webroot/js/modules/contracts.js](../../../hrm/webroot/js/modules/contracts.js) · [templates/element/Contracts/appendix_form.php](../../../hrm/templates/element/Contracts/appendix_form.php) · [src/Model/Table/AppendixContractsTable.php](../../../hrm/src/Model/Table/AppendixContractsTable.php) · [src/Model/Entity/AppendixContract.php](../../../hrm/src/Model/Entity/AppendixContract.php) · [tests/Fixture/AppendixContractsFixture.php](../../../hrm/tests/Fixture/AppendixContractsFixture.php)

## Tinh chỉnh Phase 8.9

Tab phụ lục mở bảng trong ngữ cảnh hợp đồng đã lưu. View chỉ có thao tác xem. Popup Add/Edit có mười một cặp số tiền và tiền tệ, dùng chung Options API theo quyền phụ lục. Mỗi ID lưu theo cột riêng. Khi sửa và giữ nguyên ID cũ, dữ liệu tiền tệ lịch sử được giữ dù chưa đối chiếu. Các điều khoản hợp đồng gốc và phụ lục khác giữ dữ liệu riêng. [Báo cáo Phase 8.9](../migration/phase-08-09-contract-refinement-review.md)
