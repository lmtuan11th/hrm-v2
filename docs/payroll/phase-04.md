# Payroll Phase 04 — Kiểm tra dữ liệu đầu vào tính lương

Ngày 27/12/2026 · Nền `09cfda1` · **IMPLEMENTED / UAT_PENDING**. Kế tiếp [Phase 00](phase-00.md), [Phase 01](phase-01.md), [Phase 02](phase-02.md) và [Phase 03](phase-03.md).

Màn hình đọc dữ liệu đã lưu, kiểm tra biến đầu vào của bộ công thức và xuất danh sách đối soát. `can_calculate` chỉ biểu thị mức sẵn sàng của đầu vào. Phase 04 chưa thực thi công thức lương tháng, tạo bảng lương, duyệt, chốt hay ghi kết quả.

## Phạm vi kiểm chứng

Cấu hình ứng dụng hiện trỏ tới `hrm_test` ngoài local. Đối chiếu schema bằng [DDL lương](HRM_V2_Payroll_Business.sql), metadata MariaDB local lưu ở Phase 00, schema tham chiếu HRM và fixture. Kiểm thử ghi chỉ trên SQLite bộ nhớ. Chưa kết nối `hrm_test`, chưa chạy SQL quyền trên database ứng dụng. Không có migration cấu trúc.

## Màn hình và quyền

**Tiền lương → Tính lương → Kiểm tra dữ liệu lương** tại `/payroll-contexts`. [SQL đăng ký 4 mã quyền](../../data/payroll_context_permissions.sql) chỉ bổ sung mã còn thiếu. Quản trị viên duyệt môi trường và gán quyền riêng cho từng vai trò.

| GET dưới /payroll-contexts | Quyền | Dữ liệu |
| --- | --- | --- |
| Trang chính, get-options | payroll_contexts.view | Trang, cây bộ phận trong phạm vi, nhóm và mẫu đang hoạt động |
| employee-lookup | payroll_contexts.view | Tối đa 50 ID, mã và tên theo tháng và từ khóa |
| get-list | payroll_contexts.view | Tóm tắt theo nhân viên, 50 dòng mỗi trang |
| detail/{employeeId} | payroll_contexts.view và payroll_contexts.detail | Context, các khoảng, biến và cảnh báo |
| export | payroll_contexts.view và payroll_contexts.export | Excel theo cùng điều kiện, tối đa 5.000 nhân viên |

Quyền `payroll_contexts.scope_all` mở rộng phạm vi toàn công ty, vẫn cần quyền thao tác. Policy dùng tài nguyên PayrollFormulas qua ORM resolver và kiểm tra mã quyền riêng. Tài khoản thường lấy đơn vị hiện tại của nhân viên gắn với `users.employee_id` và các đơn vị con. Thiếu liên kết hợp lệ trả 403. Người ngoài phạm vi không xuất hiện trong lookup, danh sách hoặc Excel. Truy cập trực tiếp chi tiết ngoài phạm vi trả 404.

Bộ lọc nhận `payroll_month` dạng YYYY-MM hoặc YYYY-MM-DD, `keyword`, `employee_id` hoặc `employee_ids[]` tối đa 500 ID, `org_structure_id`, `payroll_group_id`, `payroll_table_id`, `status` và `page`. Lookup và chi tiết cần tháng. Giá trị không hợp lệ trả 422. Excel lưu số tiền dạng chuỗi để giữ độ chính xác.

## Quy tắc kỳ và lịch sử

