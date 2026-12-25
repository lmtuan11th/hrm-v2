# Giai đoạn 2 — Tính bảng công từ Workdays

**Workdays → AttendanceCalculationService::calculate → Attendances và AttendanceItems.** Web gọi POST /attendances/calculate với quyền attendances.calculate. CLI calculate_attendances nhận tháng, --user-id, --employee-id tùy chọn, --preview. List server paging dùng data,total. View đọc header và items. Thao tác sửa header thủ công là luồng riêng. [Controller](../../../hrm/src/Controller/AttendancesController.php#L291) · [CLI](../../../hrm/src/Command/CalculateAttendancesCommand.php#L16) · [Đặc tả](../requirements/attendances.md)

## Chọn kỳ và đầu vào

1. Chọn employee không xóa mềm. Nhánh All thêm điều kiện ngày nghỉ việc nếu có cột; explicit IDs không tìm đủ thì service báo lỗi. Web giới hạn tối đa 100 ID chỉ định, All xử lý theo lô 100. [AttendanceCalculationService::calculate](../../../hrm/src/Service/AttendanceCalculationService.php#L42)
2. AttendanceLegacyGrade loại ngày hiệu lực sau cuối tháng đích, sắp giảm dần, xét tất cả bản ghi từ đầu tháng trước và tối đa một bản ghi trước mốc đó. Với kiểu hợp lệ, dựng kỳ riêng của kiểu, chọn dòng đầu thỏa attendance_to >= date_effective. Thiếu phương thức hợp lệ thì skipped. [AttendanceLegacyGrade::available](../../../hrm/src/Service/AttendanceLegacyGrade.php#L14)
3. AttendanceLegacyPeriod dựng ba khoảng. Thiếu mốc kỳ công dùng tháng lịch. Cả hai mốc kỳ phép/OT có giá trị dương mới dùng khoảng riêng, nếu không dùng kỳ công. from >= to thì dời mốc đầu về tháng trước có clamp ngày, cuối kỳ nằm trong tháng đích và tối đa giây cuối tháng. [AttendanceLegacyPeriod::build/range](../../../hrm/src/Service/AttendanceLegacyPeriod.php#L13)
4. Lấy Workdays giao kỳ công. Hoàn toàn thiếu Workday và tracking_method_type=NoInOut thì dựng tạm trong bộ nhớ theo roster, ngày hiệu lực, mốc ca, phép/lễ, công tác và thai sản. Còn thiếu thì skipped. Resolve shift times khi có ca. Chọn WorkHistory mới nhất đến cuối kỳ lấy work_history_id. Lọc đơn phép/OT theo kỳ tương ứng, chỉ dùng Approved theo truy vấn nạp của service. [Service](../../../hrm/src/Service/AttendanceCalculationService.php#L152) · [AttendanceLegacyWorkday::synthesizeNoInOut](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L24)

## Logic theo Workday

| Bước | Hành vi PHP cần bảo toàn | Nguồn |
| --- | --- | --- |
| Chuẩn bị | Sắp work_date,id. Shift không có dùng 8 giờ. paid_hours null dùng work_hours, giá trị <=0 ở giờ ca hoặc giờ trả báo lỗi. Item nhận ngày, ca, IN/OUT, raw/round, holiday/weekend và field của Workday. | [Engine](../../../hrm/src/Service/AttendanceLegacyEngine.php#L80) |
| Giờ đêm/lễ | Resolve break/night theo ngày ca. Tính overlap, phần qua ngày và formula NightShiftMin theo nhánh. Nếu thiếu mốc resolve trên ca cần dùng thì báo lỗi. is_holiday theo Workday, holiday dates hỗ trợ tính có mốc nửa đêm. | [Night](../../../hrm/src/Service/AttendanceLegacyEngine.php#L445) |
| Phép tự động | Xét thiếu IN/OUT → công tác → lễ → thai sản, với điều kiện loại ngày, full leave, remove_holiday và dữ liệu cấu hình. Các nhánh sau có thể thay tập dailyLeaves. Nếu chỉ một nửa có đơn, phép tự động có thể lấp nửa còn lại. Dùng date_end_real trong phạm vi thai sản khi có. | [Auto leave](../../../hrm/src/Service/AttendanceLegacyEngine.php#L140) |
| Thời lượng phép | Full = shiftHours, nửa = shiftHours/2, MiddleShift là khoảng nghỉ trừ break theo item. Chỉ Workday/Holiday và thời lượng dương. company_rate dương phân vào paid_leave_hours, phần còn lại vào un_paid_leave_hours. Tối đa 3 loại ở item và 6 ở header, cộng giờ vào bucket cùng loại. | [Phép](../../../hrm/src/Service/AttendanceLegacyEngine.php#L210) |
| OT | work_date so theo timestamp đầy đủ. approved_hours dương. Phân bổ theo bốn ô với min(requested, max(0, approved − đã phân bổ)), loại giống nhau cộng bucket, giới hạn 4 item/8 header. ID thiếu với giờ dương hoặc quá bucket gây lỗi. | [OT](../../../hrm/src/Service/AttendanceLegacyEngine.php#L243) · [addBucket](../../../hrm/src/Service/AttendanceLegacyEngine.php#L347) |
| Giờ và công thực | Workday có hai mốc tính work_hours = shiftHours trừ late/early round quy giờ, phép có/không lương và bốn bucket giờ lễ/cuối tuần (ban ngày/ban đêm). work_paid_hours dùng paidHours làm cơ sở và tính cả khi thiếu IN/OUT. Holiday lấy giờ đêm cho hai đại lượng. Clamp work_hours, work_paid_hours, night_shift_hours về tối thiểu 0 khi đã có giá trị. Mỗi item tăng real_work_day 1 khi tổng work_hours và bốn bucket lễ/cuối tuần dương. | [Giờ và công](../../../hrm/src/Service/AttendanceLegacyEngine.php#L263) |
| Công chuẩn | std_work_day được tính khi có item và biểu thức. Biến CountDay, CountHoliday, CountSat, CountSun. CountHoliday đếm các dòng trong khoảng, gồm duplicate hoặc timestamp ngoài nửa đêm nếu vẫn trong biên. Parser hỗ trợ số học, ngoặc và biến đã khai báo. | [Công chuẩn](../../../hrm/src/Service/AttendanceLegacyEngine.php#L540) · [Parser](../../../hrm/src/Service/AttendanceLegacyFormula.php#L20) |
| Công hưởng | Addition cộng phần làm việc sau công thức và công nghỉ theo tỷ lệ từng loại. Công nghỉ dùng giờ làm việc của ca làm mẫu số. Subtraction giữ công chuẩn trừ giờ nghỉ không lương chia giờ ca. Khi có công thức ngày hoặc công nghỉ hưởng lương, làm tròn tổng tháng sau trực đến hai chữ số. | [Công thức và ngoại lệ](../requirements/attendance-formulas.md) |
| Trực | Khi HRM.dutyCreditEnabled, tính chênh theo ngày nghỉ và ghép vào header paid_work_day, giữ items gốc. Snapshot cùng transaction. | [Ứng dụng Duty](../../../hrm/src/Service/AttendanceCalculationService.php#L232) · [Quy đổi](duty-management.md) |

## Preview, lưu và lỗi

- Preview chạy tính như ghi nhưng bỏ saveEmployee. Kết quả gồm mode, requested/calculated/skipped, details, process_id null, tổng công và thông tin duty của từng nhân viên. Web mặc định preview=true khi vắng field. Code parse FILTER_VALIDATE_BOOLEAN cần kiểm giá trị không hợp lệ khi thiết kế V2. CLI mặc định ghi và chuyển exit code theo skipped. [Kết quả](../../../hrm/src/Service/AttendanceCalculationService.php#L67) · [HTTP](../../../hrm/src/Controller/AttendancesController.php#L291)
- Transaction theo nhân viên khóa Employees, xác minh nguồn duty khi bật, xóa mềm header cũ theo nhân viên/tháng và items theo ID cũ, ghi header/items mới, đồng bộ snapshot rồi commit. Audit actor lấy server. Khi lỗi ghi, rollback toàn bộ của nhân viên và báo skipped, các nhân viên khác tiếp tục. Khóa ghi không đồng nghĩa input không thể đổi sau preview, cần đối soát case stale preview và sửa tay. [saveEmployee](../../../hrm/src/Service/AttendanceCalculationService.php#L295)
- Cần duyệt cách giữ hoặc ghi đè bảng đã sửa/chốt, các phương thức nền C# và quy ước ngày giáp tháng. Không có bằng chứng hồi quy engine trong test V1 hiện có, các test Table mẫu có markTestIncomplete. [Test Table](../../../hrm/tests/TestCase/Model/Table/AttendancesTableTest.php#L63)

## Hồi quy Attendance

| Ca | Fixture và kết quả cần so |
| --- | --- |
| AC-01 | Kỳ công vắt tháng, from=to, mốc 31 và tháng 2 nhuận/thường. So sáu mốc và giây cuối. |
| AC-02 | Kỳ phép/OT riêng và để trống. Chọn grade có ngày sau cuối kỳ, một bản ghi trước cửa sổ và WorkHistory gần nhất. |
| AC-03 | Không có grade, Workday không có, NoInOut có/không roster, Workday Manual nằm trong kỳ. So skipped và dữ liệu dựng tạm. |
| AC-04 | Thứ tự work_date,id và nhiều dòng cùng ngày. So item coverage và real_work_day cộng theo dòng. |
| AC-05 | Giờ ca/giờ trả null, 0, số thường và không có ca. So giá trị hoặc lỗi. |
| AC-06 | Thiếu IN/OUT, công tác, lễ và thai sản trùng, Full và các nửa. So mã phép tự động, giờ và bucket. |
| AC-07 | MiddleShift trùng break, qua ngày, có lương/không lương, remove_holiday. |
| AC-08 | OT 1–4, approved thiếu/0/lớn, cùng ngày khác timestamp, Approved/Pending. |
| AC-09 | Loại phép/OT trùng và vượt 3/6, 4/8. Thiếu ID với giờ dương. So lỗi từng người và các giá trị còn lại. |
| AC-10 | Công thức chuẩn với ngày thường/lễ trùng timestamp, Sat/Sun, cú pháp hợp lệ và không hỗ trợ. |
| AC-11 | Ca đêm qua lễ/ngày nghỉ, NightShiftMin, resolve break thiếu. So bucket số giờ và raw/rounded. |
| AC-12 | Addition/Subtraction, thiếu mốc và thời gian vượt giờ. So work_hours, work_paid_hours, std/paid/real_work_day. |
| AC-13 | Preview mặc định, zero/false/malformed, rights, CLI exit, explicit ID lỗi, All >100. So response và không ghi ngoài scope. |
| AC-14 | Chạy lại, lỗi giữa insert header/items, lock hai lần tính và bảng sửa tay. So rollback và soft delete. |
| AC-15 | Hai cờ trực mọi tổ hợp, nghỉ đầu tháng từ trực cuối tháng, snapshot/current source thay đổi, lỗi kỳ khác. So base, delta, items và header. |

Ca nghiệp vụ và đối chiếu PHP/C# **NOT_TESTED**. So độc lập từng giai đoạn, khóa fixture và cấu hình, so null/0, không tính ID sinh mới vào đối chiếu số liệu, kiểm audit riêng. [Kế hoạch chuyển đổi](../migration/migration-plan.md) · [Workday](workday-analysis.md)

## Bàn giao V2

Bộ engine/grade/credit giữ nguyên từ PHP V1. Adapter DATE/TIME và guard mới bảo vệ persistence mà không đổi phép tính. Ca trên fixture ISO đã đối soát trước/sau persistence; đoạn NOT_TESTED ở trên là trạng thái khảo sát ban đầu. [Rules](attendance-calculation-rules.md) · [Rounding](attendance-rounding-rules.md) · [Persistence](attendance-result-persistence.md) · [Parity](../testing/attendance-calculation-parity-report.md)
