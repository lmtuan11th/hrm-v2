# AttGradeTypes — Phương thức tính công

## Công thức chấm công · 25/12/2026

[Hướng dẫn cấu hình, biến, ví dụ và phạm vi áp dụng](attendance-formulas.md). Sáu ô công thức dùng chung hướng dẫn, kiểm tra và tính thử. Công thức công hưởng lương theo ngày chỉ dùng cho Addition, InOut đủ log và một ca hợp lệ. Cần duyệt cả hai script cấu hình và đối soát trước khi kích hoạt. Trường rỗng giữ cách tính cũ.

## Phase 10 V2

**READY_FOR_MANUAL_ACCEPTANCE**. Form Modal chung cho thêm/sửa/xem, danh sách riêng tại `/att-grade-types`. Bắt buộc mã và tên. Mốc kỳ công/phép/tăng ca được nhập từ 1–31, giữ NULL nếu không nhập. Ghi nhận công giữ `InOut/NoInOut`, cách tính giữ `Addition/Subtraction`. Bảo toàn các biểu thức, cờ nullable, ca theo thứ và loại phép ngoại lệ. Mã mới/đổi mã kiểm trùng trên cờ 0/NULL. Chặn xóa khi còn AttGrades hiệu lực. [Field mapping](../migration/attendance-configuration-field-mapping.md) · [Báo cáo Phase 10](../migration/phase-10-attendance-configuration-review.md)


## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Cấu hình kỳ công/phép/OT, công thức, tracking/counting và các loại phép tự động.

Trang riêng, form Full-page theo quy chuẩn Starter. [Nghiệp vụ](../business/roster-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/att-grade-types` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:82](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L82) |
| `getList` | `/att-grade-types/get-list` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:89](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L89) |
| `view` | `/att-grade-types/view/{id}` | GET | view | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:131](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L131) |
| `add` | `/att-grade-types/add` | GET, POST | add | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:141](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L141) |
| `edit` | `/att-grade-types/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:153](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L153) |
| `delete` | `/att-grade-types/delete/{id}` | DELETE | delete | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:166](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L166) |
| `getOptions` | `/att-grade-types/get-options` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:202](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L202) |

