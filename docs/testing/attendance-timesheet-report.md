# Nghiệm thu Reporting Foundation và Bảng chấm công

## 19/12/2026 · Tổng giờ tăng ca · Nền 0bb5dec

PHP 8.2, SQLite trong bộ nhớ. PHPUnit 328 test, 4.229 xác nhận. [Quy tắc nguồn dữ liệu](../architecture/overtime-calculation-guide.md).

- OvertimeTypesTest và LeaveOvertimeManagementTest kiểm tra quyền, CRUD, bốn lựa chọn và loại đã lưu trữ. Chrome headless với dữ liệu giả đã kiểm tra sửa, chuyển sang form thêm trống, lưu, KPI, tooltip và modal ngày.
- AttendancesTest kiểm tra hai dòng cùng thời điểm, nhiều đơn, giới hạn duyệt, ngày thường, nghỉ và lễ, khung đêm qua ngày, thiếu log, chưa duyệt, 0 giờ duyệt, sai mốc và tính lại hai lần. Giờ không nhân hệ số.
- AttendanceTimesheetTest kiểm tra đơn chỉ có khung giờ, thiếu đồng bộ, kỳ công 26–25 với kỳ OT 16–15, tổng nhóm 8 và chi tiết nhóm 4, số 0 và NULL, phiên bản, bộ lọc, phân trang 51 người và số truy vấn theo lô. Đọc lại XLSX để kiểm tra cột số, tổng, merge, vùng in, freeze, công hưởng, phép và dữ liệu trực.
- Smoke `php tests/smoke/attendance-timesheet.php 100` ghi nhận 20 truy vấn, Web 162 ms / 20 MiB, XLSX gồm truy vấn 545 ms / 48 MiB. Với 500 người có 72 truy vấn, Web 575 ms / 26 MiB, XLSX 1.948 ms / 68 MiB. Số liệu fixture không đại diện cho tải MySQL thực tế.
- Chưa ghi MySQL, cấp quyền, tính lại kỳ thật, xác minh writer đồng thời hoặc đối chiếu lại runtime V1.

17/12/2026 · RP.1–RP.7 · IMPLEMENTED / UAT_PENDING · Nền Git `a439a7a` và thay đổi chưa commit.

## 18/12/2026 · Rà soát kiến trúc và cấu hình trực · Nền 7e688e8

PHP 8.2.0, CakePHP 5.4.3, SQLite trong bộ nhớ. Lệnh `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result` đạt 308 test và 3.959 xác nhận trước khi sửa. Sau khi bổ sung bốn test và sửa tra cứu đơn, đạt 312 test và 4.007 xác nhận. Không thao tác trên cơ sở dữ liệu thật. Chưa kiểm thử lại trên trình duyệt hay xác nhận số lương.

