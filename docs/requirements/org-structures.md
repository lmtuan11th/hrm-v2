# OrgStructures — Cơ cấu tổ chức

## Triển khai Phase 5

**READY_FOR_MANUAL_ACCEPTANCE**. Trang độc lập `/org-structures` trong nhóm **Cơ cấu tổ chức**. Danh sách jqxTreeGrid có tên, mã, ngày bắt đầu và ngày kết thúc theo field nguồn. Tìm kiếm mã/tên giữ tổ tiên của node khớp. Có mở/thu cây, trạng thái chọn, thêm cấp con, làm mới và một Modal dùng cho thêm/sửa/xem.

| HTTP và URL V2 | Quyền |
| --- | --- |
| GET `/org-structures`, `/org-structures/get-tree`, `/org-structures/view/{id}`, `/org-structures/get-options` | `org_structures.view` |
| POST `/org-structures/add` | `org_structures.create` |
| PUT `/org-structures/edit/{id}` | `org_structures.edit` |
| DELETE `/org-structures/delete/{id}` | `org_structures.delete` |

`get-options` trả projection đơn vị, công ty, địa điểm, vùng, người quản lý và tỉnh. `?type=org_structures` trả tree projection. Dùng `?type=districts&parent_id=ID` hoặc `?type=wards&parent_id=ID` để lấy cấp phụ thuộc. View giữ cha đã lưu, kể cả giá trị lịch sử. PUT partial giữ các field vắng trong payload. Lỗi dùng 400/403/404/409/422 theo hợp đồng API.

PK và field tham chiếu là INT UNSIGNED, order_number INT có dấu, headcount_plan DECIMAL(12,2), ngày DATETIME theo chuỗi có giây, audit actor VARCHAR(32), `is_deleted` nullable mặc định 0. Gốc trên cây gồm NULL và 0. Cấp tổ chức là chuỗi, giới hạn chiều sâu chưa có nguồn. Mã được kiểm trùng trên bản ghi hiệu lực, index vật lý là index thường. Các rule thay cha, ngày và địa giới chạy ở server. Hệ thống chặn xóa mềm nếu còn node con hoặc tham chiếu V1 hiệu lực. [Nghiệp vụ](../business/organization-hierarchy.md) · [Schema](../migration/database-schema-evidence.md#org_structures)

Kiểm thử theo fixture gồm node NULL/0, mồ côi, cycle và con của node đã xóa, giữ field lịch sử, quyền API, audit, đổi cha, kiểm địa chỉ và lỗi khi xóa có tham chiếu. Chrome fixture kiểm thêm con, bind cha, reset địa chỉ và refresh cây. [Báo cáo Phase 5](../migration/phase-05-organization-review.md)

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Cây theo parent_id, chặn tự trỏ/vòng lặp, kiểm cấp địa giới, tham chiếu khi xóa. Nhánh cây được dùng ở filter Employees.

Trang cây riêng, Modal giữ quan hệ cha và cascade. [Nghiệp vụ](../business/organization-hierarchy.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/org-structures` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:69](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L69) |
| `getList` | `/org-structures/get-list` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:75](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L75) |
| `view` | `/org-structures/view/{id}` | GET | view | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:138](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L138) |
| `add` | `/org-structures/add` | GET, POST | add | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:148](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L148) |
| `edit` | `/org-structures/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:159](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L159) |
| `getOptions` | `/org-structures/get-options` | GET | index | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:171](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L171) |
| `delete` | `/org-structures/delete/{id}` | DELETE | delete | [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:222](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L222) |

