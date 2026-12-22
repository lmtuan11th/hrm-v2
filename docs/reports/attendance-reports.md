# Báo cáo tăng ca, nghỉ phép, trực và ra trực

22/12/2026 · HRM V2 · nền Git `57366a6` cùng phần báo cáo thiếu chấm công đang có trong workspace · IMPLEMENTED / UAT_PENDING

## Mở báo cáo và cấp quyền

Mở **Báo cáo → Báo cáo chấm công**. Ba mục mới nằm sau Báo cáo thiếu chấm công.

| Màn hình | Đường dẫn | Quyền xem | Quyền tải thêm |
|---|---|---|---|
| Báo cáo tăng ca | `/reports/attendance-overtime` | `reports.attendance_overtime.view` | `reports.attendance_overtime.export` |
| Báo cáo nghỉ phép | `/reports/attendance-leaves` | `reports.attendance_leaves.view` | `reports.attendance_leaves.export` |
| Báo cáo trực và ra trực | `/reports/attendance-duties` | `reports.attendance_duties.view` | `reports.attendance_duties.export` |

Quyền xem hiện có phạm vi **toàn tổ chức**. Mọi API yêu cầu đăng nhập và quyền xem của đúng báo cáo. Xuất tệp cần cả hai quyền. Bộ lọc cây đơn vị hỗ trợ đơn vị con và có thể được người xem thay đổi. Hệ thống báo cáo chưa có ánh xạ giới hạn bộ phận theo tài khoản. Chỉ cấp cho người được xem toàn tổ chức. Cần chốt phạm vi lịch sử, nguồn gán đơn vị và kiểm thử ACL riêng trước khi cấp cho tài khoản chỉ được xem một bộ phận.

[SQL danh mục](../../data/attendance_activity_permissions.sql) thêm tối đa 6 mã còn thiếu vào `hrm.permissions`. Không có câu lệnh cấp quyền người dùng hay vai trò. Chưa chạy SQL. Cần sao lưu, xác minh đúng đích và phê duyệt theo môi trường. Sau khi áp dụng, kiểm tra danh mục và cấp từng quyền qua quản trị. Không cần thay đổi schema hay cấu hình chấm công.

## Thao tác chung

1. Chọn từ ngày và đến ngày, mặc định đầu tháng đến hôm nay theo giờ ứng dụng. Giới hạn 93 ngày bao gồm cả ngày đầu và cuối. Chọn bộ phận, nhân viên, danh mục và các điều kiện riêng.
2. Chọn **Lọc thêm** để giới hạn theo lịch sử nhân viên hoặc trạng thái. Bấm **Tìm kiếm**. KPI tính trên toàn bộ phạm vi đã lọc. Mỗi trang hiển thị tối đa 50 dòng. Dấu — chỉ giá trị chưa xác định hoặc không áp dụng. Tổng chỉ cộng giá trị đã biết. Số 0 là giá trị đã xác định.
3. Bấm dòng chi tiết hoặc tên nhân viên để xem nguồn. Modal chỉ đọc. Chọn **Tổng hợp** ở tăng ca và nghỉ phép để chuyển giữa theo nhân viên và theo loại. Báo cáo trực có bốn bảng riêng.
4. **Làm mới** khôi phục lựa chọn ban đầu. **Xuất Excel** tải toàn bộ các bảng theo bộ lọc vừa tìm. Khi bộ lọc hoặc phiên bản dữ liệu thay đổi, tìm lại trước khi xuất.

## Tăng ca

**Đơn vị đối chiếu** là nhân viên, ngày công và ID loại tăng ca. Đơn có nhiều loại có thể đóng góp cho nhiều nhóm. Đơn ngoài trạng thái Approved được hiển thị riêng, không được gán giờ tính của nhóm đã duyệt. Nhóm đã tính nhưng thiếu đơn duyệt được giữ để đối soát. Mở chi tiết để xem các đơn, khoảng thời gian và kỳ công. Tăng ca qua đêm giữ đúng ngày `overtimes.work_date` và ngày giờ đầy đủ của `in_time`, `out_time`.

