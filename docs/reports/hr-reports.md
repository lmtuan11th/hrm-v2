# Báo cáo nhân sự HRM V2

Nền triển khai `ed0468f`. Kiểm thử bằng PHP 8.2, CakePHP 5, SQLite in-memory qua tests/bootstrap.php. Mỗi lần gọi API đọc lại nguồn theo quyền hiện tại. Quyền xem và xuất tách riêng, cấp theo từng báo cáo. ADMIN xem toàn công ty. Người dùng khác chỉ xem nhân viên hiện thuộc đơn vị quản lý và các đơn vị con, đồng thời lịch sử phải thuộc phạm vi này tại ngày nghiệp vụ. Thiếu đơn vị quản lý trả tập rỗng.

## HR-R01 · Đã triển khai và kiểm thử tích hợp

- `/reports/probation` lấy ngày vào làm và ngày kết thúc thử việc từ employees. Nhân viên còn làm việc, đã vào làm và có ngày kết thúc hợp lệ. Còn 1–7 ngày là sắp kết thúc. Đến hạn hoặc quá hạn cần xử lý. Chưa có trường kết quả đánh giá.
- `/reports/birthdays` lấy dob, mặc định tháng hiện tại và nhân viên đang làm việc. Ngày 29/02 chuyển thành 28/02 trong năm thường. Số ngày tính từ hôm nay theo múi giờ ứng dụng.
- `/reports/seniority` tính năm, tháng tròn và ngày lẻ từ ngày vào làm đến ngày báo cáo hoặc ngày nghỉ sớm hơn. Nhóm theo mốc 12, 36, 60, 120 tháng.
- Thông tin tổ chức lấy từ work_histories theo ngày hiệu lực, hết hiệu lực tính cả ngày cuối. Ngày nghỉ ưu tiên lịch sử tại ngày nghỉ, nếu thiếu thì xét ngày trước đó. Thiếu hoặc chồng hiệu lực có cảnh báo.
- Tệp triển khai gồm config/{api,menu,routes,hr_reports_menu}.php, data/hr_report_permissions.sql, src/Controller/HrReportsController.php, src/Policy/EmployeesTablePolicy.php, src/Service/Report/{HrReportFilters,HrReportSource,HrReportService,ReportExcelExporter,PayrollExcelExporter}.php, templates/{HrReports/index,element/admin/sidebar}.php, webroot/css/reports/hr.css, webroot/js/modules/reports/hr.js và tests/TestCase/Controller/HrReportsTest.php.
- 4 test, 51 assertion đạt. Đã kiểm tra 403, 422, phạm vi đơn vị, kết quả thử việc theo hạn, sinh nhật, thâm niên, lịch sử chồng lấn và Excel đủ 37 dòng có mã dạng text. Kiểm tra trình duyệt và regression toàn bộ ở HR-R04.

## HR-R02 · Đã triển khai và kiểm thử tích hợp

- `/reports/resignations` lấy employees.date_quit trong khoảng ngày bao gồm cả ngày cuối. Ưu tiên lý do trên hồ sơ, bổ sung từ lịch sử khi thiếu. Tổng hợp theo đơn vị, tháng và thâm niên.
- `/reports/probation-contract-expiry` và `/reports/contract-expiry` lấy contracts và contract_types theo ContractType::Probation và FixedTerm. Đơn vị theo ngày bắt đầu hợp đồng. Chỉ xét hợp đồng đã bắt đầu, ngày ký nếu có phải đến ngày báo cáo. Thiếu ngày hết hạn có cảnh báo. Ngưỡng cảnh báo theo bộ lọc, day_expire_warning hoặc 30 ngày. Trạng thái đã lưu độc lập với thời gian còn lại.
- Hợp đồng tiếp theo là hợp đồng lao động có ngày bắt đầu muộn hơn, đã ký đến ngày báo cáo. Phụ lục còn hiệu lực từ appendix_contracts và app_contract_types được phân loại theo AppContractType. Ngày kết thúc gốc giữ nguyên.
- Cập nhật config/{routes,hr_reports_menu}.php, data/hr_report_permissions.sql, src/Controller/HrReportsController.php, src/Policy/EmployeesTablePolicy.php, src/Service/Report/{HrReportSource,HrReportService,HrReportFilters}.php, tests/TestCase/Controller/HrReportsTest.php và roadmap.
- 6 test, 87 assertion đạt lũy kế. Đã kiểm tra ngày nghỉ có phần giờ, đơn vị lịch sử, lý do, hợp đồng kế tiếp, các mốc hết hạn, ngưỡng 0, trạng thái 0, loại vô thời hạn, phụ lục và quyền xuất.

