# Phase 3.1–3.3 — Review database HRM V2

**Hồ sơ kết quả Phase 3.1–3.3.** HRM V2 hiện dùng lại database `hrm`. Bằng chứng vật lý, số bảng và đối chiếu tĩnh bên dưới được giữ, còn các quyết định đích Core Starter, số lượng seed và thứ tự cài thuộc phương án Fresh được lập trước đây. Phase 3.4 hiện là Existing Database Integration. [Quyết định](database-reuse-decision.md) · [Review Core](system-core-compatibility-review.md) · [Tiến độ](migration-progress.md)

## Số bảng và quyết định tại mốc chuẩn bị Fresh

| Chỉ số | Kết quả |
| --- | --- |
| Bảng thực tế trong hrm.sql | **78**. Có 1.442 cột, 78 PK gồm 3 PK ghép, 75 cột tự tăng, 17 unique index ngoài PK, 251 index thường và 4 FK vật lý ở hai bảng nối Core. Tất cả dùng InnoDB/utf8mb4. Riêng `user_permissions` dùng `utf8mb4_0900_ai_ci`, các bảng còn lại dùng `utf8mb4_unicode_ci`. |
| Bảng V2 dự kiến | **78 mặc định** gồm 6 Core Starter và 72 nghiệp vụ V1. **79** nếu cài Demo. `sessions` và `i18n` là mẫu hạ tầng tùy cấu hình. |
| Xác minh bổ sung | **73** so với 5 bảng có DDL ở mốc trước, gồm `user_permissions` và 72 bảng nghiệp vụ. `companies` là bảng vật lý mới xác nhận ngoài 77 bảng ORM. |
| Thiếu schema | **0/77** bảng ORM và **0/78** bảng đã xác nhận. Hai alias `departments` và `currencies` vẫn cần xác minh tên vật lý hoặc mapping. |
| Phân loại inventory | **83 mục** gồm 7 KEEP_STARTER (6 Core, 1 Demo), 72 KEEP_HRM_V1, 2 NEEDS_REVIEW (alias) và 2 NOT_IN_SCOPE (mẫu hạ tầng). Chưa có ALTER_REQUIRED hoặc MERGE_REQUIRED cho schema đã duyệt. |
| Bảng chưa rõ luồng | `processes` có DDL và ORM. Writer và luồng sử dụng còn cần xác minh. |

Snapshot chứa 78 CREATE TABLE, 78 DROP TABLE và 3 SET. Không có INSERT hoặc REPLACE. DDL nghiệp vụ trích đúng 72 CREATE TABLE, giữ 1.408 cột, 72 PK, 12 unique index và 246 index thường. Bỏ giá trị bộ đếm AUTO_INCREMENT cấp bảng ở 46 bảng để dựng DB rỗng. Định nghĩa cột tự tăng, tên cột, kiểu, default/nullable, precision, index và tùy chọn bảng được bảo toàn. [Kiểm kê](database-table-inventory.md) · [DDL từng bảng](database-schema-evidence.md) · [Từ điển](../database/data-dictionary.md)

## Thay đổi, rủi ro và điểm xác nhận của phương án Fresh