- `register_hours1..4` ghép với `overtime_type_id1..4`. Các vị trí không cố định loại. Theo AttendanceLegacyEngine, `approved_hours` là giới hạn của cả đơn. Phân bổ tuần tự đến hết số giờ duyệt, sau đó mới lọc loại. KPI giờ duyệt toàn đơn chỉ cộng một lần cho mỗi đơn Approved được chọn. KPI phân bổ chỉ cộng phần của loại được chọn. Hai số có thể khác khi lọc theo loại hoặc khi giờ duyệt vượt giờ đăng ký.
- `attendance_items.overtime_type_id1..4` và `overtime_hours1..4` là kết quả ngày theo loại. Không cộng lại tám ô tổng tháng. Chênh lệch là số giờ đã tính trừ số giờ duyệt phân bổ, chỉ lấy các nhóm đối chiếu được. Giữ NULL khi chưa có số liệu và đưa kết quả trùng kỳ hoặc ca vào đối soát. Nhóm duyệt chưa có chi tiết công là chưa tính. Có chi tiết công nhưng thiếu ô loại tương ứng thì cần đối soát.
- Workday không lưu giờ phân tích theo loại tăng ca. Không có nguồn độc lập cho số giờ đã quy đổi. Giữ trống phần chưa có số liệu. Hệ số và hình thức hưởng lấy theo danh mục hiện tại `overtime_types`, dùng OvertimeType và OvertimePaymentType. Không nhân hệ số, tính tiền hay tạo nghỉ bù.
- KPI nhân viên, đơn được đếm duy nhất trong phạm vi lọc. Tổng hợp nhân viên có cột giờ đã tính theo mã loại động. Tổng hợp loại có giờ đăng ký, phân bổ, đã tính và chênh lệch. Chọn **Chênh lệch** để xem nhóm có hai giá trị và chênh lệch khác 0.

## Nghỉ phép

**Đơn vị chi tiết** là một đơn `leave_days` giao kỳ. Ví dụ đơn từ 28/11 đến 03/12 xuất hiện trong báo cáo tháng 12. Tổng toàn đơn tính theo lịch trên cả khoảng. Cột thuộc kỳ chỉ dùng ngày giao với kỳ và bộ lọc lịch sử. KPI đã duyệt và cột động nhân viên chỉ dùng Approved. Đơn hủy, từ chối và chưa duyệt vẫn tra được. Không đọc chứng từ, thông tin y tế hoặc ghi chú tự do. Do thiếu trường lý do riêng đã phân loại an toàn, cột lý do chỉ nêu tên loại nghỉ.

- Dùng `attendance_items`, sau đó `workdays`, sau đó lịch cá nhân và lịch đơn vị với AttendanceLegacyRoster. Áp dụng `holidays`, `att_grade_types.holiday_leave_id`, `leave_types.remove_holiday` và đơn đủ ngày hoặc hai nửa bổ sung nhau. OFF đóng góp 0. Không có căn cứ xác định ca thì để trống.
- Theo LeaveDurationType, Full là 1 ngày làm việc, FirstHalfShift và LastHalfShift là 0,5. MiddleShift dùng khoảng thực tế trừ phần giao giờ nghỉ giữa ca rồi chia cho `shifts.work_hours`. Không ấn định tám giờ. Khoảng giữa ca qua nhiều ngày, dữ liệu trùng ca hoặc thiếu mẫu số cần HR đối soát. Đơn dài hơn 366 ngày chênh lệch giữa hai mốc vẫn xét phần trong kỳ, để trống tổng toàn đơn nhằm giới hạn lượng dữ liệu đọc.
- `attendance_items.leave_type_id1..3` ghép với `leave_hours1..3` rồi chia theo giờ ca tương ứng. Không cộng lại các ô tổng tháng. Nếu cùng một loại lặp trong nhiều ô của một dòng, hoặc nhiều ca không có cách quy đổi rõ ràng, giữ chưa xác định. Không dùng danh mục ca đã sửa sau mốc tính khi có thể phát hiện thay đổi.
- Nhiều đơn duyệt cùng ngày và loại dùng chung một kết quả. Cột kết quả riêng của từng đơn không chứa phần chung. Tổng chỉ cộng một lần khi bộ lọc bao gồm đủ các đơn đó. KPI ngày chưa ghi nhận lấy phần ngày đăng ký đã duyệt còn thiếu ở các ngày có thể xác định, tách số đơn duyệt cần đối soát. Chênh lệch chỉ xét đơn có thể so sánh.
- Mã, tên, tỷ lệ công ty và bảo hiểm lấy từ `leave_types`. Không biến ngày lễ, công tác hay thai sản ngoài `leave_days` thành đơn và không tính số dư phép năm. Nếu có kết quả tự động trùng loại và trùng ngày với đơn, cần kiểm tra nguồn vì các ô ngày không có ID đơn.

