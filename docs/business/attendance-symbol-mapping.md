# Bảng đối chiếu 48 ký hiệu công

RP.2 · 17/12/2026 · UAT_PENDING

[AttendanceSymbolService](../../src/Service/AttendanceSymbolService.php) đọc các phiên bản trong `attendance_symbols` giao kỳ. [AttendanceSymbolResolver](../../src/Service/Report/AttendanceSymbolResolver.php) tra `rule_key` vào ngày công, tính cả hai mốc hiệu lực. Bảng dưới mô tả 48 mã khởi tạo và điều kiện quy đổi. Mã và trọng số thực tế phụ thuộc phiên bản trong database. Số ngày tham chiếu chỉ dùng đối soát.

Từ 18/12/2026, Web và Excel còn hiển thị `leave_types.code` theo loại nghỉ đã lưu hoặc đơn được duyệt đủ điều kiện. Cùng một mã có thể xuất hiện ở cả danh mục chuẩn và dòng loại nghỉ. Dòng loại nghỉ để trống trọng số và ngày hiệu lực. Trùng mã hiển thị không đủ căn cứ để cộng công hoặc trừ phép.

| STT | Mã | Diễn giải | Công | Phép | Nghỉ lễ | Làm lễ | Nguồn và điều kiện |
| ---: | --- | --- | ---: | ---: | ---: | ---: | --- |
| 1 | X/Nc | Làm sáng, nghỉ chiều | 0.5 | 0 | 0 | 0 | Ca · Nửa ca có log xác định được thứ tự, không có giờ nghỉ theo loại |
| 2 | Ns/X | Nghỉ sáng, làm chiều | 0.5 | 0 | 0 | 0 | Ca · Nửa ca có log xác định được thứ tự, không có giờ nghỉ theo loại |
| 3 | X/O | Sáng làm, chiều nghỉ không lương | 0.5 | 0 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 4 | O/X | Sáng nghỉ không lương, chiều làm | 0.5 | 0 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 5 | X/2 | Làm nửa ngày | 0.5 | 0 | 0 | 0 | Ca · Đủ nửa ca, chưa phân biệt trước/sau nghỉ giữa ca |
| 6 | X/P | Làm sáng, chiều nghỉ phép | 0.5 | 0.5 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 7 | P/X | Sáng nghỉ phép, chiều làm | 0.5 | 0.5 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 8 | B | Nghỉ bù | 1 | 0 | 0 | 0 | Danh mục · Đúng loại nghỉ cả ca, không có giờ làm |
| 9 | X | Đi làm | 1 | 0 | 0 | 0 | Ca · Cặp log hợp lệ, làm đủ giờ ca |
| 10 | P | Nghỉ phép | 0 | 1 | 0 | 0 | Danh mục · P đúng loại, đủ cả hoặc nửa ca, không có giờ làm |
| 11 | P/2 | Nghỉ phép nửa ngày | 0 | 0.5 | 0 | 0 | Danh mục · P đúng loại, đủ cả hoặc nửa ca, không có giờ làm |
| 12 | Ns/P | Sáng off, chiều nghỉ phép | 0 | 0.5 | 0 | 0 | Chờ · Thiếu thứ tự nửa ca nghỉ và nửa ca phép/bù |
| 13 | P/Nc | Sáng nghỉ phép, chiều off | 0 | 0.5 | 0 | 0 | Chờ · Thiếu thứ tự nửa ca nghỉ và nửa ca phép/bù |
| 14 | CĐ | Nghỉ chế độ | 1 | 0 | 0 | 0 | Danh mục · Đúng loại nghỉ cả ca, không có giờ làm |
| 15 | RT | Ra trực | 1 | 0 | 0 | 0 | Ra trực · worked_mask 0, mục tiêu 1 |
| 16 | Ho | Công ty cử đi học | 1 | 0 | 0 | 0 | Danh mục · Đúng loại nghỉ cả ca, không có giờ làm |
| 17 | Ho/X | Sáng đi học, chiều làm | 1 | 0 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 18 | X/Ho | Sáng làm, chiều đi học | 1 | 0 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 19 | CT | Công ty cử đi công tác | 1 | 0 | 0 | 0 | Công tác · Khớp business_leave_id cả ca |
| 20 | CT/X | Sáng đi công tác, chiều làm | 1 | 0 | 0 | 0 | Công tác · Khớp business_leave_id nửa ca và nửa ca làm có thứ tự |
| 21 | X/CT | Sáng làm, chiều đi công tác | 1 | 0 | 0 | 0 | Công tác · Khớp business_leave_id nửa ca và nửa ca làm có thứ tự |
| 22 | X/RT | Sáng làm, chiều ra trực | 1.5 | 0 | 0 | 0 | Ra trực · worked_mask 1, mục tiêu 1.5 |
| 23 | X/T | Làm cả ngày, tối trực | 1 | 0 | 0 | 0 | WorkDuty · Đủ công ngày, kết thúc trước hoặc đúng giờ trực đêm đã xác nhận |
| 24 | RT/T | Ngày ra trực, tối trực | 1 | 0 | 0 | 0 | RestDuty · Có kết quả RT cả ngày và xác nhận trực đêm kế tiếp |
| 25 | X/B | Sáng làm, chiều nghỉ bù | 1 | 0 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 26 | B/X | Sáng nghỉ bù, chiều làm | 1 | 0 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 27 | B/Nc | Sáng nghỉ bù, chiều off | 0.5 | 0 | 0 | 0 | Chờ · Thiếu thứ tự nửa ca nghỉ và nửa ca phép/bù |
| 28 | Ns/B | Sáng off, chiều nghỉ bù | 0.5 | 0 | 0 | 0 | Chờ · Thiếu thứ tự nửa ca nghỉ và nửa ca phép/bù |
| 29 | I | Làm online | 1 | 0 | 0 | 0 | Chờ · Thiếu căn cứ làm online theo phần ca |
| 30 | I/X | Sáng làm online, chiều làm offline | 1 | 0 | 0 | 0 | Chờ · Thiếu căn cứ làm online theo phần ca |
| 31 | X/I | Sáng làm offline, chiều làm online | 1 | 0 | 0 | 0 | Chờ · Thiếu căn cứ làm online theo phần ca |
| 32 | P/I | Sáng nghỉ phép, chiều làm online | 0.5 | 0.5 | 0 | 0 | Chờ · Thiếu căn cứ làm online theo phần ca |
| 33 | I/P | Sáng làm online, chiều nghỉ phép | 0.5 | 0.5 | 0 | 0 | Chờ · Thiếu căn cứ làm online theo phần ca |
| 34 | Ns/I | Sáng nghỉ, chiều làm online | 0.5 | 0 | 0 | 0 | Chờ · Thiếu căn cứ làm online theo phần ca |
| 35 | I/Nc | Sáng làm online, chiều nghỉ | 0.5 | 0 | 0 | 0 | Chờ · Thiếu căn cứ làm online theo phần ca |
| 36 | RT/X | Ra trực nhưng ở lại làm | 2 | 0 | 0 | 0 | Ra trực · worked_mask 2 hoặc 3, mục tiêu 2 |
| 37 | RT/L | Ra trực nhưng ở lại trực lễ | 1 | 0 | 0 | 1 | RestHoliday · Đã có kết quả đi làm sau trực, có giờ lễ và có trực sáng, chiều |
| 38 | Tn/T | Trực cả ngày, tối trực | 1 | 0 | 0 | 0 | DayNightDuty · Xác nhận đủ ba phần sáng, chiều và đêm |
| 39 | CT/P | Sáng đi công tác, chiều nghỉ phép | 0.5 | 0.5 | 0 | 0 | Chờ · Các ô giờ nghỉ không chứng minh thứ tự hai loại |
| 40 | P/CT | Sáng nghỉ phép, chiều đi công tác | 0.5 | 0.5 | 0 | 0 | Chờ · Các ô giờ nghỉ không chứng minh thứ tự hai loại |
| 41 | Ho/P | Sáng đi học, chiều nghỉ phép | 0.5 | 0.5 | 0 | 0 | Chờ · Các ô giờ nghỉ không chứng minh thứ tự hai loại |
| 42 | P/Ho | Sáng nghỉ phép, chiều đi học | 0.5 | 0.5 | 0 | 0 | Chờ · Các ô giờ nghỉ không chứng minh thứ tự hai loại |
| 43 | X/CĐ | Sáng làm, chiều nghỉ chế độ | 1 | 0 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 44 | CĐ/X | Sáng nghỉ chế độ, chiều làm | 1 | 0 | 0 | 0 | Danh mục · Đúng loại, nửa ca nghỉ và nửa ca làm có thứ tự |
| 45 | L | Nghỉ lễ | 0 | 0 | 1 | 0 | Lễ · Đúng holiday_leave_id, có giờ nghỉ lễ, không làm |
| 46 | TL | Làm lễ | 0 | 0 | 0 | 1 | Lễ · Có log và giờ làm lễ bằng giờ chuẩn ca, không nghỉ |
| 47 | L/TL | Sáng nghỉ lễ, chiều làm lễ | 0 | 0 | 0.5 | 0.5 | Lễ · Nghỉ lễ và làm lễ mỗi phần nửa ca, có thứ tự |
| 48 | TL/L | Sáng làm lễ, chiều nghỉ lễ | 0 | 0 | 0.5 | 0.5 | Lễ · Nghỉ lễ và làm lễ mỗi phần nửa ca, có thứ tự |