- Chuẩn hóa tháng về ngày 01 và lấy ngày cuối tháng theo lịch. Xét hồ sơ chưa xóa có thời gian làm việc giao kỳ hoặc có bảng công tháng, kể cả nhân viên đã nghỉ. Nhân viên chưa có bảng công vẫn hiện trong danh sách.
- Các khoảng `work_histories.date_effective…date_expiry` giao kỳ được cắt theo ngày nghỉ việc của lịch sử nếu có. Hai đầu khoảng được tính. Bộ lọc bộ phận, nhóm và mẫu phải cùng khớp một lịch sử. Dòng tổng hợp hiển thị lịch sử cuối kỳ, chi tiết giữ tất cả khoảng.
- Phạm vi phòng ban kiểm tra mọi lịch sử giao kỳ và lịch sử được bảng công tham chiếu. Nếu một phần ngoài quyền, toàn bộ dòng bị loại. Khi thiếu lịch sử, dùng đơn vị trên hồ sơ để xác định phạm vi và báo thiếu cấu hình.
- Mỗi nhân viên có một dòng tổng hợp. Khi chuyển đơn vị, nhóm hoặc mẫu giữa kỳ, kiểm tra đầu vào của từng nhóm, giữ kết quả công tháng một lần và báo xung đột phân bổ. Không nhân bản hay chia đều công. Lịch sử chồng lấn, liên kết công sai hoặc nhiều header đang hoạt động đều cần đối soát.
- Mỗi nhóm dùng tập công thức chung và riêng đã được Phase 03 kiểm tra. `formula_groups` chứa mã theo nhóm, `formula_codes` theo nhóm cuối kỳ. Chỉ lấy biến đầu vào, kể cả phụ thuộc gián tiếp. Không đưa kết quả công thức thành phần vào nguồn.

## Mapping đầu vào

