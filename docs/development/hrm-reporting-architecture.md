# Kiến trúc báo cáo HRM V2

RP.1–RP.7 · 17/12/2026 · IMPLEMENTED / UAT_PENDING

**BÁO CÁO → Báo cáo chấm công** đứng trước Quản trị hệ thống. Dùng sidebar hiện có. Nhóm Báo cáo nhân sự và Báo cáo tiền lương dành cho các đợt sau.

Từ 21/12/2026, [Báo cáo giờ vào/ra](../business/attendance-in-out-report.md), [Báo cáo đi trễ, về sớm](../business/attendance-late-early-report.md) và [Báo cáo thiếu chấm công](../business/attendance-missing-logs-report.md) đọc Workday đã lưu. Mỗi báo cáo có quyền, lớp truy vấn, tổng hợp và xuất riêng. Hai báo cáo sau dùng chung WorkdayReportAssignments cho lịch sử công tác và phương thức chấm công. Báo cáo thiếu chấm công dùng thêm lịch để phân biệt ngày chưa phân tích và chỉ đọc log máy ở chi tiết được phép. Cả bốn báo cáo dùng chung ReportsController và ExcelResponseService. Hợp đồng dưới đây dành cho bảng chấm công.

Từ 22/12/2026, [ba báo cáo tăng ca, nghỉ phép, trực và ra trực](../reports/attendance-reports.md) dùng ReportsController, AttendanceActivityReport và AttendanceActivityExcelExporter. Mỗi báo cáo có service, quyền và nguồn nghiệp vụ riêng. Dùng lại WorkdayReportAssignments, DutySnapshot và AttendanceSymbolResolver theo nhu cầu. Chỉ đọc kết quả đã lưu và đối chiếu theo ngày phát sinh.

## Hợp đồng HTTP

[ReportsController](../../src/Controller/ReportsController.php) chỉ nhận GET. Các đường dẫn dưới đây theo sau `/reports/`. Trang dùng route tường minh, các action còn lại theo DashedRoute và đăng ký lỗi trong `config/api.php`.

| Action | Đường dẫn | Kết quả |
| --- | --- | --- |
| attendanceTimesheet | attendance-timesheet | Trang báo cáo, tháng mặc định và quyền xuất |
| getAttendanceTimesheetOptions | get-attendance-timesheet-options | Cây đơn vị, địa điểm, loại nhân viên và phương thức |
| timesheetEmployees | timesheet-employees | Tìm nhân viên qua OptionService, tham số keyword |
| getAttendanceTimesheetLegend | get-attendance-timesheet-legend | Ký hiệu chuẩn có hiệu lực theo ngày hoặc giao kỳ. Kết quả tìm kiếm bổ sung loại nghỉ thực tế trong legend |
| getAttendanceTimesheet | get-attendance-timesheet | Kỳ, cột, nhóm, tổng, thời điểm, phiên bản và trang 50 nhân viên, hoặc danh sách kỳ cần chọn |
| getAttendanceDayDetail | get-attendance-day-detail | Cùng bộ lọc, bắt buộc employee_id, period và date trong kỳ |
| exportAttendanceTimesheet | export-attendance-timesheet | XLSX toàn bộ lựa chọn, bỏ qua page |