Mã quyền trong Policy hoặc Controller `org_structures.view`, `org_structures.create`, `org_structures.edit`, `org_structures.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** Tìm qua getList và form nhóm..
- **Cột grid** `code`, `org_structure_name`, `date_start`, `date_end`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/AttendanceCatalogConfig.php](../../../hrm/src/Service/AttendanceCatalogConfig.php)

### Đơn vị tổ chức

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `org_structure_name` | text | — | Có | 100 | — |
| `org_structure_name_en` | text | — | — | 100 | — |
| `parent_id` | dropdown | `org_structures` | — | — | — |
| `org_structure_level` | text | — | — | 32 | — |
| `order_number` | number | — | — | — | — |
| `description` | textarea | — | — | 100 | — |

### Quản lý và địa bàn

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `manager_id` | dropdown | `employees` | — | — | — |
| `senior_manager_id` | dropdown | `employees` | — | — | — |
| `region_id` | dropdown | `regions` | — | — | — |
| `province_id` | dropdown | `provinces` | — | — | — |
| `district_id` | dropdown | `districts` | — | — | — |
| `ward_id` | dropdown | `wards` | — | — | — |
| `address` | textarea | — | — | 100 | — |
| `location_id` | dropdown | `locations` | — | — | — |
| `company_id` | dropdown | `companies` | — | — | — |

### Nhân sự và thời gian

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `headcount_plan` | number | — | — | — | — |
| `date_start` | datetime | — | — | — | — |
| `date_end` | datetime | — | — | — | — |

## Dữ liệu, validation và associations

- **Bảng** [org_structures](../migration/database-schema-evidence.md#org_structures). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `ParentOrgStructure` className `OrgStructures`, foreignKey `parent_id`, joinType `LEFT` L17<br>belongsTo `Manager` className `Employees`, foreignKey `manager_id`, joinType `LEFT` L22<br>belongsTo `SeniorManager` className `Employees`, foreignKey `senior_manager_id`, joinType `LEFT` L27<br>belongsTo `Region` className `Regions`, foreignKey `region_id`, joinType `LEFT` L32<br>belongsTo `Province` className `Provinces`, foreignKey `province_id`, joinType `LEFT` L37<br>belongsTo `District` className `Districts`, foreignKey `district_id`, joinType `LEFT` L42<br>belongsTo `Ward` className `Wards`, foreignKey `ward_id`, joinType `LEFT` L47<br>belongsTo `Company` className `Companies`, foreignKey `company_id`, joinType `LEFT` L52<br>belongsTo `Location` className `Locations`, foreignKey `location_id`, joinType `LEFT` L57<br>hasMany `OrgRosters` foreignKey `org_structure_id` L62<br>hasMany `ChildOrgStructures` className `OrgStructures`, foreignKey `parent_id` L65.

| Field | Validator trong Table |
| --- | --- |
| `code` | notEmptyString L73 |
| `org_structure_name` | notEmptyString L74 |

Nguồn [src/Model/Table/OrgStructuresTable.php](../../../hrm/src/Model/Table/OrgStructuresTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Cây theo parent_id, chặn tự trỏ/vòng lặp, kiểm cấp địa giới, tham chiếu khi xóa. Nhánh cây được dùng ở filter Employees.

Điểm kiểm dữ liệu `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:258](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L258).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:229](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L229) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:234](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L234) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:242](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L242) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:250](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L250) · `delete` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:252](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L252) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L285) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:296](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L296) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:304](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L304) · `saveCatalog` [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:306](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L306).

Status ghi tại nguồn 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:182](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L182) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:189](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L189) · 500 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:200](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L200) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:235](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L235) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:247](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L247) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L269) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L280) · 422 [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php:301](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php#L301).

Service liên quan [src/Service/AttendanceCatalogService.php](../../../hrm/src/Service/AttendanceCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Kiểm root/con, đổi cha, vòng lặp, tự trỏ và địa giới sai cha. Xóa node có con hoặc đang được tham chiếu.
2. Kiểm Employees dùng cùng cây khi chọn nhiều nhánh và dữ liệu cũ lọc 0/null.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/OrgStructuresController.php](../../../hrm/src/Controller/OrgStructuresController.php) · [src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/EmployeeMasterCatalogCrudTrait.php) · [src/Policy/OrgStructuresTablePolicy.php](../../../hrm/src/Policy/OrgStructuresTablePolicy.php) · [templates/OrgStructures/add.php](../../../hrm/templates/OrgStructures/add.php) · [templates/OrgStructures/edit.php](../../../hrm/templates/OrgStructures/edit.php) · [templates/OrgStructures/index.php](../../../hrm/templates/OrgStructures/index.php) · [webroot/js/modules/attendance-catalog.js](../../../hrm/webroot/js/modules/attendance-catalog.js) · [src/Model/Table/OrgStructuresTable.php](../../../hrm/src/Model/Table/OrgStructuresTable.php) · [src/Model/Entity/OrgStructure.php](../../../hrm/src/Model/Entity/OrgStructure.php)