## HR-R03 · Đã triển khai và kiểm thử tích hợp

- `/reports/employee-movements` lấy số đầu kỳ tại ngày trước ngày bắt đầu và số cuối kỳ tại ngày kết thúc. Ngày vào làm tính người mới, ngày nghỉ tính người ra. Theo dõi từng lần chuyển đơn vị hoặc ra/vào phạm vi lọc trên các mốc lịch sử. Nội bộ cân bằng hai chiều. Đối soát cuối kỳ = đầu kỳ + mới − nghỉ + đến − đi. Tỷ lệ nghỉ = số nghỉ / bình quân đầu và cuối kỳ × 100%. Mẫu số 0 để trống.
- `/reports/workforce-structure` tính 8 tiêu chí trên cùng tập nhân viên đang làm việc. Mỗi người xuất hiện một lần trong từng tiêu chí. Tỷ trọng chia cho tổng nhân viên. Nhóm tuổi dưới 25, 25–34, 35–44, 45–54, từ 55. Biểu đồ giới tính dùng jqxChart có sẵn.
- `/reports/work-histories` hiển thị từng mốc hiệu lực và so sánh với mốc liền trước, tôn trọng phạm vi cả hai mốc. Mã job_rotation_type hiển thị nguyên giá trị. Chưa có bảng giải nghĩa mã hoặc quy tắc xác nhận bổ nhiệm.
- Bổ sung src/Service/Report/HrReportStatistics.php. Cập nhật các tệp HR-R02 cùng templates/HrReports/index.php, webroot/js/modules/reports/hr.js, webroot/css/reports/hr.css và roadmap.
- 8 test, 118 assertion đạt lũy kế. Đã đối soát chuyển đơn vị, tỷ lệ 28,57%, danh sách chi tiết, phạm vi đơn vị và 9 màn hình qua HTTP tích hợp. Còn HR-R04 kiểm tra trình duyệt, hiệu năng, Excel và regression.

## HR-R04 · Kiểm thử cô lập hoàn tất, chờ nghiệm thu dữ liệu thực tế

- 10 test báo cáo nhân sự, 479 assertion. Toàn bộ PHPUnit đạt 668 test, 8.770 assertion. PHP lint 15 tệp, kiểm tra cú pháp JS bằng V8, git diff --check và kiểm tra khoảng trắng trên tệp mới đạt.
- Đối chiếu từng ô Excel với API của 9 báo cáo, bao gồm ngày định dạng dd/mm/yyyy, mã số có số 0 đầu, chuỗi bắt đầu bằng dấu bằng, dòng tổng và sheet Tổng hợp. Export dùng toàn bộ bản ghi đã lọc, giới hạn an toàn 180.000 ô và bộ nhớ hiện có. Tệp lớn cần thu hẹp phạm vi.
- Số truy vấn đọc employees, work_histories, contracts và appendix_contracts giữ nguyên khi bổ sung 100 nhân viên cho thử việc, hết hạn hợp đồng, biến động và cơ cấu. Chưa đo thời gian MySQL với dữ liệu thật.
- Chrome headless 1440 × 1000 trên ứng dụng CakePHP và dữ liệu SQLite cô lập đã tải 9 màn hình. Kiểm tra lại thử việc, biến động và cơ cấu ở 1366 × 1000. Xác nhận bộ lọc và đặt lại, cây đơn vị, nút xuất, menu đang chọn, biểu đồ giới tính và mở danh sách chi tiết. Sửa xung đột khóa group của jqxGrid bằng group_name. Các lượt kiểm tra cuối không có lỗi JS.
- Tệp cập nhật ở HR-R04 gồm src/Service/Report/{HrReportFilters,HrReportSource,HrReportService,HrReportStatistics,ReportExcelExporter}.php, templates/HrReports/index.php, webroot/js/modules/reports/hr.js, tests/TestCase/Controller/HrReportsTest.php, tài liệu này và docs/handover/development-roadmap.md. PayrollExcelExporter dùng chung phần tạo workbook, regression lương đã chạy.
- Chưa áp dụng SQL vào database ứng dụng. Chưa có số liệu thực tế để kết luận về index. Thực hiện kiểm tra trên môi trường được cấp phép trước khi nghiệm thu.

## Quyền và URL

