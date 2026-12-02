# Roles — Vai trò

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `index`. Giữ mã roles.update của Core. Kiểm quyền permissions.view và permissions.assign tách với sửa vai trò.

Giữ Core Starter và quyền gán. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/roles` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/RolesController.php:11](../../../hrm/src/Controller/RolesController.php#L11) |
| `getRoles` | `/roles/get-roles` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | getRoles | [src/Controller/RolesController.php:37](../../../hrm/src/Controller/RolesController.php#L37) |
| `view` | `/roles/view/{id}` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | view | [src/Controller/RolesController.php:99](../../../hrm/src/Controller/RolesController.php#L99) |
| `add` | `/roles/add` | POST | add | [src/Controller/RolesController.php:131](../../../hrm/src/Controller/RolesController.php#L131) |
| `edit` | `/roles/edit/{id}` | PUT, PATCH | edit | [src/Controller/RolesController.php:141](../../../hrm/src/Controller/RolesController.php#L141) |
| `delete` | `/roles/delete/{id}` | DELETE | delete | [src/Controller/RolesController.php:229](../../../hrm/src/Controller/RolesController.php#L229) |
| `getPermissions` | `/roles/get-permissions/{id}` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | getPermissions | [src/Controller/RolesController.php:290](../../../hrm/src/Controller/RolesController.php#L290) |
| `assignPermissions` | `/roles/assign-permissions/{id}` | PUT | assignPermissions | [src/Controller/RolesController.php:335](../../../hrm/src/Controller/RolesController.php#L335) |

Mã quyền trong Policy hoặc Controller `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `permissions.view`, `permissions.assign`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** Xem controls và điều kiện trong template/action.
- **Cột grid** `code`, `name`, `description`, `permission_count`, `is_active`, `created`, `id`.
- **Nút** Thêm/sửa/xóa, xem/gán quyền.
- **Trang con** —. Thêm/sửa V1 Modal, dự kiến V2 Modal.

## Dữ liệu, validation và associations

- **Bảng** [roles](../migration/database-schema-evidence.md#roles). DDL có trong repo. Cần đối chiếu cấu hình database thật.
- **Audit và cờ lưu trữ** `created`, `modified`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `RolePermissions` foreignKey `role_id` L51<br>hasMany `UserRoles` foreignKey `role_id` L54.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L68, maxLength L69, requirePresence L70, notEmptyString L71, add L72 |
| `name` | scalar L75, maxLength L76, requirePresence L77, notEmptyString L78 |
| `description` | scalar L81, maxLength L82, allowEmptyString L83 |
| `is_active` | boolean L86, notEmptyString L87 |

Nguồn [src/Model/Table/RolesTable.php](../../../hrm/src/Model/Table/RolesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/RolesTable.php:101](../../../hrm/src/Model/Table/RolesTable.php#L101).

## Quy tắc ghi, transaction và lỗi

Giữ mã roles.update của Core. Kiểm quyền permissions.view và permissions.assign tách với sửa vai trò.

Điểm kiểm dữ liệu `saveRole` [src/Controller/RolesController.php:151](../../../hrm/src/Controller/RolesController.php#L151).

Các điểm gọi transaction/khóa `delete` [src/Controller/RolesController.php:268](../../../hrm/src/Controller/RolesController.php#L268) · `delete` [src/Controller/RolesController.php:278](../../../hrm/src/Controller/RolesController.php#L278) · `delete` [src/Controller/RolesController.php:280](../../../hrm/src/Controller/RolesController.php#L280) · `assignPermissions` [src/Controller/RolesController.php:444](../../../hrm/src/Controller/RolesController.php#L444) · `assignPermissions` [src/Controller/RolesController.php:462](../../../hrm/src/Controller/RolesController.php#L462) · `assignPermissions` [src/Controller/RolesController.php:464](../../../hrm/src/Controller/RolesController.php#L464).

Status ghi tại nguồn 404 [src/Controller/RolesController.php:120](../../../hrm/src/Controller/RolesController.php#L120) · 404 [src/Controller/RolesController.php:163](../../../hrm/src/Controller/RolesController.php#L163) · 422 [src/Controller/RolesController.php:181](../../../hrm/src/Controller/RolesController.php#L181) · 422 [src/Controller/RolesController.php:193](../../../hrm/src/Controller/RolesController.php#L193) · 422 [src/Controller/RolesController.php:203](../../../hrm/src/Controller/RolesController.php#L203) · 422 [src/Controller/RolesController.php:215](../../../hrm/src/Controller/RolesController.php#L215) · 404 [src/Controller/RolesController.php:244](../../../hrm/src/Controller/RolesController.php#L244) · 422 [src/Controller/RolesController.php:253](../../../hrm/src/Controller/RolesController.php#L253) · 422 [src/Controller/RolesController.php:262](../../../hrm/src/Controller/RolesController.php#L262) · 404 [src/Controller/RolesController.php:299](../../../hrm/src/Controller/RolesController.php#L299) · 404 [src/Controller/RolesController.php:350](../../../hrm/src/Controller/RolesController.php#L350) · 422 [src/Controller/RolesController.php:361](../../../hrm/src/Controller/RolesController.php#L361) · 422 [src/Controller/RolesController.php:373](../../../hrm/src/Controller/RolesController.php#L373) · 422 [src/Controller/RolesController.php:382](../../../hrm/src/Controller/RolesController.php#L382) · 422 [src/Controller/RolesController.php:394](../../../hrm/src/Controller/RolesController.php#L394) · 422 [src/Controller/RolesController.php:411](../../../hrm/src/Controller/RolesController.php#L411) · 422 [src/Controller/RolesController.php:437](../../../hrm/src/Controller/RolesController.php#L437).

Service liên quan [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Kiểm chỉnh role bằng roles.update và quyền assign độc lập. Thử quyền hiệu lực khi tắt role.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/RolesTableTest.php](../../../hrm/tests/TestCase/Model/Table/RolesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/RolesController.php](../../../hrm/src/Controller/RolesController.php) · [src/Policy/RolesTablePolicy.php](../../../hrm/src/Policy/RolesTablePolicy.php) · [templates/Roles/index.php](../../../hrm/templates/Roles/index.php) · [templates/element/Roles/form.php](../../../hrm/templates/element/Roles/form.php) · [templates/element/Roles/search.php](../../../hrm/templates/element/Roles/search.php) · [webroot/js/modules/roles.js](../../../hrm/webroot/js/modules/roles.js) · [src/Model/Table/RolesTable.php](../../../hrm/src/Model/Table/RolesTable.php) · [src/Model/Entity/Role.php](../../../hrm/src/Model/Entity/Role.php) · [tests/Fixture/RolesFixture.php](../../../hrm/tests/Fixture/RolesFixture.php)
