# Shifts — Ca làm việc

## Phase 10 V2

**READY_FOR_MANUAL_ACCEPTANCE**. Danh sách riêng tại `/shifts`, popup nhóm thông tin, giờ/cửa log và ca đêm/thai kỳ. Giờ bắt đầu và kết thúc bắt buộc, break/night là các cặp optional. Nhập `HH:mm[:ss]`, giữ DATETIME của schema và ngày đã lưu trên Edit. Ca qua ngày và biên bằng nhau giữ nguyên giờ nhập, resolver V1 xử lý theo ngày làm việc. Xóa cảnh báo nếu còn tham chiếu hiệu lực từ type, lịch cá nhân/đơn vị hoặc Workdays. [Field mapping](../migration/attendance-configuration-field-mapping.md) · [Báo cáo Phase 10](../migration/phase-10-attendance-configuration-review.md)


## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Giữ giờ ca, break, đêm, cửa sổ trước/sau và giờ công/giờ trả. Kiểm ca qua ngày và tham chiếu khi xóa.

Trang riêng, form Modal theo quy chuẩn Starter. [Nghiệp vụ](../business/roster-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/shifts` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:82](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L82) |
| `getList` | `/shifts/get-list` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:89](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L89) |
| `view` | `/shifts/view/{id}` | GET | view | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:131](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L131) |
| `add` | `/shifts/add` | GET, POST | add | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:141](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L141) |
| `edit` | `/shifts/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:153](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L153) |
| `delete` | `/shifts/delete/{id}` | DELETE | delete | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:166](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L166) |
| `getOptions` | `/shifts/get-options` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:202](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L202) |

Mã quyền trong Policy hoặc Controller `shifts.view`, `shifts.create`, `shifts.edit`, `shifts.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** Tìm qua getList và form nhóm..
- **Cột grid** `code`, `shift_name`, `time_start`, `time_end`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/AttendanceCatalogConfig.php](../../../hrm/src/Service/AttendanceCatalogConfig.php)

### Thông tin ca

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `statistic_code` | text | — | — | 32 | — |
| `shift_name` | text | — | Có | 100 | — |
| `work_hours` | number | — | — | — | — |
| `paid_hours` | number | — | — | — | — |
| `description` | textarea | — | — | 100 | — |

### Thời gian ca và khoảng nhận log

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `time_start` | datetime | — | Có | — | — |
| `time_end` | datetime | — | Có | — | — |
| `before_hours` | number | — | — | — | — |
| `after_hours` | number | — | — | — | — |
| `break_time_start` | datetime | — | — | — | — |
| `break_time_end` | datetime | — | — | — | — |

### Cấu hình ca đêm

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `is_night_shift` | checkbox | — | — | — | — |
| `night_shift_start` | datetime | — | — | — | — |
| `night_shift_end` | datetime | — | — | — | — |
| `first_half_as_full` | checkbox | — | — | — | — |
| `color_shift` | text | — | — | 32 | — |
| `pregnancy_type` | text | — | — | 32 | — |
| `pregnancy_priority` | checkbox | — | — | — | — |

## Dữ liệu, validation và associations

- **Bảng** [shifts](../migration/database-schema-evidence.md#shifts). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `Workdays` foreignKey `shift_id` L17.

| Field | Validator trong Table |
| --- | --- |
| `code` | notEmptyString L24 |
| `shift_name` | notEmptyString L25 |
| `time_start` | notEmptyString L26 |
| `time_end` | notEmptyString L27 |

Nguồn [src/Model/Table/ShiftsTable.php](../../../hrm/src/Model/Table/ShiftsTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Giữ giờ ca, break, đêm, cửa sổ trước/sau và giờ công/giờ trả. Kiểm ca qua ngày và tham chiếu khi xóa.

Điểm kiểm dữ liệu `findActiveOrFail` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:44](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L44) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:237](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L237).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:180](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L180) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:186](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L186) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:194](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L194) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:196](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L196) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L269) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L280) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L288) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:290](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L290).

Status ghi tại nguồn 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L175) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:191](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L191) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:253](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L253) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:265](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L265) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L285).

Service liên quan [src/Service/AttendanceCatalogService.php](../../../hrm/src/Service/AttendanceCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/ShiftsTableTest.php](../../../hrm/tests/TestCase/Model/Table/ShiftsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/ShiftsController.php](../../../hrm/src/Controller/ShiftsController.php) · [src/Controller/Concern/AttendanceCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php) · [src/Policy/ShiftsTablePolicy.php](../../../hrm/src/Policy/ShiftsTablePolicy.php) · [templates/Shifts/add.php](../../../hrm/templates/Shifts/add.php) · [templates/Shifts/edit.php](../../../hrm/templates/Shifts/edit.php) · [templates/Shifts/index.php](../../../hrm/templates/Shifts/index.php) · [webroot/js/modules/attendance-catalog.js](../../../hrm/webroot/js/modules/attendance-catalog.js) · [src/Model/Table/ShiftsTable.php](../../../hrm/src/Model/Table/ShiftsTable.php) · [src/Model/Entity/Shift.php](../../../hrm/src/Model/Entity/Shift.php) · [tests/Fixture/ShiftsFixture.php](../../../hrm/tests/Fixture/ShiftsFixture.php)
