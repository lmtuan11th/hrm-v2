# Overtimes — Đăng ký tăng ca

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `index`. Bốn cặp loại/giờ. Engine dùng Approved, hạn theo giờ duyệt và khớp đầy đủ timestamp work_date. Chốt quyền chỉnh sau duyệt.

Trang riêng, form Modal theo quy chuẩn Starter. [Nghiệp vụ](../business/overtime-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/overtimes` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/OvertimesController.php:17](../../../hrm/src/Controller/OvertimesController.php#L17) |
| `getOvertimes` | `/overtimes/get-overtimes` | GET | index | [src/Controller/OvertimesController.php:124](../../../hrm/src/Controller/OvertimesController.php#L124) |
| `view` | `/overtimes/view/{id}` | GET | view | [src/Controller/OvertimesController.php:291](../../../hrm/src/Controller/OvertimesController.php#L291) |
| `add` | `/overtimes/add` | POST | add | [src/Controller/OvertimesController.php:327](../../../hrm/src/Controller/OvertimesController.php#L327) |
| `edit` | `/overtimes/edit/{id}` | PUT, PATCH | edit | [src/Controller/OvertimesController.php:337](../../../hrm/src/Controller/OvertimesController.php#L337) |
| `delete` | `/overtimes/delete/{id}` | DELETE | delete | [src/Controller/OvertimesController.php:350](../../../hrm/src/Controller/OvertimesController.php#L350) |

Mã quyền trong Policy hoặc Controller `overtimes.view`, `overtimes.create`, `overtimes.edit`, `overtimes.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `code`, `status`, `employee_id`, `shift_id`, `overtime_type_id`, `date_from`, `date_to`.
- **Cột grid** `stt`, `code`, `employee_code`, `employee_name`, `shift_name`, `work_date`, `in_time`, `out_time`, `overtime_details`, `approved_hours`, `status`, `duration_type`, `current_approver_name`, `next_approver_name`, `reason_ot`, `created`, `id`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** —. Thêm/sửa V1 Modal, dự kiến V2 Modal.

Các widget được map tới payload `code`, `employee_id`, `shift_id`, `work_date`, `in_time`, `out_time`, `duration_type`, `reason_ot`, `register_hours1`, `overtime_type_id1`, `register_hours2`, `overtime_type_id2`, `register_hours3`, `overtime_type_id3`, `register_hours4`, `overtime_type_id4`, `approved_hours`, `status`, `current_approve_by`, `next_approve_by`, `is_feedback`, `is_send_mail`, `feedback_comment`, `reject_comment`, `description`. [templates/element/Overtimes/form.php](../../../hrm/templates/element/Overtimes/form.php)

## Dữ liệu, validation và associations

- **Bảng** [overtimes](../migration/database-schema-evidence.md#overtimes). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `Shifts` foreignKey `shift_id` L55<br>belongsTo `OvertimeTypes` className `OvertimeTypes`, foreignKey `overtime_type_id`, joinType `LEFT` L60<br>belongsTo `CurrentApprovers` className `Employees`, foreignKey `current_approve_by`, joinType `LEFT` L67<br>belongsTo `NextApprovers` className `Employees`, foreignKey `next_approve_by`, joinType `LEFT` L73.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L89, maxLength L90, allowEmptyString L91 |
| `employee_id` | integer L94, allowEmptyString L95 |
| `duration_type` | scalar L98, maxLength L99, allowEmptyString L100 |
| `shift_id` | integer L103, allowEmptyString L104 |
| `work_date` | dateTime L107, allowEmptyDateTime L108 |
| `in_time` | dateTime L111, allowEmptyDateTime L112 |
| `out_time` | dateTime L115, allowEmptyDateTime L116 |
| `register_hours1` | decimal L119, allowEmptyString L120 |
| `overtime_type_id1` | integer L123, allowEmptyString L124 |
| `register_hours2` | decimal L127, allowEmptyString L128 |
| `overtime_type_id2` | integer L131, allowEmptyString L132 |
| `register_hours3` | decimal L135, allowEmptyString L136 |
| `overtime_type_id3` | integer L139, allowEmptyString L140 |
| `register_hours4` | decimal L143, allowEmptyString L144 |
| `overtime_type_id4` | integer L147, allowEmptyString L148 |
| `approved_hours` | decimal L151, allowEmptyString L152 |
| `reason_ot` | scalar L155, maxLength L156, allowEmptyString L157 |
| `status` | scalar L160, maxLength L161, allowEmptyString L162 |
| `current_approve_by` | integer L165, allowEmptyString L166 |
| `next_approve_by` | integer L169, allowEmptyString L170 |
| `is_feedback` | boolean L173, allowEmptyString L174 |
| `is_send_mail` | boolean L177, allowEmptyString L178 |
| `feedback_comment` | scalar L181, maxLength L182, allowEmptyString L183 |
| `reject_comment` | scalar L186, maxLength L187, allowEmptyString L188 |
| `description` | scalar L191, maxLength L192, allowEmptyString L193 |
| `created_by` | scalar L196, maxLength L197, allowEmptyString L198 |
| `modified_by` | scalar L201, maxLength L202, allowEmptyString L203 |
| `is_deleted` | boolean L206, notEmptyString L207 |

Nguồn [src/Model/Table/OvertimesTable.php](../../../hrm/src/Model/Table/OvertimesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/OvertimesTable.php:221](../../../hrm/src/Model/Table/OvertimesTable.php#L221) · [src/Model/Table/OvertimesTable.php:222](../../../hrm/src/Model/Table/OvertimesTable.php#L222).

## Quy tắc ghi, transaction và lỗi

Bốn cặp loại/giờ. Engine dùng Approved, hạn theo giờ duyệt và khớp đầy đủ timestamp work_date. Chốt quyền chỉnh sau duyệt.

Điểm kiểm dữ liệu `saveOvertime` [src/Controller/OvertimesController.php:412](../../../hrm/src/Controller/OvertimesController.php#L412).

Các điểm gọi transaction/khóa `delete` [src/Controller/OvertimesController.php:374](../../../hrm/src/Controller/OvertimesController.php#L374) · `delete` [src/Controller/OvertimesController.php:381](../../../hrm/src/Controller/OvertimesController.php#L381) · `delete` [src/Controller/OvertimesController.php:392](../../../hrm/src/Controller/OvertimesController.php#L392) · `delete` [src/Controller/OvertimesController.php:399](../../../hrm/src/Controller/OvertimesController.php#L399) · `saveOvertime` [src/Controller/OvertimesController.php:626](../../../hrm/src/Controller/OvertimesController.php#L626) · `saveOvertime` [src/Controller/OvertimesController.php:630](../../../hrm/src/Controller/OvertimesController.php#L630) · `saveOvertime` [src/Controller/OvertimesController.php:641](../../../hrm/src/Controller/OvertimesController.php#L641) · `saveOvertime` [src/Controller/OvertimesController.php:651](../../../hrm/src/Controller/OvertimesController.php#L651).

Status ghi tại nguồn 422 [src/Controller/OvertimesController.php:153](../../../hrm/src/Controller/OvertimesController.php#L153) · 422 [src/Controller/OvertimesController.php:186](../../../hrm/src/Controller/OvertimesController.php#L186) · 422 [src/Controller/OvertimesController.php:196](../../../hrm/src/Controller/OvertimesController.php#L196) · 404 [src/Controller/OvertimesController.php:310](../../../hrm/src/Controller/OvertimesController.php#L310) · 404 [src/Controller/OvertimesController.php:368](../../../hrm/src/Controller/OvertimesController.php#L368) · 422 [src/Controller/OvertimesController.php:387](../../../hrm/src/Controller/OvertimesController.php#L387) · 500 [src/Controller/OvertimesController.php:405](../../../hrm/src/Controller/OvertimesController.php#L405) · 404 [src/Controller/OvertimesController.php:432](../../../hrm/src/Controller/OvertimesController.php#L432) · 422 [src/Controller/OvertimesController.php:479](../../../hrm/src/Controller/OvertimesController.php#L479) · 422 [src/Controller/OvertimesController.php:608](../../../hrm/src/Controller/OvertimesController.php#L608) · 422 [src/Controller/OvertimesController.php:620](../../../hrm/src/Controller/OvertimesController.php#L620) · 422 [src/Controller/OvertimesController.php:636](../../../hrm/src/Controller/OvertimesController.php#L636) · 500 [src/Controller/OvertimesController.php:657](../../../hrm/src/Controller/OvertimesController.php#L657).

Service liên quan [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Thử 1–4 cặp, giờ duyệt nhỏ/lớn hơn tổng, same date khác timestamp và Pending.
2. Kiểm thiếu ID loại, giá trị âm, ca đã xóa và thứ tự phân bổ.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/OvertimesTableTest.php](../../../hrm/tests/TestCase/Model/Table/OvertimesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/OvertimesController.php](../../../hrm/src/Controller/OvertimesController.php) · [src/Policy/OvertimesTablePolicy.php](../../../hrm/src/Policy/OvertimesTablePolicy.php) · [templates/Overtimes/index.php](../../../hrm/templates/Overtimes/index.php) · [templates/element/Overtimes/form.php](../../../hrm/templates/element/Overtimes/form.php) · [templates/element/Overtimes/search.php](../../../hrm/templates/element/Overtimes/search.php) · [webroot/js/modules/overtimes.js](../../../hrm/webroot/js/modules/overtimes.js) · [src/Model/Table/OvertimesTable.php](../../../hrm/src/Model/Table/OvertimesTable.php) · [src/Model/Entity/Overtime.php](../../../hrm/src/Model/Entity/Overtime.php) · [tests/Fixture/OvertimesFixture.php](../../../hrm/tests/Fixture/OvertimesFixture.php)
