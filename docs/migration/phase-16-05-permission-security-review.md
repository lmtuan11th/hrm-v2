# Phase 16.5 — Permission & Security Audit

Baseline V2 66693f0. Audit phòng thủ trên source và fixture ngoại tuyến. [Architecture và datasource](security-architecture-inventory.md).

## B. Authentication và Session

- Login POST dùng Authentication.Form, xác thực username theo Users.active và DefaultPasswordHasher. Login GET chỉ dựng form. Thất bại dùng chung thông báo username hoặc mật khẩu sai. Logout dùng POST, CSRF, xóa Auth rồi renew qua SessionAuthenticator. Đăng nhập mới renew khi lưu identity.
- ActiveSessionAuthenticator kiểm lại trạng thái Users ở mỗi request có session, dọn session/impersonation key khi user biến mất, khóa, hoặc ID không hợp lệ. User status độc lập với trạng thái hồ sơ Employees. Không có public reset-password workflow. Reset quản trị có policy riêng và guard account delegation.
- User::_setPassword hash khi tạo/reset. Edit tài khoản whitelist username/full_name/email và lưu role được cấp riêng, bỏ password. JSON user list/detail chỉ select các field màn hình. Hash được ẩn trong Entity. Không khảo sát hash thật hoặc reset tài khoản.
- Instance config dùng HRM_V2_SESSION và key xác thực/CSRF riêng. Cookie CSRF HttpOnly/SameSite=Lax. Probe configuration CLI có CSRF Secure=false, production Secure/HTTPS/domain/path và thời hạn session cần verify trên app server. Kiểm mã nguồn SessionAuthenticator cho regeneration, chưa xác minh cookie jar và đếm thời hạn ở browser production.
- Không tìm thấy limiter/lockout tự động hoặc log lần đăng nhập thất bại riêng. Duyệt chính sách login monitoring/rate limit theo deployment. CLI tạo ADMIN dùng prompt thường và kiểm tối thiểu 5 byte, khác 12 ký tự trong UI. Việc bảo vệ terminal và độ dài CLI cần thống nhất cho vận hành.

## C. Permission Core

| Case | Roles | User override | Kỳ vọng | Kết quả |
| --- | --- | --- | --- | --- |
| User không tồn tại hoặc disabled | Bất kỳ | Bất kỳ | Deny | PASS synthetic (disabled/missing stale session) |
| User active và ADMIN role active | Bất kỳ | Deny tùy chọn | Allow | PASS PermissionServiceTest |
| User active, quyền qua role active | Có | Inherit | Allow | PASS PermissionServiceTest |
| Role không có grant | Vắng | Allow | Allow | PASS PermissionServiceTest |
| Role có grant | Có | Deny | Deny | PASS PermissionServiceTest và HTTP direct |
| Nhiều role, một role active cấp quyền | Có | Inherit | Allow | PASS PermissionServiceTest |
| Chỉ role inactive cấp quyền | Vắng hiệu lực | Inherit | Deny | PASS PermissionServiceTest |
| Code vắng, user thường | Vắng | Vắng | Deny | VERIFIED static |
| Code vắng, ADMIN active | Reserved ADMIN | Bất kỳ | Allow nếu input code không rỗng | VERIFIED static, giữ semantics admin |
| Quyền cấp/thu hồi giữa requests | Có thể thay đổi | Có thể thay đổi | Đọc lại DB mỗi lần | HTTP deny override thấy ở request kế tiếp. MySQL grants NOT_TESTED |
| Lookup exception | Bất kỳ | Bất kỳ | Không trả Allow | VERIFIED static, lỗi downstream đi handler |

Codes trim chuỗi, kiểm id dương và account active. Quyền role yêu cầu Role active, join Permissions bằng code và UserRoles/RolePermissions/UserPermissions theo ID. Bảng Permission không có soft-delete field được dùng. Pivot có composite PK. So sánh code theo collation MySQL, offline case-sensitivity NOT_TESTED trên đích. Menu cache cục bộ một lần render, PermissionService không giữ persistent result. Quyền ADMIN bypass hoạt động theo business contract hiện có.

