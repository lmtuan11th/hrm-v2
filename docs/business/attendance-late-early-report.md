# Báo cáo đi trễ, về sớm

21/12/2026 · Nền `1ce5730` · IMPLEMENTED / UAT_PENDING

## Tra cứu và xuất tệp

1. Vào **Báo cáo → Báo cáo chấm công → Báo cáo đi trễ, về sớm** tại `/reports/attendance-late-early`. Mặc định từ đầu tháng đến hôm nay, tính cả hai đầu, tối đa 31 ngày.
2. Chọn bộ phận trên cây để bao gồm các đơn vị con. Có thể tìm theo mã hoặc họ tên rồi chọn nhân viên. **Lọc thêm** mở loại và nhóm nhân viên, chức vụ, chức danh, nơi làm việc và ca.
3. Mặc định **Có đi trễ hoặc về sớm** theo **Trước làm tròn** để thấy cả lượt được miễn sau công thức. Đổi sang **Sau làm tròn** để dùng cặp phút sau xử lý. Chọn **Tất cả** để xem cả ca không áp dụng. Có thể thu hẹp theo nguồn máy, chỉnh sửa thủ công và nhóm tổng phút.
4. Nhấn **Tìm kiếm**. Dòng căn cứ thống kê cho biết số phút đang dùng cho phân loại và KPI. Bấm tiêu đề mã, tên, ngày hoặc cột phút để đổi thứ tự. **Hiện thêm 5 cột nhân sự** mở các cột E–I. Trỏ vào giờ để xem ngày giờ đầy đủ. **Làm mới** khôi phục mặc định và tìm lại.
5. Nhấn **Xuất Excel** để tải toàn bộ trang theo bộ lọc đã tìm. Nếu bộ lọc hoặc dữ liệu thay đổi, cần tìm lại. Sheet **Chi tiết trễ sớm** có một dòng mỗi Workday và tổng theo căn cứ đã chọn. Sheet **Tổng hợp nhân viên** có một dòng mỗi cặp nhân viên và bộ phận lịch sử. Người chuyển đơn vị có thể xuất hiện ở nhiều dòng. Tổng số nhân viên vi phạm vẫn đếm ID duy nhất.

Ví dụ, một ca trễ 5 phút có kết quả sau làm tròn bằng 0 và không về sớm. Ca xuất hiện trong bộ lọc mặc định. Khi chuyển sang sau làm tròn, chọn **Không phát sinh phút trễ/sớm đã xác định** để xem lại ca đó.

## Nguồn và cột chi tiết

Chỉ đọc Workday đã lưu. Không mở lịch để sinh thêm dòng khi thiếu Workday. Không gọi luồng tính công, phân tích, xử lý nghỉ, tăng ca, trực hay ra trực. Các mốc và số phút không được suy ra từ nhật ký hoặc phép trừ hai thời điểm.

| Cột | Ý nghĩa | Nguồn |
| --- | --- | --- |
| A | STT | Thứ tự toàn bộ kết quả sau lọc và sắp xếp |
| B–C | Mã NV, tên nhân viên | `employees.code`, `employees.employee_name` theo `workdays.employee_id` |
| D | Bộ phận | `work_histories.org_structure_id` → `org_structures.org_structure_name` |
| E | Chức vụ | `work_histories.position_id` → `positions.position_name` |
| F | Chức danh | `work_histories.job_title_id` → `job_titles.job_title_name` |
| G | Loại nhân viên | `work_histories.employee_type_id` → `employee_types.employee_type_name` |
| H | Nhóm nhân viên | `work_histories.employee_group_id` → `employee_groups.employee_group_name` |
| I | Nơi làm việc | `work_histories.location_id` → `locations.location_name` |
| J | Ngày công | `workdays.work_date`, định dạng dd/MM/yyyy |
| K | Ca | `workdays.shift_id` → `shifts.code` hoặc `shift_name` nếu mã NULL |
| L | Loại nghỉ | `workdays.leave_type_id` → `leave_types.code`, tên trong chú thích Web |
| M–N | Giờ vào, ra đã xử lý | `workdays.in_time`, `out_time` |
| O–P | Giờ vào, ra gốc lưu trên Workday | `workdays.in_time_root`, `out_time_root` |
| Q–R | Phút trễ, sớm trước làm tròn | `workdays.late_min`, `early_min` |
| S–T | Phút trễ, sớm sau làm tròn | `workdays.late_min_round`, `early_min_round` |
| U | Tổng phút | Q + R hoặc S + T khi xác định được cả hai thành phần và ca áp dụng |
| V | Phân loại | Không phát sinh, dưới 2 giờ, từ 2 giờ trở lên, cần đối soát hoặc không áp dụng |
| W | Trạng thái | `workdays.status`, `data_type`, `workday_type`, loại nghỉ, mốc giờ và phương thức theo ngày |

