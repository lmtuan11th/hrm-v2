# ESS 03 — Chấm công và trực

31/12/2026 · Nền Git `865de17` · Đã triển khai, chờ nghiệm thu. [ESS 01](phase-01.md) · [ESS 02](phase-02.md) · [Roadmap](roadmap.md) · [SQL đăng ký quyền](../../data/ess_phase03_permissions.sql)

## Màn hình và quyền

Các trang render phía server bằng layout Portal, dùng GET và bộ lọc trong URL. Mỗi lần tải trang kiểm tra lại tài khoản, liên kết nhân viên và `portal.access` qua PortalIdentity và PortalAccessPolicy. PortalAttendancePolicy kiểm tra thêm quyền chức năng cho cả menu và controller. Quyền riêng Deny ưu tiên. ADMIN phải có quyền Portal rõ ràng và chỉ xem hồ sơ của nhân viên liên kết.

| Menu Thời gian làm việc | Route | Quyền bổ sung | Bộ lọc |
| --- | --- | --- | --- |
| Lịch làm việc | /portal/work-schedules | portal.work_schedule.view | date YYYY-MM-DD, view month hoặc week |
| Giờ vào ra | /portal/attendance-logs | portal.attendance_logs.view | from, to YYYY-MM-DD, type In hoặc Out, tối đa 93 ngày |
| Bảng công | /portal/attendance | portal.attendance.view | month YYYY-MM |
| Lịch trực | /portal/duties | portal.duties.view | month YYYY-MM |
| Lịch sử tăng ca | /portal/overtimes | portal.overtime.view | month YYYY-MM |

Mặc định dùng ngày hoặc tháng hiện tại. Tuần bắt đầu thứ Hai. Lịch có nút chuyển kỳ và về hôm nay. Bấm ngày để mở chi tiết trên cùng trang. Response dùng private, no-store. Tham số ngoài danh sách, payload và header đổi nhân viên bị từ chối. Chi tiết ngày được tải cùng kỳ, không nhận ID nhân viên, bảng công, ngày công hoặc đơn trực từ trình duyệt.

## Nguồn dữ liệu và quy tắc

