# Báo cáo thiếu chấm công

21/12/2026 · Nền `57366a6` · IMPLEMENTED / UAT_PENDING

## Sử dụng

1. Vào **Báo cáo → Báo cáo chấm công → Báo cáo thiếu chấm công** sau mục đi trễ, về sớm. Đường dẫn `/reports/attendance-missing-logs`.
2. Chọn khoảng ngày, bộ phận gồm đơn vị con, nhân viên, loại thiếu và ca. Mặc định từ đầu tháng đến hôm nay theo giờ ứng dụng, tối đa 93 ngày kể cả hai đầu. Bấm **Tìm kiếm** để xem các ca thiếu, giờ bất thường và ca cần đối soát.
3. Mở **Lọc thêm** để chọn nơi làm việc, chức vụ, chức danh, loại, nhóm nhân viên, cờ đối soát và nguồn ngày công. Các ô hiện thêm ngày chưa phân tích, ca chưa đến giờ kiểm tra và ngày miễn chỉ mở rộng lựa chọn mặc định. Chọn riêng trạng thái hoặc “Tất cả trạng thái” để xem đúng tập đó. Lọc “Chỉnh sửa thủ công” ở chế độ mặc định bao gồm cả ca đã sửa đủ mốc. **Làm mới** khôi phục mặc định và tìm lại.
4. Mỗi dòng ứng với nhân viên, ngày và ca. Bật “Hiện thêm 3 cột nhân sự” để xem chức vụ, chức danh và nơi làm việc. Dấu — chỉ dữ liệu trống. (+1) chỉ ngày tiếp theo. Chọn tên hoặc trạng thái để xem lý do, phần ca phải làm, loại nghỉ, công tác, thông tin trực, dữ liệu từng Workday và các lần quẹt máy. Hãy kiểm tra log của ca liền kề nếu cửa nhận log giao nhau.
5. Bấm **Xuất Excel** sau khi tìm. Khi đổi bộ lọc hoặc dữ liệu thay đổi giữa lúc xem và xuất, cần tìm lại. Hãy thu hẹp kỳ hoặc bộ phận nếu tệp vượt giới hạn. Báo cáo chỉ đọc, không tạo mốc chấm công, sửa công, phân tích lại hay tính lương.

## Quyền và triển khai

| Phạm vi | Mã cần có |
|---|---|
| Trang, dữ liệu, tùy chọn, tìm nhân viên và xem chi tiết | `reports.attendance_missing_logs.view` |
| Xuất XLSX | Quyền xem và `reports.attendance_missing_logs.export` |

Quyền xem bao phủ **toàn tổ chức**, cùng phạm vi các báo cáo chấm công hiện hành, gồm log máy trong chi tiết. Chỉ cấp cho người được phép xem dữ liệu toàn tổ chức. Bộ lọc đơn vị giúp thu hẹp kết quả, người có quyền có thể thay đổi bộ lọc. Chưa có quy tắc giới hạn đơn vị theo tài khoản áp dụng cho nhóm báo cáo này. Nếu cần phân quyền trưởng bộ phận, phải chốt nguồn ánh xạ tài khoản và phạm vi lịch sử trước khi cấp. Gửi tệp theo từng bộ phận cần kiểm tra lại điều kiện lọc.

[SQL danh mục](../../data/attendance_missing_logs_permissions.sql) chỉ thêm tối đa hai dòng còn thiếu vào `hrm.permissions`. Không cấp vai trò hay quyền người dùng. Không DDL, không đổi cấu hình HRM. Chưa thực thi. Trước khi áp dụng cần duyệt theo môi trường, sao lưu, kiểm tra đúng đích và mã đã có. Sau đó kiểm tra danh mục và gán quyền riêng theo quy trình quản trị.

Mọi action dùng GET, Authentication và WorkdaysTablePolicy. ReportsController kiểm tra quyền trước truy vấn, chuẩn hóa ngày, ID, cờ 0/1 và danh sách tối đa 300 bộ phận. Các API có trong config/api.php, trả JSON theo AppController khi tra cứu hoặc có lỗi.

