# Tiến độ chuyển đổi HRM V2

## 29/12/2026 · Payroll Phase 10 — Final Review · Not ready

Nền `981774d`. [Review](../payroll/phase-10.md) · [UAT và benchmark](../payroll/phase-10-uat.md) · [Vấn đề chờ duyệt](../payroll/phase-10-findings.md). Đã hoàn tất review và kiểm thử cô lập. Ghi nhận 1 P0, 4 P1, 3 P2 và 1 P3. PHPUnit 643 test / 7.835 assertion, 34 màn hình Chrome với API mô phỏng. Chờ phê duyệt xử lý và đối chiếu môi trường đích.

## 28/12/2026 · Payroll Phase 09 — Báo cáo, Excel và phiếu lương · IMPLEMENTED / UAT_PENDING

Nền `ffd57ef`. [Phase 09](../payroll/phase-09.md) bổ sung năm báo cáo, XLSX và phiếu lương HR. [Hướng dẫn vận hành](../payroll/operations.md). 09A–D đạt 13 test / 146 assertion, regression lương 157 test / 1.799 assertion, toàn bộ 643 test / 7.835 assertion. SQLite cô lập, Chrome giả lập 6/6. Chờ đăng ký quyền thủ công, kiểm tra metadata, quy ước mẫu và UAT trên bản sao được duyệt.

## 28/12/2026 · Payroll Phase 08 — Duyệt, khóa và lịch sử · IMPLEMENTED / UAT_PENDING

Nền `b0273bc`. [Phase 08](../payroll/phase-08.md) gồm 08A chuyển trạng thái, 08B đối soát, khóa nhân viên và audit, 08C jqxGrid, quyền và xử lý hàng loạt. PHPUnit 630 test / 7.689 assertion. MariaDB cô lập kiểm tra cạnh tranh ghi. Chrome với API mô phỏng đạt. Chờ phê duyệt DDL, gán quyền và nghiệm thu. Khóa theo bảng lương nhân viên.

## 28/12/2026 · Payroll Phase 07 — Sản lượng, quỹ nhóm và thưởng · IMPLEMENTED / UAT_PENDING

Nền `f732133`. [Phase 07](../payroll/phase-07.md) gồm 07A cấu hình và sản lượng, 07B phân tích, 07C phân bổ hai quỹ và 07D thưởng, tích hợp công thức lương tháng và chính sách Phase 06. PHPUnit 620 test / 7.551 assertion, SQLite cô lập và Chrome với API giả lập 6/6. Chờ áp dụng thủ công SQL quyền, đối soát quy tắc thưởng, nguồn độc lập và UAT. C07_Operation chưa xác minh bảng đích.

## 28/12/2026 · Payroll Phase 06 — Bảo hiểm, thuế TNCN và khấu trừ · IMPLEMENTED / UAT_PENDING

Nền `feb586d`. [Phase 06](../payroll/phase-06.md) bổ sung bốn CRUD jqxGrid, chính sách theo hiệu lực, xác nhận hồ sơ và kỳ, tính bảo hiểm, thuế, khấu trừ và thực lĩnh. PHPUnit 606 test / 7.382 assertion. MariaDB cô lập và Chrome với API mô phỏng đạt. Chờ áp dụng thủ công SQL, gán quyền và xác nhận nghiệp vụ với HR.

## 27/12/2026 · Payroll Phase 05 — Bảng lương nhân viên · IMPLEMENTED / UAT_PENDING

Nền `e66376a`. [Hồ sơ Phase 05](../payroll/phase-05.md) ghi nhận preview, tính và tính lại từng nhân viên, lưu ba bảng, jqxGrid và phân quyền theo đơn vị. PHPUnit 592 test / 7.243 assertion. Chrome với API mô phỏng đạt. MariaDB cô lập xác nhận hai lượt ghi đồng thời chỉ tạo một bảng lương. [SQL quyền](../../data/payroll_monthly_permissions.sql) và [snapshot tùy chọn](../../data/payroll_detail_snapshot_optional.sql) chờ duyệt. Chờ UAT, xác nhận trạng thái nháp, phân bổ giữa kỳ và nguồn kỳ trước.

## 27/12/2026 · Payroll Phase 04 — Kiểm tra dữ liệu đầu vào lương · IMPLEMENTED / UAT_PENDING

Nền `09cfda1`. [Hồ sơ Phase 04](../payroll/phase-04.md) ghi nhận năm provider, context theo kỳ, kiểm tra biến bắt buộc, jqxGrid và xuất Excel. PHPUnit 578 test / 7.124 assertion, Chrome với API giả lập đạt. Trang đầu dùng 11 truy vấn cho 2 và 50 nhân viên sau khởi tạo. [SQL 4 mã quyền](../../data/payroll_context_permissions.sql) chờ duyệt. Chờ UAT MySQL, xác nhận phân bổ công và chuyển nhóm trước bước tính lương.

## 26/12/2026 · Payroll Phase 03 — Phần tử và công thức lương động · IMPLEMENTED / UAT_PENDING

Nền `3bd666c`. [Hồ sơ Phase 03](../payroll/phase-03.md) ghi nhận registry, parser, BCMath, kiểm tra dependency, màn hình jqxGrid và chạy thử bằng giá trị mẫu. PHPUnit 567 test / 6.935 assertion, Chrome với Axios giả lập đạt. [SQL 6 mã quyền](../../data/payroll_formula_permissions.sql) chờ duyệt. Chờ UAT MySQL, xác nhận enum, quy tắc làm tròn và ánh xạ dữ liệu. Chưa tính lương tháng.

## 26/12/2026 · Payroll Phase 02 — Phụ cấp nhân viên · IMPLEMENTED / UAT_PENDING

Nền `661bb42`. [Hồ sơ Phase 02](../payroll/phase-02.md) ghi nhận hai CRUD jqxGrid, chống chồng lấn phụ cấp thường xuyên, xác nhận khoản bất thường trùng, xuất Excel theo quyền và PayrollAllowanceResolver. PHPUnit 512 test / 6.775 assertion, Chrome 2/2 với Axios giả lập. [SQL 12 mã quyền](../../data/payroll_employee_allowance_permissions.sql) chờ duyệt. Chờ UAT MySQL và quy tắc nguồn phụ cấp, khoản âm, khóa kỳ.

## 26/12/2026 · Payroll Phase 01 — Thiết lập lương nhân viên · IMPLEMENTED / UAT_PENDING

Nền `c328212`. [Hồ sơ Phase 01](../payroll/phase-01.md) ghi nhận bốn CRUD jqxGrid độc lập, phân quyền theo bộ phận, xuất Excel, lịch sử công tác và PayrollSalaryResolver. PHPUnit 507 test / 6.646 assertion, Chrome 4/4 với Axios giả lập. [SQL 23 mã quyền](../../data/payroll_employee_setup_permissions.sql) chờ duyệt. Chờ UAT MySQL, xác nhận phạm vi, tỷ lệ bảo hiểm và quy tắc khóa kỳ. Thuật toán tính lương chờ đặc tả.

## 26/12/2026 · Payroll Phase 00 — Database và kiến trúc · COMPLETED

Người dùng xác nhận hoàn thành thủ công [Phase 00](../payroll/phase-00.md). Metadata chỉ đọc trên MariaDB 10.4.27 local `hrm` khớp 17 bảng, 426 cột, 66 index, 19 cột tiền DECIMAL(20,4) nullable và hai index trên work_histories. Đã chốt lưu tiền dạng số. Cấu hình sau đó trỏ tới `hrm_test` ngoài local, chưa truy cập.

## 25/12/2026 · Công nghỉ hưởng lương · IMPLEMENTED / UAT_PENDING

Nền `660b052`. [Quy tắc Addition và đối soát](../requirements/attendance-formulas.md). Tính riêng công nghỉ theo giờ ca, tỷ lệ từng loại và phạm vi thời gian hợp lệ. Duty dùng công gốc đã gồm công nghỉ, Subtraction giữ nguyên. Fixture SQLite tháng 12/2026 đạt 7 công ở preview và lưu, giữ 8 giờ phép năm, 112 giờ thiếu chấm công, 2 giờ OT và điều chỉnh trực +1. PHPUnit 497 bài/6.490 xác nhận. Không có DDL. Datasource ứng dụng ngoài local, chờ đối chiếu kỳ thật trên môi trường được duyệt.

## 25/12/2026 · Công thức chấm công · IMPLEMENTED / UAT_PENDING

Nền `121e776`. [Hướng dẫn và kết quả kiểm chứng](../requirements/attendance-formulas.md). Parser hỗ trợ điều kiện và hàm số, có hướng dẫn và tính thử cho sáu trường. Công ngày giới hạn ở Addition, InOut, một ca đủ log, giữ công gốc cho ngày ngoại lệ. Phép năm giữ số học. Bộ test SQLite và API đạt 490 bài/6.272 xác nhận, Chrome với Axios mô phỏng và XLSX 100 nhân viên đạt. Workday trùng baseline, Attendance chỉ đổi hai thông báo lỗi hàm không hỗ trợ. MySQL local chỉ đọc, chờ duyệt [SQL cấu hình](../../data/attendance_paid_work_day_formula.sql) và [đề xuất lưu kết quả chi tiết](../../data/attendance_paid_work_day_trace.sql) trước khi bật công thức. Chờ UAT MySQL và chính sách nhiều ca, phép hưởng lương, công tối thiểu.

## 23/12/2026 · Payroll phase 01 — Danh mục lương

Nền `8158fd6`. [Hồ sơ từng màn hình](../requirements/payroll-catalogs.md) ghi đủ chín mốc triển khai tuần tự và test. MySQL local xác nhận cả chín bảng và ORM chỉ đọc. Danh mục có transaction/khóa ghi riêng, dùng lại jqxGrid/Common, kiểm tra tham chiếu và audit theo schema. PHPUnit 11 bài/454 xác nhận riêng Payroll và toàn dự án 433 bài/6.029 xác nhận. Chrome chín trang, hai modal 390px, PHP lint, JS syntax và smoke Workday/Attendance/bảng công đạt. Không chạy DDL hay seed quyền, chưa có payroll calculation engine. Bước tiếp theo là UAT được duyệt và đặc tả nghiệp vụ tính lương.

## 23/12/2026 · Cấp phép năm lũy kế theo thời gian làm việc

