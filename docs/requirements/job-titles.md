# JobTitles — Chức danh công việc

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. 

Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/job-titles` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:69](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L69) |
| `getList` | `/job-titles/get-list` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:75](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L75) |
| `view` | `/job-titles/view/{id}` | GET | view | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:138](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L138) |
| `add` | `/job-titles/add` | GET, POST | add | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:148](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L148) |
| `edit` | `/job-titles/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:159](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L159) |
| `getOptions` | `/job-titles/get-options` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:171](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L171) |
| `delete` | `/job-titles/delete/{id}` | DELETE | delete | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L222) |

Mã quyền trong Policy hoặc Controller `job_titles.view`, `job_titles.create`, `job_titles.edit`, `job_titles.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `position_id`, `employee_type_id`, `employee_group_id`.
- **Cột grid** `code`, `job_title_name`, `position_id`, `employee_type_id`, `employee_level_id`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/EmployeeMasterCatalogConfig.php](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)

### Thông tin chức danh

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `job_title_name` | text | — | Có | 100 | — |
| `job_title_name_en` | text | — | — | 100 | — |
| `job_title_name_ins` | text | — | — | 100 | — |
| `position_id` | dropdown | `positions` | — | — | — |

### Phân loại nhân sự

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `employee_type_id` | dropdown | `employee_types` | — | — | — |
| `employee_group_id` | dropdown | `employee_groups` | — | — | — |
| `employee_level_id` | dropdown | `employee_levels` | — | — | — |
| `labor_form_id` | dropdown | `labor_forms` | — | — | — |
| `labor_type_id` | dropdown | `labor_types` | — | — | — |

### Lương và chấm công

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `payroll_table_id` | dropdown | `payroll_tables` | — | — | — |
| `payroll_group_id` | dropdown | `payroll_groups` | — | — | — |
| `cost_center_id` | dropdown | `cost_centers` | — | — | — |
| `att_grade_type_id` | dropdown | `att_grade_types` | — | — | — |
| `annual_leave_days` | number | — | — | decimal | — |
| `bonus_rate` | number | — | — | decimal | — |
| `max_ins_accident` | number | — | — | decimal | — |

### Hiển thị và chế độ

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `color_type` | text | — | — | 32 | — |
| `style` | text | — | — | 32 | — |
| `is_assign_uniform` | checkbox | — | — | — | — |
| `probation_days` | number | — | — | integer | — |
| `headcount` | number | — | — | integer | — |
| `description` | textarea | — | — | 100 | — |

## Dữ liệu, validation và associations

- **Bảng** [job_titles](../migration/database-schema-evidence.md#job_titles). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `RefPosition` className `Positions`, foreignKey `position_id`, joinType `LEFT` L17<br>belongsTo `RefEmployeeType` className `EmployeeTypes`, foreignKey `employee_type_id`, joinType `LEFT` L22<br>belongsTo `RefEmployeeGroup` className `EmployeeGroups`, foreignKey `employee_group_id`, joinType `LEFT` L27<br>belongsTo `RefEmployeeLevel` className `EmployeeLevels`, foreignKey `employee_level_id`, joinType `LEFT` L32<br>belongsTo `RefLaborForm` className `LaborForms`, foreignKey `labor_form_id`, joinType `LEFT` L37<br>belongsTo `RefLaborType` className `LaborTypes`, foreignKey `labor_type_id`, joinType `LEFT` L42<br>belongsTo `RefPayrollTable` className `PayrollTables`, foreignKey `payroll_table_id`, joinType `LEFT` L47<br>belongsTo `RefPayrollGroup` className `PayrollGroups`, foreignKey `payroll_group_id`, joinType `LEFT` L52<br>belongsTo `RefCostCenter` className `CostCenters`, foreignKey `cost_center_id`, joinType `LEFT` L57<br>belongsTo `RefAttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L62.

| Field | Validator trong Table |
| --- | --- |
| `code` | notEmptyString L71, maxLength L73 |
| `job_title_name` | notEmptyString L72, maxLength L74 |
| `job_title_name_en` | maxLength L75 |
| `job_title_name_ins` | maxLength L76 |
| `color_type` | maxLength L77 |
| `style` | maxLength L78 |
| `description` | maxLength L79 |

Nguồn [src/Model/Table/JobTitlesTable.php](../../../hrm/src/Model/Table/JobTitlesTable.php).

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

[src/Controller/JobTitlesController.php](../../../hrm/src/Controller/JobTitlesController.php) · [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php) · [src/Policy/JobTitlesTablePolicy.php](../../../hrm/src/Policy/JobTitlesTablePolicy.php) · [templates/JobTitles/add.php](../../../hrm/templates/JobTitles/add.php) · [templates/JobTitles/edit.php](../../../hrm/templates/JobTitles/edit.php) · [templates/JobTitles/index.php](../../../hrm/templates/JobTitles/index.php) · [webroot/js/modules/employee-master-catalog.js](../../../hrm/webroot/js/modules/employee-master-catalog.js) · [src/Model/Table/JobTitlesTable.php](../../../hrm/src/Model/Table/JobTitlesTable.php) · [src/Model/Entity/JobTitle.php](../../../hrm/src/Model/Entity/JobTitle.php)
