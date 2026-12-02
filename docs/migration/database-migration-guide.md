# Phase 3 — Hướng dẫn khởi tạo và chuyển đổi database HRM V2

Database development là `hrm_v2_dev`. Phase 3 sử dụng các file SQL trong `data/` theo cơ chế Starter. Bộ script hiện đủ để tạo database rỗng, dựng System Core và đối soát Core sau khi seed. DDL nghiệp vụ và script nhập dữ liệu được chuẩn bị khi có schema nguồn xác minh. Các kiểm tra trong tài liệu là thao tác dành cho người vận hành trên môi trường đã duyệt.

## Nguồn và phạm vi đã xác minh

| Nguồn | Bằng chứng dùng cho Phase 3 |
| --- | --- |
| Starter v1.0.0, commit `92db10f` | DDL của sáu bảng Core, seed Core, DDL và seed quyền tùy chọn của DemoCategories. |
| HRM cũ, commit `a762abf` | `data/update.sql` có DDL của `users`, `roles`, `permissions`, `user_roles` và `role_permissions`. Phần cuối là ví dụ seed LeaveDays từng dùng role ID cố định. |
| ORM và test cũ | Registry 77 Table, Entity và fixtures giúp xác định consumer và quan hệ dự kiến. `tests/schema.sql` chỉ có comment. DDL session/i18n là ví dụ nền tảng. |

Để dựng Core, dùng DDL và seed Starter. Chỉ thực hiện chuyển từ nguồn cũ sau khi chốt mapping. Quan hệ được đọc từ ORM và truy vấn sẽ được đối chiếu với FK, kiểu cột và dữ liệu thực ở Phase 3.

Nguồn [đối chiếu schema](database-comparison.md) · [kế hoạch](migration-plan.md) · [DDL cũ](../../../hrm/data/update.sql) · [DDL Starter](../../data/starter_system.sql) · [seed Starter](../../data/starter_system_seed.sql).

## Khởi tạo database development