Ca đêm giữ nguyên ngày công. Giờ hiển thị HH:mm, (+1) chỉ ngày kế tiếp. Excel lưu ngày giờ dạng số và giữ ngày thực của các mốc. Mã, tên và chuỗi giống công thức đều xuất dạng văn bản. Workday không có bản chụp giờ bắt đầu và kết thúc ca. Hai cột này cùng bộ lọc giờ bắt đầu được bỏ qua vì `shifts.time_start` và `time_end` chỉ phản ánh cấu hình hiện có. Tên danh mục có thể thay đổi theo thời gian.

### Lịch sử công tác và phương thức

Dùng cùng finder `visible`, `intersecting` và bảng tham chiếu `WorkHistoriesTable::REFERENCES` như báo cáo giờ vào/ra. Trong mỗi lô, chọn lịch sử có hiệu lực đến cuối ngày công, ngày hết hiệu lực còn bao gồm ngày đó và ngày nghỉ việc phải sau ngày công. Chỉ sử dụng khi có đúng một bản ghi. Nếu thiếu hoặc chồng lấn, giữ một dòng Workday, để trống các trường tổ chức và cảnh báo. Dòng này không khớp bộ lọc theo thông tin lịch sử. Không lấy đơn vị hiện tại bù vào lịch sử.

Phương thức chấm công dựa trên `att_grades` có hiệu lực gần nhất đến 00:00 ngày công, ghép với `att_grade_types.tracking_method_type`. Phương thức trống được xử lý như điều kiện trong `analyseLateEarly()`. Lịch sử phương thức bị sửa sau ngày phân tích có thể ảnh hưởng cách diễn giải dữ liệu. Nhóm nhân viên dùng danh mục riêng.

### Phút, NULL và ngưỡng

- `late_min` và `early_min` là kết quả trước công thức. Thuật toán đã xét khoảng nghỉ giữa ca, nghỉ đầu, cuối hoặc giữa ca và điều chỉnh thai sản. `late_min_round` và `early_min_round` là kết quả sau công thức từng phía. Quy tắc nửa ca đầu tính đủ có thể đặt cả hai bằng 0. Báo cáo giữ các số đã lưu, kể cả khi cấu hình ca hoặc công thức thay đổi.
- `analyseLateEarly()` chỉ lưu phút gốc dương và `roundMinutes(null)` trả NULL. Với ngày làm việc nguồn máy, ca có ID, phương thức phù hợp, đủ giờ xử lý, không báo thiếu mốc, có đủ hai mốc gốc hoặc có số phút gốc đã lưu, NULL phía không phát sinh được hiển thị 0. Khi cả phút gốc và sau công thức phía đó là NULL, cùng quy ước áp dụng cho phía sau công thức.
- Nếu phút gốc dương mà kết quả sau làm tròn là NULL, giữ kết quả sau ở trạng thái chưa biết. Hai giờ đã xử lý có thể được điền vào cuối kỳ, vì vậy hai mốc này riêng lẻ chưa đủ để khẳng định 0 phút. Manual giữ số đã chỉnh, không tự điền số cho phía còn thiếu. Dữ liệu âm hoặc sai độ chính xác của DECIMAL(10,2) cần đối soát.
- Thiếu vào, thiếu ra, thiếu cả hai hoặc thiếu kết quả cần thiết thì tổng chưa xác định. Không kết luận vắng mặt. Lễ, nghỉ lịch, NoInOut và dòng nghỉ không đủ mốc không có cờ thiếu log thuộc nhóm không áp dụng. Giờ gốc của NoInOut có thể do lịch sinh. Báo cáo không dùng chúng để tạo vi phạm. Không ghi thay đổi vào dữ liệu chấm công.
- Web dùng — và Excel để trống với giá trị chưa xác định. 0 là số đã biết. Tổng bằng 0 không vi phạm. Tổng dương dưới 120 thuộc **Dưới 2 giờ**, từ đúng 120 thuộc **Từ 2 giờ trở lên**. Phân nhóm này chỉ phục vụ tra cứu.