| Đường dẫn sau `/reports/` | Chức năng |
|---|---|
| `attendance-missing-logs` | Trang và cấu hình bộ lọc |
| `get-attendance-missing-logs-options` | Cây đơn vị và các danh mục |
| `missing-logs-employees` | OptionService tìm tối đa 30 hồ sơ chưa xóa theo mã hoặc tên |
| `get-attendance-missing-logs` | Dữ liệu trang, tổng, cảnh báo, thời điểm kiểm tra và phiên bản |
| `get-attendance-missing-log-detail` | Áp dụng lại bộ lọc và thu hẹp theo person, day, shift. Chỉ tra log nếu tìm lại được dòng. Ca trống dùng shift=0 |
| `export-attendance-missing-logs` | Xây lại toàn bộ tập lọc. Kiểm tra version do giao diện gửi, trả 409 nếu đã thay đổi |

## Kết quả rà soát nguồn và cách xử lý

- Đã đối chiếu schema tham chiếu, SQL nâng cấp trực, các báo cáo hiện có, WorkdayAnalysisService, AttendanceLegacyWorkday, AttendanceLegacyRoster, AttendanceCalculationService và DutyEvidenceService. V2 dùng CakePHP 5, PHP 8.2, jQuery, jqxWidgets, Axios, Bootstrap, PhpSpreadsheet và ExcelResponseService hiện có. Không phụ thuộc `attendances`, không sửa thuật toán Workday, Attendance, nghỉ, tăng ca, ký hiệu công hay Duty Engine.
- `workdays` cung cấp employee_id, work_date, shift_id, workday_type, status, data_type, work_hours, leave_type_id. Xét `in_time` và `out_time` đã xử lý. Giữ nguyên `in_time_root`, `out_time_root` kể cả NULL. Machine và Manual cho biết nguồn. Kết quả WDeposit có thể đủ mốc dù thiếu mốc gốc. NoInOut có thể sinh giờ theo ca trong Workday. Cột gốc của ngày công vì thế không chứng minh có quẹt máy.
- `employees` loại hồ sơ đã xóa và ngày ngoài khoảng làm việc. Có thể tra lịch sử nhân viên đã nghỉ, đến trước ngày nghỉ việc. `work_histories` theo ngày công cung cấp đơn vị, vị trí, chức danh, nơi làm việc, loại và nhóm. Ghép `org_structures`, `positions`, `job_titles`, `locations`, `employee_types`, `employee_groups`. Ngày hết hiệu lực còn được xét. Ngày nghỉ việc bị loại khỏi thời gian hiệu lực. Nếu thiếu hoặc chồng lấn lịch sử, để trống và cảnh báo, không tự gán về đơn vị hiện tại. Lọc theo đơn vị không bao gồm dòng chưa xác định đơn vị.
- Đọc `att_grades` và `att_grade_types.tracking_method_type` có hiệu lực lúc 00 giờ. NoInOut miễn ca thường. Khi chưa có cấu hình, cách phân tích cũ vẫn đọc log cho ca làm thông thường. Mã phương thức lạ cần đối soát.
- Xét `shifts` theo DATETIME đầy đủ, dùng getShiftTimes, before_hours và after_hours. Giờ ca dựa trên danh mục hiện tại vì không có ảnh chụp riêng trong Workday. Đổi danh mục có thể làm thay đổi cửa đối chiếu lịch sử. Ca qua đêm có ngày kết thúc kế tiếp. Dùng một thời điểm Asia/Ho_Chi_Minh cho cả lần tra.
- Chỉ tra `attendance_logs.time_log, log_type` khi xem chi tiết, lấy tối đa 100 lần quẹt đầu trong cửa nhận log của nhân viên, báo nếu còn thêm. Không dùng các lần quẹt để tự điền giờ.
- Khi chưa có Workday, tra `rosters` và `org_rosters` theo thứ tự ưu tiên của getShifts nếu cần hiển thị lịch hoặc có trực. Lịch OFF được ưu tiên. Không tự thêm ca vào ngày đã có kết quả. Khi không xác định được lịch, ngày lễ hoặc nhiệm vụ, không tạo dòng giả.
- `leave_days` đã duyệt và `leave_types` cho biết thời lượng và loại nghỉ. Full hoặc đủ hai nửa miễn cả ngày. FirstHalfShift kiểm tra từ hết giờ nghỉ giữa ca, LastHalfShift kiểm tra đến đầu giờ nghỉ. MiddleShift vẫn kiểm tra hai đầu. `maternities` theo ngày bắt đầu và ngày kết thúc dự kiến hoặc thực tế như Workday. Ngày OFF và ngày lễ miễn theo kết quả đã lưu hoặc lịch `holidays`. Không dùng tăng ca để miễn ca thường.
- Công tác dựa vào `business_trips` Approved và khoảng date_start_actual đến date_end_actual. Chỉ miễn khi phủ ca. Workday hiện xét ngày lịch bao gồm hai đầu. Khi chỉ phủ một phần hoặc hai đầu đều 00 giờ và chưa chứng minh phủ ca, mốc thiếu chuyển đối soát. Cần HR xác nhận quy ước dữ liệu cũ.
- `employee_duties`, `duty_types`, `duty_policies` và `duty_rests` được đọc qua DutyEvidenceService, kể cả liên kết qua biên kỳ. Chỉ xét lịch đã duyệt. requires_attendance_log=0 cho phép xác nhận trực qua lịch hợp lệ. Giá trị 1 hoặc schema cũ chưa có cột dùng bằng chứng chung từ ca gốc hoặc ra trực hợp lệ. Không dùng mốc NoInOut làm bằng chứng trực. Thiếu xác nhận sau giờ trực gắn cờ đối soát một lần, ưu tiên night_shift_id nếu khớp, nếu không dùng ca đầu. Ca hành chính thiếu mốc vẫn được tính riêng. Miễn log trực không xóa nghĩa vụ theo lịch làm việc và không tự cộng công trực.
- RT đã duyệt và liên kết hợp lệ miễn cả ngày hoặc thu hẹp khoảng làm việc theo morning_end, afternoon_start của chính sách. Liên kết bất thường hoặc RT một phần không xác định được trên ca qua đêm cần đối soát.

