# Báo cáo giờ vào/ra

21/12/2026 · Nền `a6395c4` · IMPLEMENTED / UAT_PENDING

## Sử dụng

1. Mở **Báo cáo → Báo cáo chấm công → Báo cáo giờ vào/ra**. Kỳ mặc định từ đầu tháng đến hôm nay theo giờ ứng dụng. Chọn tối đa 31 ngày, tính cả hai đầu và có thể giao tháng.
2. Chọn bộ phận trên cây để lấy cả cấp dưới. Có thể tìm bằng mã hoặc tên và chọn một nhân viên. Các bộ lọc chức vụ, chức danh, nơi làm việc và trạng thái dùng đồng thời. Mặc định xem tất cả.
3. Bật **Chỉ có điểm danh thực tế (vào hoặc ra)** khi cần ít nhất một mốc gốc. Một ca thiếu giờ ra vẫn có thể thỏa điều kiện này. Bỏ chọn để thấy cả ngày nghỉ, thiếu log và lịch miễn chấm công.
4. Nhấn **Tìm kiếm**. Mỗi trang tối đa 50 bản ghi ngày công. Bấm tiêu đề có mũi tên để sắp xếp. Xem ngày giờ đầy đủ, tên ca hoặc loại nghỉ bằng cách trỏ vào ô. **Làm mới** khôi phục mặc định và tìm lại.
5. Chọn **Theo dòng (dọc)** rồi **Xuất Excel** để lọc, sắp xếp hoặc làm PivotTable. Chọn **Theo ngày (ngang)** để xem nhóm cột theo từng ngày. Xuất tất cả trang theo lần tìm gần nhất. Sau khi thay bộ lọc hoặc khi máy chủ báo dữ liệu đã đổi, tìm lại trước khi xuất.

Không có Workday nghĩa là không có dòng đã lưu để báo cáo. Ô trống của bản ngang cũng có thể thuộc dòng phụ hoặc nằm ngoài bộ lọc. Không dùng hai trường hợp này để kết luận vắng mặt.

## Phạm vi và quyền

Theo phạm vi toàn đơn vị của báo cáo bảng chấm công, quyền đọc cho phép xem tất cả nhân viên hợp lệ của đơn vị triển khai. Cây bộ phận là bộ lọc. Chỉ cấp quyền cho vai trò được xem toàn bộ dữ liệu. Giữ quy tắc quyền theo vai trò, ngoại lệ người dùng và quản trị hiện có.

| Quyền | Phạm vi |
| --- | --- |
| `reports.attendance_in_out.view` | Menu, trang, danh mục, tra cứu nhân viên và dữ liệu |
| `reports.attendance_in_out.export` | Xuất XLSX khi đồng thời có quyền xem |

[SQL bổ sung quyền](../../data/attendance_in_out_permissions.sql) thêm tối đa hai mã còn thiếu vào `hrm.permissions`. Chưa áp dụng. Sao lưu và xin duyệt theo môi trường trước khi chạy. Không có DDL, cấp quyền tự động hoặc thay đổi quyền tính công. Sau khi được duyệt, gán qua quản trị quyền và xác nhận lại bằng tài khoản HR. Khi cần ngừng sử dụng, thu hồi quyền theo quy trình của đơn vị. Nhóm Báo cáo nhân sự vẫn chờ báo cáo có route và quyền tương ứng.

## Cột và dữ liệu

Nguồn chính là `workdays`, ghép `employees.id = workdays.employee_id`. Đọc các dòng có cờ xóa bằng 0 hoặc NULL. Mỗi ID ngày công có tối đa một dòng. Tên và mã lấy theo hồ sơ nhân viên, nhãn danh mục lấy theo ID đang tham chiếu.

| Cột | Trường và cách đọc |
| --- | --- |
| STT | Số thứ tự trên toàn kết quả sau lọc và sắp xếp. Bản ngang đánh số dòng trình bày. |
| Mã NV | `employees.code`, giữ dạng chuỗi |
| Tên nhân viên | `employees.employee_name` |
| Bộ phận | `work_histories.org_structure_id` → `org_structures.org_structure_name` |
| Chức vụ | `work_histories.position_id` → `positions.position_name` |
| Chức danh | `work_histories.job_title_id` → `job_titles.job_title_name` |
| Nơi làm việc | `work_histories.location_id` → `locations.location_name` |
| Ngày công | Phần ngày của `workdays.work_date`, dd/MM/yyyy |
| Giờ vào | `workdays.in_time`, HH:mm |
| Giờ ra | `workdays.out_time`, HH:mm |
| Số giờ | `workdays.work_hours`, giờ thập phân, hai chữ số lẻ |
| Trạng thái chấm công | `workdays.status`, `data_type`, phương thức theo ngày và các mốc đã lưu |
| Loại ngày | `workdays.workday_type` gồm Workday, Weekend, Holiday. Ngày làm việc có `leave_type_id` được ghi rõ có nghỉ. |
| Loại nghỉ | `workdays.leave_type_id` → `leave_types.code`, chú thích `name` trên Web |
| Mã ca | `workdays.shift_id` → `shifts.code`, chú thích `shift_name` trên Web |
| Giờ chuẩn ca | `shifts.work_hours` hiện có trong danh mục. Schema thiếu `workdays.shift_hours`. Không dùng `paid_hours`. |