## Điều kiện đọc dữ liệu

- **Ca** dùng `attendance_items` theo `attendance_id` và toàn bộ `attendance_date`. Ngày thường cần Workday, giờ làm khớp `shifts.work_hours` hoặc một nửa, log vào trước log ra. So mốc ra với `break_time_start` hoặc mốc vào với `break_time_end` trên trục DATETIME của ca, kể cả qua đêm. Khi thiếu thứ tự, chỉ nửa ca làm thuần mới cho X/2.
- **Công tác** dùng loại nghỉ trên kết quả đã tính và `att_grade_types.business_leave_id`. Không áp lịch công tác hiện tại cho kỳ cũ. **Lễ** cần Holiday đã lưu. L cần giờ nghỉ khớp cả ca nếu có ca. TL dùng tổng `holiday_hours` và `holiday_night_hours`. Log đơn lẻ, ngày trong lịch lễ hay giờ giao lễ trên Workday đều chưa đủ. Cần kiểm tra mẫu thực tế có tách giờ làm lễ.
- **Danh mục** cần HR xác nhận ánh xạ trong [cấu hình](../../config/attendance_report.php) để tham chiếu nghiệp vụ nghỉ theo mã. Khi cấu hình trống, báo cáo vẫn hiển thị mã loại nghỉ. Không suy phép năm từ giờ có lương. Nếu ca hoặc loại nghỉ thay đổi sau khi tính, báo cáo ngừng dùng phần cấu hình đã thay đổi để suy trọng số.
- **Ra trực** dùng `duty_daily_adjustments` cùng bảng công, nhân viên và ngày. Yêu cầu công gốc cộng điều chỉnh khớp mục tiêu và không giao nghỉ, lễ hay giờ cuối tuần. Bit 1 biểu thị làm sáng, bit 2 làm chiều. Các cặp mặt nạ và mục tiêu trong bảng là cách đối chiếu với diễn giải của đặc tả, cần HR xác nhận, đặc biệt mặt nạ 2. Bản lưu không chứa đủ loại ra trực và phần trực đêm. Không đọc lại quy tắc hiện hành để sửa số ngày. Chính sách có thể đã đổi sau ngày duyệt EmployeeDuties và DutyRests.
- **Chờ** chỉ tra cứu trong chú giải. Không sinh ký hiệu khi nguồn thiếu. Nhiều ca, nhiều điều chỉnh cùng ngày, xung đột giờ hoặc thiếu bằng chứng trả nguyên nhân và giữ công tháng. Ngưỡng so khớp của resolver là 0.00001.
- **Ngoài danh sách** có OFF cho ngày nghỉ theo lịch và mã từ danh mục loại nghỉ. Các trạng thái thiếu dữ liệu, thiếu log, chưa phân tích, chưa tính công, tương lai và ngoài thời gian làm việc vẫn được phân biệt.

Xem [cách tổng hợp và đối soát](attendance-timesheet-report.md) và [hồ sơ kiểm thử](../testing/attendance-timesheet-report.md).