Users quản lý danh sách role hợp lệ, chặn tự đổi role/tự khóa, reset qua quyền riêng và canManageAccount. Roles giữ mã dành riêng ADMIN và bảo vệ grant cốt lõi. Assign role và user override có giao dịch, check delegation với các quyền thay đổi và các target đã xác minh. Còn cần kiểm concurrent grant/revoke trên MySQL, case role code legacy và vòng đời khi reset mật khẩu trên phiên đang mở.

[Policy và action](permission-coverage-matrix.md) · [Test report](../testing/security-regression-report.md).

## D. Module authorization và data scope

343/343 actions có kiểm method. 340 actions có Policy guard hoặc transition guard. Dashboard và logout yêu cầu session, login cho phép guest và POST cần CSRF. 19 route definitions, 265 API opt-ins khớp action. 197 permission codes từ endpoint/resources. Menu được đối chiếu với index permission. [Ma trận từng action](permission-coverage-matrix.md).

AppendixContracts kiểm record theo contract ID và chỉ resolve trong parent được phép. Employee child documents kiểm record/employee context khi có parent. Các module quản lý hồ sơ có quyền chức năng rộng, chưa tìm thấy policy giới hạn theo chi nhánh hoặc tập Employee cho từng actor. Filter tổ chức là selection input, phải xác định policy nghiệp vụ trước khi đổi. Employee lookup kiểm permission consumer và trả tập label tối thiểu.

Workdays.analyse và Attendances.calculate có quyền riêng với xem công. Runtime gates, manual và replace guards giữ nguyên. Preview chạy theo Employee scope đã validate và binary gate qua cả CLI. Chưa thử quyền/grants thực hoặc tính công thật.

## E. Bảo mật ứng dụng

| Hạng mục | Bằng chứng | Kết quả |
| --- | --- | --- |
| SQL và search | ORM binding cho values. LIKE fields, dynamic sorts, table names và keys được đặt trong danh sách của từng module. Raw SQL lock dùng tham số ở Contracts/AttendanceConfigurationRules. Users và Permissions trước đó ép kiểu mảng/non-scalar cho bộ lọc | Rà tĩnh, regression input bình thường và không hợp lệ. Không có SQL injection đã chứng minh trong source audit |
| XSS | PHP h/HTML helper, GridCommon.textCell, jqx renderer text, PNotify text_escape và SweetAlert2 text. Buttons/labels từ rule và HTML helpers. Giữ asset hiện có | Rà tĩnh các sinks chính và reuse fixture Phase 16.3/16.3.1. Không chạy browser mới |
| CSRF và methods | CSRF toàn queue sau Authentication/Authorization, axios header token và FormHelper. Mọi action ghi có allowMethod, gồm POST logout, Workdays.analyse và Attendances.calculate | Các test suite cover missing token và invalid method. Không có thay đổi CSRF |
| Mass assignment | Controller và service whitelist patch, Entity hidden/accessibility, tách audit/status/pivot. Attendance chỉ manual fields qua allowlist và guards. Không dùng body ID thay parent context | Existing synthetic cases cho Employees, hợp đồng/phụ lục, quyết định và Attendance |
| File | Rewards/Disciplines giữ tên ngẫu nhiên, 10 MB, kiểm MIME/extension và containment ngoài webroot. Download view guard, attachment/nosniff, no-store qua API shim. Employee picture và hợp đồng chứa tham chiếu legacy, không có upload/export tương ứng | Synthetic attachments, permission, rollback. Quyền truy cập file cũ/vhost NOT_TESTED |
| PII và lookup | Employee details, Contracts, BankAccounts có projection riêng. Bank account list không xuất số tài khoản, detail thuộc module permission, lookup chỉ id/code/label giới hạn 30 | Cần data scope và review field-level access P16-06. Không sử dụng PII thật |
| Export | Kiểm Controllers và JS module, không có export nghiệp vụ đang nối action. export_id là field tham chiếu | Scope công thức spreadsheet và quyền xuất cần review trước khi triển khai |
| Errors | 265 opt-in action dùng safe envelope: JSON status, no-store, log 5xx theo type/file/line. Core legacy nằm ngoài opt-in và dùng ErrorHandler. CLI setup bỏ exception message thô ở nhánh lưu lỗi | Targeted fixture & PHPUnit. Production debug/log policy cần xác minh riêng |
| Resource limits | Lookup caps, pagination trên Employees/Contracts/Workdays/Attendances và validate scope. Một số catalog/Core vẫn load client-side, giới hạn và tải thật ở 16.7 | Không có load test runtime hoặc thay đổi giới hạn nghiệp vụ |