- Mọi action cần `reports.attendance_timesheet.view`. Xuất cần thêm `reports.attendance_timesheet.export`. Kiểm trên AttendancesTablePolicy qua dịch vụ quyền hiện hành trước khi lấy dữ liệu. Quyền tính công và CRUD không cấp quyền xem báo cáo. ADMIN và quyền từ chối của người dùng theo cơ chế hiện hành.
- Đây là quyền đọc **toàn tổ chức**, gồm mã, tên, lịch làm, giờ, loại nghỉ, số dư và đối soát. Bộ lọc đơn vị chỉ thu hẹp kết quả người dùng chọn. Chưa có giới hạn theo đơn vị của tài khoản. Chỉ cấp cho vai trò được phép xem toàn bộ. [SQL danh mục](../../data/attendance_timesheet_permissions.sql) bổ sung tối đa hai mã còn thiếu trong hrm.permissions, không gán role hay user. Chưa áp dụng. Trước triển khai cần kiểm tra đích, sao lưu và phê duyệt riêng. Không chạy file trỏ hrm trên database test.
- Tháng `attendance_month=YYYY-MM`, kỳ `period=YYYY-MM-DD_YYYY-MM-DD`, `employee_id`, `keyword`, danh sách ID dương `org_structure_ids`, `location_ids`, `employee_type_ids`, `grade_ids` tối đa 300 mỗi bộ. Đơn vị gồm cả hậu duệ. `contract_status` nhận covered, none, multiple. `state` nhận calculated, uncalculated, missing, difference, warning. Không gửi tiêu chí tùy chọn nếu muốn lấy tất cả.
- JSON theo AppController. ID sai cấu trúc trả 400, thiếu quyền 403, không có nhân viên hoặc ngày phù hợp 404, sai phương thức 405, điều kiện nghiệp vụ sai 422. Web gửi `version` từ kết quả để so SHA-256 của dòng, nhóm và chi tiết khi xuất. Lệch trả 409 và yêu cầu tìm lại. Nếu gọi trực tiếp không có version thì đọc kết quả mới theo quyền hiện tại. Mã này không thay thế xác thực hay bảo đảm ảnh chụp nhất quán giữa nhiều SELECT trong lúc có người cập nhật.

## Luồng đọc và hiển thị

1. AttendanceTimesheetSource dùng Cake Database SelectQuery trên kết nối Attendances, lọc bản ghi hoạt động và chỉ lấy các trường cần thiết. Đọc danh mục một lần, gom các nguồn theo lô 100 nhân viên. Gom riêng chi tiết, lịch sử và điều chỉnh để tránh nhân bản dòng khi nối nhiều quan hệ. Không truy vấn theo từng ô.
2. AttendanceTimesheetReportService dựng kỳ và gọi AttendanceSymbolResolver. Chỉ một nơi tính nhóm, tổng và chênh lệch cho cả JSON và XLSX. Phân trang sau khi tổng hợp. Truy vấn ngày thu hẹp còn một nhân viên. [Nguồn và công thức](../business/attendance-timesheet-report.md) · [Bảng mã](../business/attendance-symbol-mapping.md).
3. Trang sử dụng FormSearch, EmployeeLookup, cây đơn vị, jqx, Axios và Bootstrap. jqxGrid hiển thị cột nhận diện, cột ngày động, các nhóm cột và dòng tổng đã trả từ API. Nút tải chỉ dùng bộ lọc đã tra cứu.

## Chuẩn hóa jqxGrid ngày 23/12/2026

Nền `7e5d21b`, jqxWidgets 14.0.0. Cả bảy danh sách báo cáo chấm công dùng jqxGrid chỉ đọc, theme từ JqxCommon, renderer GridCommon.textCell, GridLayout, CrudUI và jqxDataAdapter. `report-grid.js` điều phối dữ liệu theo hợp đồng phân trang báo cáo vì GridCommon.create nhận mảng CRUD và phân trang client. Các Common hiện hành được giữ nguyên. CSS dùng scope báo cáo và `.crud-grid`.

| Báo cáo | Cấu trúc và phân trang |
| --- | --- |
| Đi trễ, về sớm | Cột từ PHP, ẩn/hiện năm cột nhân sự, sắp xếp theo whitelist API, pager jqxGrid virtual mode |
| Thiếu chấm công | Cột từ PHP, ẩn/hiện ba cột nhân sự, pager jqxGrid, chi tiết theo nhân viên/ngày/ca |
| Tăng ca, nghỉ phép, trực và ra trực | Cột từ metadata từng sheet, đổi tab và nhóm theo loại, pager jqxGrid, dòng tổng lấy từ `totals` của sheet, chi tiết theo `person` và `key` |
| Giờ vào/ra | Lưới dọc theo ngày và ca, sắp xếp phía máy chủ, pager jqxGrid. Excel dọc/ngang dùng exporter hiện có |
| Bảng chấm công | Cột nhận diện ghim khi đủ chiều rộng, `day_YYYYMMDD` theo `dates`, tiêu đề ngày/thứ qua columngroups, cột tổng theo `columns`. Dòng tổng đơn vị và toàn kỳ là dữ liệu trả từ service |