## Trực và ra trực

- **Chi tiết trực** đọc `employee_duties`, `duty_types` và `duty_policies`. Phân biệt Draft, Pending, Approved, Rejected, Cancelled. Có lịch duyệt chưa chứng minh đã có kết quả xác nhận. Ưu tiên mã, tên, yêu cầu log và phương thức xác nhận đã lưu. Gắn nhãn hiện tại khi dùng cấu hình bù thông tin. Không chạy DutyEvidenceService hay DutyCreditEngine để xác nhận lại.
- **Chi tiết ra trực** đọc `duty_rests` theo rest_date, liên kết employee_duty_id với lịch nguồn của chính nhân viên, kể cả ngày trước kỳ. Phân biệt nghỉ sáng, chiều, cả ngày và ở lại làm theo DutyFields. Giữ nguyên worked_mask đã lưu.
- **Đối soát công trực** lấy các bản ghi `duty_daily_adjustments` qua DutySnapshot, kiểm tra attendance_id và employee_id cùng nguồn. Đọc giá trị base_paid_days, target_paid_days và adjustment_paid_days đã lưu. Dùng AttendanceSymbolResolver và danh mục ký hiệu theo ngày, gồm mã trực lịch sử khi có. Xem modal để đọc ID nguồn, source_duty_ids, duty_policy_id, duty_credit_rule_id, verified_mask, worked_mask, calculated_at, nội dung nghiệp vụ của verification_snapshot và thông tin quy tắc hiện tại từ duty_credit_rules.
- **Tổng hợp theo nhân viên** đếm từng lịch và từng đơn ra trực. Số lịch xác nhận dựa trên liên kết với kết quả lưu. Lượt đã tính gồm kết quả có quy tắc kể cả điều chỉnh 0. Đơn được duyệt thiếu kết quả lưu là chưa tính. Chỉ kết luận chưa có quy tắc với khoản trực ghi nhận tracking_only thiếu ID quy tắc. Ghi nhận có quy tắc nhưng chỉ theo dõi được tách riêng. Cảnh báo khi cấu hình hoặc nguồn hiện nay khác lúc tính.
- Một khoản có nhiều lịch không phân bổ lại cho từng lịch. Nếu lọc một phần nhóm, vẫn xem được nguồn nhưng không cộng toàn bộ khoản vào nhóm con. Khi có cả RT và trực, đọc theo thứ tự RT rồi trực. Chỉ tổng hợp điều chỉnh đã lưu một lần mỗi khoản, bao gồm số âm và 0 như DutyCreditEngine. Không cộng công gốc hay mục tiêu của các bước nối tiếp, không cộng thêm vào paid_work_day. Kỳ hoặc ca xung đột được cảnh báo và loại khỏi tổng tiền công quy đổi theo ngày.

## Kiến trúc và dữ liệu

ReportsController dùng action trang riêng và 5 API GET có hậu tố `/options`, `/employees`, `/data`, `/detail`, `/export` trên mỗi đường dẫn. Mọi API kiểm tra WorkdaysTablePolicy. Employee lookup dùng OptionService. Trang dữ liệu nhận tab và page. Chi tiết kiểm tra lại bộ lọc, nhân viên, tab và khóa dòng trước khi trả nguồn. Hồ sơ xóa và tham chiếu hết hiệu lực bị loại. Khi xuất, phiên bản được đối chiếu với kết quả đã xem. Dữ liệu thay đổi trả 409. Khoảng ngày sai thứ tự hoặc quá giới hạn trả 422.

AttendanceActivityReport đọc bằng CakePHP Query Builder theo lô 64 nhân viên. WorkdayReportAssignments tra work_histories theo từng ngày. Thông tin phòng ban, chức vụ, chức danh, nơi làm việc, loại nhân viên dùng cùng quy tắc với báo cáo thiếu chấm công. Giữ hồ sơ đã nghỉ sau kỳ. Nếu có điều chuyển, dòng tổng hợp nhân viên liệt kê các đơn vị lịch sử đã chọn. Lịch sử thiếu hoặc chồng lấn được cảnh báo. Khi lọc đơn vị, ngày chưa xác định đơn vị không được chọn.