| Cụm | Điều chỉnh từ bằng chứng SQL | Điều còn phải kiểm |
| --- | --- | --- |
| Core | Giữ 6 bảng và 6 FK cascade Starter. V1 `user_permissions` dùng cặp ID `INT` có dấu, `is_allowed DEFAULT 1`, chỉ có `created` bắt buộc và không khai báo FK. Đích giữ ID `BIGINT UNSIGNED`, timestamp nullable và 2 FK của Starter. | Map rõ Allow=1, Deny=0 và vắng dòng là kế thừa. Đối chiếu mã và quyền hữu hiệu trước khi chuyển dữ liệu quyền đã duyệt. |
| Users và Employees | V1 `users.employee_id BIGINT UNSIGNED NULL`, unique `uq_users_employee`, quan hệ logic đến `employees.id INT` có dấu. Employees có 116 cột, chỉ có PK, `user_create/user_update VARCHAR(32)`, ngày audit kiểu cũ và `is_deleted` nullable. | NEEDS_APPROVAL cho cột liên kết, dải ID, 0/null, gán/gỡ, quyền, orphan và vòng đời. Giữ DDL Users Starter trong bộ mặc định. |
| Ethnics | PK `INT` có dấu, `code VARCHAR(32)` unique toàn bảng, `name VARCHAR(50)` có index. Mô tả, thứ tự, audit actor và timestamp nullable. `is_deleted NOT NULL DEFAULT 0`. | Kiểm dải ID audit so với Users `BIGINT UNSIGNED`, collation, trùng sau xóa mềm và hai lần tạo đồng thời. |
| Companies và tổ chức | `companies` có 21 cột. `org_structures.company_id` và OptionService cũ dùng bảng này. | Map scope và bảo toàn cây, 0/null và địa chỉ lịch sử. Hai alias danh mục còn mở. |
| Hợp đồng và phụ lục | `basic_salary`, `insurance_salary` và `allowance_value1…9` là `VARCHAR(100)`. `personal_rate DECIMAL(12,4)`. Ngày hợp đồng/phụ lục kiểu DATETIME. `contract_no` có index thường. | Đối chiếu định dạng tiền, mã tiền và logic trùng số. Ép kiểu, unique mới hoặc ràng buộc cha–con cần duyệt. |
| Workdays, Attendances, AttendanceItems, AttendanceLogs | Ngày xử lý, kỳ, ngày item và `time_log` là DATETIME. Chỉ số công theo DDL, phổ biến `DECIMAL(10,2)`. Workdays có `is_deleted DEFAULT NULL`, ba bảng còn lại `DEFAULT 0` và đều nullable. Có index nhân viên/ngày, nhân viên/tháng, item/header và log/thời điểm. | Kiểm timezone, ca qua ngày, 0/null, Manual/Machine, khớp OT và snapshot qua fixture Workday → Attendance. Writer đồng bộ, watermark và khóa replay của log còn mở. |
| Trực và nghỉ bù | Đơn trực/nghỉ bù mặc định `Draft`, index thường. Chính sách dùng DATE, TIME, mặc định `SEPARATE`. Rule unique `(duty_policy_id, rest_type, worked_mask)`. Snapshot unique `duty_rest_id`. Base/target `DECIMAL(6,2)`, delta `DECIMAL(7,2)`. | Kiểm kỳ khóa, hạch toán lặp, race/rollback và hai cờ trực. Bốn bảng cấu hình/snapshot có các thuộc tính trạng thái/duyệt thừa kế trong metadata ORM mà DDL vật lý không có. |
| Ngạch, bậc và lương | Các bảng SalaryRanks/Details và PayrollGroups/Tables đã có DDL. | Phạm vi nghiệp vụ và số phase của payroll cần chốt ở phase riêng. |

Đối chiếu registry trường Phase 1 phát hiện 141 cột vật lý chưa được ghi trong evidence ORM, cộng 21 cột của `companies`. Chi tiết cột, tham chiếu, PK/index, charset, default và comment đã cập nhật trong bằng chứng schema. Mọi thay đổi kiểu/default/audit, chuẩn hóa địa chỉ, cột liên kết, FK vật lý và index/unique mới thuộc **NEEDS_APPROVAL**. [So sánh](database-comparison.md) · [Mapping](database-schema-mapping.md) · [Review index](database-index-review.md) · [Mapping dữ liệu](database-data-mapping.md)

## Dữ liệu khởi tạo Fresh

Snapshot không có dòng nào để tái sử dụng. Có thể dùng seed Core hiện có (1 ADMIN active, 11 mã quyền, 4 grant bảo vệ), seed Demo tùy chọn (4 mã) và seed đăng ký 4 mã quyền Ethnics sau khi có bảng. Cấp quyền theo quy trình quản trị. Các ứng viên master để duyệt riêng gồm dân tộc, tôn giáo, trình độ và địa giới. Seed cấu hình ca, công và trực cần nguồn được duyệt cùng fixture. Development dùng dữ liệu giả lập hoặc đã khử định danh theo phạm vi được duyệt. [Kế hoạch seed](database-seed-plan.md)

## SQL và thứ tự import Fresh

