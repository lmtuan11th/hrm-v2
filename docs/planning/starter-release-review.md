# CakePHP Application Starter — Nghiệm thu phát hành v1.0

**Ngày kiểm tra** 01/12/2026

**Kết luận** Chưa đạt điều kiện phát hành v1.0.

Đã đối chiếu [đặc tả Starter](../requirements/application-starter.md), [đặc tả DemoCategories](../requirements/demo-categories.md), [kế hoạch triển khai](starter-implementation-plan.md) và [checklist nghiệm thu](../development/starter-acceptance.md).

Bản sao kiểm thử có 758 file từ cây làm việc, gồm cả file mới chưa được Git theo dõi. Bản sao bắt đầu với Composer lock, chưa có vendor, cấu hình local thật hoặc Git metadata. Kiểm thử PHPUnit chạy với bootstrap không nạp datasource và dùng test double cho các luồng cần dữ liệu. Smoke test production chạy ứng dụng CakePHP thật qua CLI với hai cấu hình tổng hợp. Đợt review không kết nối database, chạy SQL hoặc migration. PASS chỉ áp dụng cho phép kiểm được mô tả trong từng dòng.

## Cài đặt, cấu hình và database

| Tiêu chí | Kết quả | Bằng chứng |
| --- | --- | --- |
| Cài Composer từ bản sao sạch | PASS | `composer install --no-interaction --prefer-dist --no-progress` cài 93 package theo lock từ cache. Installer tạo cấu hình local, salt và thư mục runtime. |
| Runtime production | PASS | `composer install --no-dev` thành công. Ứng dụng khởi động với `DEBUG=false`. GET trang login trả 200 và hiển thị thông tin ứng dụng. |
| Metadata và runtime PHP 8.2 | PASS | `composer validate --no-check-publish` và `composer check-platform-reqs` đạt trên PHP 8.2.12. Lock dùng CakePHP 5.4.3, Authentication 4.2.1 và Authorization 3.5.3. |
| Khai báo mức PHP tối thiểu | FAIL | `composer.json` khai báo `>=8.1`. CakePHP trong lock yêu cầu PHP 8.2, đúng với nền tảng nêu trong đặc tả. |
| Tải mới từ registry, advisory và quyền phân phối | NOT TESTED | Chưa cài với cache Composer rỗng, kiểm tra advisory hiện hành hoặc xác nhận quyền phân phối asset của bên thứ ba. |
| Cấu hình tách theo instance | PASS | Qua hai cấu hình tổng hợp, tên session cookie, tên CSRF cookie và prefix cache khác nhau. Runtime đọc đúng hai tên database riêng cho datasource mặc định và test. |
| Schema và seed qua kiểm tra tĩnh | PASS | Đối chiếu [quy trình database](../setup/database-setup.md) và các script. Core gồm `users`, `roles`, `permissions`, `user_roles`, `role_permissions`, `user_permissions`. Demo có bảng `demo_categories` riêng. Seed định nghĩa 11 quyền System, bốn gán quyền ADMIN và bốn quyền Demo. |
| Import database rỗng, migrations và chạy lại seed | NOT TESTED | Quy trình hiện hành dùng SQL. Chưa thực thi DDL, xác nhận foreign key, collation, unique index, số dòng và khả năng chạy lặp của seed trên MySQL/MariaDB. |
| Thiết kế bootstrap quản trị | PASS | Rà `bin/create-starter-admin.php`. Username truyền riêng, mật khẩu và xác nhận qua stdin, User Entity thực hiện hash. Luồng ghi dùng transaction và khóa role ADMIN. Script không chứa mật khẩu cài sẵn. |
| Tạo và sử dụng admin trên database mới | NOT TESTED | Chưa chạy lần tạo đầu tiên, từ chối lần thứ hai, rollback hoặc đăng nhập với tài khoản mới trên database thật. |

## Core, quyền và luồng nghiệp vụ