Sáu màn hình dùng pager jqxGrid với `totalrecords` là tổng API và data adapter của trang hiện tại. Trang mới và sắp xếp hợp lệ tải đúng một lượt API. Mỗi lượt chỉ giữ tối đa số dòng API cho trang. Khi đang tải, xuất hoặc xem chi tiết, thao tác liên quan được khóa. Phản hồi đến sau khi người dùng đổi bộ lọc bị bỏ qua. Khi bộ lọc đã đổi, grid và xuất Excel chờ tìm kiếm lại.

Bảng chấm công giữ bộ điều hướng trang nhân viên bên dưới grid. Service phân trang 50 nhân viên và tính tổng đơn vị/toàn kỳ trước khi phân trang. Một trang có thêm số dòng tổng thay đổi theo đơn vị hiện diện. Pager jqxGrid tính theo số dòng hiển thị nên việc dùng pager đó sẽ làm sai số trang nhân viên. Grid vẫn chứa cả nhân viên, dòng tổng đơn vị và tổng cộng, không tính lại số liệu từ ký hiệu. Khi kỳ/cấu trúc cột thay đổi, hủy widget và layout handle cũ trước khi tạo mới. Đổi trang cùng kỳ dùng `updatebounddata`. Chi tiết ngày lấy employee_id, ngày đầy đủ, attendance_month và period. Bảng tra ký hiệu trong modal vẫn là bảng tra cứu phụ.

Danh sách source thay đổi gồm năm template `templates/Reports/attendance_*.php`, năm module `webroot/js/modules/reports/attendance-*.js` và năm stylesheet `webroot/css/reports/attendance-*.css`. Thêm `webroot/js/modules/reports/report-grid.js` và `webroot/css/reports/report-grid.css`. Các API, service, exporter, schema và quyền tiếp tục sử dụng hợp đồng cũ.

### Kiểm chứng

- PHPUnit 10.5.66 trên fixture SQLite cô lập, 408 bài và 5.507 xác nhận đạt. Các nhóm kiểm thử chuyên biệt đạt 30 bài/604 xác nhận cho trễ sớm, thiếu log và ba báo cáo hoạt động, 8 bài/166 xác nhận cho giờ vào/ra, 32 bài/407 xác nhận cho bảng chấm công và resolver. Các ca đọc lại workbook kiểm tra dữ liệu toàn lựa chọn, ngày qua tháng, quyền và phiên bản xuất.
- PHP lint của năm template, PHP_CodeSniffer và Node `--check` của sáu module đạt. Smoke `workday-v1-parity.php v2`, `attendance-v1-parity.php v2` và `attendance-timesheet.php 100` đạt.
- Chrome headless với bảy template PHP thật, jqxWidgets 14 và API mô phỏng. Kiểm tra theo thứ tự năm báo cáo cố định, giờ vào/ra, bảng chấm công. Đạt phân trang hai chiều, sắp xếp server, tab và nhóm, ẩn/hiện nhân sự, ngày qua đêm, số 0, thoát HTML, trạng thái rỗng/lỗi, lọc và reset, phản hồi chậm, tổng từ server, định danh popup và tham số xuất Excel. Bảng chấm công đạt kỳ 28–31 ngày, kỳ qua tháng, giữ widget cùng kỳ và tạo lại schema khi đổi kỳ. Hai grid giờ vào/ra và bảng công được thử thêm tại viewport 390px trong fixture iframe có truy cập file cùng nguồn. Các lượt kiểm tra cuối không có lỗi JavaScript.
- Kiểm chứng dữ liệu dựa trên fixture và hợp đồng server hiện tại. Chờ nghiệm thu với phiên HR thật, dữ liệu MySQL được phép và số đo trình duyệt trên kỳ công thực tế. Không có migration database mới từ đợt giao diện này.