| Ca trong yêu cầu | Bằng chứng và kết quả |
| --- | --- |
| 1–7 | AttendanceSymbolResolverTest, AttendanceTimesheetLeaveTest kiểm tra X, nghỉ cả ngày, nửa ngày, nghỉ không lương, OFF, L, TL, giữ mã loại nghỉ và số phép chưa xác định |
| 8–11 | Đối chiếu preview SQLite riêng, Addition, ca 8 giờ, cùng dữ liệu trước và sau khi thêm lịch trực sáng và chiều đã duyệt. Workday giữ 1 công, Weekend có 8 giờ nghỉ lịch làm việc giữ 0, Holiday có 8 giờ lễ giữ 0 trong fixture. Không có quy tắc tự cấp 2 công cho D. Khi thêm đơn đi làm sau trực đêm hôm trước và quy tắc mục tiêu 2, Workday đạt 2, ngày có giờ nghỉ lịch hoặc trùng lễ bị chặn. Weekend không giờ và có đơn nghỉ đủ hợp lệ nhận mục tiêu 1 trong fixture khác. Đây là kiểm tra giới hạn, không phải định mức áp dụng |
| 12–17 | AttendanceTimesheetDutyTest và AttendancesTest kiểm tra qua đêm, qua kỳ, X/T, RT, RT/T và nghỉ chiều ngày 01/12 sau lượt 30/11. Gốc 0,5 và đích 1 cho điều chỉnh +0,5 |
| 18–21 | DutyManagementTest và AttendanceTimesheetDutyTest kiểm tra loại không có phần đêm, lịch chưa đủ bằng chứng, thiếu log, trùng nghỉ, OT, lễ, nhiều lượt và NoInOut |
| 22–23 | Tính lại giữ một đối soát, cấm thay thế bảo vệ kết quả cũ. Preview gốc 1, mục tiêu 2, 1, 0,5 và 0 trả chênh +1, 0, −0,5 và −1. Web giữ 29,75 công đã lưu dù tham chiếu là 31 |
| 24–25 | AttendanceTimesheetTest so Web, API ngày và XLSX. Bật SQLite `PRAGMA query_only = ON` sau khi tạo fixture, gọi đủ 7 action, đọc cả luồng XLSX. `total_changes()` giữ nguyên |
| 26 | Cùng số truy vấn cho một và ba nhân viên có trực trong một lô. Smoke `php tests/smoke/attendance-timesheet.php 100` dùng 18 truy vấn mỗi báo cáo, Web 145 ms, XLSX gồm truy vấn 594 ms và đỉnh 44 MiB trên fixture thông thường |

Lỗi tái hiện riêng bằng `testRestDayCountFollowsSavedRestIdWhenLegacyRequestsOverlap`. Hai đơn cùng ngày, đơn thứ nhất đi làm, đơn thứ hai nghỉ cả ngày và có điều chỉnh. Trước sửa, số ngày ra trực là NULL. Sau sửa là 1, vẫn có cảnh báo và tổng hưởng giữ 31. Truy vấn trong [hướng dẫn](../architecture/duty-calculation-guide.md) đã chạy trên fixture SQLite chỉ đọc sau khi tạo dữ liệu.

## 18/12/2026 · Trực đêm · Nền 9607532

- PHP 8.2.0, SQLite trong bộ nhớ, PHPUnit 10.5.66 với Xdebug tắt. Chạy `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result` đạt 308 test, 3.959 xác nhận. Đã kiểm tra cú pháp PHP, JS và PHPCS cho dịch vụ bằng chứng trực, các file báo cáo và test dịch vụ mới.
- `AttendanceTimesheetDutyTest` kiểm tra đêm qua tháng, ca và tăng ca riêng, nhiều lượt, thiếu IN/OUT, giờ tạm tính, NoInOut, đúng liên kết, duyệt sau kỳ tính, lễ, cuối tuần, đơn nghỉ, công tác, thai sản và số truy vấn theo lô. `AttendanceTimesheetTest` kiểm tra Web, API ngày, XLSX và từ chối xuất bản cũ với HTTP 409. `AttendancesTest` chạy lại Workdays và Attendances, xác nhận chỉ còn một điều chỉnh và không thay kết quả khi cấm thay thế.
- Chrome headless với ứng dụng local và SQLite giả lập kiểm tra màu X/T, cảnh báo ô kế tiếp, modal chi tiết, nguồn phê duyệt, chính sách, khung qua ngày và số lượt. Không ghi vào database dùng chung.
- Đo thử riêng với fixture của `tests/smoke/attendance-timesheet.php`, thêm một cặp lịch và đơn đã duyệt cho mỗi người qua `AttendanceFixture::rest`. 500 người, 31 ngày, 81 truy vấn theo lô mỗi báo cáo. Web 554 ms, đỉnh 26 MiB. XLSX gồm truy vấn 2.745 ms, đỉnh 74 MiB. Đã kiểm tra X/T và 500 dòng Tổng hợp trực. Chưa xác định ngưỡng production từ phép đo SQLite này.
- MySQL local chỉ đọc, kỳ 12/2026. Ngày 10 trả X/T ở dữ liệu bảng, API chi tiết và ô XLSX. Ngày 11 giữ X, cảnh báo nghỉ cả ngày trùng log và chưa có điều chỉnh. Tổng hưởng khớp `attendances.paid_work_day`. Chưa chạy tính lại hoặc kiểm thử ghi MySQL. Cần HR đối soát trước khi xử lý ngày 11.

