# Rosters — Lịch làm việc nhân viên

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Lịch cá nhân hiệu lực, Off/Switch/Daily, bảy ô ca. Kiểm trùng tổ hợp và ưu tiên trong AttendanceLegacyRoster.

Trang riêng, form Full-page theo quy chuẩn Starter. [Nghiệp vụ](../business/roster-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/rosters` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:82](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L82) |
| `getList` | `/rosters/get-list` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:89](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L89) |
| `view` | `/rosters/view/{id}` | GET | view | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:131](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L131) |
| `add` | `/rosters/add` | GET, POST | add | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:141](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L141) |
| `edit` | `/rosters/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:153](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L153) |
| `delete` | `/rosters/delete/{id}` | DELETE | delete | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:166](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L166) |
| `getOptions` | `/rosters/get-options` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:202](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L202) |

Mã quyền trong Policy hoặc Controller `rosters.view`, `rosters.create`, `rosters.edit`, `rosters.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `employee_id`, `roster_type`.
- **Cột grid** `code`, `employee_id`, `roster_type`, `date_start`, `date_end`, `status`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/AttendanceCatalogConfig.php](../../../hrm/src/Service/AttendanceCatalogConfig.php)

### Thông tin lịch cá nhân

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | — | 32 | — |
| `employee_id` | dropdown | `employees` | Có | — | — |
| `roster_type` | dropdown | `roster_types` | Có | — | — |
| `status` | text | — | — | 32 | — |
| `date_start` | datetime | — | Có | — | — |
| `date_end` | datetime | — | Có | — | — |
| `description` | textarea | — | — | 100 | — |

### Ca theo từng thứ

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `mon_shift_id` | dropdown | `shifts` | — | — | — |
| `tue_shift_id` | dropdown | `shifts` | — | — | — |
| `wed_shift_id` | dropdown | `shifts` | — | — | — |
| `thu_shift_id` | dropdown | `shifts` | — | — | — |
| `fri_shift_id` | dropdown | `shifts` | — | — | — |
| `sat_shift_id` | dropdown | `shifts` | — | — | — |
| `sun_shift_id` | dropdown | `shifts` | — | — | — |

## Dữ liệu, validation và associations

- **Bảng** [rosters](../migration/database-schema-evidence.md#rosters). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employee` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L17.

| Field | Validator trong Table |
| --- | --- |
| `date_start` | notEmptyString L26 |
| `date_end` | notEmptyString L27 |

Nguồn [src/Model/Table/RostersTable.php](../../../hrm/src/Model/Table/RostersTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Lịch cá nhân hiệu lực, Off/Switch/Daily, bảy ô ca. Kiểm trùng tổ hợp và ưu tiên trong AttendanceLegacyRoster.

Điểm kiểm dữ liệu `findActiveOrFail` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:44](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L44) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:237](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L237).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:180](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L180) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:186](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L186) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:194](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L194) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:196](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L196) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L269) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L280) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L288) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:290](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L290).

Status ghi tại nguồn 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L175) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:191](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L191) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:253](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L253) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:265](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L265) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L285).

Service liên quan [src/Service/AttendanceCatalogService.php](../../../hrm/src/Service/AttendanceCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/RostersTableTest.php](../../../hrm/tests/TestCase/Model/Table/RostersTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/RostersController.php](../../../hrm/src/Controller/RostersController.php) · [src/Controller/Concern/AttendanceCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php) · [src/Policy/RostersTablePolicy.php](../../../hrm/src/Policy/RostersTablePolicy.php) · [templates/Rosters/add.php](../../../hrm/templates/Rosters/add.php) · [templates/Rosters/edit.php](../../../hrm/templates/Rosters/edit.php) · [templates/Rosters/index.php](../../../hrm/templates/Rosters/index.php) · [webroot/js/modules/attendance-catalog.js](../../../hrm/webroot/js/modules/attendance-catalog.js) · [src/Model/Table/RostersTable.php](../../../hrm/src/Model/Table/RostersTable.php) · [src/Model/Entity/Roster.php](../../../hrm/src/Model/Entity/Roster.php) · [tests/Fixture/RostersFixture.php](../../../hrm/tests/Fixture/RostersFixture.php)
