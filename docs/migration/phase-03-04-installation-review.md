# Hồ sơ Phase 3.4 cũ — Fresh Database Installation

**Chỉ dùng tham chiếu hoặc chuẩn bị fresh/test được duyệt.** Quyết định mới là reuse `hrm`, vì vậy bộ file và trạng thái cài đặt dưới đây ghi theo phương án trước. Phase 3.4 hiện là **Existing Database Integration**. [Quyết định](database-reuse-decision.md) · [Review Core](system-core-compatibility-review.md) · [Checklist hiện hành](database-reuse-checklist.md)

Tại mốc 02/12/2026 (Asia/Bangkok), phạm vi Fresh là XAMPP dev tại `C:/xampp8_2/htdocs/hrm-v2`, đích `hrm_v2_dev`, ứng dụng tại `http://localhost:8081/`.

**Trạng thái của phương án Fresh tại mốc đó là BLOCKED ở preflight.** Bộ SQL và hướng dẫn đã qua review ngoại tuyến. Binary XAMPP là MariaDB 10.4.32 nhưng hệ điều hành chưa ghi nhận listener ở cổng 3306 khi kiểm. Phiên bản instance đang phục vụ, quyền và sự tồn tại của schema đích cần người vận hành xác nhận. Ghi READY_FOR_INSTALLATION khi preflight đạt. Phase 3.4 chưa COMPLETED. [Tiến độ](migration-progress.md)

## Phạm vi schema và quyết định

| Hạng mục | Kết quả review |
| --- | --- |
| Số bảng | V1 có 78 bảng thực tế. V2 mặc định có 78 bảng, gồm 6 Core Starter và 72 nghiệp vụ V1. Nếu cài DemoCategories thì có 79 bảng. |
| System Core | `users`, `roles`, `permissions`, `user_roles`, `role_permissions`, `user_permissions`. Ba bảng nối có PK ghép và 6 FK Core. |
| 72 bảng nghiệp vụ | Đủ nhóm B–P trong inventory. Gồm danh mục, tổ chức, nhân sự, tài liệu, hợp đồng, hồ sơ, cấu hình công, lịch, nghỉ/OT, trực, Workday, Attendance, log, nhóm lương và `processes`. Không có FK vật lý giữa các bảng nghiệp vụ trong snapshot. |
| Bảng danh mục | 20 bảng nhóm B trong inventory, gồm dân tộc/tôn giáo, địa giới, ngân hàng, trình độ, loại lao động, phân loại nhân viên và danh mục hồ sơ. Các nhóm khác có danh mục theo module như loại hợp đồng, loại công, loại nghỉ/OT và loại trực. |
| Bảng có seed | Mặc định ghi `roles`, `permissions`, `role_permissions`. Demo và Ethnics tùy chọn chỉ thêm mã vào `permissions`. `demo_categories` được tạo rỗng nếu chọn Demo. |
| NEEDS_DATABASE_SCHEMA | 0 bảng trong 78 bảng đã xác minh. |
| NEEDS_REVIEW | `departments` và `currencies` là alias chưa thấy bảng vật lý. `processes` đã có DDL, writer/use case còn mở. Nguồn ghi log máy, cửa sổ đồng bộ và khóa chạy lặp nằm ở phase tích hợp. |
| NEEDS_APPROVAL | Liên kết Users–Employees, kiểu/signedness và vòng đời ID, đổi audit/default/0/null và chuẩn hóa địa chỉ, FK/index/unique mới, khóa nghiệp vụ chấm công và đối soát fixture. Không có thay đổi này trong bộ cài. |

