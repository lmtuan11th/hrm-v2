# Positions — Vị trí công việc

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Bậc lương phải thuộc ngạch đã chọn. Kiểm điều kiện xóa khi còn dữ liệu tham chiếu.

Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/positions` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:69](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L69) |
| `getList` | `/positions/get-list` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:75](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L75) |
| `view` | `/positions/view/{id}` | GET | view | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:138](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L138) |
| `add` | `/positions/add` | GET, POST | add | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:148](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L148) |
| `edit` | `/positions/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:159](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L159) |
| `getOptions` | `/positions/get-options` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:171](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L171) |
| `delete` | `/positions/delete/{id}` | DELETE | delete | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L222) |

Mã quyền trong Policy hoặc Controller `positions.view`, `positions.create`, `positions.edit`, `positions.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `att_grade_type_id`.
- **Cột grid** `code`, `position_name`, `salary_rank_id`, `salary_rank_detail_id`, `att_grade_type_id`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/EmployeeMasterCatalogConfig.php](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)

### Thông tin vị trí

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `position_name` | text | — | Có | 100 | — |
| `position_name_en` | text | — | — | 100 | — |
| `position_name_ins` | text | — | — | 100 | — |
| `description` | textarea | — | — | 100 | — |

### Chính sách nhân sự

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `annual_leave_days` | number | — | — | decimal | — |
| `is_sign_nda` | checkbox | — | — | — | — |
| `att_grade_type_id` | dropdown | `att_grade_types` | — | — | — |
| `payroll_group_id` | dropdown | `payroll_groups` | — | — | — |

### Ngạch và bậc lương

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `salary_rank_id` | dropdown | `salary_ranks` | — | — | — |
| `salary_rank_detail_id` | dropdown | `salary_rank_details` | — | — | — |

## Dữ liệu, validation và associations

- **Bảng** [positions](../migration/database-schema-evidence.md#positions). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `RefSalaryRank` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L17<br>belongsTo `RefSalaryRankDetail` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L22<br>belongsTo `RefAttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L27<br>belongsTo `RefPayrollGroup` className `PayrollGroups`, foreignKey `payroll_group_id`, joinType `LEFT` L32.

| Field | Validator trong Table |
| --- | --- |
| `code` | notEmptyString L41, maxLength L43 |
| `position_name` | notEmptyString L42, maxLength L44 |
| `position_name_en` | maxLength L45 |
| `position_name_ins` | maxLength L46 |
| `description` | maxLength L47 |

Nguồn [src/Model/Table/PositionsTable.php](../../../hrm/src/Model/Table/PositionsTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Bậc lương phải thuộc ngạch đã chọn. Kiểm điều kiện xóa khi còn dữ liệu tham chiếu.

Điểm kiểm dữ liệu `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:258](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L258).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L229) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:234](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L234) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:242](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L242) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:250](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L250) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:252](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L252) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L285) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L296) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L304) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:306](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L306).

Status ghi tại nguồn 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:182](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L182) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:189](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L189) · 500 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:200](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L200) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:235](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L235) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:247](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L247) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L269) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L280) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:301](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L301).

Service liên quan [src/Service/EmployeeMasterCatalogService.php](../../../hrm/src/Service/EmployeeMasterCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử bắt buộc, độ dài, giá trị 0/null, tham chiếu và mã trùng theo rule nguồn.
2. Thử quyền, lọc/reset, giữ dữ liệu khi lưu lỗi, chống gửi lặp và xóa theo trạng thái tham chiếu.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/PositionsController.php](../../../hrm/src/Controller/PositionsController.php) · [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php) · [src/Policy/PositionsTablePolicy.php](../../../hrm/src/Policy/PositionsTablePolicy.php) · [templates/Positions/add.php](../../../hrm/templates/Positions/add.php) · [templates/Positions/edit.php](../../../hrm/templates/Positions/edit.php) · [templates/Positions/index.php](../../../hrm/templates/Positions/index.php) · [webroot/js/modules/employee-master-catalog.js](../../../hrm/webroot/js/modules/employee-master-catalog.js) · [src/Model/Table/PositionsTable.php](../../../hrm/src/Model/Table/PositionsTable.php) · [src/Model/Entity/Position.php](../../../hrm/src/Model/Entity/Position.php)
