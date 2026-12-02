# Permissions — Phân quyền

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `index`. Hai cách cấp quyền theo role và theo user cùng mục đích quản trị. Các action ghi thay tập gán. Giữ thứ tự override Allow/Deny của PermissionService và bảo vệ Core Starter.

Giữ màn hình quản trị quyền Starter với các ngữ cảnh role/user. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/permissions` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/PermissionsController.php:11](../../../hrm/src/Controller/PermissionsController.php#L11) |
| `getRoles` | `/permissions/get-roles` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | getRoles | [src/Controller/PermissionsController.php:28](../../../hrm/src/Controller/PermissionsController.php#L28) |
| `getRolePermissions` | `/permissions/get-role-permissions/{id}` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | getRolePermissions | [src/Controller/PermissionsController.php:67](../../../hrm/src/Controller/PermissionsController.php#L67) |
| `assignRolePermissions` | `/permissions/assign-role-permissions/{id}` | PUT | assignRolePermissions | [src/Controller/PermissionsController.php:125](../../../hrm/src/Controller/PermissionsController.php#L125) |
| `getUsers` | `/permissions/get-users` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | getUsers | [src/Controller/PermissionsController.php:271](../../../hrm/src/Controller/PermissionsController.php#L271) |
| `getUserPermissions` | `/permissions/get-user-permissions/{id}` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | getUserPermissions | [src/Controller/PermissionsController.php:300](../../../hrm/src/Controller/PermissionsController.php#L300) |
| `assignUserPermissions` | `/permissions/assign-user-permissions/{id}` | PUT | assignUserPermissions | [src/Controller/PermissionsController.php:367](../../../hrm/src/Controller/PermissionsController.php#L367) |

Mã quyền trong Policy hoặc Controller `permissions.view`, `permissions.assign`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `keyword`.
- **Cột grid** Xem template và JS nguồn.
- **Nút** Chọn role/user, cập nhật quyền/override.
- **Trang con** —. Thêm/sửa V1 —, dự kiến V2 —.

## Dữ liệu, validation và associations

- **Bảng** [permissions](../migration/database-schema-evidence.md#permissions). DDL có trong repo. Cần đối chiếu cấu hình database thật.
- **Audit và cờ lưu trữ** `created`, `modified`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `RolePermissions` foreignKey `permission_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, requirePresence L66, notEmptyString L67, add L68 |
| `name` | scalar L71, maxLength L72, requirePresence L73, notEmptyString L74 |
| `module` | scalar L77, maxLength L78, requirePresence L79, notEmptyString L80 |
| `description` | scalar L83, maxLength L84, allowEmptyString L85 |

Nguồn [src/Model/Table/PermissionsTable.php](../../../hrm/src/Model/Table/PermissionsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/PermissionsTable.php:99](../../../hrm/src/Model/Table/PermissionsTable.php#L99).

## Quy tắc ghi, transaction và lỗi

Hai cách cấp quyền theo role và theo user cùng mục đích quản trị. Các action ghi thay tập gán. Giữ thứ tự override Allow/Deny của PermissionService và bảo vệ Core Starter.

Các điểm gọi transaction/khóa `assignRolePermissions` [src/Controller/PermissionsController.php:231](../../../hrm/src/Controller/PermissionsController.php#L231) · `assignRolePermissions` [src/Controller/PermissionsController.php:237](../../../hrm/src/Controller/PermissionsController.php#L237) · `assignRolePermissions` [src/Controller/PermissionsController.php:257](../../../hrm/src/Controller/PermissionsController.php#L257) · `assignRolePermissions` [src/Controller/PermissionsController.php:259](../../../hrm/src/Controller/PermissionsController.php#L259) · `assignUserPermissions` [src/Controller/PermissionsController.php:439](../../../hrm/src/Controller/PermissionsController.php#L439) · `assignUserPermissions` [src/Controller/PermissionsController.php:445](../../../hrm/src/Controller/PermissionsController.php#L445) · `assignUserPermissions` [src/Controller/PermissionsController.php:466](../../../hrm/src/Controller/PermissionsController.php#L466) · `assignUserPermissions` [src/Controller/PermissionsController.php:468](../../../hrm/src/Controller/PermissionsController.php#L468).

Status ghi tại nguồn 404 [src/Controller/PermissionsController.php:88](../../../hrm/src/Controller/PermissionsController.php#L88) · 404 [src/Controller/PermissionsController.php:141](../../../hrm/src/Controller/PermissionsController.php#L141) · 422 [src/Controller/PermissionsController.php:150](../../../hrm/src/Controller/PermissionsController.php#L150) · 422 [src/Controller/PermissionsController.php:161](../../../hrm/src/Controller/PermissionsController.php#L161) · 422 [src/Controller/PermissionsController.php:173](../../../hrm/src/Controller/PermissionsController.php#L173) · 500 [src/Controller/PermissionsController.php:187](../../../hrm/src/Controller/PermissionsController.php#L187) · 422 [src/Controller/PermissionsController.php:197](../../../hrm/src/Controller/PermissionsController.php#L197) · 422 [src/Controller/PermissionsController.php:223](../../../hrm/src/Controller/PermissionsController.php#L223) · 404 [src/Controller/PermissionsController.php:312](../../../hrm/src/Controller/PermissionsController.php#L312) · 404 [src/Controller/PermissionsController.php:374](../../../hrm/src/Controller/PermissionsController.php#L374) · 422 [src/Controller/PermissionsController.php:380](../../../hrm/src/Controller/PermissionsController.php#L380) · 422 [src/Controller/PermissionsController.php:387](../../../hrm/src/Controller/PermissionsController.php#L387) · 422 [src/Controller/PermissionsController.php:398](../../../hrm/src/Controller/PermissionsController.php#L398) · 500 [src/Controller/PermissionsController.php:407](../../../hrm/src/Controller/PermissionsController.php#L407) · 422 [src/Controller/PermissionsController.php:412](../../../hrm/src/Controller/PermissionsController.php#L412) · 403 [src/Controller/PermissionsController.php:419](../../../hrm/src/Controller/PermissionsController.php#L419) · 403 [src/Controller/PermissionsController.php:433](../../../hrm/src/Controller/PermissionsController.php#L433).

Service liên quan [src/Service/PermissionService.php](../../../hrm/src/Service/PermissionService.php).

## Ca kiểm thử và nghiệm thu

1. Kiểm override Allow/Deny, bỏ override quay về quyền role, role inactive và bảo vệ admin.
2. Thử rollback khi thay tập gán gặp lỗi giữa transaction.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/PermissionsTableTest.php](../../../hrm/tests/TestCase/Model/Table/PermissionsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/PermissionsController.php](../../../hrm/src/Controller/PermissionsController.php) · [src/Policy/PermissionsTablePolicy.php](../../../hrm/src/Policy/PermissionsTablePolicy.php) · [templates/Permissions/index.php](../../../hrm/templates/Permissions/index.php) · [templates/element/Permissions/search.php](../../../hrm/templates/element/Permissions/search.php) · [webroot/js/modules/permissions.js](../../../hrm/webroot/js/modules/permissions.js) · [src/Model/Table/PermissionsTable.php](../../../hrm/src/Model/Table/PermissionsTable.php) · [src/Model/Entity/Permission.php](../../../hrm/src/Model/Entity/Permission.php) · [tests/Fixture/PermissionsFixture.php](../../../hrm/tests/Fixture/PermissionsFixture.php)
