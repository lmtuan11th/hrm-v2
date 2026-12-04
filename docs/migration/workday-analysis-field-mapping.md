# Mapping đầu vào/đầu ra Workday Analysis

Input và persisted target dùng database hiện hữu `hrm`. Schema và giá trị lưu không đổi, không chuyển qua database mới. Bảng dưới gộp các cột cùng kiểu/semantics. `D` là ngày phân tích, 0h là đầu ngày local. Mọi reader dùng `is_deleted = 0 OR is_deleted IS NULL`. Giá trị 1 loại khỏi đầu vào; nullable/default vật lý xem [DDL](../../data/reference/hrm.sql) và [mapping Attendance](attendance-database-mapping.md).

| Nguồn và đích | Cột, kiểu và đơn vị | NULL / 0 / mặc định | Consumer và tác động |
| --- | --- | --- | --- |
| `employees` → cùng bảng | `id INT` PK, `date_employment,date_quit DATETIME` | Date NULL không có biên. Lifecycle dùng phần ngày. | Runner chọn active IDs. `notEmployed` vào làm inclusive, quit exclusive. `org_structure_id INT`, code và tên chỉ phục vụ filter/nhãn. |
| `work_histories` → cùng bảng | `employee_id,org_structure_id INT UNSIGNED`, `date_effective DATETIME` | Date NULL không hiệu lực; org NULL/0 không có lịch đơn vị. | `getShifts` chọn lịch sử latest ≤ D 0h. `date_expiry`, grade, vị trí và chức danh chưa phải input bước này. |
| `org_structures` → cùng bảng | `id,parent_id` và nhãn/mã | NULL parent là gốc. | Hierarchy service phục vụ UI và lọc current org; lịch không suy ra từ cây. |
| `rosters` → cùng bảng | `employee_id`, bảy `*_shift_id INT UNSIGNED`, `date_start,date_end DATETIME`, `roster_type VARCHAR(32)` | Date start NULL không chọn. Date end NULL mở. Shift NULL/0 chưa gán. | `getShifts` xét D 0h, Off/Switch/Daily. `status` và sentinel -1 của UI không nằm trong điều kiện. |
| `org_rosters` → cùng bảng | `org_structure_id`, 14 `*_shift_id1/2 INT UNSIGNED`, `date_effective DATETIME` | Date NULL không hiệu lực, slot NULL/0 không có ca. | `getShifts` theo đúng org lịch sử, ISO odd/even. |
| `att_grades` → cùng bảng | `employee_id,att_grade_type_id INT UNSIGNED`, `date_effective DATETIME` | Type NULL/0/missing không hợp lệ để resolve nhưng assignment đọc được chưa tương đương thiếu toàn bộ danh sách. | `gradeOnDay` latest active ≤ D 0h có type active, lọc trước stop. |
| `att_grade_types` → cùng bảng | `id INT UNSIGNED`, `tracking_method_type VARCHAR(32)`, `late_min_formular,early_min_formular VARCHAR(300)` | NULL/rỗng formula giữ số phút gốc. Tracking NULL/rỗng/InOut dựa trên log và có nhánh trễ/sớm; NoInOut có thể điền giờ ca. | `analyseScheduledDay`, `analyseLateEarly`, `roundMinutes`. Parser chỉ số học an toàn của V1. |
| `att_grade_types` → cùng bảng | `w_from,w_end,w_deposit,l_from,l_end,ot_from,ot_end INT` ngày trong kỳ; `business_leave_id,holiday_leave_id,pregnant_leave_id INT UNSIGNED` | Kỳ NULL/≤0 fallback tháng theo `range`. WDeposit chỉ có hiệu lực khi cả deposit/end truthy và khoảng nằm trong kỳ. Leave ID nullable. | `AttendanceLegacyPeriod::build/range`, `analyseScheduledDay`. Kỳ phép/OT được trả từ helper chung cho Phase 15. |
| `shifts` → cùng bảng | `id INT UNSIGNED`, `time_start,time_end,break_time_start,break_time_end,night_shift_start,night_shift_end DATETIME` | Hai mốc đầu yêu cầu có giá trị. 00:00:00 là giờ hợp lệ. Thiếu cặp break đặt giữa ca; thiếu cặp night đặt về start. | `getShiftTimes`, `applyTime`. Mốc end/break/night qua ngày theo thứ tự của V1. |
| `shifts` → cùng bảng | `before_hours,after_hours,work_hours DECIMAL(10,2)`, `first_half_as_full,pregnancy_priority TINYINT(1)`, `pregnancy_type VARCHAR(32)` | Cửa log NULL lấy 0 giờ. `work_hours` NULL dùng 8 ở fallback nửa ca. Bool NULL/0 false, giữ enum Late/Early. | `analyseScheduledDay`, `analyseLateEarly`, `detectUnscheduledLogs`. Giây đệm/làm tròn và điều chỉnh thai kỳ. |
| `attendance_logs` → cùng bảng | `employee_id INT UNSIGNED`, `time_log DATETIME`, `log_type VARCHAR(32)` | NULL employee/time bị điều kiện SQL loại; log_type NULL/rỗng vẫn có thể nằm trong cặp giờ. | `AttendanceLogsTable::findForAnalysis` theo employee/time; `getFirstLast` chỉ dùng log_type khi còn một lượt. Không dùng code/card/machine/status làm khóa dedup. |
| `leave_days` → cùng bảng | `employee_id,leave_type_id INT`, `date_start,date_end DATETIME`, `status,duration_type VARCHAR(32)` | Date NULL không vào overlap; 0/NULL leave ID thiếu loại thì remove_holiday = 0. | Tải Approved overlap tháng và `onDate` inclusive. `hasFullLeave`, `hasDuration`, `analyseLateEarly` theo Full/FirstHalfShift/LastHalfShift/MiddleShift. |
| `leave_types` → cùng bảng | `id INT UNSIGNED`, `remove_holiday TINYINT(1)` default 0 | Tham chiếu mất dùng 0. | Runner bổ sung flag vào ngày phép; scheduled/unscheduled holiday xử lý theo nhánh V1. |
| `holidays` → cùng bảng | `holiday_date DATETIME` | NULL hoặc giờ khác 0h không gắn ngày lễ. | Runner nạp đến ngày đầu tháng sau; holiday set dùng day type và OT qua đêm. |
| `pregnancies,maternities,business_trips` → cùng bảng | `employee_id INT UNSIGNED`, ngày `date_start/date_end/date_end_real/date_start_actual/date_end_actual DATETIME`, `early_type/status VARCHAR(32)` theo từng bảng | Không có ngày bắt đầu không hiệu lực. Thai sản scheduled dùng một trong hai ngày end đủ điều kiện. Công tác chỉ Approved và ngày thực tế overlap. | `analyseLateEarly`, WDeposit, `hasMaternity`, `onDate` và xác định phép tự động. |
| `employee_duties,duty_rests,duty_types` → cùng bảng | `employee_id,duty_type_id INT UNSIGNED`, `duty_date/rest_date DATE`, `status VARCHAR(32)`, `period_mask TINYINT UNSIGNED` | Config mặc định false; mask thiếu hoặc 0 không tính night. Active + Approved trong tháng. | `summarizeDuty`. Bit 4 đếm ca đêm, metadata locale date như V1, độc lập dutyCreditEnabled. |
| `workdays` → cùng bảng | `employee_id INT UNSIGNED`, `work_date DATETIME`, `status VARCHAR(32)` | Manual active 0/NULL ngăn sinh mới theo ngày. | `findManual` trong tháng, writer đổi Machine active thành is_deleted=1. |
| `overtimes,attendances,attendance_items,duty_daily_adjustments` | Schema hiện hữu | Không là input/output ghi của Phase 14. | AttendanceCalculationService dùng dữ liệu đã lưu cho Phase 15. |

