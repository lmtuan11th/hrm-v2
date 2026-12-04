# Quy tắc tính công theo PHP V1

## Chọn đối tượng và kỳ

- Nhân viên active gồm cờ xóa 0/NULL. All thêm `date_quit >= đầu tháng` hoặc NULL; explicit xác minh toàn bộ ID và cho phép hồ sơ lịch sử. Bộ lọc tổ chức V2 chỉ xác định tập người từ cơ cấu hiện tại. Ngữ cảnh tính công đến từ lịch và lịch sử đã có. [Runner](../../../hrm/src/Service/AttendanceCalculationService.php#L42)
- Grade xét mọi assignment hợp lệ từ đầu tháng trước và một assignment gần nhất trước đó, sắp giảm dần theo ngày hiệu lực. Loại grade không active bị bỏ, kiểm ngày hiệu lực không vượt `attendance_to` của chính loại đang xét. [Grade](../../../hrm/src/Service/AttendanceLegacyGrade.php#L14)
- Kỳ công, phép, OT có thể khác nhau. Nếu mốc `from >= to`, đầu kỳ dời tháng trước và clamp như .NET, cuối kỳ giữ trong tháng đích. Biên nạp Workdays, phép và OT được engine cắt lại riêng theo kỳ. `WorkHistory.id` chọn mới nhất ≤ cuối kỳ công. [Period](../../../hrm/src/Service/AttendanceLegacyPeriod.php) · [Runner](../../../hrm/src/Service/AttendanceCalculationService.php#L155)
- Stored Workdays giữ giờ và dữ liệu trễ/sớm đã phân tích. Fallback NoInOut chỉ khi kỳ hoàn toàn không có Workday; dựng từ roster và bỏ qua ngày trước vào làm/từ ngày nghỉ việc theo helper Phase 14. Thiếu Workday ở phương thức khác trả skipped. Dữ liệu Workday đã lưu được sử dụng theo kỳ, không tự phân tích lại từ log hay tái áp vòng đời. [Fallback](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L24)

## Công và thứ tự ưu tiên

| Tình huống | Quy tắc được giữ và chỉ số chịu tác động |
| --- | --- |
| Workday với ca, IN/OUT và đi trễ/về sớm | Baseline work_hours là work_hours của ca trừ trễ/sớm round quy giờ, giờ phép và bốn bucket lễ/cuối tuần. Cần đủ IN/OUT để gán work_hours. work_paid_hours lấy paid_hours làm nền dù thiếu một lượt. Giờ ca không có dùng 8; paid_hours NULL dùng giờ ca, giá trị ≤0 gây lỗi. [Engine](../../../hrm/src/Service/AttendanceLegacyEngine.php#L88) |
| Ca đêm, ca qua ngày, giờ nghỉ và holiday | Break và night được resolve theo đầy đủ DATETIME. Đêm dùng phần giao từng khoảng ca/lượt log nghỉ, có hai nhánh Workday và Weekend/Holiday. Holiday dùng giờ đêm cho work_hours và work_paid_hours, 4 bucket lễ/tuần từ Workday. Holiday theo mốc nửa đêm khi tạo set; công chuẩn đếm dòng lễ trong kỳ. [Đêm](../../../hrm/src/Service/AttendanceLegacyEngine.php#L445) |
| Phép và chi tiết Workday | Chỉ phép đã duyệt giao kỳ phép. Full, hai nửa, MiddleShift và remove_holiday theo từng nhánh. MiddleShift lấy thời gian nghỉ trừ giao break. company_rate >0 phân giờ nghỉ vào paid_leave_hours, còn lại un_paid_leave_hours. [Leave](../../../hrm/src/Service/AttendanceLegacyEngine.php#L140) |
| Thiếu lượt + công tác/lễ/thai sản + phép | Thứ tự xét mã tự động là thiếu lượt → công tác → lễ → thai sản. Công tác, lễ và thai sản có thể thay tập đơn hiện tại theo điều kiện Full/RemoveHoliday/maternity của V1. Một nửa ngày có thể điền loại nghỉ tự động cho nửa còn lại. Chỉ Workday/Holiday phân giờ nghỉ. [Auto leave](../../../hrm/src/Service/AttendanceLegacyEngine.php#L157) |
| OT và log, phép hoặc ngày lễ | OT Approved dương, work_date khớp DATETIME của item. Phân phối theo thứ tự slot 1…4, mỗi slot không vượt phần giờ Approved còn lại. Không đổi công thức theo thiết bị, hướng log hoặc hệ số lương. Nhóm theo loại, giới hạn 4 item/8 header. [OT](../../../hrm/src/Service/AttendanceLegacyEngine.php#L242) |
| Trực hoặc ra trực + đơn OT/phép/lễ | Chỉ cờ dutyCreditEnabled mới nạp nguồn Duty. Rest Approved D+1, Duty Approved nguồn có night, policy/rule xác định. Thiếu Workday/item, NoInOut, xung đột nghỉ/OT và mask không phù hợp gây skipped. Điều chỉnh chỉ `paid_work_day`, giữ consumed rows và snapshot. [DutyCreditEngine](../../../hrm/src/Service/DutyCreditEngine.php#L25) |
| Tổng hợp | Sắp work_date/id. `real_work_day` tăng 1 mỗi item có tổng giờ thực và bucket >0. Công chuẩn từ biểu thức nếu cấu hình có giá trị; Addition cộng work_paid_hours/paidHours, Subtraction trừ un_paid_leave_hours/shiftHours khỏi công chuẩn hoặc 0. [Engine](../../../hrm/src/Service/AttendanceLegacyEngine.php#L285) |

Tie WorkHistory/grade cùng timestamp phụ thuộc thứ tự rows của nguồn khi không có khóa phụ nghiệp vụ. Các enum, ngày, giá trị 0 và phương thức lạ được giữ theo baseline PHP. [Chi tiết làm tròn](attendance-rounding-rules.md) · [Dữ liệu Workdays](workday-analysis.md)
