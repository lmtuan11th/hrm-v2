# Phase 4.4 — Additional Master Data & Dependency Completion

Cập nhật 02/12/2026 (Asia/Bangkok). **READY_FOR_MANUAL_ACCEPTANCE** cho phần khảo sát và lookup. Tổng vẫn **18 module danh mục có màn hình**, trong đó Ethnics đã được người dùng nghiệm thu giao diện và tổ chức màn hình. Batch 1 và 2 còn nghiệm thu runtime. [Tổng kết Phase 4](phase-04-master-data-summary.md)

## Phạm vi và quyết định

Kiểm tra working tree với các thay đổi Phase 4.3 chưa commit, đọc các mục đã triển khai và chạy lại baseline 143 test, 1.354 assertion. Các thay đổi có sẵn gồm đợt Phase 4.3 và biểu tượng nút trong `users.js`. Phase 4.4 có **0 CRUD và 0 màn hình mới**. V1 dùng các bảng bổ sung qua lookup hoặc quan hệ, phần quản lý xác định được đã thuộc phase khác. [Kiểm kê đầy đủ và phân loại](remaining-master-data.md)

| Kết quả khảo sát | Danh mục và nguồn |
| --- | --- |
| Lookup chỉ đọc đã bổ sung | Countries → Provinces → Districts → Wards, Nationalities, Banks, DocumentRequests, SalaryRanks → SalaryRankDetails |
| Nguồn theo consumer, chưa cần màn hình danh mục riêng | Documents (cây riêng, quan hệ hồ sơ cần xác minh), CostCenters, PayrollGroups, PayrollTables và các danh mục Batch 1/2 đã phục vụ lookup |
| Hồ sơ nghiệp vụ, chưa thấy danh mục độc lập | Trình độ chuyên môn dùng Graduations và `subject/academy/grade` ở EmployeeQualifications. Chứng chỉ dùng `speciality`, nơi cấp, ngày và cờ hành nghề trên EmployeeCertificates. |
| Chuyển phase | Phase 5 Companies/Locations/OrgStructures, Phase 6 Employees và WorkHistories theo use case, Phase 7 hồ sơ/tệp, Phase 8 Contracts/AppendixContracts, Phase 10 cấu hình chấm công, Phase 13 cấu hình trực. |
| NEEDS_REVIEW hoặc BLOCKED | Địa chỉ hai cấp và mapping, nguồn Currencies/Departments, nguồn `insurance_unit_id`, scope người quản lý/nhân viên/ứng viên, cây đơn vị và quyền dữ liệu lương/tệp. |

