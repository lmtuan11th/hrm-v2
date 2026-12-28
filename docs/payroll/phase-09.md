# Payroll Phase 09 — Báo cáo, Excel và phiếu lương

28/12/2026 · Nền `ffd57ef` · [Roadmap](../handover/development-roadmap.md) · [DDL](HRM_V2_Payroll_Business.sql). Đối chiếu hồ sơ [00](phase-00.md), [01](phase-01.md), [02](phase-02.md), [03](phase-03.md), [04](phase-04.md), [05](phase-05.md), [06](phase-06.md), [07](phase-07.md), [08](phase-08.md), D07_PayrollService, các báo cáo chấm công và metadata MariaDB local Phase 00. Cấu hình hiện trỏ tới máy chủ ngoài local. Chỉ kiểm thử cô lập.

## 09A · Đã triển khai và kiểm thử

`PayrollReportService` dùng truy vấn phạm vi và đọc chi tiết lưu sẵn từ `PayrollResultService`. Mỗi tháng kiểm tra nhân viên, cây đơn vị và lịch sử được gắn với bảng lương. Mặc định Locked. Approved và Draft cần quyền riêng, có cảnh báo dữ liệu chưa khóa. Phạm vi tối đa 12 tháng. Không gọi engine tính hoặc đối soát nguồn hiện tại.

- `/reports/payroll-summary` nhóm theo đơn vị, nhóm lương hoặc nhân viên. Đếm nhân viên distinct, tách tiền tệ, chỉ cộng khoản có ngữ nghĩa được xác nhận. Chi tiết từ dòng tổng hợp cần quyền riêng.
- `/reports/payroll-detail` hiển thị phần tử đã lưu, dùng tên và kiểu lịch sử; thiếu snapshot chỉ dùng mã gốc. Chỉ các khoản có bằng chứng cộng được mới có tổng. Các giá trị chưa xác định để trống.
- Bổ sung metadata `__report` trong JSON snapshot hiện hữu cho các lần lưu mới, gồm ID công thức, kiểu thống kê, đơn vị và tiền tệ khi có nguồn trực tiếp. Không cập nhật dữ liệu lịch sử. Bảng lương cũ dùng bằng chứng Phase 06 khi có. Không thay đổi thuật toán tính.
- SQLite 3 test / 30 assertion. Tiếp tục 09B, 09C và regression 09D.

## 09B · Đã triển khai và kiểm thử

- `/reports/payroll-insurance` lấy căn cứ từng loại từ `__evidence.insurance`, số tiền từ các slot Phase 06. Trạng thái miễn hoặc không tham gia hiển thị “Không áp dụng”. Tổng đóng góp là tổng hai khoản đã lưu của nhân viên và doanh nghiệp. Không tính lại theo tỷ lệ.
- `/reports/payroll-tax` lấy ngày chi trả trong snapshot, tách kỳ thuế khỏi kỳ lương, hiển thị thu nhập, giảm trừ, số người phụ thuộc và thuế đã tính. Không mở trường mã số thuế khi chưa có quyền riêng.
- `/reports/payroll-performance` đọc đầu vào đã lưu và nguồn `__product`, phân biệt phân tích, phân bổ nhóm và thưởng. Mỗi đầu vào xuất hiện một lần. Thưởng tính riêng chỉ đọc khi chọn hình thức Separate, theo kỳ và lịch sử tương ứng của bảng lương được phép xem. Không cộng thưởng nguồn vào lương tháng. Các lần lưu mới bổ sung hệ số, công quy đổi, KPI và kỳ của nhóm trong snapshot. Thiếu dữ liệu lịch sử thì để trống.
- SQLite 5 test / 54 assertion gồm đối chiếu chính sách, kỳ thuế, khoản không áp dụng, chuyển thưởng, tách thưởng riêng và quyền. Tiếp tục 09C.

## 09C · Đã triển khai và kiểm thử

Năm báo cáo dùng chung dữ liệu lọc và tổng hợp với Excel. File XLSX tải trực tiếp, không ghi vào webroot. Header tiếng Việt, kỳ và trạng thái ở đầu tệp, cố định B5, lọc từ hàng 4, tổng cuối tệp. Chuỗi và mã giữ kiểu text, số vượt 15 chữ số giữ dạng chuỗi. Tối đa 180.000 ô, kiểm tra bộ nhớ trước khi tạo workbook. Tách phạm vi khi vượt giới hạn.