1. [Kiểm đích](../../data/hrm_v2_dev_verify_target.sql) → [tạo schema](../../data/hrm_v2_dev_create.sql) → chọn `hrm_v2_dev` → kiểm lại schema rỗng và collation. File tạo báo lỗi nếu schema đã có.
2. [Core schema](../../data/starter_system.sql) → [Core seed](../../data/starter_system_seed.sql) → [kiểm Core](../../data/hrm_v2_dev_verify_core.sql) → [kiểm dữ liệu Core](../../data/hrm_v2_dev_verify_core_data.sql).
3. [DDL 72 bảng nghiệp vụ](../../data/hrm_v1_business_schema.sql) → [verify nghiệp vụ](../../data/hrm_v2_dev_verify_business.sql). Kiểm metadata trước khi nạp dữ liệu. Với dữ liệu được duyệt, theo thứ tự cha–con của quan hệ logic. Dừng nếu DDL lỗi một phần để review cách phục hồi.
4. Nếu dùng Demo, nạp [DDL Demo](../../data/demo_categories.sql) → [seed Demo](../../data/demo_categories_permissions.sql) → [kiểm Demo](../../data/hrm_v2_dev_verify_demo.sql). Đăng ký [quyền Ethnics](../../data/ethnics_permissions.sql) khi cần. Master/configuration seeds là các lô duyệt riêng.
5. Kiểm datasource hiệu lực, tạo Admin giả lập bằng helper CLI Starter, kiểm đăng nhập và phân quyền. [Hướng dẫn cài](../setup/database-setup.md) · [Thứ tự đầy đủ](database-migration-guide.md) · [Checklist](database-validation-checklist.md)

## File cập nhật

- **SQL mới trong đợt snapshot** gồm [hrm_v1_business_schema.sql](../../data/hrm_v1_business_schema.sql) và [hrm_v2_dev_verify_business.sql](../../data/hrm_v2_dev_verify_business.sql). Dùng lại bộ create/verify Core/Demo đã chuẩn bị ở mốc trước cùng DDL/seed Starter và seed quyền Ethnics.
- **Tài liệu schema** gồm [kiểm kê bảng](database-table-inventory.md), [so sánh](database-comparison.md), [mapping schema](database-schema-mapping.md), [review index](database-index-review.md), [bằng chứng vật lý](database-schema-evidence.md) và [từ điển](../database/data-dictionary.md).
- **Tài liệu dữ liệu và vận hành** gồm [mapping dữ liệu](database-data-mapping.md), [seed](database-seed-plan.md), [hướng dẫn migration](database-migration-guide.md), [checklist](database-validation-checklist.md), [trang review này](phase-03-database-review.md), [tiến độ](migration-progress.md), [hướng dẫn cài database](../setup/database-setup.md) và [đặc tả Ethnics](../requirements/ethnics.md).
- **Bảo vệ snapshot** bằng [.gitignore](../../.gitignore) với `/data/reference/`. Git chưa theo dõi file tham chiếu. SHA-256 giữ nguyên `bdcdb2ba1270795d16084395c18f5c00b4537c8f155e30f0a219109cd6c8dded`.

## Kết quả kiểm

| Hạng mục | Kết quả |
| --- | --- |
| Đối chiếu DDL tĩnh | PASS. Từng cột, thứ tự, constraint/index và option của 72 bảng so khớp snapshot, ngoại trừ bộ đếm tự tăng cấp bảng đã bỏ theo mục tiêu DB rỗng. Bốn file SQL Starter có SHA-256 khớp bản tham chiếu. |
| Verify tĩnh | PASS. Năm file verify chứa 25 câu SELECT cấp ngoài. Danh sách bảng và các trường tham chiếu trong verify nghiệp vụ khớp DDL. |
| Hồi quy PHP ngoại tuyến | PASS. `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result` chạy 94 test, 398 assertion với cấu hình test không nạp datasource. |
| MySQL/MariaDB | NOT_TESTED. Chưa chạy SQL, migration, seed, nhập, kiểm query trên server, đăng nhập, race, EXPLAIN hoặc tính công. |

Phase 3.4 cần xác nhận máy chủ development, quyền, phiên bản hỗ trợ DDL, SQL mode, timezone và cách phục hồi nếu áp dụng dở. Các quyết định dữ liệu nghiệp vụ và thay đổi NEEDS_APPROVAL được xem xét theo phạm vi riêng.