## F. Cấu hình, dependencies và tích hợp

- Config CLI probe debug=false, salt đã cấu hình, cookie CSRF HttpOnly/SameSite Lax, Secure=false trong môi trường kiểm, 0 datasource đăng ký kết nối. Session key riêng đã được test. Kiểm Secure/HTTPS/proxy và effective session behavior web ở deployment đã duyệt. File config/.env và config/app_local.php được ignore, không tracked. Không xuất giá trị secrets.
- Config Apache đọc được đặt DocumentRoot phổ thông ở htdocs, AllowOverride All ở block thư mục và có include vhosts. Root .htaccess rewrite tới webroot. Cần xác minh effective vhost/routing và direct access kiểm soát trước release. Schema reference có 915 câu INSERT đếm bằng metadata text, không xuất record. data/ref, docs/prompt archive, .git và cấu hình phải nằm ngoài public docroot.
- CLI có ba command thực tế. analyse_workdays và calculate_attendances dùng input/scope guards và default runtime flags. Không qua web policy, thực thi theo quyền tài khoản OS. create_admin là công cụ provisioning, không nhận role tùy ý, dùng ADMIN active và transaction. Terminal prompt chưa bảo đảm ẩn; lỗi lưu chỉ báo exception class sau fix.
- Máy đồng bộ SQL Server và scheduler chưa có source/mapping có thể xác minh. Không chạy kết nối hoặc command thật. Quản lý danh tính nguồn, timeout, logging và grants là P16-02.

### Dependencies

Composer 2.8.10 audit --locked chạy được nhưng advisory endpoint không kết nối được. Exit 100, không có report. Đối chiếu thủ công hai công bố upstream bên dưới. Kết quả advisory coverage toàn dependency là NOT_VERIFIED. Không thay packages/version.