| Tiêu chí | Kết quả | Bằng chứng |
| --- | --- | --- |
| Authentication | PASS | Bootstrap production trả 200 cho trang login và 401 cho API Demo khi chưa xác thực. PHPUnit kiểm tra tài khoản bị khóa, session của instance khác và luồng logout trong môi trường test. |
| Authorization và PermissionService | PASS | PHPUnit kiểm tra quyền theo role, override trực tiếp, ADMIN, trạng thái active và trường hợp 403. Rà các điểm vào quản trị chính của Users, Roles và Permissions thấy các lời gọi authorize tương ứng. |
| Users, Roles và Permissions trên database thật | NOT TESTED | Chưa chạy các luồng tạo/sửa user, đổi trạng thái, đặt lại mật khẩu, quản trị role, gán quyền và override trên bản ghi lưu thực. |
| DemoCategories routes, Policy và CRUD | PASS | Test HTTP trong tiến trình PHP kiểm tra route, method, quyền CRUD, lọc, ghi và xóa mềm với ORM giả lập. |
| Validation, giá trị 0, mã trùng và audit | PASS | PHPUnit kiểm tra text bắt buộc, description nullable, `order_no=0`, `is_active=0`, validation 422, mã trùng 409 theo rule và nhánh ánh xạ lỗi unique giả lập. Test kiểm tra audit do server gán và timestamp behavior. |
| Lưu dữ liệu Demo và xử lý đồng thời | NOT TESTED | Chưa xác nhận xóa mềm và audit sau khi đọc lại, mã trùng theo collation hoặc index thật, và hành vi khi các request ghi cạnh tranh. |
| Tái sử dụng Backend Core | PASS | Đối chiếu Demo với AppController, CrudTablePolicy, PermissionService, audit helper và ApiErrorMiddleware. Integration test chạy qua điểm vào module và kiểm tra response của Core. |
| Tái sử dụng Frontend Core | PASS | Đối chiếu Demo với Common Elements, FormSearch, FormCommon, GridCommon, GridLayout và CrudCommon. Integration test render markup và kiểm tra cú pháp đạt cho 13 file JavaScript Common và module. |

## API, security và giao diện

| Tiêu chí | Kết quả | Bằng chứng |
| --- | --- | --- |
| API Error Handling | PASS | PHPUnit kiểm tra opt-in, JSON, method/Allow và các nhánh exception. Bootstrap production trả 401 với `UNAUTHENTICATED` cho API Demo. Route HTML không tồn tại trả 404, các chuỗi stack và đường dẫn nội bộ được kiểm tra vắng mặt trong body. |
| Chẩn đoán khi render lỗi production | FAIL | Smoke test CLI với `DEBUG=false` phát hiện deprecation về translations dùng cache `_cake_core_`, kèm stack trên luồng chẩn đoán CLI. Chưa kiểm tra cảnh báo qua web SAPI. |
| CSRF và cờ cookie | PASS | Response CakePHP thật chứa token trong form login và CSRF cookie có cờ Secure, HttpOnly với cấu hình tương ứng. PHPUnit kiểm tra request thiếu token bị chặn và request có token hợp lệ thành công. |
| Security, session và cache qua web server | NOT TESTED | Chưa kiểm tra HTTPS bằng trình duyệt, POST login/logout với cookie qua web server, TTL, hai instance dùng chung backend cache hoặc rà bảo mật toàn bộ fallback route. |
| Bootstrap và asset cài từ source | FAIL | Đặc tả ghi Bootstrap 4 Pcoded. CSS và JS bundle trong bản sao là Bootstrap 5.0.2. Layout tham chiếu ba stylesheet vắng mặt dưới `webroot/assets/admin/icon/` gồm `feather/css/feather.css`, `icofont/css/icofont.css` và `themify-icons/css/themify-icons.css`. |
| Giao diện thật và cài trong thư mục con | NOT TESTED | Chưa thao tác dashboard, menu theo quyền, jqxGrid, modal, search/reset, nút CRUD hoặc kiểm tra base path khác qua trình duyệt. Layout tham chiếu Google Fonts và chưa kiểm tra khi tài nguyên ngoài không tải được. |

## Phân phối, tài liệu và kiểm thử tự động