`variables` chỉ chứa giá trị hợp lệ. `variable_sources` mô tả mã, nhãn, kiểu, đơn vị, nguồn, giá trị, cờ bắt buộc, trạng thái và ghi chú. Số theo quy ước Phase 03 là chuỗi thập phân, ngày ISO, mã dạng Text. Không dùng giá trị mẫu từ registry. [Chi tiết kiểu và đơn vị](phase-03.md#chi-tiết-biến-mặc-định).

| Phần tử | Nguồn và quy tắc |
| --- | --- |
| EmployeeCode, Gender, DOB | employees.code, gender, dob |
| DateEmployment, DateEndProbation | employees.date_employment, date_end_probation |
| DateQuit, IsTerminal, IsAfter15Terminal, IsNextWFromTerminal | work_histories.date_quit, dùng employees.date_quit khi thiếu. Kiểm tra nghỉ trong kỳ, sau ngày 15 hoặc đúng ngày tiếp theo cuối kỳ. Hai nguồn mâu thuẫn cần đối soát. |
| IsFirstMonth, SeniorityMonth | Tháng bắt đầu làm việc và chênh số tháng tính cả tháng đầu. Chỉ phản ánh dữ liệu lịch, chưa áp chính sách hưởng thâm niên. |
| IsProbation | Cần ngày hết thử việc. Mã 0 trước đầu kỳ, 2 từ đầu kỳ đến ngày 15, 1 sau ngày 15. |
| OrgStructureCode, LocationCode, JobTitleCode, PositionCode, LaborFormCode | ID từ lịch sử cuối kỳ, lấy code của org_structures, locations, job_titles, positions, labor_forms |
| PayrollGroupCode, PayrollTableCode | work_histories.payroll_group_id, payroll_table_id → payroll_groups.code, payroll_tables.code |
| PayrollMonth, LastMonth, CountDay, CountSat, CountSun | Ngày đầu và cuối kỳ, số ngày lịch, thứ Bảy, Chủ nhật. Công chuẩn lấy từ bảng công. |
| BasicSalaryNew, BasicSalaryOld | basic_salaries.basic_salary hiệu lực cuối kỳ và mức liền trước nếu có |
| PersonalRateNew, PersonalRateOld | basic_salaries.personal_rate theo hai mức tương ứng |
| AllowanceValue1…9, AllowanceValue1Old…9Old | basic_salaries.allowance_value1…9, giữ ID tiền tệ theo từng vị trí. Độc lập với phụ cấp nhân viên. |
| BasicSalary_i | basic_salaries.basic_salary theo từng mốc hiệu lực tăng dần |
| SalaryInsurance, InsuranceRate | insurance_salaries.insurance_salary, insurance_rate tại cuối kỳ. Giữ lịch sử từng khoảng và giá trị gốc của tỷ lệ. |
| StdWorkDay, RealWorkDay, PaidWorkDay | attendances.std_work_day, real_work_day, paid_work_day. Công hưởng lương là tổng cuối cùng đã lưu. |
| PaidLeaveHours, UnPaidLeaveHours | attendances.paid_leave_hours, un_paid_leave_hours |
| LateHours, EarlyHours, LateEarlyCount | attendances.late_hours, early_hours, late_early_count |
| NightShiftHours, WeekendHours, WeekendNightHours, HolidayHours, HolidayNightHours | attendances.night_shift_hours, weekend_hours, weekend_night_hours, holiday_hours, holiday_night_hours |
| SickDayTaken, SickDayRemain | attendances.sick_day_taken, sick_day_remain |
| AnlDayAvailable, AnlDayAddin, AnlDayUsing, AnlDayRemain | attendances.anl_day_available, anl_day_addin, anl_day_using, anl_day_remain của đúng header |
| PregnancyHours | Tổng attendance_items.pregnancy_hours có dữ liệu |
| LeaveHours_CODE | attendances.leave_type_id1…6 và leave_hours1…6 theo leave_types.code |
| LeaveCount_CODE | Số ngày attendance_items.attendance_date khác nhau có giờ nghỉ dương theo leave_type_id1…3 và leave_hours1…3 |
| OvertimeHours_CODE | attendances.overtime_type_id1…8 và overtime_hours1…8 theo overtime_types.code. Giờ đã ghi nhận, chưa áp hệ số lương. |
| OvertimeHoursItem_CODE | Tổng attendance_items.overtime_hours1…4 theo overtime_type_id1…4. Đối chiếu riêng với header. |
| DutyDays, DutyCount, DutyAdjustmentDays | DutySnapshot trên duty_daily_adjustments theo attendance_id. Ngày có lượt trực, ID ca duy nhất và tổng adjustment_paid_days gồm ra trực. |
| WorkHours_i, WorkPaidHours_i | attendance_items.work_hours, work_paid_hours theo ngày và mốc |
| PaidLeaveHours_i, UnPaidLeaveHours_i, NightShiftHours_i | attendance_items.paid_leave_hours, un_paid_leave_hours, night_shift_hours theo mốc |
| LateMinRound_i, EarlyMinRound_i, LateEarlyCount_i | attendance_items.late_min_round, early_min_round, late_early_count theo mốc |
| UsualAllowance_CODE, UnusualAllowance_CODE | employee_usual_allowances, employee_unusual_allowances và danh mục tương ứng. Kiểm tra amount, amount_currency_id, date_start, date_end và quy tắc loại. |

### Đối soát công và mức lương

- Mốc `_1` là mức đầu tiên giao kỳ, kể cả mức bắt đầu trước ngày 01. Mỗi thay đổi mức lương mở mốc mới. Thay đổi phương thức hoặc bảo hiểm có lịch sử riêng. Khoảng chưa có mức lương giữ trống chỉ số. Loại bản ghi xóa mềm và tương lai. Nếu trùng thời điểm, chọn ID lớn hơn theo Phase 01.
- Đọc giờ và phút từng dòng đã lưu. Không suy ra công từ giờ chia 8 hoặc từ số dòng IN/OUT. Dữ liệu thiếu không thành 0. Với bảng công đủ tổng và chi tiết, loại OT vắng có thể trả 0. Chi tiết nghỉ, OT và điều chỉnh trực không được cộng lại vào tổng tháng.
- `attendance.formula_days` giữ giá trị `paid_work_day_formula_result`, kể cả 0. Khi có nhiều mức lương, chỉ phân bổ `salary_periods[].paid_days` nếu có đủ kết quả theo ngày, một dòng mỗi ngày, có nguồn điều chỉnh trực, không có nghỉ hưởng lương cần phân bổ riêng và tổng khớp header. Nếu thiếu căn cứ, trả `attendance.allocation = conflict`, giữ nguyên công tháng và cảnh báo. Phân bổ này là thông tin đối soát, không tạo biến công ngày mới.
- Ví dụ fixture có công chuẩn 27, thực tế 12, hưởng lương 7 và điều chỉnh trực +1. Giá trị `PaidWorkDay` vẫn là 7. Hai ca trực ghép cùng ngày chỉ tính một ngày trực. Chỉ có snapshot ra trực thì số ngày và ca trực chưa xác định.

### Phụ cấp và chất lượng dữ liệu

Phụ cấp thường xuyên cần một mức bao phủ toàn tháng và không có công thức hoặc phương thức riêng. Khoản bất thường cùng loại, cùng tiền tệ và nằm trọn trong kỳ mới được cộng bằng BCMath. Ví dụ 500.000 và 700.000 cho kết quả 1.200.000. Khoản giao nhiều kỳ, đổi mức, thiếu danh mục, khác tiền tệ hoặc cần công thức riêng được cảnh báo. Chi tiết giữ các khoảng gốc và phần giao kỳ để đối soát.

| Trạng thái biến | Ý nghĩa |
| --- | --- |
| available | Đã xác định và kiểm tra kiểu, kể cả số 0 |
| not_applicable | Không có phụ cấp loại này giao kỳ |
| missing | Thiếu nguồn hoặc giá trị cần thiết |
| unsupported | Chưa có nghiệp vụ cung cấp dữ liệu |
| conflict | Nguồn mâu thuẫn, sai kiểu hoặc chưa thể tổng hợp |

Trạng thái chung ưu tiên xung đột, thiếu dữ liệu rồi chưa hỗ trợ. Biến không dùng chỉ hiện thông tin và cảnh báo. Biến bắt buộc không có giá trị hợp lệ nằm trong `missing_variables` và chặn `can_calculate`. Thiếu lịch sử, nhóm, mẫu, đơn vị hoặc bộ công thức cũng chặn. Lỗi phân bổ công theo mốc được ghi riêng vì chưa có biến công hưởng lương theo mốc trong registry.

## Chưa có nguồn và điều kiện trước Phase 05

- Chưa cung cấp dữ liệu thật cho người phụ thuộc, trạng thái bảo hiểm, tính tiền đóng bảo hiểm, thuế, KPI, đào tạo, năng suất, sản phẩm, thưởng, tỷ giá và phần tử kỳ trước. Các mã dự kiến trong Phase 03 được đánh dấu chưa hỗ trợ. Chưa xác định cách đếm ca theo ngưỡng, số ngày lễ theo loại V1, các chỉ tiêu gia đình hoặc tính thưởng theo tuyến.
- Cần xác nhận cách tính tháng đầu, thâm niên, thời điểm nghỉ việc, áp dụng kỳ công lệch tháng, lịch sử chuyển nhóm, đơn vị tiền tệ, phụ cấp một phần kỳ và quy tắc phân bổ theo ngày. Chưa có căn cứ phân bổ chính xác cho Subtraction, công tháng, ngày nghỉ hoặc ngày thiếu trace.
- Nghiệm thu trên bản sao MySQL được duyệt. Kiểm tra các cột snapshot trực và trace công ngày, BCMath trên web, mã quyền, phạm vi người dùng, độ chính xác tiền và truy vấn trên dữ liệu lớn. Kết quả kiểm thử cô lập không thay thế UAT.

## Kiểm thử thủ công

1. Dùng tài khoản có quyền xem. Chọn tháng có bảng công và nhấn **Kiểm tra dữ liệu**. Đối chiếu số công, lương cơ bản, lương bảo hiểm và trạng thái. Kiểm tra ô Thiếu và số 0 hiển thị khác nhau.
2. Lọc bộ phận, nhân viên, nhóm, mẫu và trạng thái. Chọn người đã nghỉ sau kỳ, người thiếu công và người chuyển nhóm giữa tháng. Kiểm tra mỗi nhân viên chỉ xuất hiện một lần. Nhấn **Làm mới** để trả về tháng mặc định.
3. Với quyền chi tiết, mở biểu tượng xem. Đối chiếu các khoảng công tác, mức lương, ngày có công thức, nghỉ phép, tăng ca, trực, ra trực, phụ cấp và bảo hiểm. Tìm `PaidWorkDay`, bật **Chỉ phần tử dùng trong công thức** và kiểm tra danh sách thiếu.
4. Với quyền xuất, đối chiếu Excel với bộ lọc, thử tài khoản chỉ xem và truy cập trực tiếp chi tiết ngoài phạm vi. Kiểm tra bảng công và ba bảng kết quả lương trước và sau.

## File và kiểm thử

- [PayrollContextService](../../src/Service/Payroll/PayrollContextService.php), [PayrollContextValidator](../../src/Service/Payroll/PayrollContextValidator.php), [EmployeeProvider](../../src/Service/Payroll/Provider/EmployeeProvider.php), [SalaryProvider](../../src/Service/Payroll/Provider/SalaryProvider.php), [AttendanceProvider](../../src/Service/Payroll/Provider/AttendanceProvider.php), [AllowanceProvider](../../src/Service/Payroll/Provider/AllowanceProvider.php), [InsuranceProvider](../../src/Service/Payroll/Provider/InsuranceProvider.php).
- Mở rộng đọc theo lô trong [PayrollSalaryResolver](../../src/Service/Payroll/PayrollSalaryResolver.php) và [PayrollAllowanceResolver](../../src/Service/Payroll/PayrollAllowanceResolver.php). Dùng lại PayrollFormulaService, PayrollFormulaRegistry, PayrollFormulaEngine để kiểm tra kiểu và DutySnapshot để đọc điều chỉnh.
- [Controller](../../src/Controller/PayrollContextsController.php), [Policy](../../src/Policy/PayrollFormulasTablePolicy.php), [menu](../../config/menu.php), [API](../../config/api.php), [routes](../../config/routes.php), [trang](../../templates/PayrollContexts/index.php), [bộ lọc](../../templates/element/PayrollContexts/filters.php), [chi tiết](../../templates/element/PayrollContexts/detail.php), [JS](../../webroot/js/modules/payroll-contexts.js), [EmployeeLookup](../../webroot/js/common/employee-lookup.js) hỗ trợ endpoint theo tháng.
- [PayrollContextsTest](../../tests/TestCase/Controller/PayrollContextsTest.php) và [PayrollContextValidatorTest](../../tests/TestCase/Service/PayrollContextValidatorTest.php) đạt 11 test, 189 assertion. Hồi quy Payroll Phase 01–03 đạt 80 test, 887 assertion. Toàn bộ PHPUnit đạt 578 test, 7.124 assertion.
- Đo sau khởi tạo service và làm nóng schema trên SQLite, cả 2 và 50 nhân viên dùng 11 truy vấn cho trang đầu. Không tính truy vấn khởi tạo, quyền hoặc metadata. Lọc trạng thái và Excel quét theo lô 50, mỗi yêu cầu đọc lại dữ liệu tại thời điểm truy vấn.
- Chrome headless dùng API giả lập với context từ fixture SQLite. Đạt kiểm tra hai jqxGrid, bộ lọc, làm mới, chi tiết, tìm biến, lọc biến bắt buộc và yêu cầu Excel. Test HTTP đọc lại XLSX để kiểm tra phạm vi, nội dung và kiểu tiền. SQL quyền chạy hai lượt trên SQLite, mỗi lượt đủ 4 mã. PHP lint 19 file, JS syntax 2 file và git diff --check đạt.