## 18/12/2026 · Ký hiệu ngày nghỉ · Nền 8f15013

Kiểm thử trên PHP 8.2 với [danh mục theo hiệu lực](attendance-symbols.md). PHPUnit toàn dự án đạt 297 test và 3.811 kiểm tra. Smoke 100 nhân viên × 31 ngày dùng 16 truy vấn dữ liệu, Web 1,034 giây và 16 MiB, tạo XLSX gồm truy vấn 13,67 giây và 44 MiB. Số đo với Xdebug và dữ liệu tổng hợp, không đại diện cho tải thực tế nhiều đơn nghỉ.

- MySQL local chỉ đọc cho thấy một ngày có đơn Approved cả ngày, loại nghỉ trùng với Workdays và chi tiết công có giờ hưởng nhưng thiếu cả ba ô nghỉ. Sau sửa, báo cáo hiển thị mã của đơn kèm cảnh báo chưa đồng bộ. Chưa xác định nguyên nhân thiếu dữ liệu tại thời điểm chạy tính công.
- [Kiểm thử ngày nghỉ](../../tests/TestCase/Service/Report/AttendanceTimesheetLeaveTest.php) dùng SQLite tách biệt. Bao phủ các ô nghỉ, ca đêm, giữa ca, trùng đơn, xung đột, kỳ lệch, lịch nghỉ, ngày lễ, dữ liệu đã xóa, phép NULL và số truy vấn cùng lô. [Kiểm thử HTTP và XLSX](../../tests/TestCase/Controller/AttendanceTimesheetTest.php) đối chiếu ô ngày, chú giải, cảnh báo, mã dạng công thức và từ chối xuất khi dữ liệu thay đổi.
- Chrome headless với SQLite đã kiểm tra mã nghỉ, thiếu log, tooltip, chi tiết, chú giải và tên chứa thẻ HTML. Cần HR nghiệm thu dữ liệu kỳ thực, đặc biệt trường hợp nhiều ca và kỳ đã chốt.

## Phạm vi và mức kiểm chứng ngày 17/12

| Mốc | Đã triển khai và kiểm tra | Còn mở |
| --- | --- | --- |
| RP.1 | [Kiến trúc, action, quyền](../development/hrm-reporting-architecture.md), đối chiếu nguồn V2 và schema local | Phê duyệt quyền toàn tổ chức |
| RP.2 | [48 mã](../business/attendance-symbol-mapping.md), 14 có thể nhận diện khi đủ chứng cứ, 15 phụ thuộc mã loại nghỉ, 19 chỉ tra cứu | Duyệt mapping, mẫu ca trực, lễ và nhiều ca |
| RP.3 | [Kỳ, nhóm, cột và đối soát](../business/attendance-timesheet-report.md), test HTTP và dữ liệu cô lập | Mẫu lịch sử nghiệp vụ được HR duyệt |
| RP.4 | Web, bộ lọc, KPI, chi tiết và chú giải | UAT có phiên đăng nhập thật, so với ảnh mẫu khi có |
| RP.5 | Tạo file, kiểm HTTP và mở lại bằng IOFactory cùng Microsoft Excel 16.0 | Kiểm tra trực quan và in vật lý |
| RP.6 | PHPUnit, kiểm tra cú pháp, tải 100–1.000 người | Tải đồng thời, dữ liệu thật nhiều cảnh báo, xử lý audit riêng |
| RP.7 | Tài liệu sử dụng, phát triển và kịch bản nghiệm thu | Chưa có xác nhận nghiệp vụ |

## Bằng chứng

Windows, PHP CLI 8.2.0, memory_limit 512M, CakePHP 5.4.3, PHPUnit 10.5.66. Đã kiểm tra đích MySQL local cổng 3306, driver, DSN và database hrm trước khi đọc metadata và chạy thử service trên một kỳ 31 ngày. Không dùng dữ liệu cá nhân làm fixture. Chỉ chạy thao tác ghi kiểm thử trên SQLite cô lập. Không sửa engine, Workday, Attendance, số dư, chính sách, cờ tính công hay schema. Không áp dụng SQL quyền.