## Trạng thái và KPI

| Trạng thái | Điều kiện | Lượt |
|---|---|---|
| MissingIn | Có OUT và đã đến lúc cần IN, thiếu IN | 1 |
| MissingOut | Có IN, hết phần ca phải làm và thiếu OUT | 1 |
| MissingBoth | Đã có Workday của ca bắt buộc, hết ca và thiếu cả hai | 2 |
| InvalidTime | OUT không sau IN theo ngày giờ đầy đủ hoặc mốc xử lý ngoài cửa nhận log | 0 |
| NeedsReview | Trùng ca, thiếu thông tin, có giờ làm nhưng thiếu mốc, bất nhất hoặc thiếu xác nhận trực | 0 |
| NotRequired | Không có nghĩa vụ chấm công tương ứng | 0 |
| Pending | Chưa bắt đầu hoặc chưa hết phần ca cần kiểm tra. Ca đêm chờ đến giờ kết thúc hôm sau | 0 |
| NotAnalyzed | Xác định được ca cần làm đã qua nhưng chưa có kết quả ngày công | 0 |
| Valid | Có đủ mốc đã xử lý phù hợp | 0 |

MissingBoth không phải kết luận nghỉ không phép hay căn cứ tự động trừ lương. Nhiều ca khác nhau trong ngày được giữ riêng. Nhiều bản ghi cùng khóa nhân viên, ngày, ca chỉ tạo một dòng đối soát, xem từng bản ghi trong modal.