1. Xác nhận host/port, tài khoản có quyền phù hợp và cấu hình đích `hrm_v2_dev`. Kiểm cả `DB_DATABASE`, `DATABASE_URL` và override PHP nếu có. Với database đã dùng, lưu snapshot phục hồi và lập lộ trình riêng.
2. Áp dụng [hrm_v2_dev_create.sql](../../data/hrm_v2_dev_create.sql) trên máy chủ development đã xác nhận. Script chỉ tạo schema theo tên cố định với mặc định `utf8mb4/utf8mb4_unicode_ci`. Nếu schema đã tồn tại, đối chiếu charset/collation hiện tại và kiểm có bảng trước khi đi tiếp.
3. Chọn `hrm_v2_dev` trong client và kiểm `SELECT DATABASE()`. Trên schema rỗng, áp dụng [starter_system.sql](../../data/starter_system.sql) một lần. File tạo bảng cha trước bảng nối. Nếu lỗi giữa chừng, dừng và đối chiếu bảng đã được tạo vì DDL có thể đã commit một phần.
4. Áp dụng [starter_system_seed.sql](../../data/starter_system_seed.sql). Seed tra vai trò `ADMIN` và permission theo code. Với dữ liệu nguồn cần chuyển, thống nhất mapping `roles.id`/`permissions.id` sang các code đã seed trước khi nhập. Xem riêng quyền có cùng code nhưng ngữ nghĩa hoặc trạng thái khác.
5. Chạy [hrm_v2_dev_verify_core.sql](../../data/hrm_v2_dev_verify_core.sql) sau DDL và seed. Kiểm đủ 6 bảng, 6 FK của bảng nối có `DELETE_RULE=CASCADE`, 1 role ADMIN active, 11 mã quyền Core, 4 gán quyền ADMIN được bảo vệ và 0 dòng orphan/override không hợp lệ. Đối chiếu kết quả cột và index theo thứ tự trong DDL. Có thể chạy lại đối soát sau khi nhập dữ liệu đã duyệt.
6. Nếu cần DemoCategories, áp dụng [demo_categories.sql](../../data/demo_categories.sql) một lần rồi [demo_categories_permissions.sql](../../data/demo_categories_permissions.sql). Hai file này tách khỏi Core và nghiệp vụ HRM. Gán quyền Demo bằng quy trình quản trị hiện có.
7. Với database chỉ dùng để phát triển mới, tạo quản trị thử bằng quy trình của Starter sau khi seed. Với database dùng đối soát nhập tài khoản, chốt trước liệu import sẽ bảo toàn tài khoản ADMIN nào và dùng quy trình khôi phục nào. Kiểm quyền role, override Allow/Deny và đăng nhập sau nhập. [Tạo quản trị đầu tiên](../setup/database-setup.md#tạo-quản-trị-đầu-tiên)

File DDL và seed Starter nhận schema đang chọn trong client. File đối soát Phase 3 đọc trực tiếp schema `hrm_v2_dev` và trả metadata cùng các số đếm. Đối chiếu trong client MySQL/MariaDB hoặc công cụ quản trị đã được phép. Mỗi lần chỉ áp dụng file đã chọn và kiểm kết quả trước khi sang file tiếp theo.

### Bổ sung Ethnics sau khi xác minh DDL

Ethnics đã có module ứng dụng và seed đăng ký bốn quyền. Khi có DDL nguồn, xác nhận PK, khóa duy nhất trên `code` bao phủ cả dòng xóa mềm, collation, audit và các FK liên quan. Áp dụng DDL bảng `ethnics` đã duyệt trước khi nghiệm thu CRUD. Sau khi đã dựng System Core, người vận hành có thể áp dụng seed quyền riêng và cấp quyền qua quy trình quản trị. Kiểm quyền hiệu lực trước khi bàn giao menu cho người dùng. [Đặc tả Ethnics](../requirements/ethnics.md) · [Seed quyền Ethnics](../../data/ethnics_permissions.sql)

## Hợp đồng Core và mapping

| Bảng đích | PK/index/FK đã đối chiếu từ DDL | Đối chiếu khi chuyển dữ liệu |
| --- | --- | --- |
| `users` | PK `id BIGINT UNSIGNED AUTO_INCREMENT`. Unique username/email, index active. DDL nguồn có thêm `employee_id` và unique riêng. | Giữ ID khi phù hợp. Kiểm trùng username/email theo collation đích, email NULL, trạng thái, lần đăng nhập và timestamp. Rà dải ID theo validation của Core trước khi giữ ID lớn. |
| `roles` | PK `id BIGINT UNSIGNED AUTO_INCREMENT`, unique `code`. | Map theo code, giữ ngữ nghĩa và trạng thái đã duyệt. Riêng ADMIN kiểm ảnh hưởng quyền hữu hiệu trước khi chuyển dữ liệu. |
| `permissions` | PK `id BIGINT UNSIGNED AUTO_INCREMENT`, unique `code`, index module. | Map theo code, giữ mã đã xác minh trong Policy như `roles.update`. Phân loại quyền nhân sự/chấm công chưa có action V2 trước khi ghi hoặc cấp. |
| `user_roles` | PK ghép `(user_id,role_id)`, index `role_id`, FK sang users/roles có cascade delete trong DDL. | Map cả hai đầu, đối chiếu thời điểm gán và số dòng sau khi xử lý trùng cặp. |
| `role_permissions` | PK ghép `(role_id,permission_id)`, index `permission_id`, FK sang roles/permissions có cascade delete. | Map role/permission, kiểm các quyền bảo vệ ADMIN và quyền bổ sung riêng của nguồn. Tra ADMIN theo code. |
| `user_permissions` | Đích dùng PK ghép `(user_id,permission_id)`, index `permission_id`, hai FK cascade, `is_allowed` bắt buộc và `created/modified` nullable. | Cần DDL thật của bảng cũ. Kiểm 0 là từ chối, 1 là cho phép và vắng dòng là kế thừa. Xử lý ngoài miền và timestamp theo quyết định đã duyệt. |

So sánh quyền hữu hiệu đối với tài khoản active/inactive, ADMIN active, người có override Allow/Deny và quyền thừa kế qua role. Thứ tự kiểm tra theo `PermissionService` của Starter. Kiểm 403 cho tài khoản thiếu quyền sau khi dữ liệu và chính sách được xác nhận.

Đối với **Users–Employees**, DDL cũ có `users.employee_id BIGINT UNSIGNED NULL` và unique `uq_users_employee`. DDL cũ chưa khai báo FK sang Employees. `EmployeesTable` khai báo `hasOne('Users')`. Đường lưu cũ truyền `employee_id` vào patch nhưng Entity chặn mass assignment trường này, nên cần đối chiếu cặp liên kết được lưu từ nguồn đã duyệt. Giữ các cặp khớp trong staging ngoài repo trong lúc chờ đưa cột vào V2. Trước khi viết DDL mở rộng, xác minh kiểu/signedness của `employees.id`, số dòng null, trùng, orphan, hồ sơ xóa mềm và chính sách gỡ liên kết khi khóa/xóa tài khoản hoặc hồ sơ. Giữ hai namespace ID tài khoản và nhân viên riêng trong bảng mapping. [Phân tích Users–Employees](../setup/database-setup.md#liên-kết-usersemployees) · [PermissionService](../../src/Service/PermissionService.php).

## DDL nguồn cần bổ sung

Danh sách bao phủ **72 bảng trong registry ORM cũ** còn thiếu DDL nguồn, gồm `user_permissions` và 71 bảng nghiệp vụ. Với mỗi bảng, cần DDL schema-only hoặc kết quả `SHOW CREATE TABLE` đã được phép, gồm kiểu và signedness, size/precision, nullable/default, auto-increment, thứ tự PK/index, unique/collation, FK và hành vi update/delete. Kèm charset/timezone/SQL mode của nguồn và danh sách view, trigger, routine hoặc event có tác động nếu có. Dữ liệu thật và tài khoản lưu ngoài repository.

| Nhóm | Bảng cần DDL | Điểm ưu tiên soát |
| --- | --- | --- |
| Core phía nguồn | `user_permissions` | Xuất DDL thật, gồm PK, FK, default và kiểu `is_allowed`. Starter đã có DDL đích. |
| Danh mục, địa giới và tổ chức | `countries`, `provinces`, `districts`, `wards`, `regions`, `locations`, `cost_centers`, `ethnics`, `religions`, `nationalities`, `graduations`, `educations`, `employee_groups`, `employee_levels`, `employee_types`, `positions`, `job_titles`, `labor_forms`, `labor_types`, `reason_resigns`, `org_structures` | Ưu tiên `ethnics` cho Phase 4. Kiểm cây, địa chỉ theo cấp, vòng tham chiếu OrgStructures–Employees và JobTitles–LaborForms, mã và soft delete. |
| Hồ sơ nhân sự | `employees`, `work_histories`, `candidates`, `banks`, `document_requests`, `documents`, `employee_qualifications`, `employee_certificates`, `employee_bank_accounts`, `employee_document_requests`, `rewards`, `reward_types`, `disciplines`, `discipline_types`, `fault_types` | Ưu tiên kiểu và dải `employees.id`, quan hệ quản lý/đơn vị, lịch sử hiệu lực và metadata tệp. |
| Hợp đồng và danh mục lương | `contracts`, `appendix_contracts`, `contract_types`, `app_contract_types`, `salary_ranks`, `salary_rank_details`, `payroll_groups`, `payroll_tables` | Kiểm hợp đồng cha, nhân viên/người ký/lịch sử, ngạch/bậc, precision tiền và nguồn tiền tệ. |
| Nghỉ, tăng ca và dữ liệu tác động công | `leave_days`, `leave_types`, `overtimes`, `overtime_types`, `business_trips`, `business_trip_employees`, `business_trip_costs`, `pregnancies`, `maternities`, `holidays` | Kiểm người duyệt, trạng thái, giờ duyệt, khoảng ngày và các trường số lượng theo schema nguồn. |
| Chấm công và lịch | `att_grade_types`, `att_grades`, `shifts`, `shift_overtimes`, `rosters`, `org_rosters`, `attendance_logs`, `workdays`, `attendances`, `attendance_items`, `processes` | Kiểm khóa log, thời điểm qua tháng, lịch hiệu lực, Workday Manual/Machine, header/items và cấu hình/phương thức. |
| Trực và nghỉ bù | `duty_types`, `duty_policies`, `duty_credit_rules`, `employee_duties`, `duty_rests`, `duty_daily_adjustments` | Kiểm nguồn trực/nghỉ bù, phạm vi policy, ràng buộc/định danh snapshot với kỳ công. |

`departments`, `companies` và `currencies` có dấu vết trong mapping options hoặc quan hệ ORM nhưng chưa có Table riêng trong registry. Xác nhận trước tên vật lý, sự tồn tại và schema của từng danh mục. Nếu nguồn có bảng tích hợp log hoặc các FK ngoài registry, bổ sung vào đợt xuất metadata. Xem [registry ORM và quan hệ](database-comparison.md#danh-mục-77-table-nghiệp-vụ-và-core-trong-source-cũ).

Nếu xuất DDL theo từng đợt, bắt đầu với `ethnics` để nghiệm thu CRUD, `employees` và `users` để đối chiếu hai đầu liên kết, cùng `user_permissions` để đối chiếu override. Người có quyền đọc schema có thể lấy metadata từ database HRM cũ đã xác nhận bằng các câu lệnh sau. Nếu bảng vắng mặt, ghi nhận là thiếu ở môi trường đó và kiểm tra nguồn snapshot hoặc phiên bản database.

```sql
SHOW CREATE TABLE ethnics;
SHOW CREATE TABLE employees;
SHOW CREATE TABLE users;
SHOW CREATE TABLE user_permissions;
```

## Thứ tự chuyển đổi sau khi có DDL

1. **Thu thập và lập mapping.** Xuất schema-only từ môi trường nguồn được quyền truy cập. Lập danh sách bảng/cột nguyên tên và manifest nguồn, đích, khóa, conversion, quy tắc xử lý lỗi. Tách xuất dữ liệu khỏi xuất schema. Dùng dữ liệu giả lập hoặc khử định danh khi thử. Giữ tập dữ liệu thật hoặc credential ở kho được duyệt ngoài Git.
2. **Đối soát nguồn.** Ghi số dòng theo bảng và trạng thái, dải ID, số null/trùng/orphan và loại cột thực. Kiểm độ phân giải số và ngày giờ, collation, index natural key và phạm vi ID khi qua PHP/JSON. Ưu tiên giữ ID nghiệp vụ. Nếu có xung đột, duyệt mapping từng loại ID, cập nhật mọi tham chiếu phát hiện được và kiểm giá trị auto-increment kế tiếp.
3. **Nhập cha trước con.** Khởi tạo Core, map danh tính/quyền rồi nhập catalog, địa giới, tổ chức, Employees, WorkHistories; hoàn tất liên kết tài khoản sau khi cả hai đầu được xác nhận. Nhập Contracts trước AppendixContracts. Chốt thứ tự chính xác theo FK thực. Cây và vòng tham chiếu dùng staging và cập nhật nhiều lượt theo phương án đã duyệt. Kiểm ràng buộc ở từng lượt nhập.
4. **Giữ nghiệp vụ hiệu lực.** Nạp ca/loại công/loại nghỉ/loại OT trước lịch, phương thức gán và đơn. Giữ người duyệt theo đúng ID nhân viên, trạng thái và khoảng thời gian. Nhập log, Workdays, Attendances, AttendanceItems và snapshot trực theo phụ thuộc thực. Giữ log gốc, thời điểm theo độ chính xác nguồn, Workdays Manual, dòng soft-deleted và lịch sử kỳ công. Chạy tính lại trên bản thử riêng sau khi có bộ số liệu đối chiếu.
5. **Đối chiếu và diễn tập phục hồi.** Từng lô cần manifest và tổng số bản ghi nguồn, đầu vào hợp lệ, đã nạp, bị giữ để xử lý. So checksum trường đã chuẩn hóa ngoài Git và số liệu theo khóa nghiệp vụ. Kiểm quan hệ cha/con, scope, audit, quyền, tiền và số công theo ngày/kỳ. Thử lại cùng lô để xác nhận không sinh dòng trùng. Lưu snapshot trước lần nhập, xác nhận cách phục hồi từ snapshot và đối chiếu lại trước khi chốt.

### Audit và xóa mềm

- Giữ actor/thời điểm nguồn qua mapping đã duyệt. Employees có `date_create/date_update` trong code. Nhiều bảng dùng `created/modified` và `created_by/modified_by`. Kiểm actor là ID user, ID nhân viên, mã chuỗi hay giá trị khác trước khi đổi loại hoặc gán FK.
- Kiểm riêng các giá trị `is_deleted=0`, `1` và `NULL` nếu DDL nguồn cho phép. Đối chiếu cả finder chỉ đọc 0 và luồng công đọc 0 hoặc NULL. Duy trì bản ghi lịch sử và các liên kết qua ID. Kiểm unique đối với dòng xóa mềm trước khi chọn xử lý trùng.
- Kiểm độ chính xác ngày vào làm/nghỉ việc, ngày hiệu lực, giờ ca/log qua ngày và trạng thái Approved. Đối chiếu phiếu nghỉ/tăng ca với Workdays, từng item và tổng tháng. Dữ liệu dev dùng nhân viên và tài khoản giả lập. Nếu quy trình khác được duyệt để chuyển tài khoản thật, xử lý hash/credential qua kênh bảo mật ngoài repo và đối chiếu tương thích với cơ chế đăng nhập.

Kết quả kiểm trong Phase 3 và phần chờ DDL được ghi tại [migration-progress.md](migration-progress.md).
