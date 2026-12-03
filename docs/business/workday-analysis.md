# Giai đoạn 1 — Phân tích log thành Workdays

**AttendanceLogs → WorkdayAnalysisService::analyse → Workdays.** Web gọi POST /attendances/analyse-workdays với quyền attendances.calculate. CLI analyse_workdays nhận tháng, --user-id bắt buộc, --employee-id tùy chọn và --preview. Web mặc định preview khi thiếu field. CLI mặc định ghi, trả lỗi nếu có nhân viên skipped. Phase 1 ghi nhận hành vi theo PHP cũ. [Web](../../../hrm/src/Controller/AttendancesController.php#L344) · [CLI](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L17) · [Đặc tả](../requirements/workdays.md)

## Nguồn và thứ tự

1. **Chọn dữ liệu.** Tháng đúng YYYY-MM. Chọn nhân viên theo ID hoặc cả tập, lọc is_deleted=0/null nếu schema có cột. Workday chạy theo tháng lịch, chia lô 100 nhân viên; đọc time_log từ đầu tháng đến trước đầu tháng sau cộng một ngày cho ca vắt tháng. Nạp lịch cá nhân/đơn vị, WorkHistories, Shifts, AttGrades/AttGradeTypes, LeaveDays/BusinessTrips Approved giao tháng, LeaveTypes, ngày lễ, thai kỳ, thai sản và Workdays cũ. Holiday hoạt động theo bản ghi nửa đêm. [WorkdayAnalysisService::analyse](../../../hrm/src/Service/WorkdayAnalysisService.php#L34)
2. **Duyệt từng ngày.** Bỏ trước date_employment, từ ngày date_quit hoặc nếu đã có dòng Manual. Chọn roster theo Off → Switch → Daily và fallback WorkHistory/OrgRoster khi vắng roster cá nhân có hiệu lực. Workday bỏ qua cả nhân viên khi tập AttGrades đọc được rỗng. Khi có dữ liệu grade nhưng ngày đang xét chưa có kiểu hợp lệ đến 00:00, `gradeOnDay` trả cấu hình rỗng và phân tích log theo luồng thông thường. Nếu ID ca được chọn không có trong dữ liệu, bỏ qua nhân viên với lỗi. [Kiểm tập grade](../../../hrm/src/Service/WorkdayAnalysisService.php#L124) · [Vòng lặp ngày](../../../hrm/src/Service/WorkdayAnalysisService.php#L164) · [gradeOnDay](../../../hrm/src/Service/WorkdayAnalysisService.php#L324)
3. **Ghép log theo ca.** Hàm getShiftTimes resolve ca qua đêm và break/đêm. Cửa chọn log gồm cả hai biên, max/min tính từ shift_start/end cộng trừ before_hours/after_hours. Sắp time_log, lấy đầu/cuối. Một log ở nửa sau hoặc có log_type=Out gán OUT, trường hợp còn lại gán IN. NoInOut gán từ ca nếu không nghỉ trọn, lễ, công tác hoặc thai sản. [analyseScheduledDay](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L97) · [getFirstLast](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L362)
4. **Phân tích trễ/sớm.** Full đổi mốc tham chiếu. Nửa ca dùng break hoặc nửa thời lượng work_hours khi break nằm ngoài khoảng. Thai kỳ dịch mốc một giờ theo Late/Early; ShiftLateEarly hoặc pregnancy_priority lấy cấu hình của ca. Giờ trễ/sớm tính bằng chênh mốc theo phút trừ phần giao break và từng khoảng MiddleShift. Phút <=0 lưu null. Công thức LateMin/EarlyMin tính các giá trị round; nhánh first_half_as_full có điều kiện riêng theo phép và nửa đầu ca. [analyseLateEarly](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L191)
5. **Mốc thiếu và ngoại lệ.** Giữ in_time_root/out_time_root trước khi áp WDeposit. Nếu ngày nằm trong cửa w_deposit…w_end thuộc kỳ, thiếu IN/OUT và không có ngoại lệ chặn, lấp mốc từ ca có xét thai kỳ. Rule chọn leave_type: công tác, lễ, thai sản với điều kiện full leave/maternity/remove_holiday riêng. Cặp FirstHalfShift và LastHalfShift được coi là Full. data_type gồm Valid, Extraordinary, MissInOut, MissIn, MissOut hoặc null theo ngày và ngoại lệ. [WDeposit](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L141) · [dataType](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L385)
6. **Giờ và ngày không lịch.** work_hours = (OUT − IN) trừ phần giao với giờ nghỉ. Phân tích phần làm việc giao hai đoạn ca trước/sau break, điều chỉnh theo chênh phút trước/sau round rồi tách từng ngày. Phần giờ đêm tính theo overlap, gán bucket lễ hoặc ngày sau không có ca. Khi không có lịch, vẫn tạo dòng Weekend/Holiday. Dò các ca có đủ hai mốc, chọn khoảng thô dài nhất, báo lỗi khi hai ca khác nhau đồng hạng trong 0,001 giờ. [analyseOvertime](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L294) · [detectUnscheduledLogs](../../../hrm/src/Service/WorkdayAnalysisService.php#L274)

## Kết quả, trạng thái và giao dịch

Một Workday sinh từ phân tích có employee_id, work_date lúc 00:00, shift_id có thể null, status Machine, workday_type Workday/Weekend/Holiday, dữ liệu IN/OUT/root, late/early raw và round, số giờ thai kỳ, lễ, cuối tuần, giờ làm và loại phép. So dữ liệu null, 0 và field vắng theo nhánh. resolved_shift_times là dữ liệu trung gian bỏ trước khi insert. [baseWorkday](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L402) · [Lưu](../../../hrm/src/Service/WorkdayAnalysisService.php#L227)

Preview dựng kết quả nhưng không ghi. Ghi thực xóa mềm Machine hiện hành của nhân viên trong tháng, giữ Manual và insert mới trong cùng transaction. Lỗi rollback từng nhân viên, log warning và trả details success/skipped cùng counters, xử lý tiếp đối tượng khác. API preview trả tóm tắt số Workdays chứ không trả toàn bộ rows. Chưa thấy khóa employee trong bước này giống bước tính công. Danh sách ID không tồn tại có thể giảm requested theo số tìm được, cần so riêng với bước Attendance. [Analyse](../../../hrm/src/Service/WorkdayAnalysisService.php#L227) · [Calculate::saveEmployee](../../../hrm/src/Service/AttendanceCalculationService.php#L295)

HRM.dutyAnalysisEnabled mặc định false. Khi bật, nạp thống kê Approved duty/rest trong tháng, giữ thuật toán Workdays. duty_analysis_enabled được gán trước khi mảng result bị khởi tạo lại, nên cần test payload khi port. [Cờ phân tích](../../../hrm/src/Service/WorkdayAnalysisService.php#L56) · [Nghiệp vụ trực](duty-management.md)

## Hồi quy Workday

| Ca | Fixture và đầu ra cần khóa |
| --- | --- |
| WD-01 | Nhiều roster, Off + Switch/Daily, lịch cá nhân thiếu ca, fallback WorkHistory/OrgRosters tuần lẻ/chẵn. So shift_id từng ngày. |
| WD-02 | Đổi đơn vị/grade đúng ngày và trong ngày, hàng không còn hoạt động. So grade, shift và ngày hiệu lực. |
| WD-03 | Ca ngày/ca đêm qua tháng, log ở hai biên, break vắt ngày. So raw IN/OUT, anchor và hours. |
| WD-04 | 0/1/nhiều log, log đúng midpoint, Out sớm, hai log cùng giờ. So data_type và root. |
| WD-05 | Không có roster, không log, log khớp một ca hoặc hai ca đồng hạng. So Weekend/Holiday và lỗi. |
| WD-06 | NoInOut có/không phép, công tác, thai sản, lễ. So mốc được gán và trường null. |
| WD-07 | Phép Full/nửa ca/giữa ca, hai nửa cùng ngày, break thiếu, phép trùng break. So late/early và leave_type. |
| WD-08 | Thai kỳ Late/Early/ShiftLateEarly, pregnancy_priority, first_half_as_full, WDeposit đúng và ngoài biên. So mốc root/điều chỉnh. |
| WD-09 | Ca qua lễ/ngày nghỉ, holiday đúng và khác nửa đêm, công thức LateMin/EarlyMin hợp lệ/lỗi. So bucket và phút. |
| WD-10 | Ngày vào/nghỉ việc và Manual 0/null. Chạy lại để kiểm không thay Manual và chỉ thay Machine cùng tháng. |
| WD-11 | 100/101 nhân viên, ID không có, ca thiếu, rollback một nhân viên, preview và chạy cạnh tranh. So counters và DB trước/sau. |
| WD-12 | Cả hai trạng thái cờ duty analysis, có trực/ra trực Approved và Pending. So thống kê và dữ liệu Workdays giống nhau. |

Ca hồi quy thuật toán **NOT_TESTED**. Snapshot đã xác minh có DDL Workdays và AttendanceLogs. Metadata runtime, writer thiết bị, timezone, log dedup và đường ghi Manual còn thiếu bằng chứng. Chốt fixture giả lập, đầu ra từng dòng và error theo nhân viên từ PHP cũ trước khi chuyển. [Mapping DDL](../migration/attendance-database-mapping.md) · [Regression](../testing/attendance-regression-plan.md) · [Giai đoạn 2](attendance-calculation.md)