`/reports/payroll-payslips` dành cho HR. Danh sách chỉ có thông tin nhận diện. Phiếu xem trước kiểm tra quyền, kỳ, trạng thái, lịch sử, cấu hình mẫu và khả năng nhận diện phần tử đã lưu. In A4 và tải HTML chỉ dành cho bản đã khóa. Không có cơ chế công bố hoặc tự xem.

Kiểm thử 09A–C gồm 8 test / 109 assertion trên SQLite. Đọc lại XLSX 52 dòng qua hai trang. Kiểm tra dữ liệu ẩn ở JSON, HTML in và tải. Chrome headless dùng API giả lập đạt 6/6 màn hình, gồm trạng thái trống của báo cáo kết quả. Chuyển dòng tổng xuống dưới lưới để khắc phục lỗi jqxGrid khi các cột vượt chiều rộng hiển thị. SQL quyền chạy hai lần trên SQLite, mỗi lần giữ 10 mã. Tiếp tục 09D.

## 09D · Mapping và kiểm soát dữ liệu

Cùng một bộ lọc cho jqxGrid và XLSX. Từ tháng, đến tháng, đơn vị và đơn vị con, nhóm lương, nhân viên, tiền tệ, trạng thái. Mỗi trang 50 dòng. Báo cáo truy vấn theo tháng, lô 50 bảng lương. Giới hạn 20.000 dòng nguồn và 350.000 ô động. Tìm nhân viên theo tháng bắt đầu. Chọn lại bộ lọc khi thay đổi kỳ. Phiếu lương dùng một tháng. Các giá trị thiếu hiển thị dấu gạch ngang hoặc ô trống trong Excel.

| Nguồn | Cách đọc |
| --- | --- |
| payrolls | Khóa theo id, employee_id, work_history_id, payroll_month. Trạng thái đúng giá trị Locked, Approved hoặc Draft. Đọc tối đa 30 cặp element/value đã lưu. |
| payroll_details và payroll_detail_items | Tất cả các bước theo nhóm chi tiết và slot. Tên, kiểu, thứ tự lấy từ snapshot. Đối chiếu master và chi tiết. Mã trùng, slot thiếu hoặc giá trị xung đột trả 409. |
| payroll_action_logs | Khi có sự kiện Phase 08, kiểm tra trạng thái và dấu kết quả lưu theo lô. Sai lệch trả 409. Không đối chiếu lại nguồn tính hiện hành. |
| work_histories và danh mục | Đơn vị, chức vụ, nhóm và mẫu theo lịch sử liên kết. Mã, tên nhân viên và nhãn danh mục là thông tin hiện hành. Các bản ghi mất liên kết hoặc ngoài phạm vi lịch sử không hiện. |
| `__report` | Metadata ghi khi lưu mới. Kiểu thống kê và ID công thức từ cấu hình khi tính. Đơn vị và tiền tệ từ biến Registry trực tiếp nếu xác định được. |
| `__evidence` | Nhận diện mã tổng thu nhập, khấu trừ, thực lĩnh từ rules.gross, rules.total, rules.net. Các khoản bảo hiểm, thuế, tạm ứng đọc từ kết quả đã lưu. Kỳ thuế theo payment_date. |
| `__product` và đầu vào | Phân tích cá nhân, quỹ 1, quỹ 2, quỹ chuyển đến và ProductBonus đọc theo biến đã lưu. Không cộng kết quả trung gian vào tổng thu nhập. Đọc hệ số, công quy đổi và KPI nhóm khi chỉ có một nguồn nhóm xác định. |
| payroll_bonuses | Chế độ Separate lấy value1 và ID tiền tệ value2, đúng kỳ và lịch sử trong phạm vi, có dấu nguồn Phase 07D. Đây là nguồn thưởng riêng hiện hành, có thể thay đổi sau khóa. Không cộng vào bảng lương. |