Giờ vào và ra giữ nguyên ngày giờ sau phân tích, kể cả chỉnh sửa thủ công. (+1) là sang hôm sau. Không bù mốc thiếu từ giờ gốc, lịch ca, nhật ký hay trực. Không tính chênh giờ để thay số giờ phân tích. 9,58 là số giờ thập phân. NULL hiển thị — trên Web và ô trống trong Excel, 0 hiển thị 0,00 theo định dạng tiếng Việt. Workday chỉ có một khóa loại nghỉ. Báo cáo không suy diễn thêm các đơn nghỉ khác.

### Lịch sử theo ngày

Dùng finder visible và intersecting của WorkHistories theo lô, áp dụng cùng biên với WorkHistoryService. Ngày hiệu lực tính đến cuối ngày công, ngày hết hiệu lực còn tính từ đầu ngày, ngày nghỉ việc loại ngay từ ngày đó. Nếu thiếu hoặc có nhiều lịch sử đồng thời, giữ một dòng Workday, để trống bốn trường tổ chức và cảnh báo trên kết quả không lọc tổ chức. Các dòng này không thỏa bộ lọc theo bốn trường đó. Không gán đơn vị hiện tại thay lịch sử. Tên danh mục đã đổi hay đã xóa có thể khác thời điểm phân tích vì không có bản chụp nhãn trong Workday.

### Bằng chứng và trạng thái

- Điểm danh cần `in_time_root` hoặc `out_time_root`. Xét `att_grades` có hiệu lực gần nhất tại 00:00 ngày công, ghép `att_grade_types.tracking_method_type`. Loại NoInOut khỏi điểm danh vì phân tích có thể ghi cả hai mốc gốc bằng giờ ca. Nếu không có phương thức hiệu lực, dùng các mốc gốc theo luồng phân tích thông thường. Việc sửa lịch sử phương thức sau phân tích có thể làm thay đổi kết quả lọc. Không kiểm chứng lại thiết bị từ `attendance_logs`.
- Ưu tiên Manual, kế đến Extraordinary (ngoài lịch), NoInOut (miễn), rồi Valid (hợp lệ). Valid có thể là ngày nghỉ đã được xử lý hợp lệ. Ngày làm việc không gắn loại nghỉ dùng MissIn, MissOut, MissInOut. Khi thiếu phân loại, mốc xử lý còn trống cho biết thiếu vào, ra hoặc cả hai. Không dùng cách này cho lễ, nghỉ lịch hoặc ngày có loại nghỉ. Các dòng nghỉ chưa phân loại và không có mốc được hiển thị miễn. Trường hợp còn lại cần đối soát.
- Đếm nhân viên theo ID duy nhất, các số liệu khác theo từng Workday trên tất cả trang. Tổng giờ chỉ cộng giá trị đã biết, làm việc với phần trăm giờ để giữ hai chữ số lẻ. Nếu không có số giờ nào đã biết thì tổng chưa xác định. Hợp lệ, thủ công và thiếu log là các nhóm tách biệt. Chỉ tiêu thiếu log gồm cả thiếu một mốc và thiếu cả hai. Bộ lọc “Thiếu log” chọn riêng trường hợp thiếu cả hai mốc.

## HTTP và hiệu năng

Tất cả route dưới đây dùng GET. API JSON theo envelope của AppController. ApiErrorMiddleware xử lý lỗi cho bốn action dữ liệu.

| Đường dẫn | Chức năng |
| --- | --- |
| `/reports/attendance-in-out` | Trang báo cáo |
| `/reports/get-attendance-in-out-options` | Cây bộ phận, chức vụ, chức danh, địa điểm |
| `/reports/in-out-employees` | Tra cứu có giới hạn theo keyword |
| `/reports/get-attendance-in-out` | filters, rows, summary, pagination, warnings, version |
| `/reports/export-attendance-in-out` | XLSX, layout vertical mặc định hoặc horizontal. Nếu có version, trả 409 khi dữ liệu thay đổi. |

Truy vấn dùng `date_from`, `date_to` dạng YYYY-MM-DD, `org_structure_ids[]` tối đa 300 lựa chọn, `employee_id`, `position_id`, `job_title_id`, `location_id`, `attended_only` 0/1, `attendance_status`, `page`, `sort`, `direction`. Trả 400 cho sai kiểu, 422 cho kỳ đảo, vượt giới hạn hoặc giá trị lọc không còn hiệu lực, 403 khi thiếu quyền.

