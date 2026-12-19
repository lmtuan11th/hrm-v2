# Từ chấm công đến báo cáo và dữ liệu cho Payroll

HRM V2 · Rà soát 18/12/2026 · Nền `7e688e8` · CakePHP 5.4.3, PHP 8.2.0, PhpSpreadsheet 5.13.0

**Số công hưởng chính thức của nhân viên trong kỳ là `attendances.paid_work_day`.** Một ô X/T cho biết đã làm ban ngày và có bằng chứng trực đêm. Không thể dùng ô này để suy ra có thêm bao nhiêu công hoặc tiền phụ cấp.

Tài liệu này mô tả ranh giới dữ liệu giữa các bước của V2. Xem riêng [hướng dẫn cấu hình trực](duty-calculation-guide.md), [hợp đồng HTTP và XLSX](../development/hrm-reporting-architecture.md), [quy tắc hiển thị](../business/attendance-symbol-mapping.md) và [kiến trúc V1 để đối chiếu](../business/attendance-architecture.md).

## 1. Đường đi của dữ liệu

```mermaid
flowchart TD
    I["Log, lịch, ca, phương thức, ngày lễ, nghỉ và công tác"] --> W["WorkdayAnalysisService"]
    W --> WD[("workdays")]
    WD --> A["AttendanceCalculationService và AttendanceLegacyEngine"]
    O["Kỳ công, kỳ nghỉ, kỳ OT và đơn đã duyệt"] --> A
    D["Loại, chính sách, lịch trực và đơn ra trực"] --> E["DutyEvidenceService"]
    E -.->|Thông tin xác nhận| W
    E -.->|Thông tin xác nhận| A
    D --> C["DutyAdjustmentService và DutyCreditEngine"]
    R["duty_credit_rules"] --> C
    A -->|Bật điều chỉnh| C
    A -->|Tắt điều chỉnh| S["Ghi trong giao dịch theo nhân viên"]
    C --> S
    S --> H[("attendances và attendance_items")]
    S -->|Có điều chỉnh| J[("duty_daily_adjustments")]
    H --> B["Báo cáo chỉ đọc"]
    J --> B
    E --> B
    WD -.->|Đối chiếu| B
    L["Đơn nghỉ, leave_types và attendance_symbols"] --> B
    B --> X["Web, chi tiết và Excel"]
    H -.-> P["Payroll tương lai sau khi duyệt đặc tả"]
    J -.->|Giải trình| P
```

### Bước phân tích

[WorkdaysController](../../src/Controller/WorkdaysController.php) gọi [WorkdayAnalysisService](../../src/Service/WorkdayAnalysisService.php). [AttendanceLegacyRoster](../../src/Service/AttendanceLegacyRoster.php) chọn ca. [AttendanceLegacyWorkday](../../src/Service/AttendanceLegacyWorkday.php) xác định giờ theo ngày, log gốc, trễ, sớm, thời gian đặc biệt, ảnh hưởng của nghỉ, công tác và thai sản. Giữ dòng Manual, thay dòng máy trong phạm vi được phép khi ghi. Bật `HRM.dutyAnalysisEnabled` để đối chiếu lịch với bằng chứng trực. Thống kê trả về không tạo thêm lượt hay cộng công.

Thứ tự chọn ca là lịch cá nhân Off, Switch, Daily. Có lịch cá nhân nhưng không có ca phù hợp thì dừng. Chỉ khi không có lịch cá nhân mới tra lịch đơn vị theo lịch sử công tác và tuần lẻ/chẵn. Ngày lễ được nhận diện theo mốc lịch lễ mà engine sử dụng, kể cả khi không có ca. Ngoài lễ, có ca là Workday, không có ca là Weekend. Ví dụ Chủ nhật có ca vẫn là ngày làm. Phân loại này độc lập với các biến CountSat, CountSun trong công thức công chuẩn.

### Bước tính và lưu

[AttendancesController](../../src/Controller/AttendancesController.php) gọi [AttendanceCalculationService](../../src/Service/AttendanceCalculationService.php). Phương thức có hiệu lực quyết định kỳ công, nghỉ và OT. Trường hợp NoInOut chưa có Workday trong kỳ có thể dùng ngày tạm dựng từ lịch. [AttendanceLegacyEngine](../../src/Service/AttendanceLegacyEngine.php) sinh chi tiết, phân bổ nghỉ và OT, tính giờ và số công. Addition cộng phần giờ hưởng theo mẫu số từng ca. Subtraction bắt đầu từ công chuẩn và trừ phần nghỉ không lương theo ca.

Khi `HRM.dutyCreditEnabled` bật, [DutyCreditEngine](../../src/Service/DutyCreditEngine.php) đối chiếu lịch Approved đã xác nhận với quy tắc ngày trực và xét đơn ra trực Approved theo ngày nghỉ. [DutyAdjustmentService](../../src/Service/DutyAdjustmentService.php) cộng tổng chênh lệch đúng một lần. Trực chỉ bù phần còn thiếu sau ra trực. Quy tắc ra trực giữ chênh lệch có dấu. Xem [điều kiện áp dụng và triển khai](duty-calculation-guide.md).