| Kiểm tra | Kết quả đã quan sát |
| --- | --- |
| `php vendor/bin/phpunit --filter 'AttendanceSymbol\|Timesheet' --do-not-cache-result` | 11 test, 232 assertion đạt |
| `php vendor/bin/phpunit --do-not-cache-result` | 281 test, 3.629 assertion đạt, gồm regression hiện có |
| `php -l` | Đạt trên 20 file PHP mới hoặc sửa trong RP |
| `node --check webroot/js/modules/reports/attendance-timesheet.js` | Mã thoát 0 qua Node tích hợp VS Code với ELECTRON_RUN_AS_NODE. Crashpad báo thiếu quyền trên Windows |
| `php vendor/bin/phpcs` | File PHP mới đạt. Trên file cũ còn 5 cảnh báo dòng dài trong routes, 1 trong api và thiếu 2 docblock có sẵn ở getPermissionPrefix, canCalculate của AttendancesTablePolicy |
| `git diff --check` | Không có lỗi khoảng trắng trong diff |
| `composer validate --no-check-publish`, `composer check-platform-reqs` | Đạt. Dry-run và cài thật chỉ thêm 5 gói, không nâng hoặc gỡ gói |
| `composer audit` | Mã thoát 1. 19 cảnh báo có trước trên composer/composer (6), laminas/laminas-diactoros (1), symfony/config (1), symfony/filesystem (1), twig/markdown-extra (1), twig/twig (9). Có mức cao. Không có cảnh báo trên 5 gói mới. Cần xử lý riêng trước khi phát hành |

- IntegrationTestTrait kiểm tra không quyền, chỉ xem, chỉ xuất, cả hai, override Deny, hiển thị nút với ADMIN, API trực tiếp, 400/403/405/409/422, danh mục, tháng 28–31 ngày, kỳ bắc qua năm, nhiều kỳ, ngoài thời gian làm việc, tương lai, thiếu/trùng bản tổng, nhiều ca, lịch sử liên kết, phép kỳ trước và thay đổi quy tắc trực. Test quyền ADMIN trên giao diện chưa thay thế UAT tải file với tài khoản thực.
- XLSX có chữ ký ZIP, MIME và header tải phù hợp. Đọc lại bằng IOFactory, kiểm E7, tiêu đề ghép, vùng in 29 và 31 ngày, UTF-8, mã 00001, tên =1+1 giữ kiểu chuỗi, số thực, NULL, X/RT và RT/X, tổng nhóm và tổng toàn bộ khớp JSON. Lựa chọn 51 nhân viên vẫn xuất đủ khi gửi page=2. Đổi kết quả sau xem trả 409. Thay chính sách trực hiện tại không đổi kết quả đã lưu.
- Microsoft Excel 16.0 mở thành công file từ CallbackStream bằng COM, chỉ đọc, tắt macro và sự kiện. Mẫu 51 người × 31 ngày không cảnh báo có hai sheet, tên tiếng Việt đúng, ghim 6 hàng và 4 cột, B8 giữ 00001, C8 không phải công thức, AR60 bằng 1.581 công, vùng in A1:AS60. Đã đóng và xóa file thử. Chưa kiểm bản in thực tế.
- Chrome headless 1540×940 và 410×870 chạy template và JS với phản hồi Axios mô phỏng từ fixture. Đã thử tìm, cuộn bảng, xem chi tiết, lọc ký hiệu, đặt lại, khóa xuất khi sửa điều kiện. Chưa có bốn ảnh mẫu để đối chiếu trực quan, bố cục theo đặc tả văn bản.

## Đo hiệu năng