Mỗi cột động `v_<mã>` mang kết quả lưu theo mã. Nhóm khác nhau có thể có danh sách khác nhau. Kiểu hoặc metadata khác nhau dùng mã gốc và bỏ tổng. Tổng hợp chỉ dùng phần tử master đủ điều kiện. Cộng bằng BCMath theo từng loại tiền. Tiền tệ thể hiện bằng ID lịch sử, bộ lọc dùng mã danh mục. Bản có nhiều hoặc thiếu tiền tệ không có tổng tiền. Nếu thiếu giá trị ở một dòng, bỏ tổng của cột trong phạm vi đó. Đếm nhân viên theo ID duy nhất trong từng nhóm và loại tiền. Không cộng các số đếm nhóm để ra tổng toàn bộ.

Chỉ cộng phần tử Number có SUM, đơn vị cộng được và dữ liệu xác định. Không cộng mức lương cơ bản, mức đóng, tỷ lệ, hệ số, giá trị bình quân, lũy kế, text hoặc ngày. Công, giờ, ngày, lượt, ca và số lượng có thể cộng khi đơn vị được xác nhận. Mức lương, phụ cấp, tăng ca và các khoản theo nhóm hiển thị theo mã lưu thực tế. Nếu biểu thức phức hợp thiếu đơn vị, xem giá trị ở chi tiết. Không gán ý nghĩa tài chính từ tên tự đặt. Tổng thu nhập và thực lĩnh chỉ hiện khi có mapping Phase 06. Các khoản riêng biệt trên báo cáo có thể là thành phần của tổng, không cộng ngang các cột.

Lọc Monthly và Transfer chọn các bảng lương có nguồn thưởng tương ứng. ProductBonus là tổng đã đưa vào bảng lương, kể cả khi có cả hai nguồn. Kỳ ghi nhận có thể gồm nhiều tháng. Để xem từng khoản, đối chiếu Bảng thưởng nhân viên. Nếu thiếu bằng chứng, không suy diễn kỳ thưởng. Báo cáo bảo hiểm và thuế dùng nội bộ, không thể hiện nghĩa vụ đã nộp.

## Quyền và triển khai

[SQL đăng ký quyền](../../data/payroll_phase09_permissions.sql) chỉ thêm mã còn thiếu. DBA kiểm tra trước khi chạy thủ công. Gán vai trò riêng sau phê duyệt. Không có DDL Phase 09. Kiểm tra các index `idx_payrolls_month`, `idx_payrolls_employee_month`, `idx_payrolls_history_month`, `idx_payroll_details_payroll`, `idx_payroll_detail_items_active`, `uq_payroll_detail_items_slot`, `idx_payroll_bonuses_employee_month` và `idx_payslip_visibilities_table_formula`. Chưa có EXPLAIN trên hệ thống đích, chưa đề xuất thêm index.

- Mỗi màn hình cần quyền xem riêng `payroll_reports.summary_view`, `detail_view`, `insurance_view`, `tax_view`, `performance_view` cùng prefix. Tổng hợp theo nhân viên, tìm nhân viên trong tổng hợp và mở chi tiết cần thêm `payroll_reports.detail_view`.
- Xem Approved hoặc Draft cần thêm `payroll_reports.unlocked_view`. Tải XLSX cần thêm `payroll_reports.export`. Bộ lọc, API, export và phiếu đều kiểm tra quyền phía server. Mặc định theo đơn vị và cấp dưới của nhân viên gắn với tài khoản. `payrolls.scope_all` mở rộng phạm vi. Không dùng tham số client để cấp quyền.
- `payslips.view` cho phép xem phiếu đã khóa. `payslips.preview` bổ sung xem trước bản chưa khóa. `payslips.print` bổ sung in và tải bản đã khóa. Kiểm tra lại quyền, kỳ và trạng thái khi mở URL trực tiếp. Phiếu chưa khóa không có liên kết in hoặc tải. Có quyền báo cáo chi tiết vẫn xem được phần tử trong báo cáo theo nghiệp vụ, kể cả khi phần tử đó được ẩn riêng trên phiếu.