Xem trước không lưu. Ghi thật cần quyền và cờ ghi tương ứng. Giao dịch theo nhân viên khóa nhân viên, kiểm tra lại Workdays và nguồn liên quan, lưu bản tổng, chi tiết và đối soát cùng kết nối. Lỗi của một nhân viên không cho phép lưu dở dang người đó. Xem [an toàn tính lại](../business/attendance-recalculation-safety.md).

- `HRM.attendanceReplaceEnabled` mặc định tắt. Nếu có bản tổng cũ, việc thay thế còn phụ thuộc số bản hiện hữu, trường cần bảo toàn, dấu chỉnh sửa và chi tiết cũ. Có đối soát đang dùng mà tắt tính trực thì chặn thay thế.
- Khi được phép thay, hệ thống lưu trữ mềm kết quả cũ, tái sử dụng đối soát theo `duty_rest_id` hoặc `employee_duty_id` và từ chối chuyển đối soát hiệu lực ở kỳ khác. Không cộng vào số hưởng của lần chạy trước.
- Chưa thấy cơ chế chốt kỳ Payroll độc lập trong đường ghi này. `w_closed` trong cấu hình phương thức và `metadata.version` của báo cáo không chứng minh kỳ đã chốt. Bản đối soát tái sử dụng khi tính lại không lưu đủ mọi phiên bản cho kiểm toán lương.

## 2. Nguồn chính thức và nguồn tham chiếu

| Chỉ tiêu | Bảng và trường | Cách dùng |
| --- | --- | --- |
| Kỳ và nhân viên | `attendances.id, employee_id, attendance_month, work_history_id` | Xác định đúng một bản tổng còn hiệu lực. Tháng ghi nhận có thể khác tháng của một số ngày công |
| Công chuẩn, thực tế, hưởng | `attendances.std_work_day, real_work_day, paid_work_day` | Dùng số đã lưu. Engine đếm dòng có giờ làm vào công thực tế. Không đếm ô X |
| Chi tiết theo ngày | `attendance_items.attendance_id, attendance_date, shift_id, workday_type, work_hours, work_paid_hours` | Đối chiếu từng dòng. Một ngày có thể có nhiều chi tiết |
| Trực | `employee_duties`, `duty_rests`, kết quả ca đã lưu | Bằng chứng và số lượt. Chưa có chỉ tiêu công hưởng tách riêng cho từng lượt trực ngày hoặc đêm |
| Điều chỉnh | `duty_daily_adjustments` theo `attendance_id, employee_id, work_date`, khóa nguồn, quy tắc và ba số công | Tách hai nguồn khi đọc. Chỉ đếm ngày ra trực từ kết quả có `duty_rest_id`. Tổng chênh lệch giải trình công hưởng |
| Giờ đêm, lễ, nghỉ lịch | `night_shift_hours, holiday_hours, holiday_night_hours, weekend_hours, weekend_night_hours` trên bản tổng và chi tiết | Phân biệt ca đêm với trực. Không tự cộng các nhóm giờ khi chưa xác nhận phần giao |
| Tăng ca | Các cặp `overtime_type_idN, overtime_hoursN` trên bản tổng 1–8, chi tiết 1–4 | Phân loại theo ID. Chọn một cấp tổng hợp, tránh cộng cả hai |
| Giờ nghỉ | `paid_leave_hours, un_paid_leave_hours` và cặp `leave_type_idN, leave_hoursN` trên bản tổng 1–6, chi tiết 1–3 | Là giờ. Quy đổi sang ngày cần biết ca, phương thức và quy tắc được duyệt |
| Phép năm | `anl_day_available, anl_day_using, anl_day_addin, anl_day_remain` trên bản tổng, tồn kỳ trước từ bản tổng trước | Dùng khi có dữ liệu. Không suy từ mọi giờ nghỉ có lương. Engine đang xét không tự bảo đảm đủ số dư phép |
| Tham chiếu | `attendance_symbols`, `leave_types.code`, lịch, đơn nghỉ và lượt trực xác nhận | Hiển thị, giải thích, đối soát. Ngày nghỉ lễ và ngày làm lễ trên lưới lấy từ quy đổi khi đủ dữ liệu, khác với giờ lễ đã lưu |

Chỉ dùng bản ghi còn hiệu lực theo điều kiện xóa mềm của từng bảng. Bản tổng trùng hoặc thiếu phải được nhận diện trước khi dùng số liệu. NULL là chưa xác định, số 0 là kết quả có giá trị. Tổng nhóm và toàn báo cáo chỉ cộng giá trị có mặt nên tổng có thể chưa đủ nhân viên. Kiểm tra cảnh báo trước khi sử dụng.

## 3. Báo cáo chỉ đọc

[ReportsController](../../src/Controller/ReportsController.php) yêu cầu GET và `reports.attendance_timesheet.view` cho cả bảy action. Xuất cần thêm `reports.attendance_timesheet.export`. Kiểm tra quyền trước truy vấn báo cáo.

