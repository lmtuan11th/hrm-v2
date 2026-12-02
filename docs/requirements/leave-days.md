# LeaveDays — Đơn nghỉ phép

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `index`. Đơn Approved đi vào chấm công. Form lưu trạng thái, người duyệt/phản hồi; nguồn chưa có action chuyển trạng thái riêng.

Trang riêng, form Modal theo quy chuẩn Starter. [Nghiệp vụ](../business/leave-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/leave-days` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/LeaveDaysController.php:17](../../../hrm/src/Controller/LeaveDaysController.php#L17) |
| `getLeaveDays` | `/leave-days/get-leave-days` | GET | index | [src/Controller/LeaveDaysController.php:95](../../../hrm/src/Controller/LeaveDaysController.php#L95) |
| `getOptions` | `/leave-days/get-options` | GET | index | [src/Controller/LeaveDaysController.php:217](../../../hrm/src/Controller/LeaveDaysController.php#L217) |
| `view` | `/leave-days/view/{id}` | GET | view | [src/Controller/LeaveDaysController.php:288](../../../hrm/src/Controller/LeaveDaysController.php#L288) |
| `add` | `/leave-days/add` | POST | add | [src/Controller/LeaveDaysController.php:327](../../../hrm/src/Controller/LeaveDaysController.php#L327) |
| `edit` | `/leave-days/edit/{id}` | PUT, PATCH | edit | [src/Controller/LeaveDaysController.php:340](../../../hrm/src/Controller/LeaveDaysController.php#L340) |
| `delete` | `/leave-days/delete/{id}` | DELETE | delete | [src/Controller/LeaveDaysController.php:353](../../../hrm/src/Controller/LeaveDaysController.php#L353) |

Mã quyền trong Policy hoặc Controller `leave_days.view`, `leave_days.create`, `leave_days.edit`, `leave_days.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `code`, `status`, `employee_id`, `leave_type_id`, `date_from`, `date_to`.
- **Cột grid** `stt`, `code`, `employee_code`, `employee_name`, `leave_type_name`, `date_start`, `date_end`, `duration_type`, `status`, `current_approver_name`, `next_approver_name`, `is_feedback`, `is_send_mail`, `date_inform`, `description`, `created`, `id`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** —. Thêm/sửa V1 Modal, dự kiến V2 Modal.

Các widget được map tới payload `code`, `employee_id`, `leave_type_id`, `duration_type`, `date_start`, `date_end`, `description`, `status`, `current_approve_by`, `next_approve_by`, `date_inform`, `is_feedback`, `is_send_mail`, `feedback_comment`, `reject_comment`, `is_document_ins`, `is_pregnant`. [templates/element/LeaveDays/form.php](../../../hrm/templates/element/LeaveDays/form.php)

## Dữ liệu, validation và associations

- **Bảng** [leave_days](../migration/database-schema-evidence.md#leave_days). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L51<br>belongsTo `LeaveTypes` foreignKey `leave_type_id`, joinType `LEFT` L56<br>belongsTo `CurrentApprovers` className `Employees`, foreignKey `current_approve_by`, joinType `LEFT` L61<br>belongsTo `NextApprovers` className `Employees`, foreignKey `next_approve_by`, joinType `LEFT` L67.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L83, maxLength L84, allowEmptyString L85 |
| `employee_id` | integer L88, allowEmptyString L89 |
| `date_start` | dateTime L92, allowEmptyDateTime L93 |
| `date_end` | dateTime L96, allowEmptyDateTime L97 |
| `leave_type_id` | integer L100, allowEmptyString L101 |
| `duration_type` | scalar L104, maxLength L105, allowEmptyString L106 |
| `status` | scalar L109, maxLength L110, allowEmptyString L111 |
| `current_approve_by` | integer L114, allowEmptyString L115 |
| `next_approve_by` | integer L118, allowEmptyString L119 |
| `is_feedback` | boolean L122, allowEmptyString L123 |
| `is_send_mail` | boolean L126, allowEmptyString L127 |
| `feedback_comment` | scalar L130, maxLength L131, allowEmptyString L132 |
| `reject_comment` | scalar L135, maxLength L136, allowEmptyString L137 |
| `date_inform` | dateTime L140, allowEmptyDateTime L141 |
| `is_document_ins` | boolean L144, allowEmptyString L145 |
| `is_pregnant` | boolean L148, allowEmptyString L149 |
| `description` | scalar L152, maxLength L153, allowEmptyString L154 |
| `created_by` | integer L157, allowEmptyString L158 |
| `modified_by` | integer L161, allowEmptyString L162 |
| `is_deleted` | boolean L165, notEmptyString L166 |

Nguồn [src/Model/Table/LeaveDaysTable.php](../../../hrm/src/Model/Table/LeaveDaysTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/LeaveDaysTable.php:180](../../../hrm/src/Model/Table/LeaveDaysTable.php#L180).

## Quy tắc ghi, transaction và lỗi

Đơn Approved đi vào chấm công. Form lưu trạng thái, người duyệt/phản hồi; nguồn chưa có action chuyển trạng thái riêng.

Điểm kiểm dữ liệu `saveLeaveDay` [src/Controller/LeaveDaysController.php:415](../../../hrm/src/Controller/LeaveDaysController.php#L415).

Các điểm gọi transaction/khóa `delete` [src/Controller/LeaveDaysController.php:377](../../../hrm/src/Controller/LeaveDaysController.php#L377) · `delete` [src/Controller/LeaveDaysController.php:384](../../../hrm/src/Controller/LeaveDaysController.php#L384) · `delete` [src/Controller/LeaveDaysController.php:395](../../../hrm/src/Controller/LeaveDaysController.php#L395) · `delete` [src/Controller/LeaveDaysController.php:402](../../../hrm/src/Controller/LeaveDaysController.php#L402) · `saveLeaveDay` [src/Controller/LeaveDaysController.php:570](../../../hrm/src/Controller/LeaveDaysController.php#L570) · `saveLeaveDay` [src/Controller/LeaveDaysController.php:574](../../../hrm/src/Controller/LeaveDaysController.php#L574) · `saveLeaveDay` [src/Controller/LeaveDaysController.php:585](../../../hrm/src/Controller/LeaveDaysController.php#L585) · `saveLeaveDay` [src/Controller/LeaveDaysController.php:593](../../../hrm/src/Controller/LeaveDaysController.php#L593).

Status ghi tại nguồn 422 [src/Controller/LeaveDaysController.php:124](../../../hrm/src/Controller/LeaveDaysController.php#L124) · 422 [src/Controller/LeaveDaysController.php:146](../../../hrm/src/Controller/LeaveDaysController.php#L146) · 422 [src/Controller/LeaveDaysController.php:156](../../../hrm/src/Controller/LeaveDaysController.php#L156) · 404 [src/Controller/LeaveDaysController.php:307](../../../hrm/src/Controller/LeaveDaysController.php#L307) · 404 [src/Controller/LeaveDaysController.php:371](../../../hrm/src/Controller/LeaveDaysController.php#L371) · 422 [src/Controller/LeaveDaysController.php:390](../../../hrm/src/Controller/LeaveDaysController.php#L390) · 500 [src/Controller/LeaveDaysController.php:408](../../../hrm/src/Controller/LeaveDaysController.php#L408) · 404 [src/Controller/LeaveDaysController.php:435](../../../hrm/src/Controller/LeaveDaysController.php#L435) · 422 [src/Controller/LeaveDaysController.php:516](../../../hrm/src/Controller/LeaveDaysController.php#L516) · 422 [src/Controller/LeaveDaysController.php:546](../../../hrm/src/Controller/LeaveDaysController.php#L546) · 422 [src/Controller/LeaveDaysController.php:564](../../../hrm/src/Controller/LeaveDaysController.php#L564) · 422 [src/Controller/LeaveDaysController.php:580](../../../hrm/src/Controller/LeaveDaysController.php#L580) · 500 [src/Controller/LeaveDaysController.php:599](../../../hrm/src/Controller/LeaveDaysController.php#L599).

Service liên quan [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Kiểm Approved/Pending, Full/nửa/giữa, break, remove_holiday và company_rate 0/dương.
2. Thử thay đổi người duyệt/phản hồi sau duyệt và trường hợp ngày sai hoặc dữ liệu đã xóa.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/LeaveDaysTableTest.php](../../../hrm/tests/TestCase/Model/Table/LeaveDaysTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/LeaveDaysController.php](../../../hrm/src/Controller/LeaveDaysController.php) · [src/Policy/LeaveDaysTablePolicy.php](../../../hrm/src/Policy/LeaveDaysTablePolicy.php) · [templates/LeaveDays/index.php](../../../hrm/templates/LeaveDays/index.php) · [templates/element/LeaveDays/form.php](../../../hrm/templates/element/LeaveDays/form.php) · [templates/element/LeaveDays/search.php](../../../hrm/templates/element/LeaveDays/search.php) · [webroot/js/modules/leave-days.js](../../../hrm/webroot/js/modules/leave-days.js) · [src/Model/Table/LeaveDaysTable.php](../../../hrm/src/Model/Table/LeaveDaysTable.php) · [src/Model/Entity/LeaveDay.php](../../../hrm/src/Model/Entity/LeaveDay.php) · [tests/Fixture/LeaveDaysFixture.php](../../../hrm/tests/Fixture/LeaveDaysFixture.php)