Chạy lần lượt `php tests/smoke/attendance-timesheet.php 100`, thay đối số bằng 500 và 1000, mỗi lần một tiến trình. Dữ liệu tổng hợp 31 ngày làm thường, hai đơn vị. Thời gian web tính ở service trước truyền mạng và render. Thời gian xuất gồm đọc lại dữ liệu, tạo workbook và ghi stream. Bộ nhớ là peak PHP ở từng bước. Số truy vấn tính riêng mỗi lần dựng báo cáo, loại trừ quyền, xác thực, danh mục bộ lọc và chuẩn bị fixture.

| Nhân viên | Truy vấn | Web ms | Web MiB | XLSX ms | XLSX MiB |
| ---: | ---: | ---: | ---: | ---: | ---: |
| 100 | 14 | 89 | 14 | 423 | 42 |
| 500 | 50 | 334 | 20 | 1836 | 60 |
| 1.000 | 95 | 711 | 28 | 3458 | 86 |

Đây là một lần đo SQLite, chưa xác định công suất MySQL web. Ngưỡng 1.000 nhân viên áp dụng cho xuất đồng bộ. Service giữ toàn bộ hàng đã tổng hợp trước khi cắt trang. Nhiều ca, nhiều đơn vị, nhiều dòng cảnh báo và truy cập đồng thời có thể cần nhiều bộ nhớ hơn. Chưa kiểm tải vượt ngưỡng trên môi trường đích.

## Kịch bản UAT đề xuất

1. Dùng hrm_v2_test hoặc bản sao độc lập được duyệt, rà quyền trước khi nạp mã danh mục đúng đích. Đối chiếu ADMIN, không quyền, view, export, cả hai và Deny bằng menu, URL, API, tra cứu ngày và tải thật. Chưa cho tài khoản chỉ được xem một phòng sử dụng quyền toàn tổ chức.
2. Chọn tháng 2 thường, nhuận, tháng 30 và 31 ngày cùng kỳ 26–25. Kiểm nhiều phương thức, đổi đơn vị giữa tháng, ngày vào/nghỉ, hợp đồng chồng lấn, phân công hết hạn và thiếu lịch sử. So máy chủ với quyết định phân công gốc. Thử lọc đơn vị cha, nhiều địa điểm, từ khóa tiếng Việt, thay bộ lọc, reset và nhấn liên tiếp.
3. Đối chiếu từng loại nghỉ đã duyệt, ca qua đêm, nửa ca, thiếu log, ngày lễ có log, OFF, Nn, ca trùng, công tác, trực 1.5/2, trực giao lễ, ngày Manual và kỳ khóa nếu có căn cứ. So từng nguồn với bảng mã. Xác nhận mã thực tế, ý nghĩa hợp đồng, điều chỉnh phép, quy tắc trừ công và tổ hợp worked_mask với HR. Để trống trường chưa xác định.
4. Kiểm 0, NULL, phép âm, thay đổi chính sách, lệch tổng và kỳ không đủ chi tiết. Đối chiếu hàng nhân viên, tổng nhóm và toàn bộ trên nhiều trang. So nguồn trước và sau xem/xuất. Kiểm tra log không lộ dữ liệu. Không bật cờ ghi hoặc tính lại.
5. Mở file bằng Microsoft Excel, kiểm font, ngày, ô ghép, cuộn, ký nhận, vùng in A3 nhiều trang, mã có số 0, chuỗi bắt đầu bằng =, +, - và @, tổng và sheet cảnh báo. Thử dữ liệu đổi sau khi xem, lọc rỗng, vượt giới hạn, báo cáo nhiều cảnh báo, đo lại RAM và thời gian trên cấu hình đích.
6. Ghi kết quả theo revision, môi trường và sai khác đã duyệt. Mốc tiếp theo đề xuất là nghiệm thu RP, chưa chuyển Phase 17.

## File mới

