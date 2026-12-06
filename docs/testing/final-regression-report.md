# HRM V2 — Final Regression Report

Ngày 2026-12-06 (Asia/Bangkok). Baseline V2 `53665ae9cded15bb931e68d5fd2c45add343f9d0`, V1 `a762abf`, Starter `v1.0.0`. Khi chạy, working tree chứa thay đổi prompt có sẵn, tài liệu Phase 16.9 và thay đổi quy tắc đóng gói icon. Source PHP/JS dùng cho regression khớp HEAD. Kết quả tài sản dùng working tree có 15 file icon sẵn trên máy. [Review](../migration/phase-16-09-release-candidate-review.md)

## An toàn môi trường

Đọc cấu hình CLI hiệu lực theo precedence env/app/app_local trước khi test và chỉ xuất nhãn môi trường. `default` là MySQL, host non-loopback, cổng 3306, database `hrm`, DSN override vắng. Alias `test` MySQL không có host/database hiệu lực và DSN override vắng. Không có alias SQL Server. Không mở kết nối tới các datasource app. PHPUnit XML dùng `tests/bootstrap.php` và suites trong `tests/TestCase`. Bootstrap không nạp env hoặc app_local, không đăng ký datasource. HTTP fixture dùng TableLocator với SQLite `:memory:`, không có HTTP listener runtime. PDO MySQL chỉ nạp cho ca compiler/constructor đã rà. Tắt URL fopen và các hàm network trong profile CLI. [Cách chạy và cấu hình](uat-execution-report.md) · [Test bootstrap](../../tests/bootstrap.php)

## Các lượt chạy mới

| Nhóm | Phương pháp / dữ liệu | Chạy | Pass | Fail / Error | Skip | Evidence |
| --- | --- | ---: | ---: | --- | ---: | --- |
| Full backend | UNIT_TEST và ISOLATED_INTEGRATION_TEST, PHP 8.2.12, PHPUnit 10.5.66, mock và SQLite tổng hợp | 249 | 249 | 0 / 0 | 0 | JUnit cục bộ `tmp/phase-16-09/phpunit.xml`, 2.945 assertions, 35,562 s, 48 MB |
| Workday golden | ACTUAL_V1_V2_PARITY trên synthetic, process riêng cho mỗi version | 25 | 25 | 0 | 0 | JSON V1/V2 cùng SHA-256, 594 rows |
| Attendance golden ISO | ACTUAL_V1_V2_PARITY trên synthetic và SQLite | 25 | 25 | 0 | 0 | JSON V1/V2 cùng SHA-256 |
| Pipeline mở rộng ISO | ACTUAL_V1_V2_PARITY trên synthetic, theo field và trạng thái lưu | 32 | 32 | 0 | 0 | JSON V1/V2 cùng SHA-256. [Coverage](attendance-end-to-end-parity-report.md) |
| Roster resolver | UNIT_TEST standalone, 23 fixtures trên mỗi checkout | 23 mỗi version | 23 mỗi version | 0 | 0 | `tests/smoke/roster-v1-parity.php` |
| HTTP render & browser | IntegrationTestTrait SQLite shape HTML và Chrome fixture cục bộ | 13 lượt render + 4 fixture | 13 + 4 | 0 | 0 | [Smoke report](release-smoke-test-report.md) |
| Source/config/asset | STATIC_REVIEW và CLI | 485 PHP, 61 JS app, 49 tham chiếu layout | 485, 61, 49 | 0 | 0 | `php -n -l`, Node VM syntax, asset manifest |
| Composer | STATIC_REVIEW lock và PHP platform CLI | validate + 2 profile lock | 3 | 0 | 0 | Composer 2.8.10, runtime và dev |
| Composer advisory | Kiểm lock với Packagist | 1 | 0 | Không lấy được advisory feed | 0 | Network sandbox không kết nối được. P16-34 mở |

Full suite có 0 incomplete, 0 warning, 0 error, 0 skipped. Kết quả bằng baseline Phase 16.8, tăng 11 tests và 71 assertions so final Phase 16.2. Các số liệu của browser, parity và test suite có phạm vi khác nhau. [Backend baseline](backend-regression-report.md) · [UAT baseline](uat-execution-report.md)

## Coverage trọng yếu

- Security. Các test StarterCore, AdministrativeRoles, PermissionService, permission direct theo module và CSRF chạy trong suite. Giữ 401/403, validation và JSON error envelope, không tự mở role, whitelist/audit. Escape nhãn kiểm lại qua Chrome. Effective vhost, tier session, role thật và field scope chờ môi trường target.
- Integrity. Suite có ca archive, quan hệ cha/con, dữ liệu lịch sử, decimal strings, partner records, guard, transaction từng nhân viên, stale preview và rollback. 32 ca pipeline bao phủ historical context, roster/shift, Leave/OT/Duty, giá trị zero và precision với dataset ISO. Hai khác biệt locale của PHP V1 LOC-11/12 được giữ theo bằng chứng lịch sử.
- MySQL/InnoDB độc lập, round trip/timezone/charset, duplicate/orphan runtime, concurrent writers và SQL Server/replay/Scheduler là nhóm BLOCKED. Số test chưa chạy cho các nhóm này không nằm trong 249. Browser runtime, coverage theo dòng/nhánh, load production và 38 mục manual UAT là NOT_TESTED hoặc PENDING_USER_ACCEPTANCE theo gate.
- Performance Phase 16.7 là PERFORMANCE_BENCHMARK kế thừa. OPT-01 nằm trong HEAD. Fresh parity, guard và security suite đã chạy trên revision này. Các nguồn thay đổi sau 16.7 gồm test controller và docs. [Performance](performance-benchmark-report.md)

Dùng lệnh PHPUnit và parity tại [UAT execution](uat-execution-report.md). Đầu ra ổn định của từng mode lưu JSON trong `tmp/phase-16-09` ở máy review. JUnit và artifact tạm nằm ngoài Git. Không chạy production smoke.