### KPI

Toàn bộ KPI tính sau tất cả bộ lọc và trước phân trang. Mỗi ca có thể có một lượt đi trễ và một lượt về sớm khi từng phía lớn hơn 0. Số nhân viên đếm ID duy nhất có phát sinh. Số ngày đếm cặp nhân viên và ngày công duy nhất có phát sinh, bao gồm trường hợp nhiều ca. Số dòng đối soát đếm Workday phân loại cần đối soát.

Tổng phút chỉ cộng các thành phần xác định theo căn cứ đã chọn. Nếu chỉ xác định được một phía, số phút và lượt của phía đó vẫn được tính, còn tổng của riêng dòng để trống. Vì vậy khi có dòng đối soát, cần so tổng hai phía thay vì chỉ cộng cột U. Một chỉ tiêu không có thành phần nào xác định được để trống. Số phút được cộng theo đơn vị 0,01 phút để giữ độ chính xác của schema.

## Quyền và API

Quyền xem toàn tổ chức `reports.attendance_late_early.view` bảo vệ menu, trang, danh mục, lookup và kết quả. Xuất cần thêm `reports.attendance_late_early.export`. Chính sách WorkdaysTablePolicy dùng PermissionService hiện có, gồm quyền vai trò và từ chối trực tiếp. Bộ phận là bộ lọc. Chỉ cấp cho người được xem dữ liệu toàn tổ chức.

[SQL danh mục quyền](../../data/attendance_late_early_permissions.sql) thêm tối đa hai mã còn thiếu vào `hrm.permissions`. Chưa chạy. Phải xác nhận đích, sao lưu và được duyệt theo môi trường trước khi áp dụng. Gán vai trò trong quản trị quyền. Không có DDL hoặc gán quyền tự động. Muốn ngừng sử dụng thì thu hồi quyền tương ứng. Nhóm Báo cáo nhân sự chờ báo cáo có action và quyền riêng.

| GET dưới `/reports/` | Nội dung |
| --- | --- |
| `attendance-late-early` | Trang độc lập |
| `get-attendance-late-early-options` | Cây bộ phận và các danh mục |
| `late-early-employees` | Tra cứu nhân viên giới hạn theo keyword |
| `get-attendance-late-early` | Envelope JSON chứa filters, basis_label, rows, summary, pagination, warnings, version |
| `export-attendance-late-early` | XLSX gồm hai sheet. Nếu có version và dữ liệu đã đổi, trả 409. |

- `date_from`, `date_to` dạng YYYY-MM-DD, `org_structure_ids[]` tối đa 300 lựa chọn, `employee_id`, `employee_type_id`, `employee_group_id`, `position_id`, `job_title_id`, `location_id`, `shift_id`, `status` (Machine hoặc Manual).
- `minute_basis` nhận original hoặc rounded. `violation_type` nhận any, all, late, early, both, none, review. `band` nhận under, over hoặc trống. `page` từ 1, 50 dòng mỗi trang. `sort` theo mã, tên, ngày, bốn trường phút hoặc tổng phút, `direction` ASC/DESC.
- Kiểm tra ID và kiểu tham số, phương thức HTTP, quyền, danh mục hoạt động và kỳ. HTTP 400 cho sai kiểu, 403 thiếu quyền, 405 sai phương thức, 422 cho bộ lọc không hợp lệ, xuất trống hoặc vượt giới hạn.
- Truy vấn giữ chỉ mục cột ngày với cận trên trước ngày kế tiếp. Đã kiểm tra `idx_workdays_emp_date`, `idx_workdays_date_status`, `idx_workdays_shift`, `idx_work_histories_1`, `idx_att_grades_1`. Chưa đề xuất index mới. Nạp lịch sử và phương thức theo lô 500 Workday. Tổng toàn kỳ cần duyệt lại tập ứng viên mỗi lần tìm. Với sắp xếp phút, máy chủ giữ khóa sắp xếp theo ID, đặt giá trị chưa biết cuối danh sách rồi nạp lại tối đa một trang. Kiểm tra phiên bản không thay thế một bản chụp DB khi có sửa đồng thời.
- Giới hạn xuất đồng bộ 7.500 dòng chi tiết, 180.000 ô cho cả hai sheet và ước lượng bộ nhớ 3.200 byte/ô cộng 16 MiB. Vượt giới hạn trả lỗi để thu hẹp kỳ hoặc bộ phận. Không cắt bớt kết quả.

