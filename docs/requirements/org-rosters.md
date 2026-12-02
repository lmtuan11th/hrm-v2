# OrgRosters — Lịch làm việc đơn vị

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Lịch đơn vị theo ngày hiệu lực, 14 ô ca, tuần lẻ/chẵn. Kiểm trùng đơn vị/ngày hiệu lực.

Trang riêng, form Full-page theo quy chuẩn Starter. [Nghiệp vụ](../business/roster-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/org-rosters` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:82](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L82) |
| `getList` | `/org-rosters/get-list` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:89](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L89) |
| `view` | `/org-rosters/view/{id}` | GET | view | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:131](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L131) |
| `add` | `/org-rosters/add` | GET, POST | add | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:141](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L141) |
| `edit` | `/org-rosters/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:153](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L153) |
| `delete` | `/org-rosters/delete/{id}` | DELETE | delete | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:166](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L166) |
| `getOptions` | `/org-rosters/get-options` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:202](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L202) |

Mã quyền trong Policy hoặc Controller `org_rosters.view`, `org_rosters.create`, `org_rosters.edit`, `org_rosters.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `org_structure_id`.
- **Cột grid** `code`, `org_structure_id`, `date_effective`, `status`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/AttendanceCatalogConfig.php](../../../hrm/src/Service/AttendanceCatalogConfig.php)

### Thông tin lịch đơn vị

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | — | 32 | — |
| `org_structure_id` | dropdown | `org_structures` | Có | — | — |
| `date_effective` | datetime | — | Có | — | — |
| `status` | text | — | — | 32 | — |
| `description` | textarea | — | — | 100 | — |

### Lịch tuần A (nhóm ShiftID1)

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `mon_shift_id1` | dropdown | `shifts` | — | — | — |
| `tue_shift_id1` | dropdown | `shifts` | — | — | — |
| `wed_shift_id1` | dropdown | `shifts` | — | — | — |
| `thu_shift_id1` | dropdown | `shifts` | — | — | — |
| `fri_shift_id1` | dropdown | `shifts` | — | — | — |
| `sat_shift_id1` | dropdown | `shifts` | — | — | — |
| `sun_shift_id1` | dropdown | `shifts` | — | — | — |

### Lịch tuần B (nhóm ShiftID2)

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `mon_shift_id2` | dropdown | `shifts` | — | — | — |
| `tue_shift_id2` | dropdown | `shifts` | — | — | — |
| `wed_shift_id2` | dropdown | `shifts` | — | — | — |
| `thu_shift_id2` | dropdown | `shifts` | — | — | — |
| `fri_shift_id2` | dropdown | `shifts` | — | — | — |
| `sat_shift_id2` | dropdown | `shifts` | — | — | — |
| `sun_shift_id2` | dropdown | `shifts` | — | — | — |

## Dữ liệu, validation và associations

- **Bảng** [org_rosters](../migration/database-schema-evidence.md#org_rosters). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `OrgStructure` className `OrgStructures`, foreignKey `org_structure_id`, joinType `LEFT` L17.

| Field | Validator trong Table |
| --- | --- |
| `date_effective` | notEmptyString L26 |

Nguồn [src/Model/Table/OrgRostersTable.php](../../../hrm/src/Model/Table/OrgRostersTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Lịch đơn vị theo ngày hiệu lực, 14 ô ca, tuần lẻ/chẵn. Kiểm trùng đơn vị/ngày hiệu lực.

Điểm kiểm dữ liệu `findActiveOrFail` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:44](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L44) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:237](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L237).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:180](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L180) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:186](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L186) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:194](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L194) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:196](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L196) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L269) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L280) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L288) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:290](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L290).

Status ghi tại nguồn 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L175) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:191](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L191) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:253](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L253) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:265](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L265) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L285).

Service liên quan [src/Service/AttendanceCatalogService.php](../../../hrm/src/Service/AttendanceCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/OrgRostersTableTest.php](../../../hrm/tests/TestCase/Model/Table/OrgRostersTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/OrgRostersController.php](../../../hrm/src/Controller/OrgRostersController.php) · [src/Controller/Concern/AttendanceCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php) · [src/Policy/OrgRostersTablePolicy.php](../../../hrm/src/Policy/OrgRostersTablePolicy.php) · [templates/OrgRosters/add.php](../../../hrm/templates/OrgRosters/add.php) · [templates/OrgRosters/edit.php](../../../hrm/templates/OrgRosters/edit.php) · [templates/OrgRosters/index.php](../../../hrm/templates/OrgRosters/index.php) · [webroot/js/modules/attendance-catalog.js](../../../hrm/webroot/js/modules/attendance-catalog.js) · [src/Model/Table/OrgRostersTable.php](../../../hrm/src/Model/Table/OrgRostersTable.php) · [src/Model/Entity/OrgRoster.php](../../../hrm/src/Model/Entity/OrgRoster.php) · [tests/Fixture/OrgRostersFixture.php](../../../hrm/tests/Fixture/OrgRostersFixture.php)
