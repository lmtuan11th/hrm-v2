# Phase 16.6 — Attendance business acceptance report

**PARTIALLY_VERIFIED.** Khớp fixture V1/V2 PHP cho Workday và Attendance. Chưa nghiệm thu thủ công bằng kỳ ẩn danh, MySQL độc lập và concurrency. Runtime writes **BLOCKED**.

| Phạm vi | Kết quả | Evidence |
| --- | --- | --- |
| Roster resolver | 23/23 ca trên mỗi checkout | UNIT_TEST · ACTUAL_V1_V2_PARITY |
| Workday Golden | 25/25 ISO, 27 log đã lọc và 594 Workday lưu | ACTUAL_V1_V2_PARITY · ISOLATED_DATABASE_INTEGRATION |
| Attendance Golden | 25/25 ISO trong chế độ gốc, JSON giữ nguyên | ACTUAL_V1_V2_PARITY · ISOLATED_DATABASE_INTEGRATION |
| E2E mở rộng | 32/32 ISO, gồm 25 ca gốc và 7 ca mới. 10 ca từ raw logs đi vào pipeline, trong đó 9 xuất Workday và 1 bị loại theo scope. Ca 29 chạy thêm tháng 01 | ACTUAL_V1_V2_PARITY · ISOLATED_DATABASE_INTEGRATION |
| Attendance locale | 23 ca cùng kết quả nghiệp vụ · AT-11 và AT-12 là 2 ca lệch định dạng V1 đã biết. ID phát sinh có thể đổi do V1 skip | ACTUAL_V1_V2_PARITY · DATATYPE_DIFFERENCE |
| Rollback, Manual, scope và permission | Full PHPUnit 248/248 PASS, 2.919 assertions. Failed 0, errors 0, skipped 0 | MOCKED_INTEGRATION · ISOLATED_DATABASE_INTEGRATION |
| PHP syntax và Git | 2/2 PHP file đổi PASS, git diff --check PASS | SOURCE_REVIEW |
| MySQL cross-version, concurrency, scale | BLOCKED · NOT_TESTED, test alias không trỏ đích đã duyệt | SOURCE_REVIEW |
| SQL Server, live sampling và manual acceptance | BLOCKED ingress, MANUAL_BUSINESS_ACCEPTANCE NOT_TESTED | SOURCE_REVIEW |

Tổng 1.065 record observations và 30.470 so sánh field ở các bộ ISO, không có field mismatch. 871 dòng quan sát đầu ra, 194 dòng input seed và các mốc lặp được xử lý theo table/phase. Hai tiến trình dùng các lớp PHP của từng checkout, chạy cùng V2 vendor và cấu hình fixture. [Parity report](attendance-end-to-end-parity-report.md).

### Điều kiện nghiệm thu thủ công

1. Cung cấp một kỳ đã ẩn danh với bộ chìa khóa tổng hợp liên kết employee, raw logs, work histories, grade, leave/OT, duty/rest, Workdays và Attendances. Xác nhận zone, đầu kỳ và trường đơn vị/ngày hiệu lực trước khi so.
2. Duyệt database test độc lập, datasource và phạm vi ghi. Chạy V1 và V2 ở một bản sao ban đầu tương đương trên mỗi tiến trình. Lưu trace và đối chiếu từng ngày/ca và từng field theo [ma trận](attendance-business-acceptance-matrix.md).
3. Chốt các lựa chọn [AB-01–AB-08](../business/attendance-business-decision-register.md) còn mở. Nghiệm thu chạy lại, Manual, dữ liệu ngoài scope và giá trị DECIMAL trong môi trường độc lập. Production writes cần phê duyệt riêng.

### Cách chạy lại bộ ISO và mở rộng

Từ checkout V2. PHP 8.2 và các extension ở ví dụ giới hạn datasource trong smoke ở SQLite. JSON hiển thị dữ liệu synthetic fixture.

```powershell
$php = 'C:/xampp8_2/php/php.exe'
$phpOpts = @('-n','-d','extension_dir=C:/xampp8_2/php/ext','-d','extension=openssl','-d','extension=intl','-d','extension=mbstring','-d','extension=pdo_sqlite')
& $php @phpOpts tests/smoke/workday-v1-parity.php v1 ../hrm
& $php @phpOpts tests/smoke/workday-v1-parity.php v2
& $php @phpOpts tests/smoke/attendance-v1-parity.php v1 ../hrm --acceptance
& $php @phpOpts tests/smoke/attendance-v1-parity.php v2 --acceptance
& $php @phpOpts tests/smoke/roster-v1-parity.php ../hrm
& $php @phpOpts tests/smoke/roster-v1-parity.php .
```

Bỏ cờ acceptance để chạy 25 ca gốc. Dùng localized trên cả hai checkout để tái hiện hai chênh lệch cũ. PHPUnit theo phpunit.xml.dist và test bootstrap của repo. Suite chỉ dùng pdo_mysql ở ca compile/mock, không cấu hình MySQL. [Môi trường](../migration/phase-16-06-attendance-business-acceptance-review.md).