Kết quả tính công lấy ngày thực tế attendance_items.attendance_date qua attendances.id. Không suy luận ngày phát sinh theo attendance_month. Các quan hệ nhiều dòng được tải riêng. Bộ lọc nghiệp vụ chạy trước phân trang, KPI và phiên bản dùng toàn bộ tập chọn. Excel nhận cùng dữ liệu, không truy vấn lại trong lớp định dạng.

Đã kiểm tra chỉ mục hiện tại gồm idx_overtimes_employee_work_date, idx_leave_days_employee_deleted_dates, idx_work_histories_1, idx_attendances_1, idx_attendance_items_1, idx_workdays_emp_date, idx_employee_duties_emp_date, idx_duty_rests_emp_date, idx_duty_daily_adjustments_emp_date và idx_duty_daily_adjustments_attendance. Chưa đề xuất thêm chỉ mục trước khi đo trên MySQL.

## Excel

| Tên tệp với hai mốc yyyyMMdd | Các sheet theo thứ tự |
|---|---|
| `Bao_cao_tang_ca_yyyyMMdd_yyyyMMdd.xlsx` | Chi tiết tăng ca, Tổng hợp theo nhân viên, Tổng hợp theo loại tăng ca |
| `Bao_cao_nghi_phep_yyyyMMdd_yyyyMMdd.xlsx` | Chi tiết đơn nghỉ, Tổng hợp theo nhân viên, Tổng hợp theo loại nghỉ |
| `Bao_cao_truc_va_ra_truc_yyyyMMdd_yyyyMMdd.xlsx` | Chi tiết trực, Chi tiết ra trực, Đối soát công trực, Tổng hợp theo nhân viên |

Dùng PhpSpreadsheet và ExcelResponseService. Mỗi bảng có tiêu đề, kỳ, giờ xuất, bộ lọc, dòng tổng, viền, màu trạng thái, AutoFilter và cố định tại D6. Ngày giờ ghi dạng số, mã và văn bản giống công thức giữ dạng chuỗi. Bảo vệ lần xuất đồng bộ ở 180.000 ô toàn tệp, tối đa 500 cột mỗi bảng và ngân sách memory_limit của PHP. Khi vượt giới hạn, thu hẹp kỳ hoặc bộ phận. Không cắt bớt dòng để tạo tệp.

## Tiến độ và kiểm thử

| Phase | Kết quả trên workspace |
|---|---|
| 1 | Đối chiếu schema tham chiếu, SQL nâng cấp trực, controller và engine, enum, báo cáo hiện hữu. Thêm menu, route, chính sách, danh mục quyền và lớp dùng chung |
| 2 | Tăng ca đã có web, modal, 3 sheet. Thử nhiều đơn, bốn ô, ba hình thức hưởng, qua năm, trạng thái đơn, chênh lệch, NULL và 0 |
| 3 | Nghỉ phép đã có web, modal, 3 sheet. Thử giao tháng, OFF, lễ, các thời lượng, ca 7,5 giờ, loại mới, nhiều đơn cùng loại và lọc một phần |
| 4 | Trực và RT đã có 4 bảng và 4 sheet. Thử nhiều lịch, nhiều bước, điều chỉnh 0, âm, dương, thay đổi chính sách, thiếu quy tắc, ký hiệu và snapshot |
| 5 | Hồi quy, rà quyền và phân trang, đọc lại XLSX, đo hiệu năng và cập nhật tài liệu. Còn nghiệm thu HR và MySQL |

