# Attendances — Quản lý chấm công

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `index`. List server paging data,total, header/items, xóa mềm theo header và các items. Analyse/calculate dùng attendances.calculate. Preview mặc định, kết quả theo nhân viên.

Trang xử lý công riêng và server paging. Modal chỉnh header, chi tiết theo bản ghi. [Nghiệp vụ](../business/attendance-calculation.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/attendances` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/AttendancesController.php:16](../../../hrm/src/Controller/AttendancesController.php#L16) |
| `getList` | `/attendances/get-list` | GET | index | [src/Controller/AttendancesController.php:73](../../../hrm/src/Controller/AttendancesController.php#L73) |
| `view` | `/attendances/view/{id}` | GET | view | [src/Controller/AttendancesController.php:174](../../../hrm/src/Controller/AttendancesController.php#L174) |
| `add` | `/attendances/add` | POST | add | [src/Controller/AttendancesController.php:231](../../../hrm/src/Controller/AttendancesController.php#L231) |
| `edit` | `/attendances/edit/{id}` | PUT, PATCH | edit | [src/Controller/AttendancesController.php:239](../../../hrm/src/Controller/AttendancesController.php#L239) |
| `delete` | `/attendances/delete/{id}` | DELETE | delete | [src/Controller/AttendancesController.php:247](../../../hrm/src/Controller/AttendancesController.php#L247) |
| `calculate` | `/attendances/calculate` | POST | calculate | [src/Controller/AttendancesController.php:291](../../../hrm/src/Controller/AttendancesController.php#L291) |
| `analyseWorkdays` | `/attendances/analyse-workdays` | POST | calculate | [src/Controller/AttendancesController.php:344](../../../hrm/src/Controller/AttendancesController.php#L344) |

Mã quyền trong Policy hoặc Controller `attendances.view`, `attendances.create`, `attendances.edit`, `attendances.delete`, `attendances.calculate`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `month`, `employee_id`, `code`, `pagenum`, `pagesize`, `sortdatafield`, `sortorder`.
- **Cột grid** `stt`, `attendance_month`, `employee_code`, `employee_name`, `code`, `std_work_day`, `real_work_day`, `paid_work_day`, `paid_leave_hours`, `un_paid_leave_hours`, `late_hours`, `early_hours`, `late_early_count`, `description`, `id`. [Cột grid](../../../hrm/webroot/js/modules/attendances.js#L137)
- **Nút** Tìm, reset, xem items, thao tác header, phân tích và tính/preview.
- **Trang con** —. Thêm/sửa V1 Modal, dự kiến V2 Modal.

Các widget được map tới payload `code`, `employee_id`, `attendance_month`, `std_work_day`, `real_work_day`, `paid_work_day`, `description`. [templates/element/Attendances/form.php](../../../hrm/templates/element/Attendances/form.php)

## Dữ liệu, validation và associations

- **Bảng** [attendances](../migration/database-schema-evidence.md#attendances). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `WorkHistories` foreignKey `work_history_id` L55<br>hasMany `AttendanceItems` foreignKey `attendance_id` L58.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L72, maxLength L73, allowEmptyString L74 |
| `attendance_month` | dateTime L77, allowEmptyDateTime L78 |
| `employee_id` | nonNegativeInteger L81, allowEmptyString L82 |
| `work_history_id` | nonNegativeInteger L85, allowEmptyString L86 |
| `std_work_day` | decimal L89, allowEmptyString L90 |
| `real_work_day` | decimal L93, allowEmptyString L94 |
| `paid_work_day` | decimal L97, allowEmptyString L98 |
| `night_shift_hours` | decimal L101, allowEmptyString L102 |
| `weekend_hours` | decimal L105, allowEmptyString L106 |
| `weekend_night_hours` | decimal L109, allowEmptyString L110 |
| `holiday_hours` | decimal L113, allowEmptyString L114 |
| `holiday_night_hours` | decimal L117, allowEmptyString L118 |
| `paid_leave_hours` | decimal L121, allowEmptyString L122 |
| `un_paid_leave_hours` | decimal L125, allowEmptyString L126 |
| `leave_type_id1` | nonNegativeInteger L129, allowEmptyString L130 |
| `leave_type_id2` | nonNegativeInteger L133, allowEmptyString L134 |
| `leave_type_id3` | nonNegativeInteger L137, allowEmptyString L138 |
| `leave_type_id4` | nonNegativeInteger L141, allowEmptyString L142 |
| `leave_type_id5` | nonNegativeInteger L145, allowEmptyString L146 |
| `leave_type_id6` | nonNegativeInteger L149, allowEmptyString L150 |
| `leave_hours1` | decimal L153, allowEmptyString L154 |
| `leave_hours2` | decimal L157, allowEmptyString L158 |
| `leave_hours3` | decimal L161, allowEmptyString L162 |
| `leave_hours4` | decimal L165, allowEmptyString L166 |
| `leave_hours5` | decimal L169, allowEmptyString L170 |
| `leave_hours6` | decimal L173, allowEmptyString L174 |
| `overtime_type_id1` | nonNegativeInteger L177, allowEmptyString L178 |
| `overtime_type_id2` | nonNegativeInteger L181, allowEmptyString L182 |
| `overtime_type_id3` | nonNegativeInteger L185, allowEmptyString L186 |
| `overtime_type_id4` | nonNegativeInteger L189, allowEmptyString L190 |
| `overtime_type_id5` | nonNegativeInteger L193, allowEmptyString L194 |
| `overtime_type_id6` | nonNegativeInteger L197, allowEmptyString L198 |
| `overtime_type_id7` | nonNegativeInteger L201, allowEmptyString L202 |
| `overtime_type_id8` | nonNegativeInteger L205, allowEmptyString L206 |
| `overtime_hours1` | decimal L209, allowEmptyString L210 |
| `overtime_hours2` | decimal L213, allowEmptyString L214 |
| `overtime_hours3` | decimal L217, allowEmptyString L218 |
| `overtime_hours4` | decimal L221, allowEmptyString L222 |
| `overtime_hours5` | decimal L225, allowEmptyString L226 |
| `overtime_hours6` | decimal L229, allowEmptyString L230 |
| `overtime_hours7` | decimal L233, allowEmptyString L234 |
| `overtime_hours8` | decimal L237, allowEmptyString L238 |
| `sick_day_taken` | decimal L241, allowEmptyString L242 |
| `sick_day_remain` | decimal L245, allowEmptyString L246 |
| `anl_day_available` | decimal L249, allowEmptyString L250 |
| `anl_day_addin` | decimal L253, allowEmptyString L254 |
| `anl_day_using` | decimal L257, allowEmptyString L258 |
| `anl_day_remain` | decimal L261, allowEmptyString L262 |
| `late_hours` | decimal L265, allowEmptyString L266 |
| `early_hours` | decimal L269, allowEmptyString L270 |
| `late_early_count` | integer L273, allowEmptyString L274 |
| `description` | scalar L277, maxLength L278, allowEmptyString L279 |
| `created_by` | scalar L282, maxLength L283, allowEmptyString L284 |
| `modified_by` | scalar L287, maxLength L288, allowEmptyString L289 |
| `is_deleted` | boolean L292, allowEmptyString L293 |

Nguồn [src/Model/Table/AttendancesTable.php](../../../hrm/src/Model/Table/AttendancesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/AttendancesTable.php:307](../../../hrm/src/Model/Table/AttendancesTable.php#L307) · [src/Model/Table/AttendancesTable.php:308](../../../hrm/src/Model/Table/AttendancesTable.php#L308).

## Quy tắc ghi, transaction và lỗi

List server paging data,total, header/items, xóa mềm theo header và các items. Analyse/calculate dùng attendances.calculate. Preview mặc định, kết quả theo nhân viên.

Điểm kiểm dữ liệu `saveAttendance` [src/Controller/AttendancesController.php:403](../../../hrm/src/Controller/AttendancesController.php#L403) · `validMonth` [src/Controller/AttendancesController.php:546](../../../hrm/src/Controller/AttendancesController.php#L546) · `validId` [src/Controller/AttendancesController.php:552](../../../hrm/src/Controller/AttendancesController.php#L552).

Các điểm gọi transaction/khóa `delete` [src/Controller/AttendancesController.php:263](../../../hrm/src/Controller/AttendancesController.php#L263) · `delete` [src/Controller/AttendancesController.php:279](../../../hrm/src/Controller/AttendancesController.php#L279) · `delete` [src/Controller/AttendancesController.php:282](../../../hrm/src/Controller/AttendancesController.php#L282) · `saveAttendance` [src/Controller/AttendancesController.php:524](../../../hrm/src/Controller/AttendancesController.php#L524) · `saveAttendance` [src/Controller/AttendancesController.php:528](../../../hrm/src/Controller/AttendancesController.php#L528) · `saveAttendance` [src/Controller/AttendancesController.php:533](../../../hrm/src/Controller/AttendancesController.php#L533) · `saveAttendance` [src/Controller/AttendancesController.php:540](../../../hrm/src/Controller/AttendancesController.php#L540).

Status ghi tại nguồn 422 [src/Controller/AttendancesController.php:85](../../../hrm/src/Controller/AttendancesController.php#L85) · 422 [src/Controller/AttendancesController.php:90](../../../hrm/src/Controller/AttendancesController.php#L90) · 404 [src/Controller/AttendancesController.php:189](../../../hrm/src/Controller/AttendancesController.php#L189) · 404 [src/Controller/AttendancesController.php:258](../../../hrm/src/Controller/AttendancesController.php#L258) · 500 [src/Controller/AttendancesController.php:284](../../../hrm/src/Controller/AttendancesController.php#L284) · 422 [src/Controller/AttendancesController.php:302](../../../hrm/src/Controller/AttendancesController.php#L302) · 422 [src/Controller/AttendancesController.php:310](../../../hrm/src/Controller/AttendancesController.php#L310) · 422 [src/Controller/AttendancesController.php:320](../../../hrm/src/Controller/AttendancesController.php#L320) · 422 [src/Controller/AttendancesController.php:339](../../../hrm/src/Controller/AttendancesController.php#L339) · 422 [src/Controller/AttendancesController.php:358](../../../hrm/src/Controller/AttendancesController.php#L358) · 422 [src/Controller/AttendancesController.php:368](../../../hrm/src/Controller/AttendancesController.php#L368) · 422 [src/Controller/AttendancesController.php:378](../../../hrm/src/Controller/AttendancesController.php#L378) · 422 [src/Controller/AttendancesController.php:399](../../../hrm/src/Controller/AttendancesController.php#L399) · 404 [src/Controller/AttendancesController.php:412](../../../hrm/src/Controller/AttendancesController.php#L412) · 422 [src/Controller/AttendancesController.php:436](../../../hrm/src/Controller/AttendancesController.php#L436) · 422 [src/Controller/AttendancesController.php:452](../../../hrm/src/Controller/AttendancesController.php#L452) · 422 [src/Controller/AttendancesController.php:461](../../../hrm/src/Controller/AttendancesController.php#L461) · 422 [src/Controller/AttendancesController.php:467](../../../hrm/src/Controller/AttendancesController.php#L467).

Service liên quan [src/Service/AttendanceCalculationService.php](../../../hrm/src/Service/AttendanceCalculationService.php) · [src/Service/WorkdayAnalysisService.php](../../../hrm/src/Service/WorkdayAnalysisService.php) · [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php) · [src/Service/AttendanceLegacyEngine.php](../../../hrm/src/Service/AttendanceLegacyEngine.php) · [src/Service/DutyAdjustmentService.php](../../../hrm/src/Service/DutyAdjustmentService.php).

## Ca kiểm thử và nghiệm thu

1. Chạy AC-01…AC-15 với header/items và tham chiếu nguồn.
2. Đối chiếu công chuẩn/thực/hưởng, null/0, giới hạn bucket, chạy lại và snapshot cùng transaction.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/AttendancesTableTest.php](../../../hrm/tests/TestCase/Model/Table/AttendancesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/AttendancesController.php](../../../hrm/src/Controller/AttendancesController.php) · [src/Policy/AttendancesTablePolicy.php](../../../hrm/src/Policy/AttendancesTablePolicy.php) · [templates/Attendances/index.php](../../../hrm/templates/Attendances/index.php) · [templates/element/Attendances/form.php](../../../hrm/templates/element/Attendances/form.php) · [templates/element/Attendances/search.php](../../../hrm/templates/element/Attendances/search.php) · [webroot/js/modules/attendances.js](../../../hrm/webroot/js/modules/attendances.js) · [src/Model/Table/AttendancesTable.php](../../../hrm/src/Model/Table/AttendancesTable.php) · [src/Model/Entity/Attendance.php](../../../hrm/src/Model/Entity/Attendance.php) · [tests/Fixture/AttendancesFixture.php](../../../hrm/tests/Fixture/AttendancesFixture.php)

## Hợp đồng V2 Phase 15

Mở `/attendances` với `attendances.view`. Giữ các đường vào V1 cho list/detail và header CRUD (đã kiểm DDL snapshot). Bổ sung `get-options` và Employee Lookup consumer `attendances`. Lọc tháng, mã, người và cây đơn vị theo WorkHistory lưu trên bảng công. Bảng công theo tháng có server paging và modal chi tiết theo ngày/ca, không có matrix/export trong V1. [Spec tính công](attendance-calculation.md) · [Mapping](../migration/attendance-result-field-mapping.md)

CRUD chỉ nhận code, employee, tháng, công chuẩn/thực/hưởng và mô tả. Không đổi người hoặc tháng khi có item. Chặn sửa/xóa có snapshot đang active. Snapshot đã lưu trữ vẫn giữ vật lý. Tất cả ghi mặc định bị chặn bởi cấu hình. [Nghiệm thu](../migration/phase-15-attendance-calculation-review.md)