Danh sách tên bảng, PK và nhóm danh mục đầy đủ nằm trong inventory. Schema `sessions` và `i18n` thuộc mẫu hạ tầng, cấu hình hiện tại dùng session file. [Danh sách nhóm A–P](database-table-inventory.md#danh-sách-theo-nhóm-ap) · [Danh mục](database-table-inventory.md#b-master-data) · [Mapping và quyết định](database-schema-mapping.md#thay-đổi-và-quyết-định-cần-duyệt)

## Review SQL và tương thích

| Kiểm tra | Kết quả tĩnh và điều kiện vận hành |
| --- | --- |
| Định nghĩa và thứ tự | Rà 79 CREATE TABLE tính cả Demo. Không có tên bảng/cột/index trùng trong phạm vi định danh, mỗi bảng có PK, có 3 PK ghép và 76 cột tự tăng tính cả Demo. Cột FK Core khớp kiểu/signedness và bảng cha có trước bảng nối. Seed Core chạy sau khi tạo đủ Core. DDL nghiệp vụ nạp nguyên file vì không có FK vật lý. |
| Engine và collation | Toàn bộ dùng InnoDB, utf8mb4, utf8mb4_unicode_ci. DDL nghiệp vụ ghi `ROW_FORMAT=Dynamic`, còn Core/Demo dùng row format mặc định. Collation `utf8mb4_0900_ai_ci` chỉ có trong `user_permissions` nguồn, bảng đích dùng Starter. Kiểm support và row format từ server. |
| Kiểu và default | DDL nghiệp vụ giữ signedness và NULL/default từng cột. DATE không có default literal. DATETIME mặc định CURRENT_TIMESTAMP chỉ xuất hiện trong Demo tùy chọn. Không có default ngày 0 và không có cột JSON. Precision DECIMAL lớn nhất là 20, scale lớn nhất là 6 ở các cột khác. Seed dùng mã nghiệp vụ và `NOW()`. |
| Từ khóa và index | Tên bảng/cột nghiệp vụ được quote bằng backtick. Index nghiệp vụ dùng BTREE, khai báo ASC. MariaDB trước 10.8 chấp nhận cú pháp ASC nhưng coi là mặc định. Index dài nhất theo độ rộng cột là `users.uq_users_email`, 1.020 byte với utf8mb4. Cần đối chiếu giới hạn page size và row format. |
| Row size | `employees` có 116 cột, gồm nhiều VARCHAR. Với `DYNAMIC`, cột đủ lớn có thể được chuyển ra overflow page. Dùng page size 16 KiB và DYNAMIC cho đường cài đã review. Cấu hình khác cần xem lại trước khi áp dụng. Page size 4 KiB hoặc Core dùng COMPACT có giới hạn không đủ cho index email. |
| SQL mode | File `my.ini` tìm thấy có NO_ZERO_IN_DATE, NO_ZERO_DATE và NO_ENGINE_SUBSTITUTION. Ghi lại giá trị session thật và `innodb_strict_mode` trước khi cài. Nếu lỗi row size hoặc default, giữ bằng chứng và review trước khi thay cấu hình hoặc DDL. |

Đánh giá tương thích dựa trên file SQL, binary và tài liệu MariaDB. Trình phân tích ngoại tuyến kiểm cấu trúc và phụ thuộc, còn cú pháp và giới hạn hàng/index thực tế cần server xác nhận khi cài. [CREATE TABLE](https://mariadb.com/docs/server/server-usage/tables/create-table) · [InnoDB DYNAMIC](https://mariadb.com/docs/server/server-usage/storage-engines/innodb/innodb-row-formats/innodb-dynamic-row-format) · [Giới hạn InnoDB](https://mariadb.com/docs/server/server-usage/storage-engines/innodb/innodb-limitations)

### An toàn của bộ cài

Bộ ghi chỉ dùng CREATE DATABASE đúng tên, CREATE TABLE trong schema đang chọn và seed theo mã. Không có DROP, TRUNCATE, DELETE dữ liệu, USE trỏ đích khác, tài khoản, hash hoặc dòng nghiệp vụ thật. Giữ nguyên FK Core có `ON DELETE CASCADE` theo Starter. File tham chiếu có `DROP TABLE`, nằm trong `/data/reference/` đã được ignore và không được Git theo dõi. Xác nhận schema đang chọn trước từng lần chạy file ghi. Nếu schema đã tồn tại hoặc chạy lỗi một phần, dừng để kiểm kê hiện trạng và duyệt cách phục hồi. [Hướng dẫn và xử lý lỗi](../setup/database-setup.md)

## Bộ SQL và thứ tự thực hiện

| Bước | File hoặc thao tác | Kết quả cần thấy |
| --- | --- | --- |
| 1. Preflight | [hrm_v2_dev_verify_target.sql](../../data/hrm_v2_dev_verify_target.sql) | Đúng server/port, schema chưa tồn tại, tài khoản có quyền thấy metadata, charset/collation và InnoDB có hỗ trợ. |
| 2. Tạo schema | [hrm_v2_dev_create.sql](../../data/hrm_v2_dev_create.sql) | Tạo mới `hrm_v2_dev` với utf8mb4/utf8mb4_unicode_ci. Dừng nếu tên đã tồn tại. |
| 3. Chọn và kiểm đích | `USE hrm_v2_dev;`, chạy lại [verify_target](../../data/hrm_v2_dev_verify_target.sql) và xác minh datasource của môi trường Fresh. | Schema đang chọn đúng và rỗng. App và client kết nối cùng đích trước khi ghi bảng. |
| 4. Core | [starter_system.sql](../../data/starter_system.sql) → [starter_system_seed.sql](../../data/starter_system_seed.sql) | 6 bảng. Seed đăng ký 1 ADMIN active, 11 mã Core và 4 grant bảo vệ. |
| 5. Kiểm Core | [hrm_v2_dev_verify_core.sql](../../data/hrm_v2_dev_verify_core.sql) → [hrm_v2_dev_verify_core_data.sql](../../data/hrm_v2_dev_verify_core_data.sql) | Đủ bảng, cột, index, FK và mã. Các truy vấn lỗi cho 0. |
| 6. Nghiệp vụ | [hrm_v1_business_schema.sql](../../data/hrm_v1_business_schema.sql) → [hrm_v2_dev_verify_business.sql](../../data/hrm_v2_dev_verify_business.sql) | 72 bảng nghiệp vụ, tổng 78 bảng, `missing_business_tables=0`. |
| 7. Demo nếu chọn | [demo_categories.sql](../../data/demo_categories.sql) → [demo_categories_permissions.sql](../../data/demo_categories_permissions.sql) → [hrm_v2_dev_verify_demo.sql](../../data/hrm_v2_dev_verify_demo.sql) | 4 mã Demo, 0 dòng Demo ban đầu, tổng 79 bảng. |
| 8. Ethnics nếu chọn | [ethnics_permissions.sql](../../data/ethnics_permissions.sql) → chạy lại [verify_core](../../data/hrm_v2_dev_verify_core.sql) | 4 mã quyền Ethnics sau khi đã có bảng. Việc cấp quyền theo quy trình hiện tại. |
| 9. Nghiệm thu | Chạy lại verify tổng bảng, tạo Admin, chạy app và kiểm quyền. | Một thành viên ADMIN active, đăng nhập ở cổng 8081, menu theo quyền và asset Common tải được. |

Phương án Fresh dùng Navicat hoặc MySQL CLI trên datasource riêng đã được duyệt. Mỗi file chạy một lượt và xem kết quả trước bước tiếp theo. [Navicat Execute SQL File](https://help.navicat.com/hc/en-us/articles/218303897-How-to-import-SQL-files-script-files-or-command-files-into-the-server) · [Tùy chọn client MariaDB](https://mariadb.com/docs/server/clients-and-utilities/mariadb-client/mariadb-command-line-client)

## Seed, cấu hình và Admin

- **Bắt buộc** dùng seed Core Starter theo code. Tạo Admin sau khi kiểm seed, với mật khẩu do người vận hành chọn. Seed quyền Demo/Ethnics tùy chọn chỉ đăng ký mã theo module, theo Policy hiện có. Bộ cài giữ quy tắc menu hiện hành.
- **Master data** chưa có seed được duyệt. Dữ liệu cha như địa giới, tổ chức và phân loại có thể bắt buộc khi nhập bản ghi phụ thuộc. Danh mục dùng tùy nhu cầu như dân tộc, tôn giáo và trình độ chờ nguồn phù hợp. Giữ ID, code và quan hệ khi có nguồn đã duyệt. Snapshot không có INSERT. [Kế hoạch seed](database-seed-plan.md)
- **Business configuration** gồm tổ chức, phân loại nhân viên, loại hợp đồng, loại công, ca, loại nghỉ, loại/chính sách/quy tắc công trực. Chờ duyệt và đối chiếu enum. Hai cờ `HRM.dutyAnalysisEnabled` và `HRM.dutyCreditEnabled` giữ mặc định false theo phạm vi phase. Scheduler và lệnh đồng bộ đứng ngoài cài đặt.
- **Cấu hình app** dùng `DB_HOST`, `DB_PORT`, `DB_DATABASE=hrm_v2_dev`, `DB_USER`, `DB_PASSWORD` hoặc `DATABASE_URL`. Đặt `SECURITY_SALT` riêng, `APP_INSTANCE_KEY=hrm_v2_dev`, `DEBUG=false` và `APP_FULL_BASE_URL` nếu cần URL cố định. App dùng `HRM_V2_SESSION`, prefix cache `hrm_v2_` và timezone ứng dụng `Asia/Ho_Chi_Minh`. [Biến môi trường và tạo salt](../setup/installation.md#chuẩn-bị-cấu-hình-development)
- **Tạo Admin** dùng `php bin/create-starter-admin.php hrm_v2_dev <username>` với hai dòng mật khẩu qua stdin từ launcher PowerShell prompt kín. Helper bắt datasource MySQL đơn và đích đúng tên, xác thực qua UsersTable, hash bằng User Entity, lưu tài khoản active và membership UserRoles trong cùng transaction, khóa role ADMIN active khi kiểm lại. Core chưa có liên kết Users–Employees. [Lệnh PowerShell đầy đủ](../setup/database-setup.md#tạo-quản-trị-đầu-tiên)
- **Khởi chạy** từ root repo bằng `php bin/cake.php server --host 127.0.0.1 --port 8081` sau khi kiểm kết nối và tạo Admin. Mở `http://localhost:8081/`. [Khởi chạy và kiểm giao diện](../setup/installation.md#chạy-development-trên-cổng-8081)

## Truy vấn nghiệm thu

- `verify_target` đọc database hiện hành, phiên bản, schema, SQL mode/timezone, collation, engine và số đối tượng. `verify_business` kiểm tổng bảng, danh sách 72 bảng, cột, index và số lỗi tham chiếu logic, trùng số hợp đồng, ngày lỗi và trạng thái nghỉ bù ngoài tập mã xác định.
- `verify_core` liệt kê mã quyền, số dòng sáu bảng, role ADMIN active, số thành viên active và 4 grant. `verify_core_data` kiểm trùng mã/cặp, cờ trạng thái, dữ liệu bắt buộc và ngày phần 0. Các kiểm tra orphan của Core và override bất hợp lệ nằm trong `verify_core`.
- Trước tạo Admin, số dòng theo thứ tự Users, Roles, Permissions, UserRoles, RolePermissions, UserPermissions là **0, 1, 11, 0, 4, 0** theo bộ mặc định. Tăng Permissions thêm 4 với mỗi seed tùy chọn. Sau tạo Admin, `active_admin_members=1`. Giữ kết quả ở mức số đếm, mã quyền và metadata.

## Kiểm đã chạy và bàn giao

- PASS ngoại tuyến cho PHP 8.2.12, `pdo_mysql`, Composer platform requirements, đường dẫn autoload và quyền ghi `tmp/`, `logs/`, `tmp/sessions/` của CLI. Cấu hình hiệu lực khớp loopback/3306, đúng tên DB, session/cache và salt đã thiết lập. PHPUnit đạt 94 test, 398 assertion. CLI Admin và Cake server được xác minh qua `--help`.
- PASS kiểm tĩnh DDL, seed và 32 câu SELECT cấp ngoài trong năm file verify. Nghiệm thu SQL, kết nối thực, Admin và ứng dụng sau cài đều NOT_TESTED. Người vận hành khởi động XAMPP và chạy preflight, xác nhận quyền cùng schema đích, sau đó áp dụng theo bảng bước ở trên. Nếu schema đã có, báo trạng thái và dừng để chọn phương án.
- **Tạo mới** tài liệu review này. **Cập nhật tài liệu** [database-setup.md](../setup/database-setup.md), [installation.md](../setup/installation.md), [database-migration-guide.md](database-migration-guide.md), [database-validation-checklist.md](database-validation-checklist.md), [migration-progress.md](migration-progress.md).
- **Cập nhật SQL chỉ đọc** [verify_target](../../data/hrm_v2_dev_verify_target.sql), [verify_core](../../data/hrm_v2_dev_verify_core.sql), [verify_business](../../data/hrm_v2_dev_verify_business.sql), [verify_demo](../../data/hrm_v2_dev_verify_demo.sql). Giữ bộ ghi hiện có và cấu hình local của người vận hành.