| Màn hình | URL | Xem | Xuất Excel |
| --- | --- | --- | --- |
| Báo cáo thử việc | `/reports/probation` | `reports.probation.view` | `reports.probation.export` |
| Báo cáo sinh nhật | `/reports/birthdays` | `reports.birthdays.view` | `reports.birthdays.export` |
| Báo cáo thâm niên | `/reports/seniority` | `reports.seniority.view` | `reports.seniority.export` |
| Báo cáo nghỉ việc | `/reports/resignations` | `reports.resignations.view` | `reports.resignations.export` |
| Báo cáo hợp đồng hết hạn thử việc | `/reports/probation-contract-expiry` | `reports.probation_contract_expiry.view` | `reports.probation_contract_expiry.export` |
| Báo cáo hợp đồng hết hạn | `/reports/contract-expiry` | `reports.contract_expiry.view` | `reports.contract_expiry.export` |
| Báo cáo biến động nhân sự | `/reports/employee-movements` | `reports.employee_movements.view` | `reports.employee_movements.export` |
| Báo cáo cơ cấu nhân sự | `/reports/workforce-structure` | `reports.workforce_structure.view` | `reports.workforce_structure.export` |
| Báo cáo quá trình công tác | `/reports/work-histories` | `reports.work_histories.view` | `reports.work_histories.export` |

Chạy thủ công [SQL đăng ký quyền](../../data/hr_report_permissions.sql) trên database đã xác nhận. Script thêm các mã còn thiếu, không gán vai trò. Cấp quyền xem cho từng báo cáo và cấp thêm quyền xuất nếu cần. Các API GET /options, /employees, /data, /detail và /export dùng cùng phạm vi. Hai báo cáo thống kê sử dụng /detail. Liên kết hồ sơ và hợp đồng yêu cầu lần lượt employees.view và contracts.view.

## Kiểm tra thủ công

1. Mở BÁO CÁO → Nhân sự bằng tài khoản đã gán đơn vị. Kiểm tra chỉ có màn hình được cấp quyền. Thử truy cập trực tiếp một API chưa được cấp quyền và kiểm tra HTTP 403.
2. Lọc đơn vị cha, đơn vị con, địa điểm và nhân viên. Tìm kiếm rồi đổi trang, sắp xếp, xuất Excel. So sánh số dòng và các chỉ tiêu với dữ liệu trên màn hình. Nhấn Làm mới để khôi phục bộ lọc.
3. Kiểm tra một nhân viên có nhiều lịch sử. Chọn kỳ có ngày chuyển đơn vị. Bấm chuyển đến, chuyển đi, cuối kỳ và các nhóm cơ cấu để đối chiếu danh sách. Kiểm tra số dư đầu và cuối kỳ, tổng công ty và từng đơn vị.
4. Kiểm tra hợp đồng có phụ lục, hợp đồng kế tiếp và ngày cảnh báo bằng 0. Đối chiếu số hợp đồng, ngày ký và ngày hết hạn gốc. Kiểm tra kết quả với người đã nghỉ việc.
5. Kiểm tra ngày sinh 29/02, ngày thử việc quá hạn, hồ sơ thiếu ngày vào làm và lịch sử chồng lấn. Đối chiếu cảnh báo với dữ liệu gốc.

## Quy ước cần xác nhận khi nghiệm thu

- Mốc 7 ngày thử việc, quy ước 28/02 cho năm thường, nhóm tuổi, cách tính tỷ lệ nghỉ và ngày chốt lịch sử khi nghỉ việc.
- Hồ sơ thiếu ngày vào làm không đủ dữ liệu để xác định thời gian làm việc. Báo cáo nghỉ việc vẫn ghi nhận ngày nghỉ và để trống thâm niên. Thiếu ngày kết thúc hợp đồng có thời hạn thì cảnh báo riêng. Hình thức nghỉ và mã điều chuyển giữ nguyên giá trị nguồn.
- Trường hợp thiếu hoặc chồng hiệu lực lịch sử có cảnh báo. Chỉ xác nhận chuyển đơn vị khi cả hai mốc đều xác định được. Kiểm tra các trường hợp chuyển ngoài phạm vi quản lý, thay đổi địa điểm hoặc nhóm nhân viên trong kỳ.
- Quy tắc nhận diện hợp đồng kế tiếp dựa vào ngày bắt đầu và ngày ký. Cần xác nhận nghiệp vụ khi có nhiều hợp đồng trùng thời hạn hoặc trạng thái hủy do người dùng nhập tự do.