Trong Công thức lương, bật Hiển thị phiếu lương, chọn chỉ số tab, thứ tự và in đậm. Dùng tab riêng cho công, thu nhập, bảo hiểm, thuế, khấu trừ và thực lĩnh theo quy ước nội bộ. Nhóm hiển thị theo số tab, không gán nhãn nghiệp vụ tự động. Nếu mẫu có hàng `payslip_visibilities` đang hoạt động, chỉ hiện những ID được cho phép rõ ràng bằng chuỗi 1 hoặc true và có cờ công thức bật. Nếu mẫu không có hàng cấu hình, dùng cờ công thức. Dữ liệu trùng hoặc giá trị lạ bị ẩn. Đối chiếu mẫu, nhóm, mã, biểu thức, kiểu và ID snapshot nếu có. Công thức đã thay đổi, khoản không có kết quả, khoản thưởng riêng hoặc đã ẩn bị loại ngay trên server. Khi không còn dòng hợp lệ, trả 409. Cần xác minh quy ước chuỗi của dữ liệu cũ trước UAT.

Tên doanh nghiệp dùng App.companyName hoặc App.name. Trang in dùng App.logo khi là tên ảnh hợp lệ trong webroot/img. HTML tải xuống không tham chiếu tài nguyên bên ngoài. Phiếu chỉ dùng nội bộ HR, chưa có công bố, gửi email hay Employee Self-Service.

## Kiểm thử thủ công

1. Dùng dữ liệu giả lập hai kỳ, hai nhóm, hai tiền tệ, một nhân viên chuyển đơn vị và một nhân viên ngoài phạm vi. Tạo bản nháp, duyệt và khóa theo [hướng dẫn vận hành](operations.md).
2. Mở Báo cáo → Báo cáo lương. Đối chiếu tổng nhân viên theo đơn vị, nhóm, nhân viên và tổng theo tiền tệ. Nhấn liên kết trên dòng tổng hợp để kiểm tra đúng đơn vị hoặc nhóm. Sắp xếp, chuyển trang, cuộn ngang, làm mới và kiểm tra cột mã, họ tên, 0 và NULL.
3. Đổi công thức, mức lương, chính sách, ngày chi trả sau khóa trên dữ liệu thử. Kiểm tra số cũ, kỳ thuế, bảo hiểm miễn và khoản thưởng chuyển. Đối chiếu thưởng riêng ở chế độ Separate. Kiểm tra bản thiếu snapshot và cảnh báo.
4. Xuất từng báo cáo từ trang thứ hai. Kiểm tra số dòng, bộ lọc, cột động, tổng, ngày, mã có số 0 đầu và text bắt đầu bằng dấu bằng. Đối chiếu tài khoản thiếu quyền xuất và thử lọc ngoài phạm vi.
5. Kiểm tra phiếu ở hai nhóm. Đổi cờ hiển thị và xác minh lại JSON, in A4 và tải HTML. Thử URL của nhân viên ngoài phạm vi, sai tháng, bản chưa khóa và tài khoản thiếu quyền. Kiểm tra không phát sinh ghi bảng lương hoặc sự kiện audit.

## Review Phase 00–09

- **00–02 · Tính toàn vẹn lịch sử.** Điểm mở từ Phase 00 còn tồn tại. `WorkHistoryService::delete` kiểm tra hợp đồng, phụ lục và công. `ensureUnprocessed` kiểm tra công và trực. Cả hai chưa kiểm tra trực tiếp bảng lương, thưởng và nguồn kết quả. Rủi ro ở trường hợp tính lương theo kết quả độc lập với công. Bản ghi lương có thể mất lịch sử hợp lệ và biến mất khỏi báo cáo. Cần kiểm thử tham chiếu trước khi cho sửa hoặc xóa lịch sử có lương.
- **03–05 · Nhãn và dữ liệu.** `PayrollResultService::page` dùng nhãn và kiểu hiện hành trên màn hình bảng lương tháng. Đổi cấu hình có thể khiến nhãn ở đây khác báo cáo Phase 09. Dữ liệu kỳ cũ thiếu metadata không thể suy ra đơn vị, loại tiền hoặc cách tổng hợp. Lương đổi giữa kỳ cần công thức phân kỳ được duyệt. Kiểm tra công hưởng lương đã bao gồm các điều chỉnh trước khi cấu hình.
- **06–07 · Đối soát nguồn.** Kiểm tra kỳ chi trả riêng với kỳ lương. Báo cáo không xác nhận đã nộp thuế hoặc bảo hiểm. `PayrollBonusService` cho phép thưởng Separate sau khi khóa. Phần này phải được đối chiếu riêng khi so sánh hai lần xuất. Các khoản cùng nguồn chỉ lấy một lần từ đầu vào lịch sử. Thiếu nguồn công đoạn C07_Operation vẫn cần xác minh nếu sử dụng.
- **08–09 · Khóa và quyền.** Khóa theo nhân viên, không chặn tạo lương cho người khác cùng tháng. Kiểm tra số người chưa tính trước khi chốt. Phạm vi theo tài khoản và lịch sử, kể cả khi đổi đơn vị. Tài khoản có quyền tổng hợp có thể suy ra số tiền của một nhân viên nếu nhóm chỉ có một người. Cần cân nhắc khi cấp vai trò. Quyền xem chi tiết báo cáo rộng hơn phiếu. Không tự gán quyền hoặc mở xem công khai. Mẫu hiện hành có thể làm thay đổi phần tử hiển thị khi in lại. Dữ liệu lịch sử chưa có ID công thức chỉ đối chiếu được mã, nhóm, biểu thức và kiểu.
- **Giới hạn.** Chưa triển khai thanh toán, file ngân hàng, quyết toán năm, kê khai chính thức, gửi mail, kết nối HIS/CRM, tự xem hoặc công bố. Các vấn đề ngoài Phase 09 được ghi nhận để chủ nghiệp vụ xác nhận trước khi sửa.