| Tiêu chí | Kết quả | Bằng chứng |
| --- | --- | --- |
| Phụ thuộc WMS | PASS | Quét các dấu hiệu Providers, Units, `employee_id` và tên mẫu cũ trong source runtime, routes, config mẫu, templates, JS và SQL. Không thấy phụ thuộc bắt buộc trong phạm vi quét. Bootstrap thật trả 404 cho GET `/providers` và `/units`. Tài liệu planning còn các tham chiếu lịch sử. |
| Secrets và dữ liệu nhạy cảm trong bản sao | PASS | Kiểm tra file ignore và quét dấu hiệu token/private key phổ biến trong source văn bản. SQL khởi tạo chứa schema và metadata quyền, không thấy bản ghi tài khoản hoặc dữ liệu WMS. Phạm vi quét loại trừ lịch sử Git, asset nhị phân, vendor và cấu hình local thật. |
| AGENTS.md, skill và tài liệu | PASS | Đã đọc và đối chiếu hướng dẫn repo, skill `cakephp-crud` và mẫu DemoCategories. Cây làm việc có tài liệu cài đặt, tạo ứng dụng, khởi tạo database và mẫu CRUD. Kết quả thực thi từng luồng được ghi ở các dòng tương ứng. |
| Checkout độc lập từ commit hiện tại | FAIL | HEAD `a80043d` thiếu các file Starter mà bản sao sạch đã dùng, gồm `config/api.php`, `tests/bootstrap.php`, `data/starter_system.sql` và `.agents/skills/cakephp-crud/SKILL.md`. Kết quả cài sạch ở trên áp dụng cho cây làm việc đã chụp. |
| PHPUnit | PASS | `composer --no-interaction test -- --do-not-cache-result` đạt **67 test, 259 assertions** trên workspace và bản sao sạch. Đây là số đo hiện tại. |
| PHP lint | PASS | `php -l` đạt trên 96 file PHP ngoài vendor. |
| PHPCS | FAIL | Toàn bộ quy tắc cấu hình của repo báo 292 lỗi và 5 cảnh báo trong 27 file. Báo cáo tổng hợp chưa phân tách lỗi theo commit. |
| Git whitespace | PASS | `git diff --check` đạt. Composer manifest và lock không có diff so với HEAD. |
| CI từ ứng viên và tích hợp với database thật | NOT TESTED | Chưa có kết quả CI của một commit ứng viên hoặc test tích hợp dùng MySQL/MariaDB thật. |

## Điều kiện trước khi phát hành v1.0

1. Chốt phiên bản Bootstrap được hỗ trợ, đồng bộ bundle với đặc tả và bổ sung hoặc cập nhật các tham chiếu asset lỗi. Xác nhận quyền phân phối asset. Chạy browser smoke test trên root và thư mục con cho dashboard, menu theo quyền, grid, modal, search/reset và luồng lỗi.
2. Khi được phép, khởi tạo MySQL/MariaDB rỗng, tách khỏi workspace đang dùng. Kiểm tra sáu bảng Core, bảng Demo, 11 quyền System, bốn gán quyền ADMIN và bốn quyền Demo. Chạy lại seed và đối chiếu số dòng. Tạo admin qua stdin, xác nhận hash, transaction và từ chối lần tạo thứ hai.
3. Chạy HTTPS, đăng nhập, đăng xuất và CSRF qua web server. Xác nhận cô lập session/cache giữa hai instance, phân quyền và ghi dữ liệu của Users/Roles/Permissions, cùng validation, mã trùng, audit, xóa mềm và ghi đồng thời của DemoCategories trên database đã được duyệt.
4. Đồng bộ mức PHP tối thiểu trong Composer. Xử lý deprecation cache và kiểm tra response/log production qua web SAPI. Xử lý lỗi PHPCS hoặc phê duyệt baseline, chạy lại CI và rà advisory trên lock.
5. Chuẩn bị một ứng viên được quản lý bằng Git theo quy trình duyệt. Cài lại từ checkout ứng viên với cache Composer rỗng, chạy checklist cài đặt độc lập và rà tập tin phân phối để xác nhận vắng mặt secrets hoặc dữ liệu WMS. Lưu kết quả và chỉ duyệt v1.0 sau khi xử lý các mục FAIL và chạy đạt các luồng phát hành bắt buộc.

Đợt review chỉ bổ sung báo cáo này vào source. Không tạo commit, push hoặc release.