- PHP 8.2.0, PHPUnit 10.5.66, SQLite trong bộ nhớ dùng schema tham chiếu và dữ liệu tổng hợp. Chạy `php -d date.timezone=Asia/Ho_Chi_Minh vendor/bin/phpunit --do-not-cache-result tests/TestCase/Controller/AttendanceActivityTest.php` đạt 12 bài, 255 xác nhận. Bỏ đường dẫn cuối để chạy toàn bộ, đạt 382 bài và 5.303 xác nhận. Có kiểm tra từ chối quyền, hồ sơ xóa, ngoài bộ lọc, điều chuyển, nghỉ việc, trùng kỳ, đổi phiên bản và query_only.
- Smoke `php tests/smoke/workday-v1-parity.php v2`, `php tests/smoke/attendance-v1-parity.php v2`, `php tests/smoke/attendance-timesheet.php 100` đạt. Chưa đối chiếu trực tiếp checkout V1 hoặc Starter độc lập.
- 13 file PHP đạt php -l. PHP_CodeSniffer không có lỗi, còn sáu cảnh báo dòng dài có sẵn ở config/api.php và config/routes.php. Node tích hợp VS Code kiểm tra cú pháp JS đạt. Chrome headless dùng template, Bootstrap, jqxWidgets và Common thật cùng API mô phỏng trên cả ba màn hình. Đã thử mặc định, phân trang, tab, nhóm loại, cây, lọc 0, làm mới, modal, xử lý HTML và kết quả rỗng.
- Đo một lần với 100 nhân viên × 10 ngày trên SQLite query_only. Cùng phiên PHP, có tái sử dụng vùng nhớ. Web trang hai và xuất toàn bộ có cùng phiên bản và KPI. Dữ liệu trực trong đo tải là lịch duyệt chưa có snapshot.

| Báo cáo | Dòng chi tiết | Web | Tạo XLSX gồm truy vấn | Đỉnh bộ nhớ khi xuất |
|---|---:|---:|---:|---:|
| Tăng ca | 2.000 | 187 ms | 6.005 ms | 70 MiB |
| Nghỉ phép | 1.000 | 75 ms | 2.622 ms | 64 MiB |
| Trực | 1.000 | 55 ms | 3.391 ms | 64 MiB |

**Nghiệm thu còn mở.** Kiểm tra trên bản sao MySQL được phép, đăng nhập bằng vai trò HR thực tế, đối chiếu kỳ có nhiều ca, đơn trùng, thay đổi giờ ca và snapshot cũ. Xác nhận cách hiển thị lý do nghỉ, giới hạn xuất, trường hợp ngày chưa xác định và nhu cầu giới hạn quyền theo đơn vị. Không áp dụng SQL, thay đổi workflow, chạy lại công hay triển khai trong phiên này.

## Danh sách tệp của đợt này

| Tạo mới | Vai trò |
|---|---|
| `data/attendance_activity_permissions.sql` | Sáu mã quyền |
| `src/Service/Report/AttendanceActivityReport.php` | Truy vấn, lịch sử, bộ lọc, phân trang, tổng hợp và phiên bản |
| `src/Service/Report/AttendanceOvertimeReportService.php` | Đối chiếu tăng ca |
| `src/Service/Report/AttendanceLeaveReportService.php` | Thời lượng nghỉ và đối chiếu ngày |
| `src/Service/Report/AttendanceDutyReportService.php` | Lịch, ra trực và đối soát snapshot |
| `src/Service/Report/AttendanceActivityExcelExporter.php` | Định dạng Excel dùng chung |
| `templates/Reports/attendance_activity.php` | Trang, tab và modal |
| `templates/element/Reports/AttendanceActivity/filters.php` | Bộ lọc |
| `webroot/js/modules/reports/attendance-activity.js` | Tìm kiếm, tab, chi tiết và tải tệp |
| `webroot/css/reports/attendance-activity.css` | KPI, bảng và trạng thái |
| `tests/TestCase/Controller/AttendanceActivityTest.php` | Kiểm thử tích hợp |
| `docs/reports/attendance-reports.md` | Hướng dẫn và checkpoint |

| Cập nhật | Vai trò |
|---|---|
| `config/menu.php`, `config/routes.php`, `config/api.php` | Điều hướng, GET và xử lý lỗi API |
| `src/Controller/ReportsController.php`, `src/Policy/WorkdaysTablePolicy.php` | Controller và quyền từng màn hình |
| `docs/development/hrm-menu-structure.md`, `docs/development/hrm-reporting-architecture.md` | Kiến trúc và menu |
| `docs/handover/project-status.md`, `docs/migration/migration-progress.md` | Trạng thái, kết quả và điều kiện mở |

Giữ nguyên phần báo cáo thiếu chấm công đã có trong workspace. Khi tích hợp cần có cả lớp WorkdayReportAssignments của đợt đó.
