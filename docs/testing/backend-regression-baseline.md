# Phase 16.2.A — Backend regression baseline

Ngày 2026-12-05. V2 b8b8d43, V1 a762abf, Starter v1.0.0 92db10f. Git diff source sạch, worktree có tài liệu Phase 16.1 và handover/prompt sẵn của người dùng. `git diff --check` đạt. PHP CLI 8.2.12, PHPUnit 10.5.66, Composer `check-platform-reqs` đạt và autoload nạp được App Application.

## Cách ly test

- Suite dùng phpunit.xml.dist và tests/bootstrap.php. Preflight thấy ConnectionManager không có alias nào. Các TestApplication dùng table locator riêng, SQLite :memory: hoặc mock. HTTP integration chạy trong process. DDL/DML chỉ dùng schema tổng hợp của fixture.
- PHP `-n` nạp các extension cần thiết, không nạp SQL Server. Tắt URL fopen, các hàm socket stream và thực thi cURL trong process. 12 ca cần Cake Mysql để biên dịch SQL hoặc kiểm rules với dependency mock. Đã kiểm từng call site trước khi nạp thêm pdo_mysql cho các ca này.
- Profile ứng dụng đã kiểm ở Phase 16.1 có default MySQL hrm non-loopback và alias test chưa trỏ hrm_v2_test. Suite không dùng application bootstrap runtime, .env hoặc app_local. Probe config-only riêng sau sửa đã xác minh lại default hrm non-loopback cổng 3306, timezone UTC và alias test localhost không trỏ hrm_v2_test. Probe không đăng ký connection hoặc in DSN. [Readiness](../migration/phase-16-02-readiness-review.md)

## Kết quả trước khi sửa

| Lượt | Tests | Assertions | Pass | Fail | Error | Skipped | Incomplete | Warning | Thời gian | Peak memory |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Sàng lọc với SQLite-only | 227 | 2.681 | 215 | 0 | 12 | 0 | 0 | 0 | 8,912 s | 48 MB |
| Baseline chính, SQLite và driver MySQL chỉ biên dịch SQL | 227 | 2.810 | 227 | 0 | 0 | 0 | 0 | 0 | 7,396 s | 48 MB |

12 lỗi sàng lọc là MissingExtensionException ở constructor Cake Connection. MasterDataBatchOneTest::testFindersAndValidationUseTheCatalogSchema (9), MasterDataBatchOneTest::testEmployeeLevelSalaryRangeUsesExactDecimals (1), DemoCategoriesValidationTest::testSearchBindsKeywordAndZeroStatusAndOrdersVisibleCategories (1), EthnicsValidationTest::testSearchBindsLegacyFiltersAndIncludesTheEntireEndDate (1). Kỳ vọng là kiểm SQL compile/rules. Tất cả PASS khi nạp pdo_mysql. Phân loại P3 môi trường test.

Suite cũ chưa bắt P16-01 vì AttendancesTest::setUp luôn đặt cờ ghi false. Kỳ vọng khi thiếu key là false theo Phase 15/15.11, actual ở b8b8d43 là true. Tái hiện HTTP và CLI trên fixture tại 16.2.F trước khi sửa.