- Điều kiện ngày từ đầu ngày đến trước 00:00 ngày kế tiếp sau ngày cuối. Đã đối chiếu index `idx_workdays_emp_date`, `idx_workdays_date_status`, `idx_workdays_shift`, `idx_work_histories_1`, `idx_att_grades_1` trong DDL tham chiếu. Chưa đề xuất index mới.
- Sắp xếp tại DB, chốt thứ tự bằng ID. Máy chủ đọc qua kết quả theo lô 500 Workday, tải lịch sử và phương thức theo lô, lọc trước khi tổng hợp, chỉ giữ các dòng thuộc trang cho Web. Mỗi lần đổi trang vẫn phải duyệt tập ứng viên trong kỳ để tính tổng và phiên bản.
- Excel dùng chung kết quả. Bản ngang nhóm theo nhân viên và bốn ID công tác, mỗi ngày xếp theo giờ vào rồi ID, thêm dòng phụ cho ca tiếp theo. Ngày giờ là giá trị Excel có định dạng, số giờ dạng số, mọi chuỗi được giữ nguyên dạng văn bản. Xuất tối đa 10.000 Workday, 180.000 ô kể cả phần trống và còn phụ thuộc RAM theo ước tính 3.200 byte/ô cộng 16 MiB. Vượt giới hạn trả 422 và yêu cầu thu hẹp bộ lọc.

## Tệp triển khai

| Tệp | Trách nhiệm |
| --- | --- |
| `config/menu.php`, `config/routes.php`, `config/api.php` | Điều hướng và đăng ký lỗi |
| `src/Controller/ReportsController.php`, `src/Policy/WorkdaysTablePolicy.php` | Action GET, kiểm quyền, phản hồi JSON và tệp qua ExcelResponseService |
| `data/attendance_in_out_permissions.sql` | Danh mục quyền chờ duyệt |
| `src/Model/Table/WorkHistoriesTable.php` | Finder nhận thêm danh sách ID, vẫn hỗ trợ một ID |
| `src/Service/Report/AttendanceInOutSource.php` | Đọc Workday và gắn lịch sử theo lô |
| `src/Service/Report/AttendanceInOutReportService.php` | Lọc, trạng thái, thống kê, phân trang và phiên bản |
| `src/Service/Report/AttendanceInOutExcelExporter.php` | Hai bố cục PhpSpreadsheet |
| `templates/Reports/attendance_in_out.php`, `templates/element/Reports/AttendanceInOut/filters.php` | Trang và bộ lọc |
| `webroot/js/modules/reports/attendance-in-out.js`, `webroot/css/reports/attendance-in-out.css` | FormSearch, jqxWidgets, bảng cuộn, tải Excel |
| `tests/TestCase/Controller/AttendanceInOutTest.php` | Tích hợp HTTP, SQLite và đọc lại XLSX |
| `docs/business/attendance-in-out-report.md`, `docs/development/hrm-reporting-architecture.md`, `docs/development/hrm-menu-structure.md`, `docs/handover/project-status.md`, `docs/migration/migration-progress.md` | Hướng dẫn, kiến trúc, trạng thái và kiểm chứng |

## Kiểm thử và nghiệm thu

Chạy `php -d date.timezone=Asia/Ho_Chi_Minh vendor/bin/phpunit --do-not-cache-result tests/TestCase/Controller/AttendanceInOutTest.php`. Fixture dùng DDL từ bản tham chiếu và các dòng tổng hợp trong SQLite bộ nhớ. Tám bài, 166 xác nhận. Các nhóm sau bao phủ 20 tình huống trong yêu cầu.

| Ca | Đối chiếu |
| --- | --- |
| 1–7, 10 | Mốc sau phân tích, thiếu từng mốc, thiếu cả hai, mã nghỉ, cuối tuần, lễ, chỉnh tay, NULL và 0 |
| 8–9, 12 | Ca đêm, hai ca một ngày, điều chuyển giữa kỳ, biên ngày và lịch sử chồng lấn |
| 11, 13–15 | Từng bộ lọc, cây cha con, đổi phương thức, NoInOut, mốc tự sinh, trực miễn log không tạo giờ |
| 16–17 | Tải và đọc lại cả hai XLSX trong chế độ query_only, mã có 0 đầu, chuỗi giống công thức, giao năm, ca phụ và đổi đơn vị |
| 18–20 | 527 dòng qua hai lô, trang 11, tổng và xuất mọi trang, quyền trực tiếp và vai trò, 403, 405, 400, 422, 409, kết quả trống và giới hạn tệp ngang thưa |

HR cần xác nhận cách đếm Valid khi có loại nghỉ và cách xử lý dữ liệu cũ thiếu phương thức. Chờ thử trên bản sao MySQL được duyệt, kiểm tra phạm vi tài khoản, giao diện đủ phiên đăng nhập, giới hạn RAM và thời gian tải tệp với dữ liệu sát thực tế. [Kết quả chạy](../migration/migration-progress.md).