| Gói | Installed | Nguồn | Affected/applicability | Xử lý đề xuất |
| --- | --- | --- | --- | --- |
| cakephp/cakephp | 5.4.3 | [CakePHP security release 5.4.5](https://bakery.cakephp.org/2026/11/22/cakephp_545.html) | Bản khóa trước bản phát hành bảo mật 5.4.5. Upstream ghi cải thiện escaping FormHelper và bảo vệ một số query/HTTP utilities. Chưa chứng minh đường input không tin cậy đi tới các primitive đó trong ứng dụng. | Chạy audit lockfile từ môi trường có advisory service, duyệt bản cập nhật 5.4 phù hợp và chạy regression. NEEDS_APPROVAL |
| axios | 1.13.2 | [GHSA-hfxv-24rg-xrqf](https://github.com/axios/axios/security/advisories/GHSA-hfxv-24rg-xrqf) | Bản 1.13.2 nằm trước bản vá 1.16.0 theo advisory dòng 1.x. Advisory High. App dùng CSRF token từ meta và không thấy request input điều khiển tên cookie Axios. Khả năng tác động trong app chưa xác minh. | Đối chiếu advisory mới nhất theo browser adapter và duyệt nâng. NEEDS_APPROVAL |
| PHP CLI | 8.2.12 | [PHP releases](https://www.php.net/releases/) | Phiên bản local CLI đã xác minh. Mức patch của web runtime chưa xác minh. | Kiểm runtime nền và duyệt phiên bản bảo mật tương thích. NEEDS_APPROVAL |
| cakephp/authentication và authorization | 4.2.1 / 3.5.3 | composer.lock | Version xác minh, advisory scan lockfile chưa có kết quả do lỗi kết nối. | Thu thập report của package advisory service. NOT_VERIFIED |
| Bootstrap, jQuery, jQuery UI | 5.0.2 / 3.7.1 / 1.14.2 | webroot assets | Đã kiểm header file dùng ở layout. Chưa có asset sweep hoàn chỉnh. | Đối chiếu phạm vi advisory theo phiên bản và consumer. NOT_VERIFIED |
| jqWidgets và SweetAlert2 | 14.0.0 / 11.26.25 | webroot assets | jqx local patches Phase 16.3 và SweetAlert2 ở 16.3.1 vẫn giữ nguyên. Version dựa header, chưa có advisory report. | Xác nhận điểm vào các assets dùng và danh mục advisory. NOT_VERIFIED |

### Payroll

Dữ liệu nguồn có module permissions và audit, nhưng các đối tượng Payroll viewer, calculator, adjuster, payslip, export và salary settings chưa có yêu cầu. Chốt separation of duties và scope theo nhân viên/tổ chức, field-level quyền xem lương/tài khoản, audit/kỳ chốt trước phát hành. Payroll vẫn WAITING_FOR_BUSINESS_REQUIREMENTS.

## G. Findings, fixes và tests

0 P0 đã xác nhận. Hai P1 đang chờ scope PII và effective deployment webroot. Trong 7 P2 có 2 đã xử lý: P16-29 validation bộ lọc quản trị và P16-30 giữ thông điệp persistence nội bộ khỏi terminal. P16-36 là P3 route legacy không có controller. Không thay đổi precedence, quyền, authentication architecture, frontend hoặc database schema.

Baseline 238/2.874. Final PHPUnit **248/248, 2.919 assertions, 0 lỗi, 0 fail, 0 skip**. PHP lint 4/4. 10 ca mới. MySQL/SQL Server, web runtime, logins/grants thật và browser mới chưa chạy. [Findings](../testing/security-audit-findings.md) · [Regression](../testing/security-regression-report.md).

## H. Attendance

Xác minh permission view/analyse/calculate và CRUD manual theo action. Write, duty và replace gates giữ nguyên, probe CLI đều false. Nghiệm thu production cần P16-02–05, P16-07/09 và P16-26. Không thử tính lại công, mở gate, chạy scheduler hoặc sync SQL Server.

## I. Payroll security readiness

Phase 17 **WAITING_FOR_BUSINESS_REQUIREMENTS**. Nguồn dữ liệu có quyền module và audit. Quyền lương cụ thể, record scope, export, payslip và tách vai trò cần đặc tả riêng. [Payroll source data](../business/payroll-source-data.md).

## J. Bàn giao

**READY_FOR_PHASE_16_6** cho Attendance Business Acceptance ngoại tuyến khi người dùng chỉ định. Kiểm thử runtime và production release còn bị chặn bởi các điều kiện môi trường và nghiệp vụ. Database changes **NONE**. Runtime data changes **NONE**. [Readiness](phase-16-06-readiness-review.md) · [Checkpoints](phase-16-checkpoints.md).

### Tạo mới

- [docs/migration/phase-16-05-permission-security-review.md](phase-16-05-permission-security-review.md)
- [docs/migration/security-architecture-inventory.md](security-architecture-inventory.md)
- [docs/migration/permission-coverage-matrix.md](permission-coverage-matrix.md)
- [docs/testing/security-audit-report.md](../testing/security-audit-report.md)
- [docs/testing/security-audit-findings.md](../testing/security-audit-findings.md)
- [docs/testing/security-regression-test-plan.md](../testing/security-regression-test-plan.md)
- [docs/testing/security-regression-report.md](../testing/security-regression-report.md)
- [docs/development/security-standard.md](../development/security-standard.md)
- [docs/setup/production-security-checklist.md](../setup/production-security-checklist.md)
- [docs/migration/phase-16-06-readiness-review.md](phase-16-06-readiness-review.md)

### Cập nhật

- [docs/migration/permission-mapping.md](permission-mapping.md)
- [docs/migration/phase-16-checkpoints.md](phase-16-checkpoints.md)
- [docs/migration/migration-progress.md](migration-progress.md)
- [docs/migration/technical-backlog.md](technical-backlog.md)
- [docs/testing/system-test-coverage-matrix.md](../testing/system-test-coverage-matrix.md)
- [docs/testing/master-regression-test-plan.md](../testing/master-regression-test-plan.md)
- [docs/business/payroll-source-data.md](../business/payroll-source-data.md)
- [src/Command/CreateAdminCommand.php](../../src/Command/CreateAdminCommand.php)
- [src/Controller/PermissionsController.php](../../src/Controller/PermissionsController.php)
- [src/Controller/UsersController.php](../../src/Controller/UsersController.php)
- [tests/TestCase/Controller/AdministrativeRolesTest.php](../../tests/TestCase/Controller/AdministrativeRolesTest.php)