Mã quyền trong Policy hoặc Controller `att_grade_types.view`, `att_grade_types.create`, `att_grade_types.edit`, `att_grade_types.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** Tìm qua getList và form nhóm..
- **Cột grid** `code`, `att_grade_name`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/AttendanceCatalogConfig.php](../../../hrm/src/Service/AttendanceCatalogConfig.php)

### Thông tin chung

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | Có | 32 | — |
| `att_grade_name` | text | — | Có | 100 | — |
| `description` | textarea | — | — | 100 | — |

### Chu kỳ tính công và cách tính

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `std_work_day` | textarea | — | — | 1000 | — |
| `paid_work_day_formula` | textarea | — | — | 500 | NULL |
| `w_from` | number | — | — | — | — |
| `w_end` | number | — | — | — | — |
| `ot_from` | number | — | — | — | — |
| `ot_end` | number | — | — | — | — |
| `l_from` | number | — | — | — | — |
| `l_end` | number | — | — | — | — |
| `w_closed` | number | — | — | — | — |
| `w_deposit` | number | — | — | — | — |
| `method_count_type` | dropdown | `method_count_types` | — | — | — |
| `min_work_day` | number | — | — | — | — |
| `tracking_method_type` | dropdown | `tracking_method_types` | — | — | — |
| `is_overtime` | checkbox | — | — | — | — |

### Phép năm, thâm niên

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `annual_leave_on_year` | number | — | — | — | — |
| `annual_seniority_year` | number | — | — | — | — |
| `annual_seniority_type` | text | — | — | 32 | — |
| `annual_leave_formula` | textarea | — | — | 1000 | — |
| `is_annual_probation` | checkbox | — | — | — | — |
| `annual_is_advance` | checkbox | — | — | — | — |
| `annual_advance_no` | number | — | — | — | — |

### Ca mặc định theo thứ (chỉ cấu hình, không tự thay Roster)

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `shift_monday_id` | dropdown | `shifts` | — | — | — |
| `shift_tuesday_id` | dropdown | `shifts` | — | — | — |
| `shift_wednesday_id` | dropdown | `shifts` | — | — | — |
| `shift_thursday_id` | dropdown | `shifts` | — | — | — |
| `shift_friday_id` | dropdown | `shifts` | — | — | — |
| `shift_saturday_id` | dropdown | `shifts` | — | — | — |
| `shift_sunday_id` | dropdown | `shifts` | — | — | — |

### Quy tắc ngoại lệ và công thức

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `late_min_formular` | textarea | — | — | 300 | — |
| `early_min_formular` | textarea | — | — | 300 | — |
| `night_shift_formular` | textarea | — | — | 300 | — |
| `miss_in_out_leave_id` | dropdown | `leave_types` | — | — | — |
| `pregnant_leave_id` | dropdown | `leave_types` | — | — | — |
| `business_leave_id` | dropdown | `leave_types` | — | — | — |
| `holiday_leave_id` | dropdown | `leave_types` | — | — | — |

## Dữ liệu, validation và associations

- **Bảng** [att_grade_types](../migration/database-schema-evidence.md#att_grade_types). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `MissInOutLeave` className `LeaveTypes`, foreignKey `miss_in_out_leave_id`, joinType `LEFT` L17<br>belongsTo `PregnantLeave` className `LeaveTypes`, foreignKey `pregnant_leave_id`, joinType `LEFT` L22<br>belongsTo `BusinessLeave` className `LeaveTypes`, foreignKey `business_leave_id`, joinType `LEFT` L27<br>belongsTo `HolidayLeave` className `LeaveTypes`, foreignKey `holiday_leave_id`, joinType `LEFT` L32<br>hasMany `AttGrades` foreignKey `att_grade_type_id` L37.

| Field | Validator trong Table |
| --- | --- |
| `code` | notEmptyString L44 |
| `att_grade_name` | notEmptyString L45 |

Nguồn [src/Model/Table/AttGradeTypesTable.php](../../../hrm/src/Model/Table/AttGradeTypesTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Cấu hình kỳ công/phép/OT, công thức, tracking/counting và các loại phép tự động.

Điểm kiểm dữ liệu `findActiveOrFail` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:44](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L44) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:237](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L237).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:180](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L180) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:186](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L186) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:194](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L194) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:196](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L196) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L269) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L280) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L288) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:290](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L290).

Status ghi tại nguồn 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L175) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:191](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L191) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:253](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L253) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:265](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L265) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L285).

Service liên quan [src/Service/AttendanceCatalogService.php](../../../hrm/src/Service/AttendanceCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/AttGradeTypesTableTest.php](../../../hrm/tests/TestCase/Model/Table/AttGradeTypesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/AttGradeTypesController.php](../../../hrm/src/Controller/AttGradeTypesController.php) · [src/Controller/Concern/AttendanceCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php) · [src/Policy/AttGradeTypesTablePolicy.php](../../../hrm/src/Policy/AttGradeTypesTablePolicy.php) · [templates/AttGradeTypes/add.php](../../../hrm/templates/AttGradeTypes/add.php) · [templates/AttGradeTypes/edit.php](../../../hrm/templates/AttGradeTypes/edit.php) · [templates/AttGradeTypes/index.php](../../../hrm/templates/AttGradeTypes/index.php) · [webroot/js/modules/attendance-catalog.js](../../../hrm/webroot/js/modules/attendance-catalog.js) · [src/Model/Table/AttGradeTypesTable.php](../../../hrm/src/Model/Table/AttGradeTypesTable.php) · [src/Model/Entity/AttGradeType.php](../../../hrm/src/Model/Entity/AttGradeType.php) · [tests/Fixture/AttGradeTypesFixture.php](../../../hrm/tests/Fixture/AttGradeTypesFixture.php)