## Tệp triển khai

| Tệp | Mục đích |
| --- | --- |
| `config/menu.php`, `config/routes.php`, `config/api.php` | Menu, route trang, đăng ký lỗi |
| `src/Controller/ReportsController.php`, `src/Policy/WorkdaysTablePolicy.php` | GET, kiểm quyền và trả dữ liệu |
| `data/attendance_late_early_permissions.sql` | Danh mục quyền chờ duyệt |
| `src/Service/Report/AttendanceLateEarlySource.php` | Đọc dữ liệu theo lô |
| `src/Service/Report/AttendanceLateEarlyReportService.php` | Lọc, phân loại, KPI, tổng hợp theo người và bộ phận, phân trang |
| `src/Service/Report/AttendanceLateEarlyExcelExporter.php` | Định dạng hai sheet từ cùng kết quả |
| `templates/Reports/attendance_late_early.php`, `templates/element/Reports/AttendanceLateEarly/filters.php` | Bảng và bộ lọc |
| `webroot/js/modules/reports/attendance-late-early.js`, `webroot/css/reports/attendance-late-early.css` | Tìm kiếm, sắp xếp, hiển thị và tải tệp |
| `tests/TestCase/Controller/AttendanceLateEarlyTest.php` | Tích hợp HTTP, quyền, dữ liệu mẫu, đọc lại Excel |
| `docs/business/attendance-late-early-report.md`, `docs/development/hrm-reporting-architecture.md`, `docs/development/hrm-menu-structure.md`, `docs/handover/project-status.md`, `docs/migration/migration-progress.md` | Hướng dẫn và bàn giao |

## Kiểm chứng và nghiệm thu

Chạy `php -d date.timezone=Asia/Ho_Chi_Minh vendor/bin/phpunit --do-not-cache-result tests/TestCase/Controller/AttendanceLateEarlyTest.php`. Dữ liệu mô phỏng trên SQLite bộ nhớ, tạo bảng theo DDL tham chiếu. Tám bài tích hợp, 206 xác nhận.

| Ca trong yêu cầu | Kiểm tra |
| --- | --- |
| 1–8, 24–25 | Đúng giờ, trễ 5, sớm 10, cả hai, làm tròn về 0, 119, 119,99, 120 và trên 120, đổi căn cứ, thiếu kết quả sau công thức |
| 9–12, 19 | Tạo fixture bằng hàm phân tích hiện tại cho nghỉ đầu, cuối và giữa ca, thai sản, nửa ca tính đủ. Đổi giờ ca mẫu rồi kiểm tra kết quả đã lưu |
| 13–18, 20–21 | Thiếu một hoặc hai mốc, mốc bù, NoInOut, chuyển phương thức, ca đêm, Manual, cuối tuần, lễ và trực miễn log |
| 22–23 | Nhiều ca một ngày, chuyển bộ phận, lọc đủ danh mục, ngày chồng lấn hoặc khuyết lịch sử |
| 26–27 | 527 dòng qua hai lô, trang 11, sắp xếp phút, tổng mọi trang, đọc lại XLSX, kiểm tra hai sheet, mã có số 0 đầu, chống công thức, 409 và query_only |
| 28 | Kiểm quyền xem và xuất riêng, quyền vai trò, từ chối trực tiếp, 400, 403, 405, 422 và dữ liệu trống |

Cần HR xác nhận cách hiển thị dữ liệu cũ thiếu mốc gốc, Manual thiếu một thành phần và quy tắc cộng phía đã biết. Thử đăng nhập HR, phạm vi quyền, dữ liệu biên hiệu lực, tải đồng thời và giới hạn bộ nhớ trên bản sao MySQL đã duyệt. [Kết quả chạy](../migration/migration-progress.md).
