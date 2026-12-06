# Báo cáo chạy UAT kỹ thuật Phase 16.8

## Kết quả theo ca

| Tổng ca | Đã đánh giá | PASS | FAIL | PARTIALLY_VERIFIED | BLOCKED | NOT_TESTED | NEEDS_BUSINESS_CONFIRMATION | NOT_APPLICABLE | PENDING_USER_ACCEPTANCE |
| ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| 39 | 34 | 26 | 0 | 6 | 2 | 1 | 1 | 1 | 2 |

34 ca đã đánh giá gồm 28 isolated integration, 1 unit, 3 ca browser mock và 2 static review. Ba ca browser dùng 4 fixture. 5 ca còn lại gồm 2 bị chặn, 1 chưa chạy và 2 yêu cầu người dùng trực tiếp xác nhận. **Checklist 38 mục chưa có kết quả nghiệm thu** bao gồm các ca đã có bằng chứng kỹ thuật. Số lượng ca trong ma trận khác số lượng PHPUnit. [Ma trận](uat-business-workflow-matrix.md)

## Kết quả chạy mới

| Kiểm chứng | Kết quả | Phạm vi |
| --- | --- | --- |
| Quyền, Core, danh mục, tổ chức và lookup | 107 tests · 1.557 assertions | Filter Permission/Authentication/Authorization/Ethnics/MasterData/Organization/OrgStructure/OptionService |
| Authentication và Authorization có mục tiêu | 36 tests · 181 assertions | StarterCoreTest, AdministrativeRolesTest, PermissionServiceTest. Active/session, login/logout, effective grants và delegated administrator. |
| Hồ sơ và quyết định nhân sự | 17 tests · 333 assertions | EmployeesTest, EmployeeProfessionalRecordsTest, EmployeeDecisionsTest |
| Hợp đồng và phụ lục | 7 tests · 178 assertions | ContractManagementTest |
| Cấu hình, lịch, phép/OT và trực | 20 tests · 582 assertions | AttendanceConfigurationTest, RosterManagementTest, LeaveOvertimeManagementTest, DutyManagementTest |
| Phân tích ngày công và bảng công | 26 tests · 271 assertions | WorkdaysTest, AttendancesTest trước chỉnh assertion timestamp sang kỳ vọng tường minh. Full suite cuối đã kiểm lại test sau chỉnh. |
| Luồng HTTP từ log qua đêm đến bảng công và chặn tính lại | 1 test · 26 assertions | Tài khoản có quyền view/calculate, flag tắt ban đầu, kỳ 2025-12 phạm vi một synthetic employee, SQLite. So hai timestamps, giữ ID header và log nguồn sau yêu cầu tính lại. |
| PHPUnit cuối | **249/249 PASS · 2.945 assertions** | 0 fail, 0 errors, 0 skipped, 0 incomplete. PHP 8.2.12, PHPUnit 10.5.66, Baseline 16.7 là 248 tests, 2.919 assertions. |
| Workday golden V1/V2 | **25/25** · 594 rows | JSON của hai tiến trình khớp, gồm trace chọn log, preview, ghi và rows. |
| Attendance golden V1/V2 | **25/25 ISO** | Harness chuẩn Phase 15/16.7, một process mỗi checkout. |
| Attendance V1/V2 mở rộng | **32/32 ISO** | Payload khớp đầy đủ raw inputs, preview/ghi/replay Workdays và Attendance, trước khi lưu và sau khi ghi. 25 headers, 34 items, 3 Duty snapshots. |
| Chrome Headless 158.0.8127.108 | **4/4 fixture PASS** | `tree-dropdown.html`, `tree-dropdown-modal.html`, `dropdown-label.html`, `sweetalert-dialog.html` (16/16 assertions, thời gian thực). |
| Cú pháp và diff | PASS | PHP lint cho AttendancesTest và diff do Phase 16.8 tạo. Không đổi JS. |

Các filter chồng lấn. Regression chính lấy dòng PHPUnit cuối. Báo cáo Chrome Phase 16.3 ghi nhận 60/60 lượt smoke, 83/83 assertions tương tác, 12/12 responsive. Phase 16.3.1 có 69/69 assertions browser và 42/42 workflow xóa qua mock. Đây là evidence kế thừa cho các màn hình, bên cạnh bốn fixture được chạy lại. Hai sai khác locale V1 LOC-11/12 sử dụng [kết quả lịch sử](attendance-end-to-end-parity-report.md). [Browser trước đó](browser-regression-report.md) · [Baseline 16.7](performance-regression-report.md)

## Chạy lại trên fixture

Từ thư mục HRM V2, có PHP cục bộ và vendor hiện hữu. Bootstrap test khai báo cấu hình riêng. Bật PDO MySQL cho các kiểm thử build query/mock, không đăng ký alias MySQL.

```powershell
$phpUat = 'C:/xampp8_2/php/php.exe'
$uatPhpArgs = @('-n','-d','extension_dir=C:/xampp8_2/php/ext','-d','extension=openssl',
    '-d','extension=intl','-d','extension=mbstring','-d','extension=pdo_sqlite',
    '-d','extension=pdo_mysql','-d','extension=fileinfo','-d','extension=gd','-d','extension=zip',
    '-d','allow_url_fopen=0',
    '-d','disable_functions=fsockopen,pfsockopen,stream_socket_client,socket_create,socket_connect,curl_exec')
& $phpUat @uatPhpArgs vendor/phpunit/phpunit/phpunit --configuration phpunit.xml.dist --do-not-cache-result --colors=never --display-skipped
& $phpUat @uatPhpArgs -l tests/TestCase/Controller/AttendancesTest.php
```

Đối chiếu parity bằng hai lần chạy riêng `tests/smoke/workday-v1-parity.php v1|v2`, `tests/smoke/attendance-v1-parity.php v1|v2` và cặp có thêm `--acceptance`. Dùng đúng flags PHP ở trên và so JSON hai đầu. Mỗi mode chọn qua một đối số riêng `v1` hoặc `v2`. Trong môi trường sandbox hệ điều hành của phiên kiểm thử, Chrome headless chạy với profile tạm và tắt sandbox nội bộ của Chrome cho các HTML cục bộ đã kiểm. Browser fixture mở từ thư mục `tests/browser` trong profile tạm. Chờ dòng kết quả trên trang. Fixture SweetAlert2 cần để animations chạy theo thời gian thực.

## Phạm vi chưa có xác nhận

- Actual end-to-end và manual sign-off có 0 lần thực thi. Browser runtime, account/role/grant thật, policy PII theo môi trường, timeout của session host, double submit/lỗi mạng xuyên quy trình còn chờ.
- MySQL UAT, concurrency, simultaneous writers, precision/scale/collation và lưu kết quả thật **BLOCKED**. SQL Server sync, replay và Scheduler **BLOCKED**.
- Các hành trình tạo WorkHistories, đồng bộ, export và Payroll phụ thuộc quy trình/consumer được xác nhận. Mẫu [checklist](manual-uat-checklist.md) ghi từng phụ thuộc.