Nền `3675298`. [Công thức AccruedBudget và đối soát](../requirements/leave-budgets.md#cấp-lũy-kế-theo-thời-gian-làm-việc-ngày-23122026). Dùng lại phân đoạn và làm tròn của LeaveBudgetCalculator để xác định hạn mức lũy kế mỗi tháng. PHPUnit 40 bài/272 xác nhận riêng LeaveBudgets và 422 bài/5.575 xác nhận toàn dự án, smoke Workday/Attendance/bảng công đạt. Không phát sinh thay đổi schema, quyền, cờ ghi hoặc công thức lưu trong MySQL. Phân tích lại trên fixture giữ ID 12 tháng và Web/XLSX khớp kết quả mới. Chờ duyệt chính sách thử việc, ngày hiệu lực phương thức công và nghiệm thu dữ liệu thực tế.

## 23/12/2026 · Chuẩn hóa jqxGrid cho báo cáo chấm công

Nền `7e5d21b`. [Chi tiết triển khai và ca kiểm chứng](../development/hrm-reporting-architecture.md#chuẩn-hóa-jqxgrid-ngày-23122026). Đã chuyển năm báo cáo cột cố định, giờ vào/ra và bảng chấm công theo thứ tự. Thêm adapter trình bày và CSS phạm vi báo cáo, giữ Common, hợp đồng API và tổng hợp backend. PHPUnit đạt 408 bài/5.507 xác nhận, smoke Workday/Attendance/bảng công đạt, PHP lint, PHPCS, Node syntax và kiểm thử Chrome với dữ liệu mô phỏng đạt. Không phát sinh DDL hay thay đổi quyền. Chờ UAT và đối soát trên MySQL được phép.

## 22/12/2026 · Chuẩn hóa UI quỹ phép năm

Nền `8a70a66`. Danh sách dùng GridCommon/GridLayout, modal 12 tháng jqxGrid và date picker chuẩn. [Hợp đồng API và kiểm thử](../requirements/leave-budgets.md#chuẩn-hóa-jqxgrid-ngày-22122026). Chỉ thêm projection grid cho get-list, giữ nghiệp vụ và quyền. PHP lint 6 tệp, PHPCS, Node syntax, integration 9 bài/161 xác nhận, toàn suite 408 bài/5.507 xác nhận. Chrome headless với API mô phỏng đạt gồm viewport 390px. Chờ UAT phiên thực tế.

## 22/12/2026 · Phân tích quỹ phép năm

Nền `ca0d01c`. [Hồ sơ module](../requirements/leave-budgets.md). Đã kiểm tra SELECT/SHOW trên MySQL local `hrm`, hai bảng phép đúng DDL tham chiếu. Không cần DDL trên đích hiện tại. [SQL đăng ký quyền](../../data/leave_budgets_permissions.sql) chưa chạy. Cờ ghi mặc định false. 17 bài calculator, 8 bài integration, 170 xác nhận. Toàn dự án 407 bài, 5.473 xác nhận, smoke Workday/Attendance/bảng chấm công đạt. Chrome kiểm tra UI với API mô phỏng, cả dừng sau lô 100. Cần source C# và hai DDL gốc để đối chiếu quy tắc làm tròn, công thức và nghiệm thu MySQL ghi. Dữ liệu chấm công đang hoạt động được giữ nguyên.

## 22/12/2026 · Báo cáo tăng ca, nghỉ phép, trực và ra trực

Nền `57366a6` cùng báo cáo thiếu chấm công chưa commit. [Hồ sơ năm phase và số đo](../reports/attendance-reports.md). Không thay đổi engine, schema hay cấu hình. SQL bổ sung danh mục sáu mã quyền chưa chạy, cần sao lưu và duyệt theo môi trường.

PHP 8.2.0, PHPUnit 10.5.66, SQLite trong bộ nhớ đạt 382 bài và 5.303 xác nhận. Riêng ba báo cáo đạt 12 bài, 255 xác nhận. Smoke Workday và Attendance chế độ v2 cùng bảng chấm công 100 nhân viên đạt. Đã đọc lại cả ba workbook, thử ba giao diện với Chrome headless và API mô phỏng. Chưa chạy trên MySQL hoặc đối chiếu phiên đăng nhập HR thực tế.

## 21/12/2026 · Báo cáo thiếu chấm công

Nền `57366a6`. [Nghiệp vụ, tệp bàn giao và 26 tình huống](../business/attendance-missing-logs-report.md). Tách phần tra lịch sử của báo cáo trễ/sớm sang WorkdayReportAssignments để dùng chung. Không thay đổi thuật toán chấm công, trực, nghỉ phép, tăng ca, cấu hình hoặc schema. SQL chỉ đăng ký hai mã quyền và chưa chạy. Chờ duyệt, sao lưu theo môi trường, kiểm tra MySQL và nghiệm thu HR.

- PHP 8.2.0, PHPUnit 10.5.66, SQLite trong bộ nhớ. Toàn bộ 370 bài, 5.048 xác nhận đạt. Riêng báo cáo 10 bài, 143 xác nhận. Smoke `workday-v1-parity.php v2`, `attendance-v1-parity.php v2` và `attendance-timesheet.php 100` đạt. Chưa đối chiếu trực tiếp bản V1 hoặc Starter độc lập trong phiên này.
- Kiểm tra cú pháp 15 tệp PHP và JS bằng Node tích hợp VS Code đạt. PHP_CodeSniffer không có lỗi, còn sáu cảnh báo độ dài dòng có trước trong config/api.php và config/routes.php. Chrome headless dùng template thật và API mô phỏng đạt. Đo 4.991 dòng qua ba lô SQLite, trang cuối 41 dòng, tổng và phiên bản khớp dữ liệu xuất.

## 21/12/2026 · Báo cáo đi trễ, về sớm

Nền `1ce5730`. [Hướng dẫn, mapping, quy tắc NULL và ca thử](../business/attendance-late-early-report.md). Trang `/reports/attendance-late-early` chỉ đọc. Giữ nguyên hai báo cáo hiện có, phân tích ngày công, tính công, trực và schema. SQL thêm hai mã quyền chưa chạy. Chờ phê duyệt và sao lưu theo môi trường.

- PHP 8.2.0, PHPUnit 10.5.66, SQLite trong bộ nhớ. `php -d date.timezone=Asia/Ho_Chi_Minh vendor/bin/phpunit --do-not-cache-result` đạt 360 bài, 4.905 xác nhận. Riêng báo cáo 8 bài, 206 xác nhận. Kiểm tra cả hai sheet qua IOFactory và chạy các endpoint trên kết nối query_only. Smoke Workday và Attendance chế độ v2 và `php tests/smoke/attendance-timesheet.php 100` thành công. Chưa có checkout V1 và Starter riêng trong thư mục cha để đối chiếu lại.
- `php -l` đạt 11 tệp. PHP_CodeSniffer không có lỗi, còn sáu cảnh báo độ dài dòng có trước trong config/api.php và config/routes.php. Node tích hợp VS Code kiểm tra cú pháp JS đạt. Chrome headless với template và jqxWidgets thật, API mô phỏng đạt kiểm tra mặc định, qua đêm, thoát HTML, màu cảnh báo, ẩn hiện cột, lọc, đổi căn cứ, phân trang, sắp xếp, khóa xuất khi đổi lọc, làm mới và trống.
- Đo riêng 100 nhân viên × 31 ngày trong SQLite, PHP CLI, mỗi dòng 5,25 phút trễ và 4,75 phút sớm. Trang 3 sau khi có metadata mất 109 ms / 10 MiB, 15 SELECT khi sắp theo mã và 18 SELECT khi sắp theo tổng phút. Tạo tệp hai sheet gồm truy vấn và ghi XLSX mất 4.781 ms / 112 MiB, 15 SELECT. Cần kiểm tra lại trên bản sao MySQL được duyệt và phiên đăng nhập HR.

## 21/12/2026 · Báo cáo giờ vào/ra

Nền `a6395c4`. [Nguồn dữ liệu, quyền, hướng dẫn và ca thử](../business/attendance-in-out-report.md). Đã triển khai báo cáo chỉ đọc ở `/reports/attendance-in-out`. Không thay đổi WorkdayAnalysisService, AttendanceCalculationService, Duty Engine, báo cáo bảng chấm công hoặc schema. SQL danh mục quyền chưa chạy. Cần sao lưu và phê duyệt trước khi áp dụng theo môi trường.

- PHP 8.2.0 và PHPUnit 10.5.66 trên SQLite bộ nhớ. `php -d date.timezone=Asia/Ho_Chi_Minh vendor/bin/phpunit --do-not-cache-result` đạt 352 bài, 4.699 xác nhận. Riêng báo cáo đạt 8 bài, 166 xác nhận. Đã thử API và cả hai tệp trên kết nối query_only. Không dùng dữ liệu nhân viên thật.
- `php -l` đạt 12 tệp. PHP_CodeSniffer không còn lỗi, sáu cảnh báo độ dài dòng có sẵn tại config/api.php và config/routes.php. Node tích hợp VS Code chạy --check thành công. Chrome headless dùng template PHP và jqxWidgets thật với API mô phỏng, đạt kiểm tra ngày mặc định, lọc cây, đổi trang, sắp xếp, làm mới, thoát HTML, 0, qua đêm và khóa xuất khi thay bộ lọc.
- Đo riêng bằng 100 nhân viên × 31 Workday tạo trong SQLite, PHP CLI 512 MiB. Web 128 ms và 10 MiB, 18 SELECT gồm truy vấn metadata lần đầu. Truy vấn và ghi XLSX dọc 5.097 ms và 80 MiB, ngang 2.610 ms và 74 MiB, mỗi lượt 15 SELECT sau khi có metadata. Không ngoại suy sang MySQL.
- Smoke `workday-v1-parity.php v2`, `attendance-v1-parity.php v2` và `attendance-timesheet.php 100` thành công. Không có checkout V1 và Starter riêng để đối chiếu lại. Chưa chạy thử tải MySQL, kiểm thử trình duyệt với phiên đăng nhập thật hoặc nghiệm thu HR.

## 20/12/2026 · Xác nhận trực theo lịch, thống kê và báo cáo

Nền `57a72a1`. Đã triển khai [luồng, hướng dẫn migration và ca nghiệm thu](../business/duty-verification-reporting.md). Giữ phương án B, đưa điều kiện kiểm tra log vào chính sách. Bổ sung JSON cho từng lượt vì danh sách ID ghép không lưu mã và căn cứ lịch sử. Dùng chung đầu đọc cho bảng công, báo cáo và Excel. Giữ RT và công mục tiêu, không thay đổi cờ hệ thống. Sửa thêm điều kiện hiển thị form quy tắc khi chưa có cột trực trực tiếp.

- PHP 8.2.0, PHPUnit 10.5.66, SQLite trong bộ nhớ. `php vendor/bin/phpunit --do-not-cache-result` và khi chỉ định `-d date.timezone=Asia/Ho_Chi_Minh` đều đạt 344 bài, 4.533 xác nhận. `php -l` đạt 29 tệp. Node 24.22.3 tích hợp trong VS Code chạy `--check` đạt ba tệp. Chrome headless thử form render từ template với jqxWidgets, TreeDropdownSingle và FormCommon, đã kiểm tra mở, bỏ chọn, bind giá trị 0, reset và mở lại. Chưa thử toàn bộ phiên đăng nhập và thao tác lưu trên trình duyệt.
- Smoke `workday-v1-parity.php v2` và `attendance-v1-parity.php v2` chạy thành công. Không có checkout V1 hoặc Starter riêng ở thư mục cha để so lại. `php tests/smoke/attendance-timesheet.php 100` dùng 21 truy vấn dữ liệu, Web 167 ms / 20 MiB, XLSX gồm truy vấn 953 ms / 48 MiB trong lần đo. Không dùng số đo này để dự đoán tải thực.
- MySQL local chỉ SELECT và SHOW sau khi xác minh đích. Có cấu trúc phương án B, bảy loại hoạt động, một quy tắc trực trực tiếp đang dùng được về mặt cấu trúc. Chưa có hai cột mới. Không chạy DDL, sửa dữ liệu hoặc tính lại kỳ. Cần kiểm thử nâng cấp, ràng buộc CHECK, phục hồi và ghi đồng thời trên bản sao đã duyệt. Chưa có cờ khóa kỳ riêng trong schema. Chưa nghiệm thu production.
- Danh sách 39 tệp dưới đây gồm cả bản tham chiếu cục bộ do Git bỏ qua. Không đưa dump vào Git.

| Thư mục | Tệp |
| --- | --- |
| `data` | `duty_attendance_verification.sql` |
| `data/reference` | `hrm.sql` |
| `docs/architecture` | `duty-calculation-guide.md` |
| `docs/business` | `attendance-timesheet-report.md`, `duty-verification-reporting.md` |
| `docs/handover` | `project-status.md` |
| `docs/migration` | `migration-progress.md` |
| `src/Controller` | `AttendancesController.php`, `DutyCreditRulesController.php`, `DutyPoliciesController.php`, `ReportsController.php` |
| `src/Model/Entity` | `DutyPolicy.php` |
| `src/Model/Table` | `DutyPoliciesTable.php`, `DutyTypesTable.php`, `EmployeeDutiesTable.php` |
| `src/Service` | `AttendanceCalculationService.php`, `DutyAdjustmentService.php`, `DutyCreditEngine.php`, `DutyEvidenceService.php`, `DutySnapshot.php` |
| `src/Service/Report` | `AttendanceSymbolResolver.php`, `AttendanceTimesheetExcelExporter.php`, `AttendanceTimesheetReportService.php`, `AttendanceTimesheetSource.php` |
| `templates/DutyPolicies` | `index.php` |
| `templates/element/Attendances` | `detail.php` |
| `templates/element/DutyCreditRules` | `form.php` |
| `templates/element/DutyPolicies` | `form.php` |
| `templates/element/DutyTypes` | `form.php` |
| `templates/element/Reports/AttendanceTimesheet` | `legend.php` |
| `tests/Support` | `AttendanceFixture.php`, `WorkdayFixture.php` |
| `tests/TestCase/Controller` | `AttendanceTimesheetTest.php`, `AttendancesTest.php`, `DutyManagementTest.php` |
| `tests/TestCase/Service` | `DirectDutyCreditTest.php` |
| `webroot/js/modules` | `attendances.js`, `duty-policies.js` |
| `webroot/js/modules/reports` | `attendance-timesheet.js` |

## 19/12/2026 · Công thực hiện trực theo phương án B

Nền `e3a9c62`, PHP 8.2.0, SQLite trong bộ nhớ. Luồng cũ dừng khi thiếu đơn ra trực. Nay tính theo ngày bắt đầu của lượt đã duyệt và xác nhận, tra phiên bản theo chính sách, loại ngày và tổ hợp buổi. Giữ quy tắc ra trực. Lưu hai nguồn, kể cả điều chỉnh 0, trong transaction bảng công. [Hướng dẫn](../architecture/duty-calculation-guide.md) và [kiến trúc](../architecture/attendance-reporting-architecture.md).

PHPUnit đạt 336 bài với 4.414 xác nhận. [Kiểm thử trực](../../tests/TestCase/Service/DirectDutyCreditTest.php) bao gồm ngày nghỉ có và thiếu log, sáng, chiều, ghép lượt, đổi mức, lễ, ca qua ngày, trực cả ngày và đêm, chồng ra trực, OT, đổi trạng thái khi đang tính, bảo vệ thay kỳ, tính lại, API chi tiết và đọc lại XLSX. Kiểm thử Controller bao gồm quyền, từ chối tổ hợp sai và bảo vệ phiên bản đã áp dụng. Smoke Workday và Attendance chế độ V2 thành công. Báo cáo 100 nhân viên dùng 20 truy vấn dữ liệu, Web 122 ms và 20 MiB, XLSX gồm truy vấn 436 ms và 48 MiB trong lần đo này.

MySQL local chỉ đọc. Giữ [SELECT trước nâng cấp](../../data/duty_credit_check_20261213.sql). [SELECT sau nâng cấp](../../data/duty_direct_check_20261213.sql) đã thử trên fixture. [SQL mở rộng](../../data/duty_direct_credit.sql) chưa chạy. Còn kiểm chứng DDL và ghi đồng thời trên bản sao MySQL đã duyệt, thử form trên trình duyệt, duyệt mức công và mã hiển thị. Chưa đối chiếu lại runtime V1 hoặc tính lại kỳ thật.

## 19/12/2026 · OvertimeTypes và giờ tăng ca

Nền `0bb5dec`. Dùng lại schema, ID loại và giờ OT đã lưu. [Quy tắc và hướng dẫn](../architecture/overtime-calculation-guide.md). Sửa lỗi tái hiện trên fixture có hai Workday trùng thời điểm khiến một đơn được phân bổ hai lần. Giữ cách khớp DATETIME, dùng dòng khớp đầu tiên. Không sửa Workday, công hưởng, phép, Duty hay dữ liệu lịch sử. MySQL local chỉ đọc. Chưa chạy seed quyền. PHPUnit đạt 328 test, 4.229 xác nhận. Smoke Workday và Attendance chế độ V2 thành công, chưa đối chiếu lại runtime V1. Còn nghiệm thu ghi đồng thời trên MySQL và cấu hình quyền từng môi trường.

## 18/12/2026 · AttendanceLogs

Nền `1fc8a67`. Dùng lại `attendance_logs`. Nhập bổ sung qua ORM theo lô 500 dòng. [Hướng dẫn và giới hạn](../architecture/attendance-log-sync-guide.md). Giữ nguyên Workday, Attendance và báo cáo. PHPUnit 322 test, 4.137 assertions. Smoke V2 Workday và Attendance chạy thành công. Chưa so sánh lại với runtime V1. Đã kiểm tra metadata và số liệu tổng hợp MySQL local chỉ đọc. Không triển khai migration, seed hoặc lịch chạy. SQL Server thật và kiểm thử đồng thời trên MySQL còn mở.

## 18/12/2026 · Rà soát nguồn công chính thức

Nền `7e688e8`. Đối soát đơn bằng `duty_rest_id` khi thống kê ngày ra trực. Không có migration hoặc cập nhật dữ liệu cũ. [Kiểm thử trước và sau](../testing/attendance-timesheet-report.md) · [Ranh giới tính công và báo cáo](../architecture/attendance-reporting-architecture.md). Chưa triển khai Payroll hoặc quy tắc mới.

## 18/12/2026 · Xác nhận trực đêm · IMPLEMENTED / UAT_PENDING

Nền `9607532`. Dùng lịch và đơn Approved đúng liên kết để xác nhận trực đêm, tách khỏi điều chỉnh công ngày sau. Giữ công thức legacy, điều kiện ghi và bảo vệ thay thế kỳ. Không cần migration hay cập nhật dữ liệu cũ. [Đối chiếu trên SQLite và MySQL local chỉ đọc](../testing/attendance-timesheet-report.md).

## 18/12/2026 · RP · Ký hiệu ngày nghỉ · IMPLEMENTED / UAT_PENDING

Nền 8f15013. Sửa luồng hiển thị ngày nghỉ và cảnh báo chưa đồng bộ trên báo cáo. Không cần migration. Không ghi dữ liệu dùng chung, không chạy lại Workday hoặc Attendance. [Kiểm thử và đối chiếu](../testing/attendance-timesheet-report.md).

## 17/12/2026 · RP.1–RP.7 · IMPLEMENTED / UAT_PENDING

Nền a439a7a. Thêm báo cáo theo kỳ và XLSX. Đối chiếu MySQL local chỉ đọc, kiểm thử ghi bằng fixture SQLite tách biệt. Không đổi schema, thuật toán Workday/Attendance, feature flag hay dữ liệu nguồn. Hai mã quyền chưa áp dụng. Xem [hồ sơ RP](../testing/attendance-timesheet-report.md) và [điều kiện nhận diện từng ký hiệu](../business/attendance-symbol-mapping.md).

## Attendance Enhancement · 16/12/2026 · `d4749d5` và working tree

Đã triển khai Pregnancies, Maternities, BusinessTrips và Holidays. [Báo cáo AE.1–AE.7](attendance-inputs-review.md) ghi schema, điều kiện tính công, phân quyền và kiểm thử. Snapshot đã có trong lần kiểm tra này. PHPUnit đạt 270 test với 3.397 assertions, gồm 8 test riêng và Workday preview trên SQLite. Bốn màn hình đã kiểm bằng Chrome với API mô phỏng. Chưa áp dụng danh mục 17 quyền, ghi MySQL hay UAT tài khoản thật. Chưa có cơ chế khóa kỳ chung. Không thay đổi thuật toán tính công hoặc mở Phase 17.

## Bổ sung Lịch sử công tác ngày 16/12/2026

Trên nền `4f24b8a`, đã thêm [WorkHistories](../requirements/work-histories.md) và tab hồ sơ. Giữ nguyên nguồn phương thức công từ AttGrades và cách đọc lịch sử của Workday, Attendance và Duty. SQLite đạt 8 test riêng, hồi quy 262 test với schema tạm. MySQL local chỉ kiểm metadata và truy vấn đọc. Chưa cấp quyền, chưa nghiệm thu ghi InnoDB hoặc chốt quy trình hồi tố. Phase 17 vẫn chờ đặc tả.

## Mốc phân tích ban đầu

Cập nhật ngày 04/12/2026 (Asia/Bangkok). Mốc phân tích là HRM cũ `a762abf`, Starter `v1.0.0` tại `92db10f` và baseline phân tích HRM V2 `6141418`. Phase 6 bàn giao Employees trên kiến trúc tái sử dụng database `hrm`. Các phase tiếp theo dùng thứ tự được giao trong Phase 4.4.

## Trạng thái phase

| Phase | Trạng thái | Bằng chứng hoặc điều kiện tiếp tục |
| --- | --- | --- |
| 0 — Repository và baseline | PASS trong phạm vi khảo sát | Đã xác nhận ba đường dẫn, tag, lock, 149 file baseline cùng nội dung trong phạm vi so sánh và CLI PHP 8.2.12. |
| 1 — Phân tích source | Đã bàn giao tài liệu, chờ review | 82 mục module, 113 template màn hình, 77 Table, 27 Service và 3 Command. Có mapping UI/quyền, đặc tả theo module và ca hồi quy. Schema thật, runtime và thiết bị ở trạng thái NOT TESTED. |
| 2 — HRM Foundation | Đã bàn giao, chờ review | Đã cập nhật nhận diện, Dev profile và tài liệu menu/lookup/config nghiệp vụ. PHPUnit ngoại tuyến và smoke HTTP trên cổng 8081 đạt. DB thật và walkthrough Apache/trình duyệt chưa nghiệm thu. [Review Phase 2](phase-02-foundation-review.md) |
| 3 — Schema và dữ liệu | Đăng nhập được người dùng xác nhận. Kiểm runtime còn mở | Người dùng đã đăng nhập V2 với `hrm`. Host chưa được Codex xác nhận local nên metadata/quyền live vẫn BLOCKED. Phase 3 chưa COMPLETED. [Tổng kết](phase-03-acceptance-summary.md) |
| 4.1 — Ethnics Reference CRUD | Giao diện và tổ chức màn hình đã được người dùng nghiệm thu | Dùng Ethnics làm mẫu chính thức. Kết quả ghi trên DB test ở mốc review vẫn giữ riêng. [Reference CRUD](../development/hrm-crud-reference.md) |
| 4.2 — Master Data Batch 1 | READY_FOR_MANUAL_ACCEPTANCE | Chín màn hình, API, quyền, lookup và các ca test ngoại tuyến đã sẵn sàng. Catalog quyền và CRUD MySQL/MariaDB chờ kiểm trên môi trường đã xác nhận. [Review Phase 4.2](phase-04-02-master-data-review.md) |
| 4.3 — Master Data Batch 2 | READY_FOR_MANUAL_ACCEPTANCE | Tám màn hình, PHPUnit 143 test, 1.354 assertion và Chrome với API mô phỏng PASS. Quyền/schema live BLOCKED, ghi trên datasource độc lập NOT_TESTED. [Báo cáo Phase 4.3](phase-04-03-master-data-review.md) |
| 4.4 — Additional Master Data & Dependency Completion | READY_FOR_MANUAL_ACCEPTANCE | 18 màn hình hiện có, 0 CRUD mới, lookup chỉ đọc và hồi quy 158 test, 1.411 assertion. Runtime và hai cấp còn mở. [Báo cáo 4.4](phase-04-04-master-data-review.md) |
| 5 — Organization Management | READY_FOR_MANUAL_ACCEPTANCE | OrgStructures, Companies/Locations lookup và Common tree đã bàn giao. PHPUnit 163 test, 1.498 assertion và Chrome fixture PASS. [Review](phase-05-organization-review.md) |
| 6 — Employee Management | READY_FOR_MANUAL_ACCEPTANCE | 116 cột đối chiếu, 109 trường trong 8 tab. PHPUnit 167 test, 1.579 assertion và Chrome fixture PASS. Runtime và địa chỉ hai cấp còn mở. [Báo cáo](phase-06-employee-review.md) |
| 6.10 — Employee Management Refinement & Business Review | READY_FOR_MANUAL_ACCEPTANCE | Danh sách, hồ sơ và cây đã qua fixture Chrome. PHPUnit 169 test, 1.611 assertion. Workflow WorkHistories `NEEDS_BUSINESS_CONFIRMATION`. [Báo cáo](phase-06-10-employee-refinement-review.md) |
| 7 — Employee Documents & Professional Records | READY_FOR_MANUAL_ACCEPTANCE | Bốn trang nghiệp vụ, lookup chung và danh mục cần thiết. PHPUnit 175 test và 1.714 assertion. Chrome fixture PASS. Runtime, catalog quyền và file chờ xác minh. [Báo cáo](phase-07-employee-documents-review.md) |
| 7.7 — Rewards & Disciplines | READY_FOR_MANUAL_ACCEPTANCE | Hai màn hình có modal, lookup, ngày và tệp quyết định. PHPUnit 180 test, 1.831 assertion và Chrome fixture PASS. Runtime, quyền và storage V1 chờ kiểm. [Báo cáo](phase-07-07-rewards-disciplines-review.md) |
| 8 — Contract Management | READY_FOR_MANUAL_ACCEPTANCE | Contracts và AppendixContracts, ngạch/bậc và lịch sử công tác qua lookup. PHPUnit 184 test, 1.938 assertion, Chrome fixture PASS. Tiền tệ chờ xác minh nguồn, runtime/MySQL chờ nghiệm thu. [Báo cáo](phase-08-contract-management-review.md) |
| 8.9 — Contract Refinement & Currency Integration | COMPLETED theo xác nhận người dùng | CRUD tiền tệ, dropdown theo từng khoản và form ba tab. Xác nhận này không làm thay đổi trạng thái kiểm bảng/quyền runtime, mapping GUID/ID và chính sách mặc định. [Báo cáo](phase-08-09-contract-refinement-review.md) |
| 9 — Employee Records Review & Attendance Readiness | READY_FOR_PHASE_10 | Rà 29 module, phụ thuộc và toàn vẹn dữ liệu. PHPUnit 187 test, 2.009 assertion. Readiness áp dụng cấu hình và kiểm thử ngoại tuyến. [Báo cáo Phase 9](phase-09-employee-records-review.md) |
| 10 — Attendance Configuration | COMPLETED theo xác nhận người dùng | AttGradeTypes, Shifts, AttGrades và LeaveTypes. PHPUnit 192 test, 2.150 assertion và sáu ca Chrome PASS. Runtime, quyền và khóa MySQL giữ trạng thái kiểm riêng. [Báo cáo](phase-10-attendance-configuration-review.md) |
| 11 — Roster Management | READY_FOR_MANUAL_ACCEPTANCE | Rosters và OrgRosters. PHPUnit 197 test, 2.302 assertion, 23 ca resolver PHP V1 và Chrome mô phỏng PASS. Quyền, schema và ghi thử MySQL runtime chờ nghiệm thu. [Báo cáo](phase-11-roster-management-review.md) |
| 11.9 — OrgRosters UI Refinement | COMPLETED theo xác nhận người dùng | Sửa tọa độ và vòng đời popup cây trong Modal. Chrome ngoại tuyến và PHPUnit hồi quy đạt. [Báo cáo](phase-11-09-org-roster-ui-refinement.md) |
| 12 — Leave & Overtime | COMPLETED theo xác nhận người dùng | Hai màn hình độc lập. PHPUnit 201 test, 2.454 assertion và Chrome ngoại tuyến PASS. Kiểm runtime theo dõi riêng. [Báo cáo](phase-12-leave-overtime-review.md) |
| 13 — Duty | READY_FOR_MANUAL_ACCEPTANCE | Sáu màn hình và lịch tháng. PHPUnit 207 test, 2.591 assertion. Chrome ngoại tuyến PASS. Quyền, schema và ghi thử runtime theo dõi riêng. [Báo cáo](phase-13-duty-management-review.md) |
| 14 — Workday Analysis | Workday READY_FOR_MANUAL_ACCEPTANCE, ingress BLOCKED | 214 PHPUnit, 2.690 assertions, 25/25 golden PHP V1/V2 và 34 kiểm tra Chrome. SQL Server, runtime MySQL và readiness Phase 15 còn mở. [Báo cáo](phase-14-workday-analysis-review.md) · [Checkpoints](phase-14-checkpoints.md) |
| 15 — Attendance Calculation | READY_FOR_MANUAL_ACCEPTANCE | 222 PHPUnit, 2.790 assertions, 25/25 ca PHP V1/V2 ISO và 40 kiểm tra Chrome. Kiểm khóa MySQL, cutover và policy Manual/replace tiếp tục chờ. Chưa READY_FOR_PHASE_16. [Review](phase-15-attendance-calculation-review.md) · [Checkpoints](phase-15-checkpoints.md) |
| 15.11 — Deep Algorithm Review | READY_FOR_MANUAL_ACCEPTANCE | 227/2.810 PHPUnit, 25/25 Workday, 25/25 Attendance ISO. Hai ca stale Employee được sửa. Ghi runtime BLOCKED, Phase 16 đầy đủ chờ MySQL/SQL Server và quyết định Manual. [Audit](phase-15-11-deep-algorithm-review.md) |

## Phase 4 — Ethnics

### Phase 6 — Employee Management

- Checkpoint 1 PASS. Working tree sạch ở `9f28ebe`, hồi quy baseline 163 test, 1.498 assertion. Đối chiếu 116 cột, 109 trường và 8 tab. V1 list/view dùng cờ xóa đúng 0, trạng thái là chuỗi. Địa chỉ hai cấp vẫn BLOCKED. Schema runtime và quyền catalog chờ endpoint đã xác minh. [Mapping](employee-field-mapping.md)
- Checkpoint 2 PASS ngoại tuyến. Backend Employees, quyền, API chuẩn, validation, projection, phân trang và fixture SQLite độc lập. Ca Employees đạt 3 test, 65 assertion trước khi thêm UI.
- Checkpoint 3 PASS ngoại tuyến. Danh sách jqxGrid, phân trang server, bộ lọc cây nhiều đơn vị và menu qua route/Chrome fixture.
- Checkpoint 4 và 5 PASS ngoại tuyến. Full-page profile dùng chung, tám tab và 109 trường theo DDL/form V1. Chrome fixture qua thêm, sửa và mở tab lỗi.
- Checkpoint 6 PASS ngoại tuyến cho validator, cấp cha và ID lịch sử. Cơ chế race của hai nhóm địa chỉ được kiểm bằng fixture frontend ở nghiệm thu. Hai cấp còn BLOCKED.
- Checkpoint 7 PASS ngoại tuyến cho audit chuỗi, đổi từng field, trùng mã, rollback validation và xóa mềm. Trạng thái bám mã chuỗi của V1, không suy ra chuyển trạng thái.
- Checkpoint 8 PASS ngoại tuyến cho liên kết Users–Employees. Employees khai báo hasOne Users và giữ employee_id, mật khẩu và quyền của tài khoản. Gán/gỡ chưa có quy trình duyệt.
- Checkpoint 9 READY_FOR_MANUAL_ACCEPTANCE. PHPUnit cuối 167 test, 1.579 assertion, Chrome fixture PASS. Quyền/schema live BLOCKED, MariaDB CRUD và cạnh tranh NOT_TESTED. Dừng ở Phase 6. [Báo cáo](phase-06-employee-review.md) · [Readiness Phase 7](phase-07-readiness-review.md)

### Phase 6.10 — Employee Management Refinement & Business Review

- Checkpoint 1 đã chỉnh danh sách theo feedback. Cột thao tác ghim trái theo V1. Bộ lọc dùng hàng Bootstrap như Ethnics và ngày dùng JqxCommon. Trạng thái lấy giá trị chuỗi hiện có qua API options có quyền xem Employees. Chờ chạy kiểm thử tích hợp ở checkpoint 5.
- Checkpoint 2 đã tinh chỉnh nhận diện hồ sơ, tám tab, placeholder và điều hướng lỗi. 16 trường ngày dùng JqxCommon, giữ `NULL` và giữ giờ đã lưu khi đổi ngày. Add/Edit dùng chung full-page form. Chờ chạy fixture ở checkpoint 5.
- Checkpoint 3 đã bật three-state của jqxTree cho bộ lọc, thêm thao tác chọn/bỏ chọn toàn bộ và giữ API nhận ID đầu nhánh. Profile và OrgStructures tiếp tục dùng single. Chờ chạy fixture trình duyệt ở checkpoint 5.
- Checkpoint 4 đã đối chiếu 31 cột, các consumer và quy tắc chọn bản ghi lịch sử. Vòng đời và quyền ghi lịch sử `NEEDS_BUSINESS_CONFIRMATION`. Đã bổ sung ca SQLite chống thay đổi WorkHistories khi sửa hồ sơ và bộ ca đối chiếu cho Attendance/Duty. [Nghiệp vụ](../business/work-history-management.md)
- Checkpoint 5 `READY_FOR_MANUAL_ACCEPTANCE`. Toàn bộ PHPUnit ngoại tuyến PASS với 169 test, 1.611 assertion. Chrome PASS cho bốn kích thước danh sách, Add/Edit/View và cây single trong modal OrgStructures. Runtime HRM và quy trình ghi trên MySQL/MariaDB chờ nghiệm thu. [Báo cáo và ca nghiệm thu](phase-06-10-employee-refinement-review.md)

### Phase 7 — Employee Documents & Professional Records

- Checkpoint 1 đã đối chiếu bốn Controller, Service, Policy, form và DDL tham chiếu V1. Cả bốn module có màn hình. Banks và DocumentRequests dùng lookup, Graduations dùng danh mục hiện có. Đã thêm điểm tra cứu nhân viên có giới hạn và kiểm quyền theo module sử dụng. Working tree bắt đầu sạch tại `f7c9720`. Người dùng xác nhận Employees tạm ổn sau Phase 6.10.
- Checkpoint 2 đã thêm trang và modal Trình độ chuyên môn. Ca SQLite qua bắt buộc Employee, Graduation, mã lặp, audit chuỗi, `is_deleted = NULL` và xóa mềm.
- Checkpoint 3 đã thêm trang và modal Chứng chỉ. Ca SQLite qua cờ hành nghề `0`, ngày nhuận, giờ đã lưu, hết hạn nullable và từ chối ngày hết hạn trước ngày cấp. Chrome đang được kiểm chung ở checkpoint 7.
- Checkpoint 4 đã thêm trang và modal Tài khoản ngân hàng. Ca SQLite qua giữ số 0 đầu, che cả số ngắn ở grid, quyền chi tiết, 422 khi nhập số tài khoản kiểu JSON number, rollback khi chọn bank không tồn tại.
- Checkpoint 5 đã thêm trang và modal Yêu cầu giấy tờ. Ca SQLite qua default chưa nộp, lọc `0/NULL`, đổi `0 ↔ 1` theo quyền sửa, từ chối giá trị ngoài hợp đồng và xóa mềm.
- Checkpoint 6 đã nối lookup nhân viên dùng chung, Graduations, Banks và DocumentRequests. Có mục menu riêng theo quyền V1. Các field hiện hành trong Employees giữ theo hồ sơ đã nghiệm thu. Cập nhật catalog quyền tham chiếu và patch Phase 7 cho môi trường có mã thiếu. [Dependencies](module-dependencies.md#cập-nhật-phase-7)
- Checkpoint 7 `READY_FOR_MANUAL_ACCEPTANCE`. PHPUnit ngoại tuyến PASS 175 test, 1.714 assertion. Chrome fixture PASS cho bốn màn hình, thêm kiểm tra modal ngân hàng trên màn hẹp và Common Tree Dropdown. Runtime và MySQL/MariaDB `NOT_TESTED`. Ghi backlog Phase 16 và điều kiện bắt đầu Phase 8. [Báo cáo và hướng dẫn nghiệm thu](phase-07-employee-documents-review.md) · [Readiness Phase 8](phase-08-readiness-review.md)

### Phase 7.7 — Employee Rewards & Disciplines Management

- Checkpoint 1 đã đối chiếu Controller, Table/Entity, form, lookup, attachment service và DDL V1. Cả hai dùng `is_deleted = 0`, audit chuỗi, unique mã xuyên bản ghi đã xóa, số quyết định trùng được và giá trị `DECIMAL(18,2)`. Loại vi phạm và loại kỷ luật là hai danh mục độc lập. Tiếp tục chuyển hai module từ Phase 9 sang Phase 7.7.
- Checkpoint 2 đã triển khai Rewards, modal và API trên bảng `rewards`. Ca SQLite qua bắt buộc và kiểm liên kết, `DECIMAL(18,2)` dạng chuỗi, ngày nullable, audit, mã trùng với hàng đã xóa và rollback tệp thay thế. Chrome chờ checkpoint 4.
- Checkpoint 3 đã triển khai Disciplines, lookup nhân viên/người ký và hai danh mục độc lập. Ca SQLite qua bind lịch sử, giá trị `0.00`, kiểm khoảng ngày, quyền, tải và gỡ tệp. Chrome chờ checkpoint 4.
- Checkpoint 4 `READY_FOR_MANUAL_ACCEPTANCE`. PHPUnit ngoại tuyến PASS 180 test, 1.831 assertion. Chrome PASS cho Rewards, Disciplines và hồi quy bốn màn hình Phase 7 cùng cây dùng chung. Quyền live, tệp thật, MySQL/MariaDB và Payroll chờ phase hoặc môi trường phù hợp. [Báo cáo và hướng dẫn](phase-07-07-rewards-disciplines-review.md)

### Phase 8 — Contract Management

- Checkpoint 1 đã đối chiếu hợp đồng/phụ lục, quyền, form, DDL và các lookup theo cha. V1 có CRUD Contracts và AppendixContracts. SalaryRanks và SalaryRankDetails chỉ có Table/Entity và lookup. Tiền hợp đồng giữ VARCHAR, hệ số cá nhân DECIMAL(12,4). Snapshot thiếu bảng Currencies. Phạm vi tập trung vào hai màn hình nghiệp vụ và nguồn lương/công tác chỉ đọc. [Field mapping](contract-field-mapping.md)
- Checkpoint 2 đã thêm Table/Entity chỉ đọc cho ngạch và bậc, tái sử dụng OptionService và giữ lookup bậc theo ngạch. Nguồn WorkHistories dùng projection theo Employee, phục vụ gắn bản ghi hiện có. Các tình huống lookup đã được đưa vào bộ tích hợp.
- Checkpoint 3 có Controller, Table, Entity, Policy và rule dùng chung. API whitelist field, xử lý PUT một phần, audit, soft delete, trùng số và liên kết lịch sử.
- Checkpoint 4 có danh sách riêng, grid có cột thao tác ghim, phân trang phía server và bộ lọc V1. Bộ lọc tổ chức/cấp dưới là `NOT_APPLICABLE` cho danh sách hợp đồng dựa trên source.
- Checkpoint 5 có form toàn trang Add/Edit/View, ngày rỗng, tiền dạng chuỗi, bậc theo ngạch và báo lỗi tại trường. Tiền tệ hiển thị ID lịch sử.
- Checkpoint 6 có phụ lục theo hợp đồng, popup, Policy riêng, giao dịch, khóa cha và kiểm ràng buộc khi xóa hoặc đổi nhân viên.
- Checkpoint 7 ghi nhận quy tắc số, ngày và trạng thái, lịch sử công tác chỉ đọc và đầu vào Payroll. [Nghiệp vụ](../business/contract-management.md) · [Nguồn Payroll](../business/payroll-source-data.md)
- Checkpoint 8 `READY_FOR_MANUAL_ACCEPTANCE`. Toàn bộ PHPUnit ngoại tuyến PASS với 184 test và 1.938 assertion. Chrome PASS cho sáu ca Phase 8 và fixture cây dùng chung. Runtime, quyền thật và khóa ghi MySQL/MariaDB còn `NOT_TESTED`. Đã bàn giao điều kiện Phase 9/10. [Báo cáo và checklist](phase-08-contract-management-review.md) · [Readiness 9/10](phase-09-readiness-review.md)

### Phase 8.9 — Contract Management Refinement & Currency Integration

- Checkpoint 1. Đã đối chiếu C03_Currency và 27 tham chiếu tiền tệ kiểu INT UNSIGNED trong snapshot. C03 dùng GUID và chỉ chứa DDL. Đích hiệu lực dùng driver MySQL và database hrm với host ngoài loopback, nên chưa kết nối. DDL MySQL, preflight chỉ đọc, seed cấp ID trên ngưỡng lịch sử và patch quyền đã chuẩn bị. [C03](../../data/reference/C03_Currency.sql) · [DDL](../../data/currencies.sql) · [Preflight](../../data/currencies_preflight.sql)
- Checkpoint 2. Đã có module CRUD tiền tệ, ghi audit, chặn xóa hoặc đổi mã khi còn tham chiếu và cấu hình quyền. Quy tắc một tiền tệ mặc định đã được chuẩn bị với cờ cấu hình mặc định tắt để chờ xác nhận. Lookup nhận quyền từ consumer.
- Checkpoint 3. Hợp đồng/phụ lục hỗ trợ chọn độc lập 11 ID tiền tệ mỗi form, chỉ cập nhật trường gửi, giữ ID lịch sử, có cảnh báo khi thiếu đối chiếu hoặc thiếu bảng. Tham chiếu mới được kiểm tra trong giao dịch.
- Checkpoint 4. Bổ sung padding, chuẩn ba tab theo mode và chia lương/phụ cấp thành ba nhóm. Phụ lục tải khi mở tab, chỉ đọc trên trang xem. Dữ liệu chưa lưu được giữ khi đổi tab.
- Checkpoint 5. Toàn bộ PHPUnit ngoại tuyến PASS 187 test và 2.009 assertion. Tám ca Chrome với API mô phỏng và Common Tree Dropdown PASS. DDL, seed và patch đã chuẩn bị. Dừng ở `READY_FOR_MANUAL_ACCEPTANCE`, còn quyền thật, ghi/khóa MySQL, xác minh ID lịch sử và quy tắc một tiền tệ mặc định. [Báo cáo và checklist](phase-08-09-contract-refinement-review.md)

### Phase 9 — Employee Records Review & Attendance Readiness

- Checkpoint 1. Đối chiếu inventory, source và baseline sạch ở `b23f982`. Xác minh 29 module có luồng nghiệp vụ, trong đó 28 màn hình riêng và một detail. Rewards/Disciplines đã triển khai ở Phase 7.7. Phase 8.9 hoàn thành theo xác nhận người dùng, DB runtime vẫn cần kiểm. [Review](phase-09-employee-records-review.md)
- Checkpoint 2. Đối chiếu lifecycle và WorkHistories theo mốc đầu ngày, cuối kỳ và ngày trực. Viết truy vấn kiểm toàn vẹn chỉ xuất số lượng. Driver và DB cấu hình đích đã kiểm, host ngoài loopback nên chưa truy cập DB. Kiểm logic tổng hợp trên SQLite giả lập đạt. [Dependencies](attendance-dependencies.md) · [SQL](../../data/phase_09_integrity.sql)
- Checkpoint 3. Kiểm kê Controller/ORM/Policy/UI, nguồn, lệnh phân tích ngày công và lệnh tính bảng công. Chốt Phase 10–15 theo phụ thuộc. Writer nguồn log và scheduler chưa xác minh. [Inventory](attendance-module-inventory.md) · [Kế hoạch](attendance-migration-plan.md)
- Checkpoint 4. Định nghĩa fixture, phương pháp so hai bước và điều kiện chặn mở ghi. Các hành vi còn phải xác nhận gồm WorkHistory đồng giờ, chạy lại header chỉnh tay và khóa Workday. Golden chưa được thu. [Regression](../testing/attendance-regression-plan.md)
- Checkpoint 5. Toàn bộ PHPUnit ngoại tuyến PASS 187 test, 2.009 assertion. Fixture cây và truy vấn audit giả lập đạt. Bàn giao Shifts, AttGradeTypes và AttGrades cho Phase 10. Phase 10 vẫn `NOT_STARTED`. [Readiness](phase-10-readiness-review.md)

### Phase 10 — Attendance Configuration

- Checkpoint 1. Baseline `dfdcc81`, working tree sạch, Phase 9 sẵn sàng cho cấu hình ngoại tuyến. Snapshot xác nhận AttGradeTypes, Shifts và AttGrades audit actor chuỗi, cờ xóa 0/NULL và index thường. LeaveTypes dùng audit INT UNSIGNED và cờ xóa 0. Triển khai LeaveTypes theo phạm vi đã giao trên schema/consumer hiện có. Holidays chưa có luồng quản trị nguồn. Các tham chiếu và đơn vị cấu hình được ghi trong [field mapping](attendance-configuration-field-mapping.md).
- Checkpoint 2. AttGradeTypes có API/Policy, popup theo nhóm cấu hình, giới hạn mốc kỳ, enum, tra cứu ca/loại phép, giữ ID lịch sử và chặn xóa nếu có AttGrades hiệu lực.
- Checkpoint 3. Shifts có popup theo nhóm giờ. Native time giữ giây và ngày DATETIME lịch sử khi sửa. Các cặp optional, qua ngày, cùng giờ và các ràng buộc xóa V1 đã kiểm ngoại tuyến.
- Checkpoint 4. AttGrades có Employee Lookup, kiểu phương thức và DATETIME hiệu lực. Chống trùng chính xác theo Employee/thời điểm, giữ các ID đã lưu và không gán vào WorkHistories.
- Checkpoint 5. LeaveTypes có CRUD được yêu cầu, cờ mặc định 0, audit ID số, precision và chặn xóa theo tham chiếu hiệu lực. Holidays giữ phạm vi đọc, chưa có màn hình nguồn.
- Checkpoint 6. Đăng ký OptionService cho shifts/leave_types/att_grade_types và giữ use case cũ của Employee Profile, WorkHistories. OvertimeTypes là lookup của Phase 12, ShiftOvertimes chờ nghiệp vụ. Patch 16 mã chuẩn bị sẵn, bốn mã LeaveTypes chưa có trong snapshot.
- Checkpoint 7. PHPUnit ngoại tuyến PASS 192 test, 2.150 assertion. Sáu ca Chrome với API mô phỏng PASS. Phase 10 `READY_FOR_MANUAL_ACCEPTANCE`. Runtime, cạnh tranh MySQL và tác động khi tính lại còn chờ kiểm. Phase 11 vẫn `NOT_STARTED`. [Báo cáo](phase-10-attendance-configuration-review.md) · [Readiness 11](phase-11-readiness-review.md)

### Phase 11 — Roster Management

- Checkpoint 1 PASS. Baseline `66c24d0` sạch, đối chiếu 20 cột `rosters` và 25 cột `org_rosters`, enum, hai mốc hiệu lực và tám quyền. Cả hai form dùng Modal và nhóm ca đặt theo thứ. V1 lọc chính xác một đơn vị và chọn ca theo đúng ID WorkHistory. [Mapping](roster-field-mapping.md)
- Checkpoint 2 PASS. API lịch cá nhân theo quyền CRUD, kiểm enum và khoảng thời gian, mã trùng và ca tham chiếu. PUT giữ ô không gửi và audit lịch sử. Ca tích hợp dùng SQLite trong bộ nhớ.
- Checkpoint 3. Màn hình lịch cá nhân đã có grid, lọc nhân viên/loại và Modal bảy ô ca. Menu theo `rosters.view`. Nghiệm thu trình duyệt ở Checkpoint 7.
- Checkpoint 4. Màn hình lịch đơn vị đã có grid, cây chọn đơn và Modal hai tuần. API lọc đúng ID, kiểm một đơn vị/thời điểm và giữ 14 ô độc lập. Hai module qua kiểm tích hợp với 5 test và 152 assertion.
- Checkpoint 5 PASS. Fixture chạy 23 tình huống trên bộ chọn PHP V1, gồm Off/Switch/Daily, hai biên thời gian, điều chuyển, kỳ ISO giao năm, trùng mốc lịch sử và ca qua tháng. [Quy tắc](../business/roster-resolution-rules.md) · [Hiệu lực](../business/roster-effective-dates.md)
- Checkpoint 6. Dùng Employee Lookup, OptionService, OrgStructureHierarchyService và các control chuẩn. Bổ sung đọc nhãn ca lưu trữ theo lô. Điều kiện mở Phase 12 được ghi riêng. [Readiness 12](phase-12-readiness-review.md)
- Checkpoint 7 PASS ngoại tuyến. PHPUnit 197 test, 2.302 assertion. Hai màn hình đạt bốn lượt Chrome với API mô phỏng, fixture Common Tree PASS. Phase 11 sẵn sàng nghiệm thu thủ công. Runtime MySQL và việc tính lại kỳ đã qua giữ `NOT_TESTED`. [Báo cáo](phase-11-roster-management-review.md)

### Phase 12 — Leave & Overtime Management

- Checkpoint 1. Xác minh baseline sạch `5ac22da`, 23 cột `leave_days`, 31 cột `overtimes`, tám mã quyền và hai liên kết người duyệt tới Employees. V1 lọc `date_start` hoặc `work_date` theo module. Bốn loại OT là bốn ID thuộc danh mục. Giao diện V1 dùng quyền CRUD và không có workflow duyệt riêng.
- Checkpoint 2 PASS. LeaveDays kiểm ngày, loại nghỉ và người duyệt, giữ trường vắng khi PUT và xóa mềm có audit.
- Checkpoint 3. LeaveDays có grid độc lập, bộ lọc theo V1 và Modal. Dùng Employee Lookup và LeaveTypes. Lượt Chrome ở checkpoint nghiệm thu.
- Checkpoint 4 PASS. Overtimes kiểm bốn cặp giờ/loại, DATETIME qua ngày và liên kết ca cũ. Bộ API của cả hai module qua 4 test và 145 assertion trên SQLite trong bộ nhớ.
- Checkpoint 5. Overtimes có grid lọc theo ca và loại bất kỳ trong bốn ô, cùng Modal dùng DateTime và số giờ DECIMAL. Lượt Chrome ở checkpoint nghiệm thu.
- Checkpoint 6. Employee Lookup kiểm quyền của từng consumer và hai người duyệt dùng Employees. Catalog OT là lookup chỉ đọc, các trường duyệt ghi qua quyền CRUD V1. Đã ghi mapping cho Workday, Attendance và rủi ro kỳ cũ. [Consumer](../business/leave-overtime-attendance-dependencies.md)
- Checkpoint 7 PASS. PHPUnit 201 test, 2.454 assertion. Bốn lượt Chrome trên hai màn hình với API mô phỏng và hai fixture Common Tree đạt. Chờ nghiệm thu runtime trên môi trường độc lập. [Báo cáo](phase-12-leave-overtime-review.md) · [Readiness 13](phase-13-readiness-review.md)

### Phase 13 — Duty Management

- Checkpoint 1. Baseline sạch `d1df80f`. Đối chiếu sáu bảng, ba danh mục, hai workflow, lịch tháng chỉ đọc và snapshot duy nhất theo nguồn ra trực. Đã xác minh 29 mã quyền, mô hình `Draft → Pending`, gợi ý D+1, khóa chỉnh sửa và nguồn WorkHistory/AttGrades. Công trực và ghi snapshot vẫn thuộc pipeline Attendance.
- Checkpoint 2. DutyTypes, DutyPolicies và DutyCreditRules có CRUD Modal, kiểm mask, khung giờ, phạm vi, precision, tham chiếu và khôi phục theo khóa vật lý V1.
- Checkpoint 3. EmployeeDuties có grid, Modal, lịch tháng và bốn action theo quyền. Kiểm đơn vị/grade lịch sử và ca đêm theo mask.
- Checkpoint 4. DutyRests suy nhân viên và ngày D+1 từ lịch nguồn. Duyệt trực đêm và sinh Draft thực hiện cùng giao dịch. DutyDailyAdjustments là màn hình chỉ đọc.
- Checkpoint 5. Đã lập mapping WorkHistories/AttGrades, ca và lịch, cờ thống kê độc lập cờ credit, kiểm tránh cộng trùng và đầu vào Payroll gián tiếp. [Dependencies Duty](../business/duty-attendance-dependencies.md) · [Readiness Phase 14](phase-14-readiness-review.md)
- Checkpoint 6 PASS ngoại tuyến. PHPUnit 207 test, 2.591 assertion. Chrome đạt 10 lượt ứng dụng và 2 fixture cây. Phase 13 chờ nghiệm thu runtime, Phase 14 chưa bắt đầu. [Báo cáo](phase-13-duty-management-review.md)

### Phase 5 — Organization Management

- Checkpoint 1 PASS. Working tree sạch ở `80e5a45`, file tạm Phase 4.4 đã được dọn. Baseline 158 test, 1.411 assertion. Companies và Locations có bảng và consumer, CRUD **NOT_APPLICABLE**. OrgStructures dùng adjacency list, quyền toàn danh mục theo V1, cờ 0/NULL, root theo quan hệ NULL/0. Backend giữ các rule đã xác minh, bảo toàn ID và schema.
- Checkpoint 2 PASS. Thêm Companies và Locations vào OptionService theo projection ID/mã/tên, chỉ đọc dòng 0/NULL. Lookup suite đạt 17 test, 67 assertion.
- Checkpoint 3 PASS ngoại tuyến cho hierarchy/CRUD trên SQLite độc lập. Có Table/Entity/Policy/Controller, bảo toàn root lịch sử, kiểm vòng lặp, quan hệ địa chỉ và chặn xóa theo V1. UI và nghiệm thu MySQL còn mở.
- Checkpoint 4 PASS. Màn hình OrgStructures dùng jqxTreeGrid, tìm mã/tên, mở/thu/đánh dấu node và Modal. Chrome với API fixture kiểm thêm cấp con, tải lại cây, dropdown địa chỉ và focus tìm cha trong Modal.
- Checkpoint 5 PASS ngoại tuyến. Hoàn thiện tree options và mở rộng cấp dưới theo scope, Company/Location projection, picker đơn/nhiều và FormCommon binding theo ID thực. PHPUnit 163 test, 1.494 assertion tại checkpoint này.
- Checkpoint 6 READY_FOR_MANUAL_ACCEPTANCE. Hồi quy cuối 163 test, 1.498 assertion, Chrome fixture PASS. Schema/quyền live và kiểm concurrency MySQL còn mở. Dừng sau Phase 5. [Review](phase-05-organization-review.md) · [Readiness Phase 6](phase-06-readiness-review.md)

### Phase 4.4 — Additional Master Data & Dependency Completion

- Checkpoint 1 PASS. Đối chiếu 18 module, diff hiện có và các consumer V1. Countries/Provinces/Districts/Wards phục vụ quan hệ địa chỉ, Nationalities/Banks/DocumentRequests có consumer đọc. Đã xác nhận schema và dependency cần chuẩn bị. PHPUnit baseline 143 test, 1.354 assertion.
- Checkpoint 2 kết thúc với 0 màn hình CRUD bổ sung. V1 dùng những bảng trên qua lookup hoặc association. Companies, Locations và OrgStructures thuộc Phase 5. Cấu hình chấm công và trực thuộc Phase 10 và 13.
- Checkpoint 3 PASS ngoại tuyến. Lookup địa chỉ lọc theo cha và đọc ID lịch sử có kiểm soát. Snapshot xác nhận tỉnh → huyện → xã. Binding hai cấp và mapping cũ/mới ở trạng thái BLOCKED vì thiếu nguồn và quan hệ được xác minh.
- Checkpoint 4 PASS ngoại tuyến. Bổ sung projection chỉ đọc cho quốc tịch, ngân hàng, loại giấy tờ và ngạch/bậc lương. Các API hiện hữu giữ hợp đồng. Hồi quy Core và 18 module đạt 158 test, 1.411 assertion.
- Checkpoint 5 bàn giao ở READY_FOR_MANUAL_ACCEPTANCE. Xác nhận 9 projection với snapshot và smoke JqxCommon trên hai chuỗi địa chỉ fixture. Schema/quyền thật chờ endpoint local và test độc lập. Chốt điều kiện Phase 5 và checklist Phase 6. [Tổng kết](phase-04-master-data-summary.md) · [Readiness 5](phase-05-readiness-review.md) · [Checklist 6](phase-06-dependency-checklist.md)

### Phase 4.3 — Master Data Management Batch 2

- Kiểm tra baseline 122 test, 923 assertion, giữ thay đổi đang có trong `users.js`. Đọc snapshot và đối chiếu CRUD tổ chức, hồ sơ và consumer hợp đồng. Các bước catalog quyền và ghi thật chờ môi trường xác minh.
- Checkpoint 1 (JobTitles, Positions, Regions) đã có code, menu, Policy và lookup gồm bậc lương theo ngạch. PHP lint và parse 3 JS đạt. Hồi quy Core, Ethnics và Batch 1 cùng ca mới đạt 131 test, 1.085 assertion. Catalog quyền, Chrome và MySQL/MariaDB chờ kiểm.
- Checkpoint 2 (RewardTypes, DisciplineTypes, FaultTypes) đã có code, menu và kiểm unique toàn bảng, signed INT và tham chiếu hồ sơ. PHP lint và parse 3 JS mới đạt. Hồi quy ngoại tuyến đạt 138 test, 1.220 assertion. Catalog quyền, Chrome và MySQL/MariaDB chờ kiểm.
- Checkpoint 3 (ContractTypes, AppContractTypes) đã có code, menu, lookup loại kế tiếp, chặn xóa theo hợp đồng/phụ lục và giữ `export_id` chỉ đọc. PHP lint và parse 2 JS mới đạt. Hồi quy toàn bộ ở mốc này đạt 143 test, 1.315 assertion.
- Kết thúc Phase 4.3 với 143 test, 1.354 assertion và Chrome PASS trên tám trang với API mô phỏng. Đã bổ sung đặc tả, mapping, patch quyền chờ duyệt và tổng kết 18 danh mục. Datasource test chưa xác minh. Nghiệm thu runtime và quyết định phạm vi 4.4/5 chờ người dùng. [Tổng kết Phase 4](phase-04-master-data-summary.md) · [Dependencies còn mở](remaining-master-data.md)

### Phase 4.2 — Master Data Management Batch 1

- Khôi phục từ working tree đã có cả chín module và test. Hồi quy theo nhóm đạt 109 test/600 assertion, 115/755 và 122/923. Lần chạy lại sau khôi phục tiếp tục đạt 122/923.
- Smoke Chrome headless đạt ở từng màn hình với Bootstrap/jqxWidgets thật và API mô phỏng, gồm hai lookup, bảo toàn liên kết cũ, lỗi popup, gửi lặp và tải lại grid. PHP lint và JS parse đạt.
- Đã đối chiếu lại dependencies xóa của V1, hoàn thiện đặc tả từng module và chuẩn bị patch đăng ký 36 mã ứng viên còn thiếu. Permission catalog live và DDL/index runtime chưa kiểm. Dừng trước Phase 4.3. [Review](phase-04-02-master-data-review.md)

### Phase 4.1 — Reference CRUD Module

- Đối chiếu V1, DemoCategories, DDL và metadata cache ORM. Dùng bảng `hrm.ethnics` và menu hiện có. Bổ sung giới hạn signed INT cho ID, thứ tự, actor và hoàn thiện popup/refresh. Giữ nguyên schema, dữ liệu, quyền và menu khác.
- Kiểm đúng scope route/Policy, audit, trùng mã, xóa mềm và hồi quy Core. PHPUnit 103 test/447 assertion. Chrome headless dùng asset thật và API fixture để kiểm form, focus, lỗi lưu, gửi lặp, bộ lọc và phân trang.
- **READY_FOR_MANUAL_ACCEPTANCE**. Đối chiếu quyền trên local đã xác nhận, CRUD trên test DB độc lập và nghiệm thu người dùng còn mở. AGENTS/skill chờ công nhận mẫu sau nghiệm thu. [Review](phase-04-01-ethnics-review.md) · [Reference CRUD](../development/hrm-crud-reference.md)

### Kết quả trước Phase 4.1

- Đã trích xuất nghiệp vụ và chuyển Controller, Table, Entity, Policy, giao diện và JS. Menu **Danh mục nhân sự → Dân tộc** dùng `ethnics.view`. Năm action JSON opt-in qua `config/api.php`, các URL dùng DashedRoute hiện có. Seed chỉ đăng ký `ethnics.view/create/edit/delete`. [Đặc tả Ethnics](../requirements/ethnics.md) · [Seed quyền](../../data/ethnics_permissions.sql)
- Code review đối chiếu allowlist, quyền từng action, field/độ dài nguồn, nullable và giá trị 0, thời điểm lọc ngày, audit và soft delete. Edit/delete khóa dòng bằng connection ghi. Rule mã duy nhất xét cả dòng đã xóa. Xung đột 1062 được đối chiếu trên connection ghi sau rollback. Grid render text qua Common và form dùng Common Elements.
- Rà soát giao diện trên Chrome headless, nối hai nhãn ngày với các ô nhập do jqxWidgets tạo. Smoke dùng HTML render từ HTTP test, asset thật và API mô phỏng.
- Snapshot xác minh DDL Ethnics, gồm `uq_ethnics_code`, collation, audit và cờ xóa mềm. Dùng fixture trên DB test đã duyệt để kiểm dải actor, lỗi unique đồng thời và thao tác lưu thật. [DDL nguồn](database-schema-evidence.md#ethnics)

| Kiểm tra Phase 4 | Trạng thái | Kết quả |
| --- | --- | --- |
| Ethnics HTTP và ORM ngoại tuyến | PASS | 27 test, 132 assertion. Kiểm route dưới thư mục con, quyền, CSRF, 400/401/403/404/405/409/422/500, filter ngày và `0`, projection, audit, PUT partial và xóa mềm. Truy vấn và lưu được mô phỏng. |
| Hồi quy V2 ngoại tuyến | PASS | `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result` đạt 94 test và 391 assertion, gồm bộ test DemoCategories/Core. |
| PHP, JS và wiring frontend | PASS | `php -l` cho PHP trong phạm vi, `node --check` cho `ethnics.js` và smoke JS mô phỏng thứ tự khởi tạo datepicker, điều kiện `0`, reset trường native và hai ngày, phản hồi đến muộn, partial PUT và chống lưu lặp. |
| MySQL/MariaDB và concurrency thật | NOT TESTED | DDL nguồn đã xác minh. Script quyền chưa áp dụng. |
| Chrome headless với jqxWidgets và Bootstrap thật | PASS với API mô phỏng | Kiểm tải grid, escape nội dung, nhãn jqx-date, bộ lọc mã `0` và ngày, reset, modal xem chỉ đọc, sửa và partial PUT chống gửi lặp. |
| Walkthrough kết nối MySQL/MariaDB | NOT TESTED | Cần môi trường đã duyệt để kiểm thao tác lưu thật, phân trang và resize với dữ liệu đại diện. |

## Phase 3 — Database Migration

### Phase 3.5 — Database & System Core Compatibility Testing

- Đã review snapshot 6 bảng Core, Auth/Policy/PermissionService, màn hình quản trị và cấu hình hiệu lực. Datasource khai báo `hrm` qua MySQL đơn, host chưa xác nhận local, nên không kết nối. Datasource test chưa xác minh độc lập.
- Đã bổ sung điều kiện bảng và mã quyền cho menu Demo, cập nhật mẫu config về `hrm` và kiểm ngoại tuyến với hash fixture, quyền, session và liên kết Employee. `php -l`, Composer và PHPUnit đạt, 99 test/427 assertion.
- Cần kiểm SELECT trên `hrm` local, integration ghi độc lập và phiên đăng nhập/UI. Chưa có thay đổi DDL hoặc danh sách quyền thiếu đã xác nhận. Dừng trước Phase 4.1. [Review](phase-03-05-compatibility-review.md) · [Điều kiện Ethnics](phase-03-acceptance-summary.md#điều-kiện-bắt-đầu-phase-41--ethnics)

### Phase 3.4 — Existing Database Integration

- Chốt `EXISTING_DATABASE_REUSE`, giữ 78 bảng theo snapshot, dữ liệu và cấu hình nghiệp vụ tại chỗ. Giữ `users.employee_id` cùng các giá trị hiện có. Giữ instance `hrm_v2_dev`, session, CSRF, cache, salt và log riêng. [Quyết định](database-reuse-decision.md)
- Đã nạp cấu hình ngoại tuyến. Datasource MySQL đơn chọn `hrm`, cổng 3306, hostname không phải loopback. Dừng trước kết nối. Chưa kiểm dữ liệu thật, quyền, auth và SQL runtime. [Checklist](database-reuse-checklist.md)
- Hoàn tất review sáu bảng và file Starter. `user_permissions` cần kiểm dải ID, timestamp và bảo toàn grant trước khi ghi. Demo cần chặn khi thiếu bảng/mã. Không phát hiện DDL bắt buộc từ snapshot, danh sách code thiếu cần truy vấn local. Phase 3.5 chờ người dùng review trước khi sửa Core hoặc SQL. [Review Core](system-core-compatibility-review.md)

### Review Fresh Installation trước quyết định reuse

- Xác minh PHP 8.2.12, PDO MySQL, Composer platform requirements, CLI Starter và cấu hình offline `127.0.0.1:3306/hrm_v2_dev`. Binary XAMPP là MariaDB 10.4.32. Tại thời điểm kiểm hệ điều hành chưa quan sát thấy listener cổng DB đã cấu hình.
- Bộ SQL ghi giữ nguyên. Kiểm phân tích tĩnh DDL/seed và bổ sung truy vấn chỉ đọc cho preflight, tổng bảng, mã và số dòng seed, thành viên ADMIN active và bảng Demo. PHPUnit ngoại tuyến đạt 94 test, 398 assertion. [Review cài đặt](phase-03-04-installation-review.md)
- Người vận hành xác nhận XAMPP, quyền, server settings và schema đích trước khi CREATE, rồi dùng Navicat hoặc MySQL CLI. Chỉ ghi READY_FOR_INSTALLATION sau khi preflight đạt. Phase 3.4 chưa COMPLETED. [Hướng dẫn cài](../setup/database-setup.md) · [Checklist](database-validation-checklist.md)

### Cập nhật snapshot `hrm.sql`

- Đối chiếu đủ 77 bảng ORM V1, xác nhận thêm `companies`, còn hai alias `departments` và `currencies` cần review. Snapshot có 78 bảng, gồm sáu bảng Core dùng để so sánh. DDL khởi tạo gồm 6 bảng Starter và 72 bảng nghiệp vụ giữ schema V1. [Inventory](database-table-inventory.md) · [Bằng chứng vật lý](database-schema-evidence.md)
- Đã chuẩn bị schema nghiệp vụ trích DDL và truy vấn verify chỉ đọc. Snapshot schema-only không có dòng seed. Phần Users–Employees, thay đổi kiểu/default, FK/index mới và các đề xuất nghiệp vụ giữ trạng thái NEEDS_APPROVAL. [Review Phase 3](phase-03-database-review.md) · [Checklist](database-validation-checklist.md)
- Kiểm tĩnh đạt cho 72 CREATE TABLE nghiệp vụ, 25 câu SELECT cấp ngoài trong năm file verify và checksum bốn file SQL Starter. PHPUnit ngoại tuyến đạt 94 test và 398 assertion.
- Tại mốc này dừng ở review Phase 3.1–3.3. Khởi tạo DB, nạp schema/seed, đối soát dữ liệu và kiểm MySQL/MariaDB giữ trạng thái NOT TESTED.

### Kết quả trước khi nhận snapshot

- Review A–P có 83 mục, gồm 77 tên ORM V1, Demo, hai schema hạ tầng mẫu và ba alias. DDL có sẵn cho 5 bảng ORM nguồn, 72 bảng thiếu DDL nguồn. Duy trì DDL/seed Starter cho Core, tách mapping Users–Employees và index cần NEEDS_APPROVAL. [Kiểm kê](database-table-inventory.md) · [Mapping](database-schema-mapping.md)
- Bổ sung SQL chỉ đọc kiểm đích, dữ liệu Core và Demo. File tạo schema báo lỗi khi tên đã tồn tại. Kiểm 18 câu SELECT trong bốn file verify, SHA-256 bốn file Starter và test ngoại tuyến 94 test/398 assertion. SQL, nhập, đăng nhập và runtime MySQL/MariaDB NOT_TESTED. [Review Phase 3](phase-03-database-review.md) · [Checklist](database-validation-checklist.md)

### Chuẩn bị ở mốc trước

- Chuẩn bị SQL tạo schema `hrm_v2_dev` và SQL đối soát chỉ đọc theo cơ chế `data/`. DDL và seed sáu bảng Core dùng file Starter hiện có. Kiểm mã quyền theo code và các bảng nối theo PK ghép, index, FK, orphan và override. [Tạo schema](../../data/hrm_v2_dev_create.sql) · [Đối soát Core](../../data/hrm_v2_dev_verify_core.sql)
- Thiếu DDL nguồn của 72 bảng có ORM gồm `user_permissions` và 71 bảng nghiệp vụ. Còn ba alias danh mục cần xác nhận sự tồn tại và tên bảng. Liên kết `users.employee_id` cần DDL `employees` và quyết định xử lý ID/orphan/xóa mềm trước khi soạn DDL đích. Hướng dẫn có danh sách bảng, thứ tự chuẩn bị dữ liệu, tiêu chí đối soát và cách phục hồi. [Hướng dẫn chuyển đổi database](database-migration-guide.md)
- Đã cập nhật thứ tự chuẩn bị DDL và đăng ký quyền Ethnics theo trạng thái Phase 4. Seed quyền Ethnics tách khỏi seed System Core. Nghiệm thu bảng `ethnics` vẫn chờ DDL nguồn. [Bước chuẩn bị Ethnics](database-migration-guide.md#bổ-sung-ethnics-sau-khi-xác-minh-ddl)

| Kiểm tra Phase 3 | Trạng thái | Kết quả |
| --- | --- | --- |
| Đối chiếu DDL và seed | PASS | Kiểm tĩnh 5 bảng có DDL cũ, 6 bảng và 6 FK cascade ở Core đích, 11 mã quyền và 4 gán quyền bảo vệ ADMIN. Bốn file SQL Starter sẵn có có cùng hash với bản tham chiếu. |
| Script mới và danh sách DDL thiếu | PASS | Kiểm tên đích `hrm_v2_dev`, 10 câu `SELECT` trong file đối soát và phạm vi truy vấn. So danh sách 72 bảng thiếu DDL với registry 77 Table và 5 bảng có DDL nguồn. |
| Hồi quy ngoại tuyến | PASS | Rà soát lại sau khi tích hợp Ethnics. `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result` đạt 94 test và 391 assertion. |
| Tạo schema, seed, kiểm FK trên MySQL/MariaDB và chạy lại lô nhập | NOT TESTED | SQL và migration chưa được thực thi. Tại mốc này còn chờ DDL nguồn và dữ liệu thử. |

## Phase 2 — HRM Foundation

- **Review 02/12/2026.** Rà inventory 82 module, mapping 113 template, quyền và dependencies. Giữ các khoảng trống DDL, Workday Manual, WorkHistories, log thiết bị, Contracts/details và lookup phụ thuộc trong tài liệu, không mở thêm nghiệp vụ. [Review Phase 2](phase-02-foundation-review.md)
- **Kết quả hiệu lực lần này.** Cấu hình mẫu và fallback dùng Human Resource Management, HRM, 2.0.0-dev, HRM_V2_SESSION, cache namespace hrm_v2_, App timezone Asia/Ho_Chi_Minh và cổng dev 8081. Cấu hình DB timezone UTC. .env local vẫn có override cũ của name/version/timezone. Kiểm profile mới bằng biến phiên PowerShell theo hướng dẫn. [Cài đặt](../setup/installation.md)
- **Kiểm tra lần này.** 94 test và 398 assertion ngoại tuyến, 9 file PHP qua lint, Composer và tài nguyên Core/Common đối chiếu, 6 mục menu được Router xác nhận. Smoke GET trên cổng 8081 với datasource cách ly đạt login, logo, favicon và 401 JSON. Chưa nghiệm thu MySQL/MariaDB, Apache, đăng nhập thật và browser widget. Dừng ở review Foundation. [Review Phase 2](phase-02-foundation-review.md#kiểm-thử-lần-này)

### Kết quả Foundation đã ghi trước đợt bổ sung

- `config/app.php`, `config/.env.example` và asset trong `webroot/img/` thiết lập tên HRM V2, logo và favicon qua các khóa nhận diện có sẵn. Instance local `hrm_v2_dev` tạo cookie session/CSRF, khóa Auth, prefix cache và tên log riêng. Mốc này dùng App timezone `UTC` trước thay đổi ghi ở trên.
- Đã đổi tên database trong cấu hình local V2 từ tên dùng chung với HRM cũ sang `hrm_v2_dev`. Cấu hình hiệu lực được xác minh bằng nạp mảng cấu hình ngoại tuyến. Các giá trị kết nối khác và cấu hình PHP local được giữ. Database đích cần được chuẩn bị và cấp quyền ở phase được duyệt.
- `config/menu.php` dùng ba nhóm Tổng quan, Mẫu phát triển và Quản trị hệ thống. Link hiện có gồm Dashboard, DemoCategories, Users, Roles và Permissions. Các mục Danh mục HRM, Nhân sự, Chấm công và Tiền lương sẽ được mở theo module và quyền đã nghiệm thu ở các phase sau.
- Đã ghi nhận baseline Starter và kiểm tra routes, ApiErrorMiddleware, Auth, quản trị quyền và DemoCategories. Liên kết Users–Employees mới ở mức phân tích. Cần DDL và chính sách liên kết trước khi bổ sung schema/UI. [Phiên bản Starter](../development/starter-version.md) · [Liên kết Users–Employees](../setup/database-setup.md#liên-kết-usersemployees)

| Kiểm tra Phase 2 | Trạng thái | Kết quả |
| --- | --- | --- |
| Suite Core, Users/Roles/Permissions, DemoCategories và API lỗi | PASS | `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result` đạt 67 test và 259 assertion. Có ca test xác thực, logout POST/CSRF, quyền hữu hiệu, lỗi 401/403/405/409/422/500 và URL dưới thư mục con. |
| Cấu hình và HTTP mô phỏng với nhận diện HRM | PASS | Cấu hình local đọc `hrm_v2_dev`. SVG parse hợp lệ. Login và Dashboard nhận đúng nhận diện dưới `/hrm-v2`. Session mang khóa Starter bị bỏ qua. Menu ẩn mục thiếu quyền, hiện đủ mục hiện có cho ADMIN mô phỏng. |
| Kiểm tra thay đổi | PASS | `php -l` cho `config/app.php` và `config/menu.php`, `git diff --check`, CLI tạo admin ở chế độ `--help`. Diff theo phạm vi Core, routes/API, SQL, tests, skill và dependency không có thay đổi. |
| Apache/XAMPP và trình duyệt | NOT TESTED | HTTP đã thử qua CakePHP IntegrationTestTrait với ORM mô phỏng. Cần kiểm URL cài đặt và asset thực tế sau khi khởi tạo môi trường. |
| Datasource MySQL/MariaDB, tạo schema/seed, đăng nhập và ghi trên DB | NOT TESTED | Phase này cập nhật cấu hình local và giá trị mẫu. Chờ quyền chuẩn bị DB riêng, cấp thông tin kết nối và chạy walkthrough. |

## Phase 1 — Kiểm tra đã chạy và chưa chạy

| Kiểm tra | Trạng thái | Kết quả |
| --- | --- | --- |
| Đọc và đối chiếu source, lock, cấu hình, DDL, routes/menu, ORM và caller | PASS | Bằng chứng theo file, commit và sự khác biệt đã ghi vào tài liệu. Cây source và lịch sử cục bộ xác nhận tên các Command tìm được. |
| Suite ngoại tuyến V2, 02/12/2026 | PASS | `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result`, PHPUnit 10.5.66, PHP 8.2.12, 94 test và 391 assertion. Bootstrap không nạp datasource. Gồm Core, middleware, DemoCategories/Ethnics Validation và ca HTTP mô phỏng. |
| Phạm vi và liên kết tài liệu | PASS | Đối chiếu Git status của cả ba source, tên file đầu ra, liên kết Markdown và danh mục 77 Table với source. |
| Runtime HRM cũ, HTTP trình duyệt, CRUD chấm công và tuyên bố tương đương PHP/C# | NOT TESTED | Test cũ có nhiều skeleton đánh dấu incomplete. Phải kiểm fixture và dữ liệu thử đã được duyệt. |
| Database thật, DDL/seed/migration/import, concurrency DB, hiệu năng và thiết bị | NOT TESTED | Kết quả Phase 1 dựa trên source. DDL nguồn đầy đủ và hệ thống đồng bộ chưa có bằng chứng. |
| `php -l`, `node --check`, smoke JS | Không áp dụng cho thay đổi này | Phase 1 chỉ thay tài liệu. |

## Điều kiện bàn giao

- Trước Phase 3.5, xác minh XAMPP local, datasource `hrm` chỉ đọc, schema thật, mã quyền và account hiện có. Duyệt riêng SQL patch, kiểm thử ghi trên test DB, backup và quyền ghi cùng V1. [Review Core](system-core-compatibility-review.md)
- Trước Phase 6, chốt bộ kết quả chuẩn của hai bước công, công thức/C# hoặc kết quả nghiệp vụ thay thế, WorkHistories và cấu hình trực. Chủ tích hợp cần xác minh nguồn log và quy ước đồng bộ.
- Khi có thêm bằng chứng, cập nhật quyết định, đường dẫn tài liệu, module, phase, kết quả kiểm và việc còn mở ở đây. Yêu cầu áp dụng SQL/migration hoặc chạy tính/đồng bộ được duyệt riêng theo môi trường.

## Bàn giao tài liệu

- [source-analysis.md](source-analysis.md) phân tích Core, module trọng điểm, luồng/thuật toán chấm công, CLI và API danh mục.
- [module-inventory.md](module-inventory.md) thống kê module theo mức độ có mặt trong source và các lớp tích hợp.
- [database-comparison.md](database-comparison.md) đối chiếu DDL, registry ORM và các bước chuyển dữ liệu.
- [module-dependencies.md](module-dependencies.md) trình bày sơ đồ và phụ thuộc triển khai.
- [migration-plan.md](migration-plan.md) chứa thứ tự phase, quyết định, rủi ro và ma trận hồi quy.
- [migration-progress.md](migration-progress.md) ghi tình trạng và bằng chứng nghiệm thu.
- [screen-inventory.md](screen-inventory.md) và [screen-mapping.md](screen-mapping.md) kiểm kê điểm vào, màn hình con, popup và cách chuyển từng trang, gồm danh sách Modal và Full-page.
- [permission-mapping.md](permission-mapping.md) đối chiếu mã quyền action, menu, UI và API. [database-schema-evidence.md](database-schema-evidence.md) ghi DDL vật lý của 78 bảng và đối chiếu quan hệ trong source.
- [Tổng quan nghiệp vụ](../business/business-overview.md) dẫn đến 9 tài liệu chi tiết về tổ chức, nhân viên, hợp đồng, nghỉ, tăng ca, lịch, trực, Workday và Attendance. [Quy chuẩn UI](../development/hrm-ui-standard.md) và [yêu cầu HRM V2](../requirements/hrm-v2.md) quy định cách tổ chức module khi triển khai.
- [Registry 82 đặc tả](module-inventory.md#kiểm-kê-chi-tiết-và-số-lượng) gồm Ethnics đã có và 81 đặc tả thêm trong đợt này. Chi tiết về dependency, input, permission, ca kiểm và bằng chứng nằm trong từng mục.

## Tóm tắt review Phase 1

Số liệu của mốc phân tích source trước khi nhận snapshot. Trạng thái DDL hiện tại nằm ở [cập nhật Phase 3](#cập-nhật-snapshot-hrmsql).

| Chỉ số | Số lượng và cách đếm |
| --- | --- |
| Module | 82 mục gồm 77 nguồn có Table, Dashboard, Options và ba alias chưa xác minh bảng. A 17, B 2, C 24, D 1, E 4, F 0 module riêng, G 4, H 1, I 29. Lịch tháng là một màn hình nhóm F của EmployeeDuties. |
| Màn hình | 113 template, trong đó 43 trang quản lý/đích và 70 template theo action con. Có 44 điểm vào chính nếu tính lịch tháng. Popup, grid con, API và action thiếu template ghi riêng. |
| Source PHP | 48 Controller trực tiếp gồm lớp nền, ba Trait, 77 Table, 77 Entity, 38 Policy, 27 Service và 3 Command. |
| DDL thiếu | DDL của 72/77 bảng ORM, gồm `user_permissions` và 71 bảng nghiệp vụ. Cần xác minh bảng thực đối với alias Departments, Companies, Currencies. DDL mẫu sessions/i18n nằm ngoài registry ORM. |

**Khoảng trống source.** Dashboard scaffold, Contracts/details thiếu template, Users/view thiếu `canView`, lookup bậc/lịch sử thiếu map cha, nguồn ghi WorkHistories/log thiết bị và đường sửa Manual chưa có bằng chứng. Có ORM và lookup cho một số nhóm hỗ trợ, nghiệp vụ tuyển dụng, điều phối Processes và payroll chưa đủ luồng thực thi. [Danh mục trạng thái](module-inventory.md#kiểm-kê-chi-tiết-và-số-lượng)

**Cần chủ nghiệp vụ hoặc DBA xác nhận.** DDL schema-only, liên kết Users–Employees, actor/audit, 0/null soft delete, quyền theo đơn vị và field nhạy cảm, workflow nghỉ/OT, chốt/sửa tay bảng công, tie hiệu lực WorkHistory/roster, công thức và đầu ra PHP/C#, nguồn thiết bị, hai cờ duty và cách xử lý snapshot kỳ khác. [Rủi ro và quyết định](migration-plan.md#rủi-ro-và-quyết-định-cần-xác-nhận)

**Thứ tự đề xuất sau review.** Đối chiếu Foundation/Core và DDL → nghiệm thu Ethnics trên DB test được duyệt → danh mục và tổ chức → Employees/lịch sử và hợp đồng/phụ lục → lịch/đơn/trực → đối chiếu Workdays và Attendance từng bước → tích hợp thiết bị đã xác minh → payroll sau nghiệm thu công. Phase sau cần duyệt theo môi trường trước thao tác SQL, nhập, tính công hoặc đồng bộ.

## Phase 16.1 — Kiểm kê theo source ngày 2026-12-05

**Phase 16.1 COMPLETE — READY_FOR_PHASE_16_2 (offline)**. A–F hoàn thành với inventory source V1/V2, parity, schema, permission, UI/coverage và kế hoạch A–J. Baseline b8b8d43, phát hiện P16-01 ghi Attendance default true khi thiếu key. Các mốc 16.2–16.9 NOT_TESTED. Runtime write BLOCKED, Payroll NEEDS_BUSINESS_CONFIRMATION. Chưa chạy test mới hoặc kết nối database. [Checkpoints](phase-16-checkpoints.md) · [Báo cáo](phase-16-01-system-inventory-review.md) · [16.2 readiness](phase-16-02-readiness-review.md)


## Phase 16.2 — Backend regression ngày 2026-12-05

**COMPLETE — READY_FOR_PHASE_16_3** cho phạm vi có thể thực hiện offline. V2 b8b8d43 cộng patch tối thiểu, sửa P16-01 fail-open khi thiếu cờ ghi Attendance và P16-21 lọc chuỗi "0" ở Roles/Permissions. Baseline 227 tests / 2.810 assertions. Final 238 tests / 2.874 assertions. Golden Workday 25/25, Attendance 25/25 ISO, resolver roster 23/23 mỗi checkout. Cấu hình chỉ được đọc ở probe riêng, không kết nối runtime.

MySQL/MariaDB và SQL Server test chưa được duyệt, Scheduler chưa chạy, Manual/kỳ chốt/one writer vẫn mở. Ghi runtime BLOCKED. 16.3–16.9 NOT_TESTED. Phase 16.10 Project Knowledge Base & AI Handover chờ sau 16.9. Phase 17 Payroll WAITING_FOR_BUSINESS_REQUIREMENTS. [Báo cáo](phase-16-02-backend-regression-review.md) · [Checkpoints](phase-16-checkpoints.md) · [Readiness 16.3](phase-16-03-readiness-review.md)


## Phase 16.3 — Frontend và UI regression ngày 2026-12-05

**COMPLETE — READY_FOR_PHASE_16_4** cho bắt đầu rà soát database integrity theo schema tham chiếu. Chrome render/cô lập với fixture và API mock. Final 60/60 lượt smoke trên 53 template hoạt động, 83/83 assertions tương tác, 12/12 responsive ở 390 px và 3/3 fixture Common. Sửa P16-23 nhãn dropdown dạng text, P16-24 chữ ký renderer và P16-25 vị trí cột Thao tác. Không đổi backend, theme, schema hoặc dữ liệu.

Nghiệm thu browser với session/role thật NOT_TESTED. MySQL/SQL Server test chưa được duyệt. Ingress, Scheduler, manual/closed period và ghi runtime vẫn BLOCKED. Dừng ở Phase 16.3. Phase 16.10 chờ sau 16.9 và Phase 17 Payroll WAITING_FOR_BUSINESS_REQUIREMENTS. [Frontend review](phase-16-03-frontend-ui-regression-review.md) · [Browser evidence](../testing/browser-regression-report.md) · [Readiness 16.4](phase-16-04-readiness-review.md)

## Phase 16.3.1 — SweetAlert2 Dialog Standardization ngày 2026-12-05

**COMPLETE**. SweetAlert2 11.26.25 có sẵn và tiếp tục nạp từ local asset. Chuyển 47/47 native confirm sang Common, gồm 44 xác nhận xóa và 3 xác nhận nghiệp vụ. Không có native alert. Kết quả 69/69 assertions Chrome, 42/42 luồng xóa Node VM và kiểm cú pháp đạt. Giữ PNotify, hợp đồng API, cờ ghi và kết quả Phase 16.3. Dừng ở Phase 16.3.1. Phase 16.4 chờ chỉ định. [Báo cáo](phase-16-03-01-sweetalert2-dialog-standardization.md)

## Phase 16.4 — Database Integrity Audit

**READY_FOR_PHASE_16_5** khi được chỉ định, cho phạm vi permission/security audit. 16.4 A–G hoàn thành phần tĩnh, 77 bảng/1.422 cột trong scope và 240 quan hệ. PHPUnit 238/238, 2.874 assertions. SQL chỉ đọc được chuẩn bị và kiểm bằng SQLite tổng hợp. Runtime metadata, actual data integrity, MySQL/MariaDB integration và SQL Server NOT_TESTED/BLOCKED. Schema/runtime data changes NONE. Không thay đổi source ứng dụng hoặc các write gate. Phase 17 **WAITING_FOR_BUSINESS_REQUIREMENTS**. [Báo cáo](phase-16-04-database-integrity-review.md) · [Readiness](phase-16-05-readiness-review.md).

## Phase 16.5 — Permission & Security Audit

**READY_FOR_PHASE_16_6** khi được chỉ định cho Attendance acceptance ngoại tuyến. 343 actions, 197 permission codes, 265 registered API actions và 49 concrete policies. Hai vấn đề đã sửa ở filter quản trị và CLI diagnostics. PHPUnit 248/248, 2.919 assertions. MySQL, SQL Server, runtime grants, production vhost và advisory sweep toàn phần còn mở. Không đổi schema, runtime data, frontend hoặc guard chấm công. [Security audit](phase-16-05-permission-security-review.md) · [Readiness](phase-16-06-readiness-review.md).

## Phase 16.6 — Attendance Business Acceptance

**PARTIALLY_VERIFIED** về nghiệm thu nghiệp vụ. **READY_FOR_PHASE_16_7** cho performance audit cô lập khi được chỉ định. Workday 25/25, Attendance 32/32 ISO và resolver 23/23 mỗi checkout. 1.065 record observations, 30.470 field comparisons. Còn 2 sai lệch locale V1 đã biết. PHPUnit 248/248, 2.919 assertions. Không thay production source, DB, schema, gates hoặc workflow. MySQL, SQL Server, concurrent writes và manual acceptance còn mở. [Review](phase-16-06-attendance-business-acceptance-review.md) · [Readiness](phase-16-07-readiness-review.md).

## Phase 16.7 — Performance Audit & Optimization

**READY_FOR_PHASE_16_8** cho UAT cô lập khi được chỉ định. OPT-01 group dữ liệu Attendance theo Employee, preview 500 × 31 giảm trung vị 15,81%, 1000 × 31 giảm 18,54%, query count không đổi. 248/248 PHPUnit, 2.919 assertions và exact V1/V2 ISO parity. MySQL, SQL Server, concurrent writer và production SLA vẫn BLOCKED/NOT_TESTED. IDX-01 NEEDS_APPROVAL. Không có schema hoặc runtime data changes. [Review](phase-16-07-performance-audit-review.md) · [Readiness](phase-16-08-readiness-review.md).

## Phase 16.8 — UAT và kiểm chứng luồng nghiệp vụ

**TECHNICAL_UAT_COMPLETE · READY_FOR_MANUAL_UAT · PENDING_USER_ACCEPTANCE.** 39 ca, 34 đã đánh giá, 26 PASS, còn 38 mục checklist chờ người dùng. Toàn bộ 249/249 PHPUnit, 2.945 assertions, 4/4 Chrome fixture. Khớp Workday 25/25 (594 rows), Attendance 25/25 ISO và pipeline 32/32 ISO V1/V2. Thêm một test SQLite từ log → Workdays → Attendances, kiểm preview, guard và giữ bản ghi khi tính lại.

**READY_FOR_PHASE_16_9** để chuẩn bị sau khi được chỉ định. Runtime write, alias MySQL UAT, peer writer, ingress SQL Server, phê duyệt nghiệp vụ và UAT người dùng vẫn mở. Phase 16.9 và 16.10 chưa bắt đầu. Phase 17 **WAITING_FOR_BUSINESS_REQUIREMENTS**. [Review](phase-16-08-user-acceptance-testing-review.md) · [Checklist](../testing/manual-uat-checklist.md) · [Readiness](phase-16-09-readiness-review.md)


## Phase 16.9 — Release Candidate & System Readiness Review

2026-12-06. Baseline main 53665ae và working tree có thay đổi prompt từ người dùng. **RELEASE_REVIEW_COMPLETE**, **RELEASE_CANDIDATE_BLOCKED**, **PRODUCTION_WRITE_NOT_APPROVED**, **READY_FOR_PHASE_16_10**. 249/249 PHPUnit, 2.945 assertions, 13 HTTP renders, 4 Chrome fixtures, parity 25/25 Workday, 25/25 Attendance ISO và 32/32 pipeline ISO. P16-46 sửa quy tắc bỏ qua icon, cần revision bao gồm 15 asset và smoke từ checkout sạch. 38 manual UAT items, MySQL độc lập, grants/vhost, ownership và phê duyệt vẫn mở. Payroll giữ WAITING_FOR_BUSINESS_REQUIREMENTS. [Review](phase-16-09-release-candidate-review.md) · [Gates](release-readiness-matrix.md) · [Final regression](../testing/final-regression-report.md)

## Phase 16.10 — Project Knowledge Base & AI Handover

2026-12-06, baseline 2ffa674. PROJECT_KNOWLEDGE_BASE_COMPLETE · AI_HANDOVER_READY · PHASE_16_DOCUMENTATION_COMPLETE. Kiến trúc, 336 mục kiểm kê Markdown, 64 mục module/luồng, Common, nghiệp vụ, Attendance, ADR và archive index đã bàn giao. Phase 16.9 vẫn RELEASE_CANDIDATE_BLOCKED và PRODUCTION_WRITE_NOT_APPROVED. Phase 17 WAITING_FOR_BUSINESS_REQUIREMENTS. [Handover](../handover/README.md) · [Final Phase 16](phase-16-final-summary.md) · [Payroll readiness](phase-17-readiness-review.md).
