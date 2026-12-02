# Users — Người dùng

## Phạm vi

**PARTIALLY_IMPLEMENTED**. Template V1 `index`, `login`. Modal tài khoản và reset mật khẩu. Policy V1 thiếu canView dù action view gọi authorize. Cột employee_id có trong DDL cũ và Entity chặn mass assignment. Giữ hash, kiểm quyền reset/trạng thái độc lập, chờ duyệt liên kết.

Giữ Core Starter, liên kết nhân viên chờ DDL và chính sách. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `login` | `/users/login` | GET, POST | — | [src/Controller/UsersController.php:38](../../../hrm/src/Controller/UsersController.php#L38) |
| `logout` | `/users/logout` | GET | — | [src/Controller/UsersController.php:58](../../../hrm/src/Controller/UsersController.php#L58) |
| `index` | `/users` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/UsersController.php:70](../../../hrm/src/Controller/UsersController.php#L70) |
| `getUsers` | `/users/get-users` | GET | getUsers | [src/Controller/UsersController.php:91](../../../hrm/src/Controller/UsersController.php#L91) |
| `view` | `/users/view/{id}` | GET | view (Policy V1 thiếu canView) | [src/Controller/UsersController.php:180](../../../hrm/src/Controller/UsersController.php#L180) |
| `add` | `/users/add` | POST | add | [src/Controller/UsersController.php:214](../../../hrm/src/Controller/UsersController.php#L214) |
| `edit` | `/users/edit/{id}` | PUT | edit | [src/Controller/UsersController.php:224](../../../hrm/src/Controller/UsersController.php#L224) |
| `changeStatus` | `/users/change-status/{id}` | PATCH | changeStatus | [src/Controller/UsersController.php:251](../../../hrm/src/Controller/UsersController.php#L251) |
| `resetPassword` | `/users/reset-password/{id}` | PATCH | resetPassword | [src/Controller/UsersController.php:304](../../../hrm/src/Controller/UsersController.php#L304) |
| `getRoles` | `/users/get-roles` | GET | getUsers | [src/Controller/UsersController.php:489](../../../hrm/src/Controller/UsersController.php#L489) |

Mã quyền trong Policy hoặc Controller `users.view`, `users.create`, `users.edit`, `users.delete`, `users.change_status`, `users.reset_password`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `username`, `full_name`, `email`, `date_from`, `date_to`, `role_id`.
- **Cột grid** `stt`, `username`, `full_name`, `email`, `roles`, `is_active`, `last_login`, `created`, `actions`.
- **Nút** Thêm/sửa, đổi trạng thái, reset mật khẩu, gán vai trò.
- **Trang con** `login`. Thêm/sửa V1 Modal, dự kiến V2 Modal.

### Tạo quản trị từ CLI

CreateAdminCommand đăng ký create_admin, nhận --username có mặc định admin, kiểm tên tài khoản trùng và role ADMIN active. V1 hỏi mật khẩu/xác nhận, tối thiểu 5 ký tự và ghi User/Roles cùng transaction. Đích giữ hợp đồng CreateAdmin của Starter và kiểm bảo vệ tài khoản/quyền theo đặc tả Core. Chỉ chạy tạo thật trên môi trường đã duyệt. [Command V1](../../../hrm/src/Command/CreateAdminCommand.php) · [Command Starter](../../src/Command/CreateAdminCommand.php)

## Dữ liệu, validation và associations

- **Bảng** [users](../migration/database-schema-evidence.md#users). DDL có trong repo. Cần đối chiếu cấu hình database thật.
- **Audit và cờ lưu trữ** `created`, `modified`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** hasMany `UserRoles` foreignKey `user_id` L53<br>belongsToMany `Roles` foreignKey `user_id`, targetForeignKey `role_id`, joinTable `user_roles` L59.

| Field | Validator trong Table |
| --- | --- |
| `employee_id` | allowEmptyString L70 |
| `username` | scalar L73, maxLength L74, requirePresence L75, notEmptyString L76 |
| `password` | scalar L79, maxLength L80, requirePresence L81, notEmptyString L82 |
| `email` | email L85, allowEmptyString L86 |
| `full_name` | scalar L89, maxLength L90, requirePresence L91, notEmptyString L92 |
| `is_active` | boolean L95, allowEmptyString L96 |
| `last_login` | dateTime L99, allowEmptyDateTime L100 |

Nguồn [src/Model/Table/UsersTable.php](../../../hrm/src/Model/Table/UsersTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/UsersTable.php:107](../../../hrm/src/Model/Table/UsersTable.php#L107) · [src/Model/Table/UsersTable.php:108](../../../hrm/src/Model/Table/UsersTable.php#L108) · [src/Model/Table/UsersTable.php:112](../../../hrm/src/Model/Table/UsersTable.php#L112) · [src/Model/Table/UsersTable.php:113](../../../hrm/src/Model/Table/UsersTable.php#L113) · [src/Model/Table/UsersTable.php:119](../../../hrm/src/Model/Table/UsersTable.php#L119) · [src/Model/Table/UsersTable.php:120](../../../hrm/src/Model/Table/UsersTable.php#L120).

## Quy tắc ghi, transaction và lỗi

Modal tài khoản và reset mật khẩu. Policy V1 thiếu canView dù action view gọi authorize. Cột employee_id có trong DDL cũ và Entity chặn mass assignment. Giữ hash, kiểm quyền reset/trạng thái độc lập, chờ duyệt liên kết.

Điểm kiểm dữ liệu `saveUser` [src/Controller/UsersController.php:350](../../../hrm/src/Controller/UsersController.php#L350).

Các điểm gọi transaction/khóa `saveUser` [src/Controller/UsersController.php:427](../../../hrm/src/Controller/UsersController.php#L427) · `saveUser` [src/Controller/UsersController.php:438](../../../hrm/src/Controller/UsersController.php#L438) · `saveUser` [src/Controller/UsersController.php:471](../../../hrm/src/Controller/UsersController.php#L471) · `saveUser` [src/Controller/UsersController.php:483](../../../hrm/src/Controller/UsersController.php#L483).

Status ghi tại nguồn 403 [src/Controller/UsersController.php:243](../../../hrm/src/Controller/UsersController.php#L243) · 403 [src/Controller/UsersController.php:270](../../../hrm/src/Controller/UsersController.php#L270) · 422 [src/Controller/UsersController.php:281](../../../hrm/src/Controller/UsersController.php#L281) · 422 [src/Controller/UsersController.php:293](../../../hrm/src/Controller/UsersController.php#L293) · 422 [src/Controller/UsersController.php:326](../../../hrm/src/Controller/UsersController.php#L326) · 422 [src/Controller/UsersController.php:339](../../../hrm/src/Controller/UsersController.php#L339) · 422 [src/Controller/UsersController.php:373](../../../hrm/src/Controller/UsersController.php#L373) · 422 [src/Controller/UsersController.php:394](../../../hrm/src/Controller/UsersController.php#L394) · 422 [src/Controller/UsersController.php:421](../../../hrm/src/Controller/UsersController.php#L421) · 422 [src/Controller/UsersController.php:436](../../../hrm/src/Controller/UsersController.php#L436).

## Ca kiểm thử và nghiệm thu

1. Kiểm tài khoản active, gán role thay đổi quyền, reset/trạng thái và bảo vệ admin, view V1 thiếu canView.
2. Kiểm liên kết Employees sau khi có schema và nghiệp vụ.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/UsersTableTest.php](../../../hrm/tests/TestCase/Model/Table/UsersTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/UsersController.php](../../../hrm/src/Controller/UsersController.php) · [src/Policy/UsersTablePolicy.php](../../../hrm/src/Policy/UsersTablePolicy.php) · [templates/Users/index.php](../../../hrm/templates/Users/index.php) · [templates/Users/login.php](../../../hrm/templates/Users/login.php) · [templates/element/Users/form.php](../../../hrm/templates/element/Users/form.php) · [templates/element/Users/reset_password.php](../../../hrm/templates/element/Users/reset_password.php) · [templates/element/Users/search.php](../../../hrm/templates/element/Users/search.php) · [webroot/js/modules/users.js](../../../hrm/webroot/js/modules/users.js) · [src/Model/Table/UsersTable.php](../../../hrm/src/Model/Table/UsersTable.php) · [src/Model/Entity/User.php](../../../hrm/src/Model/Entity/User.php) · [tests/Fixture/UsersFixture.php](../../../hrm/tests/Fixture/UsersFixture.php)