| Action | Trách nhiệm đã kiểm tra |
| --- | --- |
| `attendanceTimesheet` | Trang, tháng, quyền nút xuất |
| `getAttendanceTimesheetOptions`, `timesheetEmployees` | Tra danh mục, cây đơn vị và nhân viên qua dịch vụ dùng chung |
| `getAttendanceTimesheetLegend` | Phiên bản ký hiệu theo ngày hoặc giao kỳ |
| `getAttendanceTimesheet` | Gọi build với phân trang |
| `getAttendanceDayDetail` | Gọi detail cùng bộ lọc, nhân viên, kỳ và ngày |
| `exportAttendanceTimesheet` | Gọi build cho toàn phạm vi, kiểm phiên bản nếu được gửi, trả XLSX |

1. [AttendanceTimesheetSource](../../src/Service/Report/AttendanceTimesheetSource.php) phục dựng kỳ theo grade, tải nhân viên theo lô 100, gắn chi tiết và điều chỉnh qua ID bảng công. Lịch và đơn trực được đọc riêng với biên trước và sau kỳ. Các truy vấn bổ sung theo lô phục vụ lọc và kiểm tra xung đột. Không nối trực tiếp các tập một-nhiều để nhân số dòng công.
2. [AttendanceTimesheetReportService](../../src/Service/Report/AttendanceTimesheetReportService.php) dùng `build()` để chọn kỳ, nhóm theo đơn vị, tính tổng trên toàn bộ kết quả lọc rồi phân trang. `detail()` dùng chung `row()` và `cell()`. `row()` giữ số đã lưu, lập phần tham chiếu, kiểm tra tổng giờ, phép, điều chỉnh và đối chiếu Addition khi đủ dữ liệu. Không tính lại Subtraction. `accumulate()` không cộng lại dòng tổng phòng ban.
3. [AttendanceSymbolResolver](../../src/Service/Report/AttendanceSymbolResolver.php) phân loại ký hiệu. [AttendanceSymbolService](../../src/Service/AttendanceSymbolService.php) chọn phiên bản theo ngày, gồm hai đầu hiệu lực. Giữ mã nghỉ từ `leave_types.code` và cảnh báo khi đơn đã duyệt chưa phản ánh trong công. Lịch trực thiếu xác nhận không sinh công. Đơn bất nhất, thiếu bằng chứng hoặc nhiều ca cần đối soát. Không dùng giá trị quy đổi để thay số hưởng.
4. [AttendanceTimesheetExcelExporter](../../src/Service/Report/AttendanceTimesheetExcelExporter.php) chỉ dựng workbook từ cùng dữ liệu. [ExcelResponseService](../../src/Service/Excel/ExcelResponseService.php) trả luồng XLSX. Nếu phiên bản gửi lên khác dữ liệu đọc lại thì trả 409. Không tự phân tích, tính công, tạo đơn, thay số dư hoặc cập nhật bất kỳ bảng nghiệp vụ nào.

## 4. Điều kiện trước khi dùng cho Payroll

Có thể lấy số công và giờ chính thức từ các bảng kết quả. Chưa đủ căn cứ xác định tiền trực, đơn giá, quyền nghỉ theo từng loại ngày hay mức lương. Payroll tương lai phải đọc kết quả theo ID kỳ đã chốt và quy tắc được phê duyệt, độc lập với dịch vụ báo cáo và các ký hiệu hiển thị.

Trước khi triển khai, cần quyết định cách chốt, mở lại và lưu phiên bản kỳ, cách giữ biên kỳ nếu grade thay đổi, nguồn phép năm còn thiếu, đơn vị và làm tròn theo khoản, cách xử lý trực giao OT hoặc lễ, và cách xác định khoản đã nằm trong công hưởng. Cần đối soát bản tổng trùng, điều chỉnh không đúng nguồn và ngày thiếu chi tiết trước khi chuyển lương. Xem [mức sẵn sàng dữ liệu](../business/attendance-payroll-data-readiness.md).

## 5. Quy tắc giữ khi mở rộng

- Thêm nghiệp vụ làm thay đổi số hưởng tại bước tính sau khi HR duyệt. Báo cáo chỉ đọc và giải thích số đã lưu.
- Tách lịch dự kiến, bằng chứng xác nhận và kết quả tiền công. Không tái áp dụng quy tắc hiện hành cho một bản tổng lịch sử.
- Giữ nguyên trường NULL, nguồn cảnh báo, kiểm quyền, phạm vi lọc và phiên bản Web/Excel. Dùng ID nguồn khi có nhiều dòng cùng ngày.
- Kiểm thử bằng fixture tách biệt, gồm tính lại, điều chỉnh âm và bằng 0, giao kỳ, truy vấn theo lô, đọc với kết nối cấm ghi và đối chiếu XLSX. [Kết quả kiểm tra](../testing/attendance-timesheet-report.md).