## Chuẩn XLSX

- PHP 8.2.0, CakePHP 5.4.3, Composer 2.11.4. Đã chạy `composer require phpoffice/phpspreadsheet --dry-run --no-interaction --no-scripts` trước `composer require phpoffice/phpspreadsheet --no-interaction --no-scripts --no-progress`. Dùng `composer install` theo lock khi triển khai đã duyệt. Kiểm tra PHP CLI và web có cùng extension, đặc biệt GD, ZIP, mbstring và XML. Chạy `composer check-platform-reqs` và `composer audit` theo môi trường.
- Ràng buộc ^5.13, khóa PhpSpreadsheet 5.13.0 cùng phpoffice/wmf 0.2.1, maennchen/zipstream-php 3.1.2, markbaker/complex 3.0.2 và markbaker/matrix 3.0.1. composer/pcre chuyển sang dependency chạy thật, giữ phiên bản. Không nâng gói cũ, không bỏ qua yêu cầu nền tảng.
- AttendanceTimesheetExcelExporter tạo Spreadsheet động. Coordinate xác định cột, fromArray theo lô 100, chiều rộng cố định, định dạng theo vùng. StringValueBinder của workbook giữ chuỗi văn bản kể cả số 0 đầu và tiền tố công thức. Truyền số công dạng số, NULL để trống. IOFactory chỉ dùng đọc lại file test.
- ExcelResponseService nhận quyền quản lý workbook, kiểm tên an toàn, đặt MIME XLSX, Content-Disposition, no-store, nosniff, trả Cake Response với CallbackStream. Xlsx ghi php://output và giải phóng worksheet trong finally. Không tạo file nhân sự trong webroot, không in HTML/debug.
- Giới hạn xuất đồng bộ 1.000 người, thêm kiểm tra bộ nhớ còn lại trước tạo workbook theo `(nhân viên + nhóm) × (ngày + 24) × 3200 + 16 MiB`. Báo 422 khi vượt ngưỡng, không cắt dữ liệu. Đây là ước lượng sau bước tổng hợp. Dữ liệu báo cáo và workbook vẫn chiếm RAM theo kích thước. [Số đo và giới hạn](../testing/attendance-timesheet-report.md).

## Nguồn ngày nghỉ

`AttendanceTimesheetSource` đọc `leave_days` theo lô với trạng thái Approved, lọc theo kỳ nghỉ của phương thức và trải ngày trong kỳ công. Ghép theo ID với danh mục loại nghỉ đã nạp. Ngày gốc của ca qua đêm giữ nguyên. Nếu thiếu cả chi tiết và phân tích ngày, tra lịch lễ cùng lịch cá nhân và đơn vị qua AttendanceLegacyRoster. Weekend được giữ theo lịch. Loại nghỉ có remove_holiday cần phủ cả ngày để thay lễ.

`cell.source` phân biệt attendance_items và leave_days. `leave_pending` cho biết đơn dùng bổ sung hiển thị, `missing_log` có thể kèm mã nghỉ một phần. Chỉ trạng thái resolved có phiên bản được xác nhận mới đóng góp trọng số. Chữ ký xuất gồm kết quả, chi tiết, phiên bản danh mục, đơn nghỉ, loại nghỉ liên quan, ngày công và lịch dùng đối soát.

## Thêm báo cáo sau này

Chốt quyền, phạm vi bản ghi, trường được đọc và nguồn lịch sử trước. Tạo action, bộ lọc, service truy vấn và tổng hợp riêng cho nghiệp vụ. Tái sử dụng ExcelResponseService, chia sẻ một kết quả giữa web và exporter. Thêm route, xử lý lỗi, giao diện, quyền, test đối chiếu và hồ sơ UAT trước khi mở menu. Kiểm thử tải thực tế cho từng loại workbook. Không dùng ngưỡng của báo cáo này làm bảo đảm cho báo cáo khác.
