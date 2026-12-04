# Chuỗi phụ thuộc chấm công

## Phụ thuộc theo giai đoạn

| Dữ liệu | Workday | Attendance | Điều kiện trước khi bàn giao |
| --- | --- | --- | --- |
| Employees và ID đăng nhập | Chọn nhân viên theo ID, cờ xóa và biên ngày làm việc. | All/explicit IDs có nhánh khác nhau, khóa hàng Employee khi ghi. | Dùng ID Employees hiện có. `users.employee_id` chỉ nối danh tính, quyền và audit. |
| WorkHistories, OrgStructures, Rosters, OrgRosters | Lịch cá nhân ưu tiên. Fallback từ đơn vị lịch sử tại đầu ngày và lịch đơn vị theo tuần. | Chọn WorkHistory để gắn header tại cuối kỳ. NoInOut fallback còn dùng cùng bộ chọn ca. | Chốt cung cấp dữ liệu lịch sử, case trùng giờ và đơn vị giữa kỳ. Cây hiện tại phục vụ mở rộng bộ lọc, đơn vị lịch sử điều khiển ca. |
| AttGrades → AttGradeTypes | Grade theo ngày, kiểu chứa chế độ ghi nhận, tham số và công thức. | Grade theo ứng viên giao kỳ, dùng kỳ công/phép/OT và công thức của kiểu được chọn. | Xác minh ID, cờ xóa và ngày hiệu lực bằng fixture. |
| Shifts | Xử lý mốc giờ ca, cửa log, break, đêm, thai kỳ. | Dùng ca và giờ từ Workdays, tái dựng cho NoInOut khi cần. | Chốt kiểu giờ và mốc nửa đêm. Dùng decimal cho số giờ lưu, giữ thứ tự làm tròn của V1. |
| LeaveTypes, LeaveDays, Holidays | Phép Approved, loại ca nghỉ và loại phép tự động, lễ đúng nửa đêm. | Tính giờ nghỉ/tỷ lệ công và ngày chuẩn. | Giữ ID phép và tỷ lệ, xác nhận input data đủ kỳ. |
| OvertimeTypes, Overtimes | Workday phân tích giờ thô từ log và ca. | Chỉ đơn Approved và ngày nằm trong kỳ OT. Bucket theo mã loại. | Tách log ca với đơn OT, tránh cộng đôi. |
| Pregnancies, Maternities, BusinessTrips | Thời gian thai kỳ, thai sản, dấu hiệu Holiday/Business, giờ thực tế của chuyến Approved. | NoInOut fallback và xử lý các loại giờ/phép liên quan. | Chuẩn bị dữ liệu đọc hoặc fixture. Quy trình ghi riêng chờ nghiệp vụ nguồn. |
| AttendanceLogs → Workdays → Attendances/Items | Đọc log có `employee_id` và `time_log`. Giữ Manual và thay Machine theo tháng. | Dùng Workdays theo kỳ, xuất một header và detail, thay dữ liệu của nhân viên theo tháng. | Dữ liệu thử riêng, đối soát cả hai bước, người sở hữu nguồn log và phương án chỉ một bên ghi runtime. |
| DutyTypes, DutyPolicies, EmployeeDuties, DutyRests, DutyCreditRules, DutyDailyAdjustments | Cờ phân tích chỉ đưa thống kê. | Cờ credit tính hiệu chỉnh và lưu snapshot tiền công theo ngày. | Hai feature flag có hành vi riêng và mặc định false. Giữ các trạng thái nguồn và đối soát riêng. |
| Contracts, AppendixContracts, SalaryRanks, SalaryRankDetails, Currencies | Ngoài input trực tiếp của runner V1. | Ngoài input trực tiếp của runner V1. WorkHistory ID cũng được Contracts lưu cho mục đích riêng. | Cần đối soát hồ sơ và Payroll sau. Tiến độ currency runtime và GUID lịch sử được theo dõi độc lập với phạm vi Phase 10. |