| File | Mục đích |
| --- | --- |
| [config/attendance_report.php](../../config/attendance_report.php) | Ánh xạ mã nghỉ chờ duyệt |
| [data/attendance_timesheet_permissions.sql](../../data/attendance_timesheet_permissions.sql) | Danh mục quyền, chưa thực thi |
| [docs/business/attendance-symbol-mapping.md](../../docs/business/attendance-symbol-mapping.md) | Chứng cứ cho 48 ký hiệu |
| [docs/business/attendance-timesheet-report.md](../../docs/business/attendance-timesheet-report.md) | Nghiệp vụ và thao tác |
| [docs/development/hrm-reporting-architecture.md](../../docs/development/hrm-reporting-architecture.md) | Kiến trúc, API, XLSX |
| [src/Controller/ReportsController.php](../../src/Controller/ReportsController.php) | GET, kiểm quyền và bộ lọc |
| [src/Service/AttendanceSymbolService.php](../../src/Service/AttendanceSymbolService.php) | Phiên bản giá trị tham chiếu |
| [src/Service/Excel/ExcelResponseService.php](../../src/Service/Excel/ExcelResponseService.php) | HTTP tải file |
| [src/Service/Report/AttendanceSymbolResolver.php](../../src/Service/Report/AttendanceSymbolResolver.php) | Giải mã chi tiết ngày |
| [src/Service/Report/AttendanceTimesheetExcelExporter.php](../../src/Service/Report/AttendanceTimesheetExcelExporter.php) | Workbook động |
| [src/Service/Report/AttendanceTimesheetReportService.php](../../src/Service/Report/AttendanceTimesheetReportService.php) | Kỳ, dòng, tổng và đối soát |
| [src/Service/Report/AttendanceTimesheetSource.php](../../src/Service/Report/AttendanceTimesheetSource.php) | Truy vấn theo lô |
| [templates/Reports/attendance_timesheet.php](../../templates/Reports/attendance_timesheet.php) | Trang bảng công |
| [templates/element/Reports/AttendanceTimesheet/filters.php](../../templates/element/Reports/AttendanceTimesheet/filters.php) | Bộ lọc |
| [templates/element/Reports/AttendanceTimesheet/legend.php](../../templates/element/Reports/AttendanceTimesheet/legend.php) | Tra cứu ký hiệu |
| [tests/Support/TimesheetFixture.php](../../tests/Support/TimesheetFixture.php) | Nguồn SQLite cô lập |
| [tests/TestCase/Controller/AttendanceTimesheetTest.php](../../tests/TestCase/Controller/AttendanceTimesheetTest.php) | Tích hợp HTTP và Excel |
| [tests/TestCase/Service/Report/AttendanceSymbolResolverTest.php](../../tests/TestCase/Service/Report/AttendanceSymbolResolverTest.php) | Kiểm tra điều kiện nhận diện |
| [tests/TestCase/Service/Report/AttendanceSymbolTest.php](../../tests/TestCase/Service/Report/AttendanceSymbolTest.php) | Kiểm tra toàn bộ chú giải |
| [tests/smoke/attendance-timesheet.php](../../tests/smoke/attendance-timesheet.php) | Đo tải độc lập |
| [webroot/css/reports/attendance-timesheet.css](../../webroot/css/reports/attendance-timesheet.css) | Bố cục, cột ghim và responsive |
| [webroot/js/modules/reports/attendance-timesheet.js](../../webroot/js/modules/reports/attendance-timesheet.js) | Tương tác, tải dữ liệu và xuất |
| [docs/testing/attendance-timesheet-report.md](../../docs/testing/attendance-timesheet-report.md) | Bằng chứng kiểm thử và kế hoạch UAT |

## File sửa

- `composer.json`, `composer.lock` thêm PhpSpreadsheet và khóa phiên bản.
- `config/api.php`, `config/menu.php`, `config/routes.php` đăng ký lỗi API, menu và trang báo cáo.
- `src/Policy/AttendancesTablePolicy.php` thêm quyền xem và xuất độc lập với CRUD.
- `docs/prompts/prompt-phase-hrm-v2.md`, `docs/handover/project-status.md`, `docs/handover/development-roadmap.md`, `docs/development/hrm-menu-structure.md`, `docs/migration/migration-progress.md` ghi nhận phạm vi và trạng thái RP.

Thay đổi có sẵn trong config/app.php và config/.env.example nằm ngoài RP.