Không có writer mới cho schema `hrm`. DDL đối chiếu riêng các bảng có signed/unsigned ID, audit INT/chuỗi, mã unique hoặc index thường và trạng thái xóa. Không suy ra quyền ghi từ schema hay association. [DDL](database-schema-evidence.md) · [Priorities](module-dependencies.md#cập-nhật-dependencies-phase-44)

## OptionService, địa chỉ và quyền

- `getReferenceList()` dùng allowlist chín bảng, danh sách theo cha, tùy chọn lọc chính xác mã/tên, hiệu lực 0/NULL khi áp dụng và sắp tên/ID. Bậc lương theo `salary_rank_id`. Tỉnh có thể đọc riêng cho nơi sinh, nơi cấp và nguyên quán. Huyện và xã cần cha.
- `findReferenceOption()` tra đúng ID đang lưu, hỗ trợ nhãn cho bản ghi lịch sử đã xóa khi consumer cho phép. Kết quả chỉ có ID, tên, mã và ID cha. Quyền hồ sơ phải được kiểm trước khi lấy ID lịch sử. `getList(Table,...)` giữ response hiện hữu và hỗ trợ projection parent_id cho dữ liệu cây.
- Phase 4.4 bổ sung **0 HTTP route, 0 mục menu, 0 mã quyền và 0 patch SQL**. Consumer tương lai sở hữu quyền action và scope. Chưa xác minh mã thiếu trên catalog hiện hữu. Các patch của Phase 4.1–4.3 cần đối chiếu catalog và duyệt ở môi trường tương ứng trước khi sử dụng. [Hợp đồng lookup](../development/option-service-plan.md#hợp-đồng-đã-bổ-sung-ở-phase-44) · [Mapping quyền](permission-mapping.md#phase-44--lookup-và-quyền-consumer)
- V1 lưu thường trú và tạm trú riêng, dùng quan hệ quốc gia → tỉnh → huyện → xã, giữ ID và địa chỉ chi tiết. Snapshot chưa có quan hệ tỉnh → xã trực tiếp, version hoặc mapping cũ–mới đã xác minh. Lượt này giữ nguyên `district_id` và dữ liệu địa chỉ hiện có. [Nghiệp vụ địa chỉ](../business/address-management.md)

## Kết quả kiểm thử

| Hạng mục | Trạng thái |
| --- | --- |
| Baseline Phase 4.3 | PASS, 143 test, 1.354 assertion. |
| Kiểm lookup ngoại tuyến | PASS. 15 ca mới dùng SQLite `:memory:`, kiểm 9 projection, tên/mã, mã có số 0 đầu, nullable, ID giới hạn, cha/con, dữ liệu lịch sử, cây và field ngoài projection. |
| Hồi quy cuối | **PASS, 158 test, 1.411 assertion** gồm System Core và 18 module. PHP lint 2 file, so projection với snapshot 9 bảng và `git diff --check` đều đạt. |
| JqxCommon với dữ liệu địa chỉ ba cấp | Chrome headless PASS trên fixture dùng payload thật từ OptionService trên SQLite `:memory:`. Kiểm bind lần lượt, nhãn xã lịch sử, đổi cha/reset cấp con, hai nhóm địa chỉ độc lập. |
| UI và API consumer | NOT_TESTED. Form, endpoint, quyền action và request race trên luồng thật thuộc Phase 5/6. Phase 4.4 có 0 file JS, view, Controller, Policy hoặc route mới. |
| Binding hai cấp và mapping cũ–mới | BLOCKED, chờ quan hệ và nguồn dữ liệu được xác minh. |
| Schema, permissions và lookup MySQL/MariaDB thật | BLOCKED, cấu hình hiệu lực MySQL cổng 3306 chọn `hrm` nhưng hostname chưa xác minh local. Chưa mở kết nối. |
| Ghi và nghiệm thu trên datasource độc lập | NOT_TESTED, cấu hình test chưa có tên database. |
| Đổi schema, nguồn địa giới hoặc ghi runtime nếu phát sinh | NEEDS_APPROVAL theo quy trình hiện tại. |

Lệnh hồi quy `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result`. Ca mới kiểm dữ liệu fixture độc lập. [Test lookup](../../tests/TestCase/Service/ReferenceOptionServiceTest.php)

## File của Phase 4.4

- **5 file mới** `docs/business/address-management.md`, báo cáo này, `docs/migration/phase-05-readiness-review.md`, `docs/migration/phase-06-dependency-checklist.md` và `tests/TestCase/Service/ReferenceOptionServiceTest.php`.
- **11 file sửa** `src/Service/OptionService.php`, `docs/development/option-service-plan.md` và chín tài liệu trong `docs/migration` gồm `remaining-master-data.md`, `module-inventory.md`, `module-dependencies.md`, `screen-inventory.md`, `screen-mapping.md`, `permission-mapping.md`, `migration-progress.md`, `migration-plan.md` và `phase-04-master-data-summary.md`.

## Điều kiện tiếp nhận

Phase 5 cần chốt scope cây, công ty/địa điểm, lookup người quản lý và kiểm môi trường trước nghiệm thu. Phase 6 cần bàn giao tree và scope từ Phase 5, nối lookup danh mục theo hồ sơ, kiểm cả hai địa chỉ và chuẩn hóa xử lý ID lịch sử. Trường hợp dùng địa chỉ hai cấp cần xác minh nguồn trước khi mở luồng đó. Phase 4.4 dừng tại bàn giao này. [Readiness 5](phase-05-readiness-review.md) · [Checklist 6](phase-06-dependency-checklist.md) · [Dependencies 7/8](module-dependencies.md#dependencies-phase-7-và-8)