| Chỉ tiêu | Nguồn và cách hiển thị |
| --- | --- |
| Lịch cá nhân và đơn vị | WorkdayReportAssignments xác định lịch sử theo ngày. AttendanceLegacyRoster::getShifts dùng rosters, org_rosters và tuần ISO. Off ưu tiên. getShiftTimes lấy giờ từ shifts, giữ ngày kết thúc của ca qua đêm và thời gian nghỉ. holidays xác định ngày lễ. |
| Ca mặc định | Bảy cột shift_*_id của att_grade_types theo att_grades có hiệu lực. Chỉ hiển thị tham khảo khi thiếu lịch, không có lịch cá nhân, lịch đơn vị hay ca đã ghi nhận. Không thay thế Off hoặc ngày lễ. |
| Nhiều ca | Lịch hiển thị ca kế hoạch và các ca đã ghi nhận thêm từ workdays với nhãn riêng. Chi tiết giữ từng dòng ngày công và từng dòng bảng công. |
| Nhật ký gốc | attendance_logs.time_log, log_type và AttendanceLog::origin. Hiển thị nguồn máy, thủ công hoặc dữ liệu cũ. Không trả mã thẻ, số máy, mã log hay ghi chú. |
| Giờ chính thức và thiếu log | AttendanceMissingLogsSource và AttendanceMissingLogClassifier đọc workdays, ca, lịch, phương thức, nghỉ đã duyệt và bằng chứng trực. Hiển thị in_time, out_time, work_hours và loại nghỉ. Ca chưa đến hạn, chưa phân tích và miễn chấm công có trạng thái riêng. |
| Đi trễ, về sớm | late_min, early_min và hai trường *_round theo ID workday của chính nhân viên. Tổng giờ và số lần lấy từ attendances.late_hours, early_hours, late_early_count. |
| Công tháng | attendances.std_work_day, real_work_day, paid_work_day. Dùng findInMonth và employee_id. Nếu trùng header, cảnh báo HR và ẩn tổng cùng chi tiết kỳ. Dùng modified khi có. |
| Nghỉ, đêm, ngày nghỉ, lễ | paid_leave_hours, un_paid_leave_hours, night_shift_hours, weekend_hours, weekend_night_hours, holiday_hours, holiday_night_hours từ header. |
| Tăng ca tháng | Tám cặp overtime_type_idN và overtime_hoursN trên header, tên từ overtime_types. Chi tiết ngày dùng bốn cặp của attendance_items. |
| Chi tiết bảng công | AttendanceTimesheetSource chọn kỳ theo phương thức công và lấy attendance_items theo attendance_id của header đã xác minh. Hiển thị first_time_in, last_time_out, work_hours, work_paid_hours, paid_work_day_formula_result, nghỉ và phút trễ/sớm. |
| Ký hiệu | AttendanceSymbolService và AttendanceSymbolResolver dùng attendance_symbols theo ngày hiệu lực, loại nghỉ và kết quả trực đã lưu. Ký hiệu thiếu căn cứ có thông báo đối soát. |
| Lịch trực | DutyEvidenceService đọc employee_duties, duty_types, duty_policies, duty_rests. Chỉ hiện lịch đã duyệt. Tên đơn vị theo lịch sử. Hiển thị khung giờ, yêu cầu log, xác nhận và ngày ra trực liên kết. |
| Công trực và ra trực | DutySnapshot đọc duty_daily_adjustments, kiểm tra header, nhân viên, lịch trực và đơn ra trực liên quan. Hiển thị base_paid_days, adjustment_paid_days, result_paid_days và calculated_at. DutySnapshot::summary cung cấp số ngày, số ca và điều chỉnh như quản trị. |
| Tăng ca | OvertimesTable đọc từng đơn gồm khoảng giờ, bốn cặp đăng ký, trạng thái và approved_hours của đơn đã duyệt. AttendanceOvertimeReportService đối chiếu theo ngày và loại, phân bổ giờ duyệt và đọc giờ đã tính từ chi tiết công. |

Các giá trị NULL hiển thị dấu gạch ngang, số 0 vẫn hiển thị. Giờ làm và giờ hưởng lương là đơn vị giờ. Công thực tế, công hưởng lương và kết quả công thức ngày là đơn vị ngày công. Portal không cộng thêm trực, ra trực, phép hoặc tăng ca vào paid_work_day. Không gọi runner, công thức hoặc duty_credit_rules. Lịch trực đêm và ra trực dùng nguồn đã duyệt ở hai ngày liên tiếp, kể cả khi qua tháng.

## Đối soát và kiểm thử

PHP 8.2, PHPUnit 10.5.66, SQLite trong bộ nhớ từ TimesheetFixture và AttendanceFixture. Chạy `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result`. Toàn bộ đạt **694 test, 9.184 assertions**. Phase 03 đạt **10 test, 190 assertions**. PHP lint đạt 21 tệp. Git diff --check đạt. Cả năm trang chạy được khi bật SQLite query_only.

Cùng nhân viên NV001, tháng 12/2025, test lấy dữ liệu từ /attendances/view/10 rồi đối chiếu HTML /portal/attendance. Các giá trị kiểm tra khớp.

| Chỉ tiêu | Quản trị | Portal |
| --- | ---: | ---: |
| Công chuẩn | 27 | 27 |
| Công thực tế | 12 | 12 |
| Công hưởng lương | 6 | 6 |
| Giờ nghỉ có lương | 4 | 4 |
| Lần trễ/sớm | 2 | 2 |
| Giờ về sớm | 0,75 | 0,75 |