## Kết quả 09D · IMPLEMENTED / UAT_PENDING

- PHP 8.2.0, PHPUnit 10.5.66. `php vendor/bin/phpunit --do-not-cache-result --filter "PayrollPhase09|testPhase09Reports"` đạt 13 test / 146 assertion. Bao gồm unit Excel 1.200 dòng, giới hạn bộ nhớ, API, phạm vi truy cập, hai lịch sử và hai nhóm phiếu, thay đổi chính sách, quỹ nhóm và kiểm tra dấu kết quả sau khóa.
- Cùng lệnh với `--filter Payroll` đạt 157 test / 1.799 assertion. Toàn bộ PHPUnit đạt 643 test / 7.835 assertion. PHP lint 19 file đạt. Kiểm tra cú pháp JavaScript bằng V8 và chạy Chrome headless, máy không có Node. Sáu màn hình đạt với API giả lập. Kiểm tra in và tải HTML qua integration test, chưa in thực tế.
- Dữ liệu dùng fixture SQLite. Không kết nối máy chủ ứng dụng. Chưa xác minh schema, hiệu năng và phân quyền thực tế trên MariaDB đích. Chờ kiểm tra quyền, cấu hình mẫu, snapshot và UAT bằng dữ liệu được duyệt.

## File thay đổi

- Thêm `src/Controller/PayrollReportsController.php`, `src/Service/Report/PayrollReportService.php`, `src/Service/Report/PayrollExcelExporter.php`, `src/Service/Payroll/PayslipService.php` cho API và xử lý dữ liệu.
- Thêm `templates/PayrollReports/index.php`, `templates/PayrollReports/print_slip.php`, `webroot/js/modules/reports/payroll.js`, `config/payroll_reports_menu.php` cho sáu màn hình, menu và bản in.
- Thêm `data/payroll_phase09_permissions.sql`. Cập nhật `config/api.php`, `config/menu.php`, `config/routes.php` và `src/Policy/PayrollsTablePolicy.php` cho route và quyền.
- Cập nhật `src/Service/Payroll/PayrollResultService.php`, `src/Service/Payroll/PayrollCalculationService.php`, `src/Service/Payroll/Provider/ProductPayrollProvider.php` để dùng chung phạm vi, đối chiếu dấu kết quả và lưu metadata. Tách thông tin trình bày nhóm khỏi dấu nguồn và phiên bản thưởng.
- Thêm `tests/TestCase/Controller/PayrollPhase09Test.php`, `tests/TestCase/Service/PayrollPhase09ExcelTest.php`. Bổ sung test đọc lịch sử trong `tests/TestCase/Controller/PayrollPhase06Test.php`, `PayrollPhase07Test.php`, `PayrollPhase08Test.php`.
- Thêm `docs/payroll/phase-09.md` và `docs/payroll/operations.md`. Cập nhật `docs/handover/development-roadmap.md`, `docs/handover/ai-project-context.md`, `docs/handover/project-status.md`, `docs/migration/migration-progress.md`, `docs/migration/phase-17-readiness-review.md`.