[Nạp đầu vào Workday](../../../hrm/src/Service/WorkdayAnalysisService.php#L34) · [Nạp đầu vào Attendance](../../../hrm/src/Service/AttendanceCalculationService.php#L42) · [Nguồn Payroll](../business/payroll-source-data.md)

## Employee Lifecycle và nguồn dữ liệu chính

| Field | Ý nghĩa và source | Consumer | Tương thích V2 và ca cần kiểm |
| --- | --- | --- | --- |
| `employees.id` | PK hồ sơ, kiểu INT có dấu. `attendance_logs.employee_id`, WorkHistory và các bảng công tham chiếu INT UNSIGNED. | Workday, Attendance, Rosters, AttGrades, bảng trung gian, Duty. | Giữ ID dương. Kiểm ID rỗng, 0, orphan, explicit ID xóa, hoặc tập explicit có cả ID tồn tại và thiếu. |
| `employees.code` | Mã nhân viên dùng hiển thị/tìm kiếm. `work_histories.employee_code` là snapshot. | Employee Lookup, danh sách công. | Join theo ID và giữ mã. Không dùng snapshot mã để tự gán employee_id cho log. |
| `employees.card_code/date_card_code` | Mã thẻ 32 ký tự và mốc hồ sơ DATETIME. Log lưu `card_code VARCHAR(50)` và `machine_no` riêng. | Nguồn tiếp nhận log dự kiến. Engine Workday dùng employee_id, time_log và log_type từ log đã map. | Card hiện đã có trong hồ sơ. Mapping thẻ nhiều người, thẻ đổi theo thời gian, nguồn thiết bị và de-dup chưa có bằng chứng. |
| `employees.org_structure_id/location_id/position_id/job_title_id` | Snapshot hiện tại trên hồ sơ. Tính công theo đơn vị duyệt danh sách qua cây hiện tại, bộ chọn OrgRoster dùng `work_histories.org_structure_id`. | Employees và cây; OrgRoster; Workday; NoInOut fallback; scope Duty. | Kiểm điều chuyển A → B lúc 13:30 và trường hợp current B nhưng lịch sử A. Vị trí/chức danh lịch sử phục vụ tham chiếu hồ sơ, chưa thấy dùng để chọn giờ ca. |
| `employees.date_employment/date_quit` | Workday so phần ngày. Bắt đầu từ ngày vào làm, bỏ từ ngày nghỉ việc. Attendance All giảm tập bằng ngày nghỉ việc so đầu tháng, explicit IDs kiểm tồn tại/cờ xóa. | `AttendanceLegacyWorkday::notEmployed`, `AttendanceCalculationService::calculate`. | Kiểm đúng biên ngày, NULL và người nghỉ giữa kỳ. Không áp thêm điều kiện lifecycle vào aggregate khi source lấy các Workdays đã có. |
| `employees.status/is_deleted` | Status là mã hồ sơ. Hai runner lọc theo cờ xóa 0/NULL nếu schema có cột, độc lập với status. | Hai runner, Employees list dùng tiêu chí riêng. | Kiểm giữ status được lưu và trường hợp nghỉ việc chưa xóa. |
| `employees.att_grade_type_id` và `work_histories.att_grade_type_id` | Loại được lưu ở hồ sơ/snapshot. `att_grades.employee_id/att_grade_type_id/date_effective` quyết định cấu hình thuật toán. | Employees lookup, AttGrades; hai runner và Duty. | V2 đọc catalog cho hồ sơ. CRUD cấu hình thuộc Phase 10. Fixture dùng loại khác nhau giữa hồ sơ, ảnh lịch sử, grade đầu ngày và grade của kỳ. |
| `employees.date_effective` và `work_histories.date_effective/date_expiry` | Mốc hiện tại trên Employee và mốc lịch sử lưu riêng. Roster chốt đầu ngày, Attendance cuối kỳ, Duty đến trước 23:59:59 và xét expiry. | Roster, bảng công, Duty. | Cần dữ liệu lịch sử độc lập khi đổi hồ sơ. Kiểm tương lai, cutoff, cùng mốc, NULL và expiry. |
| `employees.annual_leave_days` và `att_grade_types.annual_*` | Hồ sơ và cấu hình chứa số/quy tắc phép. Source engine hiện phải xác minh từng trường có thực thi trước khi mở tính phép. | Dữ liệu nền nghỉ phép, payroll sau. | Giữ giá trị lưu, chưa xác nhận bộ máy tính phép năm. Kiểm LeaveDays Approved và tỷ lệ LeaveTypes trước. |
| `employees.employee_type_id/employee_group_id/employee_level_id/labor_form_id/labor_type_id/cost_center_id/payroll_group_id/payroll_table_id` | Tham chiếu phân loại, hợp đồng hoặc lương. Một số có snapshot tại WorkHistories. | Hồ sơ, WorkHistory, Payroll; chưa thấy dùng trực tiếp để chọn ca, grade hoặc tính giờ trong hai runner. | Kiểm giá trị lịch sử, tra cứu và cờ xóa. Payroll xác nhận dữ liệu theo kỳ. |
| Ca, lịch, ngày nghỉ, tăng ca, trực/ra trực | Lưu ở bảng Shifts/Rosters/OrgRosters, LeaveDays, Holidays, Overtimes và bộ Duty. | Hai runner và nghiệp vụ ngày công. | Giữ mô hình theo bảng, kiểm join ID và quyền riêng. |

[DDL Employees](../../data/reference/hrm.sql#L1545) · [DDL WorkHistories](../../data/reference/hrm.sql#L3491) · [Biên ngày lifecycle](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L427) · [Cây và danh sách công](../../../hrm/src/Controller/AttendancesController.php#L73) · [Phương thức theo kỳ](../../../hrm/src/Service/AttendanceLegacyGrade.php#L14) · [Lookup Employees V2](../../src/Model/Table/EmployeesTable.php) · [WorkHistories](../business/work-history-management.md)

## Trạng thái sau Phase 10

Bốn module cấu hình có code và kiểm thử ngoại tuyến. AttGrades giữ mốc DATETIME chính xác và giữ lịch sử khi chỉ sửa mô tả. Shifts giữ ngày cũ khi sửa giờ và cung cấp ID cho lịch. Tham chiếu các cấu hình từ Employees/WorkHistories tiếp tục giữ theo schema. Các điều kiện WorkHistory writer, quyền runtime, nguồn log, fixture ra kết quả V1 vẫn phải chốt theo phase nhận. [Cấu hình](../business/attendance-configuration.md) · [Phụ thuộc thuật toán của grade](../business/att-grade-algorithm-dependencies.md)


## Trạng thái sau Phase 11

Rosters và OrgRosters đã có CRUD ngoại tuyến. `OptionService::getStoredReferenceOptions()` trả nhãn ID ca đã lưu trên bản ghi được phép xem. Workday dùng ca để tách ngày có lịch, nghỉ và tăng ca. Nhánh `NoInOut` dùng cùng phép chọn khi thiếu Workday. Cả hai đọc đơn vị lịch sử cho lookup ca của D, còn header Attendance giữ mốc cuối kỳ. Ưu tiên lịch, ISO giao năm và chuyển đơn vị đã được ghi thành fixture PHP V1. [Quy tắc](../business/roster-resolution-rules.md) · [Readiness Phase 12](phase-12-readiness-review.md)


## Bàn giao Phase 12

Đơn Approved là đầu vào của các consumer được ghi trong mapping riêng. Workday đọc phép theo khoảng và xử lý tăng ca theo log/ca/lịch. Attendance dùng cửa sổ grade và khớp DATETIME của Workday để phân bổ giờ duyệt qua các ID catalog. Bảo toàn NULL, 0, giờ đến giây và thang decimal. [Mapping consumer](../business/leave-overtime-attendance-dependencies.md)


## Phase 13 — Nguồn trực

CRUD trực/ra trực sẵn sàng nghiệm thu độc lập. Workday dùng riêng cờ thống kê, Attendance dùng riêng cờ credit và ghi snapshot. Chuyển Workday/Attendance cần dữ liệu đối chứng Approved, ca đêm qua tháng, giờ log, kỳ công và rule. Kiểm khác biệt về scope đầu ngày và cuối ngày. [Duty dependencies](../business/duty-attendance-dependencies.md)

## Bàn giao Phase 14

Workday đọc đúng các trường tiêu thụ từ snapshot, giữ log trong tháng và ngày đầu tháng sau. Lịch giải theo WorkHistory tại đầu ngày; bộ lọc nhóm giao diện dùng phòng ban hiện tại. Phép Approved và ngoại lệ thai sản/công tác tham gia giai đoạn này. Overtimes đăng ký, duty credit và Attendance persistence thuộc bước sau. So fixture 25/25, còn xác minh SQL Server, chạy MySQL thật và dữ liệu lịch sử. [Resolution](../business/workday-analysis-resolution-rules.md) · [Parity](../testing/workday-analysis-parity-report.md) · [Readiness 15](phase-15-readiness-review.md)

## Phase 15 — từ Workdays đến bảng công

Attendance dùng Workdays theo kỳ grade, có fallback NoInOut trong bộ nhớ; không gọi phân tích log. Reuse roster, shift times, period và formula Phase 14. Phép/OT đã duyệt có cửa riêng, Duty delta dùng Workdays/Items và snapshot. Hai giai đoạn có cutoff WorkHistory/grade khác nhau. [Call graph](attendance-calculation-call-graph.md) · [Nguồn Payroll](../business/payroll-source-data.md)