[Runner V1](../../../hrm/src/Service/WorkdayAnalysisService.php) · [Resolver](../../../hrm/src/Service/AttendanceLegacyRoster.php) · [Engine](../../../hrm/src/Service/AttendanceLegacyWorkday.php) · [Period](../../../hrm/src/Service/AttendanceLegacyPeriod.php).

## Workdays và hợp đồng phản hồi

| Đầu ra | Kiểu, nullable và ý nghĩa | Bên dùng |
| --- | --- | --- |
| `employee_id,shift_id,leave_type_id` | Các ID INT UNSIGNED nullable trên kho. Employee ID do runner gán, shift/leave có thể NULL. | Workdays, danh sách/chi tiết, Attendance |
| `work_date` | DATETIME ngày bắt đầu ca lúc 0h. | Workdays và Attendance |
| `in_time,out_time,in_time_root,out_time_root` | DATETIME nullable đến giây. Root chụp trước WDeposit. | Workdays/chi tiết và Attendance |
| `workday_type,data_type,status` | VARCHAR(32). Workday/Weekend/Holiday; Valid/MissIn/MissOut/MissInOut/Extraordinary/NULL; Machine/Manual. | Kết quả intermediate, nhãn UI |
| `late_min,early_min,late_min_round,early_min_round` | DECIMAL(10,2) nullable đơn vị phút. NULL chưa có, 0 có thể do nhánh round. | Attendance, chi tiết |
| `work_hours,pregnancy_hours,weekend_hours,weekend_night_hours,holiday_hours,holiday_night_hours` | DECIMAL(10,2) nullable đơn vị giờ. Ca có đủ IN/OUT có thể trả 0 giờ. | Attendance, chi tiết |
| `resolved_shift_times` | Mảng 6 DATETIME nội bộ. | Consumer helper, loại khỏi write |
| `created_by,modified_by,created,modified,is_deleted` | Audit chuỗi VARCHAR(32), Timestamp DATETIME, cờ nullable. Dữ liệu mới active 0, actor ID user dạng chuỗi. | Writer trung gian |
| `preview,month,requested,calculated,skipped,details,mode` | Boolean, tháng string, 3 số đếm, danh sách employee_id/status/message/duty_summary và mode cố định. | Preview web và command |
| `duty_summary` | Ba số đếm và mảng `night_duty_dates` theo định dạng Cake Date của V1. Flag không có ở response V1 vì result được khởi tạo lại. | Tổng hợp khi xem trước/lưu |

[DDL Workdays](../../data/reference/hrm.sql#L3539) · [List và detail](../../src/Model/Table/WorkdaysTable.php)