KPI tính sau lọc trên mọi trang. Nhân viên và cặp nhân viên–ngày được đếm duy nhất trong ba loại thiếu. Ba nhóm ca loại trừ nhau. **Tổng lượt = ca thiếu vào + ca thiếu ra + 2 × ca thiếu cả hai**. Cờ đối soát bao gồm InvalidTime, NeedsReview và cảnh báo trực độc lập với thiếu mốc ca thường. Một ca cần đối soát không phát sinh lượt thiếu do cờ đó.

## Hiệu năng và Excel

Đọc theo lô 80 nhân viên, điều kiện ngày và nhân viên được gắn tham số tại truy vấn. Tách các quan hệ nhiều dòng trước khi ghép. Source → classifier → report service dùng chung cho trang, chi tiết và Excel. Phân loại và lọc trước khi lấy 50 dòng của trang, duyệt hết dữ liệu để tính tổng và phiên bản. Thứ tự theo mã, ID, ngày và ca. Schema đã có idx_workdays_emp_date, idx_workdays_date_status, idx_workdays_shift, idx_attendance_logs_1, idx_work_histories_1, idx_leave_days_employee_deleted_dates, idx_employee_duties_emp_date và idx_duty_rests_emp_date. Chưa đề xuất chỉ mục mới khi chưa đo trên MySQL.

Ví dụ `Bao_cao_thieu_cham_cong_20261201_20261221.xlsx`. Cả hai sheet có kỳ, giờ xuất, điều kiện lọc với ID đã chọn, tiêu đề cố định tại D6, viền và bộ lọc. Dùng kiểu chuỗi cho mã có số 0 đầu và văn bản giống công thức. Lưu ngày giờ dạng số Excel, đánh dấu lệch ngày.

- **Chi tiết thiếu chấm công** có 19 cột như web, gồm cả ba cột nhân sự ẩn mặc định. Tô màu trạng thái và cộng lượt ở cột R.
- **Tổng hợp theo nhân viên** có 10 cột, tách theo nhân viên và đơn vị lịch sử, dòng tổng toàn kỳ. Không gom các ngày trước điều chuyển vào đơn vị mới.

Giới hạn bảo vệ bộ nhớ được chọn cho lần xuất đồng bộ là 9.000 dòng chi tiết, 180.000 ô cả hai sheet và ngân sách theo memory_limit. Trả 422 khi vượt giới hạn, không xuất thiếu trang.

## Kiểm chứng và nghiệm thu

PHP 8.2.0, PHPUnit 10.5.66, SQLite trong bộ nhớ dùng schema từ tệp tham chiếu và dữ liệu tổng hợp. Chạy `php -d date.timezone=Asia/Ho_Chi_Minh vendor/bin/phpunit --do-not-cache-result tests/TestCase/Controller/AttendanceMissingLogsTest.php` đạt 10 bài, 143 xác nhận. Chạy toàn bộ khi bỏ đường dẫn cuối đạt 370 bài, 5.048 xác nhận.

| Ca yêu cầu | Kiểm tra |
|---|---|
| 1–4, 19, 23 | Đủ hai mốc, thiếu từng phía, thiếu cả hai, nhiều ca, trùng, giờ sai, phân loại mâu thuẫn và KPI. Thử truy vấn và chi tiết trên kết nối query_only |
| 5–10 | Nghỉ đủ, nửa đầu, nửa cuối, OFF, lễ, công tác đủ và một phần, đơn chưa duyệt |
| 11–14 | Miễn trực, thiếu bằng chứng, ca thường cùng trực, RT một phần và cả ngày, bằng chứng ca đêm phù hợp |
| 15–18 | Đồng hồ cố định trước ca, trong ca, qua đêm, đã hết ca, có lịch chưa phân tích và không xác định lịch |
| 20–22 | Đổi bộ phận, nghỉ việc sau kỳ, Manual giữ giờ gốc, NoInOut |
| 24 | 51 dòng trên hai trang, đọc lại hai sheet, mã 00001, tên giống công thức, cộng tổng, khác phiên bản trả 409 |
| 25–26 | Thiếu quyền, chỉ xem, chỉ xuất, từ chối cấp cá nhân, hồ sơ xóa, yêu cầu chi tiết ngoài bộ lọc. Chưa có ACL theo bộ phận để thử tài khoản giới hạn riêng |

