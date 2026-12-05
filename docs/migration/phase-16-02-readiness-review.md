# Phase 16.2 — Readiness review

**READY_FOR_PHASE_16_2** với phạm vi backend regression ngoại tuyến đã xác định. **BLOCKED** cho ghi runtime và các ca cần MySQL/MariaDB, SQL Server hoặc scheduler được duyệt. **NEEDS_BUSINESS_CONFIRMATION** cho dữ liệu đầu vào Payroll. Trạng thái thực thi 16.2 là NOT_TESTED tại thời điểm bàn giao.

## Điều kiện đã xác minh

- Checkout V2 b8b8d43, V1 a762abf, Starter v1.0.0 92db10f. V2 sạch khi bắt đầu. V1 có thay đổi .gitignore sẵn, giữ nguyên checkout tham chiếu.
- tests/bootstrap.php chỉ nạp test config, không nạp .env/app_local hoặc datasource. Fixture dùng SQLite :memory: và dữ liệu tổng hợp. Có thể chạy regression trên profile này sau khi người dùng chỉ định 16.2.
- Probe chỉ nạp cấu hình thấy mặc định MySQL trỏ hrm, ngoài loopback, cổng 3306, timezone kết nối UTC. Alias test là MySQL loopback nhưng tên hiệu lực không phải hrm_v2_test. Chưa mở kết nối. Kiểm thực tế driver/schema/sql_mode/grants trên đích được duyệt ở 16.4/16.5.
- Phase 15.11 ghi 227 tests / 2.810 assertions, 25/25 Workday, 25/25 Attendance ISO và 23/23 resolver trên fixtures. Lịch sử này dùng ưu tiên hồi quy; kết quả tại b8b8d43 chưa được chạy.

## Trình tự dành cho Phase 16.2

1. Chụp git status, PHP version/extensions, mysql/sqlite drivers và kiểm test bootstrap/alias cô lập. Dùng PHP đang có, test suite theo phpunit.xml.dist, tránh regular app bootstrap. Xác minh không có default hrm được dùng bởi suite hoặc scripts.
2. Chạy suite offline từ repo với PHP và vendor/bin/phpunit, ghi exit code, tổng test/assertions, nhóm case. Chạy các script parity hỗ trợ riêng theo [coverage](../testing/system-test-coverage-matrix.md) khi đã kiểm datasource và tham chiếu đúng commit. Chạy backend theo A–H phần O/P trong [Master plan](../testing/master-regression-test-plan.md).
3. Bổ sung hoặc mở rộng ca F-04, H-01 khi test cũ thiếu tình huống absent flag hoặc quyền direct. Chụp expected/actual cho P16-01 trước mọi thay đổi. Khi xử lý cần quyết định config/behavior có phê duyệt theo phạm vi checkpoint. Không trông chờ gate thử nghiệm trong fixture để suy ra runtime.
4. Ghi kết quả fail, blocked và rerun về checkpoint. Giữ MySQL/SQL Server/Scheduler, browser, UAT, performance và production ở gates tương ứng. [Tiêu chí](../testing/system-acceptance-criteria.md)

## Blocker cho scope mở rộng

| ID | Điều kiện | Cần xác nhận |
| --- | --- | --- |
| P16-01 | Config thiếu attendanceWriteEnabled, fallback true hiện hành; manual và calculate/CLI có thể ghi nếu đủ điều kiện | Chốt fail-closed, kiểm browser/Web/CLI/manual; xác minh restore/default qua môi trường |
| P16-02 | Mất dấu importer SQL Server/task và khóa raw data | Cung cấp writer source, metadata/task đã bỏ bí mật, key/cursor/replay và test target |
| P16-03/04 | Chưa chốt Manual, closed period, ID và mô hình writer/đầu vào đông kết | Owner quyết định nghiệp vụ, kiểm InnoDB rollback/concurrency trên DB test |
| P16-05 | Default MySQL là hrm non-loopback; không có alias test MySQL đã xác nhận | Phê duyệt db test cô lập, preflight, role, backup/rollback |
| P16-06 | Runtime grants và scope PII còn thiếu bằng chứng | Cung cấp role/scope matrix và mẫu test ẩn danh |

Tất cả thay đổi của 16.1 là Markdown. Không có chứng cứ runtime mutation. [Backlog](technical-backlog.md) · [Phase 16.1 report](phase-16-01-system-inventory-review.md)