Chi tiết kiểm tra ca đủ giờ, thiếu IN, thiếu OUT, thiếu cả hai, ca chưa kết thúc, chưa phân tích, nửa ngày, công thức bằng 0, nghỉ có lương và không lương, nhiều ca, qua đêm, ngày lễ, lịch Off, đổi đơn vị, trùng kỳ và thiếu bảng công. Kiểm tra trực đêm 31/12 và ra trực 01/01 có điều chỉnh đã lưu, trực Pending, sai liên kết ra trực, tăng ca chờ duyệt và đã duyệt chưa tính. Kiểm tra ADMIN, quyền bị thu hồi, tài khoản khóa, ID khác chủ, query, payload và dữ liệu kỹ thuật của máy.

Chrome headless dùng HTML render từ fixture với asset cục bộ. Kiểm tra mục menu đang chọn, drawer mobile, menu tài khoản, mở ngày trên lịch và bảng công, thanh tiến trình duy nhất và chiều rộng nội dung. Ảnh dùng dữ liệu thử nghiệm.

| Màn hình | 1440 × 960 | 390 × 844 |
| --- | --- | --- |
| Lịch làm việc | [Desktop](phase-03-schedule-desktop.png) | [Mobile](phase-03-schedule-mobile.png) |
| Giờ vào ra | [Desktop](phase-03-logs-desktop.png) | [Mobile](phase-03-logs-mobile.png) |
| Bảng công | [Desktop](phase-03-attendance-desktop.png) | [Mobile](phase-03-attendance-mobile.png) |
| Lịch trực | [Desktop](phase-03-duty-desktop.png) | [Mobile](phase-03-duty-mobile.png) |
| Tăng ca | [Desktop](phase-03-ot-desktop.png) | [Mobile](phase-03-ot-mobile.png) |

## Tệp triển khai

- `config/routes.php`, `config/portal_menu.php`, `data/ess_phase03_permissions.sql`.
- `src/Controller/Portal/PortalController.php` mở rộng lọc menu và allowlist tham số, `MyAttendanceController.php`, `MyDutiesController.php` cùng thư mục.
- `src/Model/Entity/PortalAttendance.php`, `src/Policy/PortalAttendancePolicy.php`, `src/Service/Portal/PortalAttendanceService.php`, `src/Service/Portal/PortalDutyService.php`.
- `templates/layout/portal.php`, `templates/Portal/MyAttendance/{index,logs,schedules,overtimes}.php`, `templates/Portal/MyDuties/index.php`, `templates/element/Portal/{period,duty,time_fields}.php`, `webroot/css/portal/portal.css`.
- `tests/TestCase/Controller/Portal/PortalAttendanceTest.php`, `PortalTestCase.php`, `PortalFixtureApplication.php` cùng thư mục. Tách ứng dụng test để fixture có thể chạy độc lập.
- `docs/ess/phase-03.md`, `docs/ess/roadmap.md` và 10 ảnh `phase-03-*.png`.

## Pilot và giới hạn

1. Xác nhận schema và liên kết pilot theo ESS 01. Review SQL rồi chạy thủ công trên môi trường được duyệt. Script chỉ đăng ký năm mã còn thiếu. Cấp riêng từng quyền cho pilot và kiểm tra Deny.
2. Đối chiếu cùng nhân viên, cùng kỳ với Bảng công quản trị và báo cáo thiếu log, trực, tăng ca. Kiểm tra ngày giao kỳ, ca qua đêm, phiên bản ký hiệu và kết quả công thức 0. Kiểm tra tài khoản khác bằng cùng URL.
3. Lịch kế hoạch dùng lịch và danh mục ca hiện tại. Thay đổi cấu hình có thể làm khác lịch lịch sử. Theo [phụ thuộc phương thức công](../business/att-grade-algorithm-dependencies.md), ca mặc định chỉ là cấu hình tham khảo. Bảng công dùng kỳ theo phương thức, còn lịch trực và đăng ký tăng ca dùng tháng lịch. Giờ đã tính theo ngày và loại không gán cho từng đơn khi có nhiều đơn cùng loại.
4. Chưa xác minh schema hoặc dữ liệu pilot trên database ứng dụng. Không chạy SQL trên ứng dụng, ALTER, migration hoặc schema-proposal.sql. Dừng trước ESS 04.