Smoke Workday và Attendance chế độ v2 cùng bảng chấm công 100 nhân viên đều thành công. Chrome headless chạy template, Bootstrap, jqxWidgets và Common thật với API mô phỏng. Đã kiểm tra giá trị mặc định, đổi trang, ẩn hiện cột, màu, qua đêm, lọc 0, cây đơn vị, làm mới, khóa xuất khi đổi lọc, trạng thái rỗng, modal và escape HTML. Đo SQLite riêng 161 × 31 ngày, 4.991 ca thiếu OUT, trang 100 có 41 dòng, 469 ms và đỉnh 12 MiB. Phiên bản và tổng khớp dữ liệu chuẩn bị xuất. Đây là số đo một lần cho web.

Cần nghiệm thu trên bản sao MySQL được phép và phiên HR thật. Kiểm tra dữ liệu ca đã đổi giờ, công tác chỉ ghi ngày, nửa ngày nghỉ và lịch trực theo chính sách thực tế. Đặc biệt, AttendanceLegacyWorkday::getFirstLast phân loại một lần quẹt từ giữa ca trở đi hoặc có log_type Out thành giờ ra. Sau nghỉ buổi sáng, một lần quẹt đầu buổi chiều vì thế có thể là OUT trong Workday. Báo cáo giữ nguyên mốc, đưa giờ trái với phần ca phải làm vào đối soát. Nếu cần phân biệt theo lịch nghỉ, đề xuất đặc tả và fixture riêng cho bước phân tích ngày công trước khi sửa thuật toán.

## Danh sách tệp

| Tạo mới | Vai trò |
|---|---|
| `data/attendance_missing_logs_permissions.sql` | Danh mục quyền chờ duyệt |
| `src/Enum/AttendanceMissingLogStatus.php` | Nhãn và số lượt |
| `src/Service/Report/WorkdayReportAssignments.php` | Dùng chung lịch sử công tác và phương thức theo dõi |
| `src/Service/Report/AttendanceMissingLogsSource.php` | Nguồn đọc theo lô |
| `src/Service/Report/AttendanceMissingLogClassifier.php` | Nghĩa vụ chấm công, trạng thái và lý do |
| `src/Service/Report/AttendanceMissingLogsReportService.php` | Lọc, KPI, phân trang, chi tiết, dữ liệu xuất |
| `src/Service/Report/AttendanceMissingLogsExcelExporter.php` | Hai sheet |
| `templates/Reports/attendance_missing_logs.php` | Trang và modal |
| `templates/element/Reports/AttendanceMissingLogs/filters.php` | Tìm kiếm |
| `webroot/js/modules/reports/attendance-missing-logs.js` | Common, tải dữ liệu và thao tác |
| `webroot/css/reports/attendance-missing-logs.css` | Bảng cuộn, KPI và màu trạng thái |
| `tests/TestCase/Controller/AttendanceMissingLogsTest.php` | Kiểm thử tích hợp |
| `docs/business/attendance-missing-logs-report.md` | Hướng dẫn và nghiệm thu |

| Chỉnh sửa | Vai trò |
|---|---|
| `config/menu.php`, `config/routes.php`, `config/api.php` | Menu, đường dẫn trang và xử lý lỗi API |
| `src/Controller/ReportsController.php`, `src/Policy/WorkdaysTablePolicy.php` | Action, chuẩn hóa đầu vào và quyền |
| `src/Service/Report/AttendanceLateEarlySource.php` | Dùng lại phần tra lịch sử đã tách, giữ cách lọc báo cáo trễ/sớm |
| `docs/development/hrm-menu-structure.md`, `docs/development/hrm-reporting-architecture.md` | Điều hướng và kiến trúc |
| `docs/handover/project-status.md`, `docs/migration/migration-progress.md` | Tiến độ và mức kiểm chứng |
