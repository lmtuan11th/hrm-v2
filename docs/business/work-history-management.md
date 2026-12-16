# Quá trình công tác

Ngày 16/12/2026, V2 đã bổ sung màn hình và dịch vụ quản lý lịch sử riêng. Xem [đặc tả WorkHistories](../requirements/work-histories.md) để tra quyền, thao tác, quy tắc theo ngày, bảo vệ kỳ đã xử lý và kết quả kiểm thử. Các mục dưới đây ghi nhận khảo sát V1 và các mốc đối chiếu trước khi bổ sung chức năng. Cơ chế hồi tố, phạm vi theo đơn vị và đồng bộ Employees còn chờ xác nhận.

## Vòng đời hồ sơ trong V1

| Thao tác | Hành vi xác minh từ source |
| --- | --- |
| Tạo Employee | `EmployeesController::add` gọi `saveEmployee`. `EmployeeInputService::filter` lọc field bảng Employees. `saveEmployee` patch, audit và lưu Employee trong transaction. Chưa tìm thấy thao tác tạo lịch sử đầu tiên. |
| Sửa tên, điện thoại, địa chỉ | `EmployeesController::edit` qua cùng `saveEmployee`, chỉ cập nhật row Employees và validate các liên kết cần thiết. |
| Đổi đơn vị, vị trí, chức danh hoặc ngày hiệu lực hồ sơ | Cùng luồng cập nhật Employee như trên. `org_structure_id`, `position_id`, `job_title_id`, `date_effective` thuộc row hiện tại. Chưa tìm thấy việc chèn lịch sử, đóng kỳ cũ hoặc đồng bộ ngược khi lưu hồ sơ. |
| Tab Quá trình công tác | Render trường thử việc, nghỉ việc, lý do nghỉ, bàn giao và danh sách hạn chế của Employee. Ghi chú V1 chỉ dẫn xem lịch sử ở module riêng. Không tìm thấy Controller, route, grid, script hoặc writer tương ứng trong source V1 được khảo sát. |
| Xóa Employee | `EmployeesController::delete` đặt `Employees.is_deleted=1`. Các hàng lịch sử và quan hệ hiện có giữ nguyên. |
| Gắn lịch sử cho hợp đồng | `ContractsController::validateReferences` yêu cầu ID lịch sử thuộc Employee của hợp đồng và `is_deleted=0`. `AppendixContractsController` có thể lấy ID lịch sử từ hợp đồng gốc khi tạo phụ lục. |

[EmployeesController](../../../hrm/src/Controller/EmployeesController.php#L429) · [EmployeeInputService](../../../hrm/src/Service/EmployeeInputService.php#L27) · [Tab V1](../../../hrm/templates/element/Employees/form.php#L428) · [ContractsController](../../../hrm/src/Controller/ContractsController.php#L396) · [AppendixContractsController](../../../hrm/src/Controller/AppendixContractsController.php#L157)

`contracts.js::loadWorkHistories` gửi `type=work_histories&parent_id=<employee_id>`. `ContractsController::getOptions` chuyển giá trị vào `OptionService::getList`. V1 đăng ký nhãn `code` cho type này, nhưng thiếu nhánh ánh xạ `employee_id` trong `$parentField`, nên `getList` có thể từ chối request có parent. Phase 8 V2 đã đăng ký lookup theo Employee ID, nối hợp đồng với bản ghi hiện có, và kiểm lịch sử thuộc đúng nhân viên khi tạo hoặc thay đổi tham chiếu. [contracts.js](../../../hrm/webroot/js/modules/contracts.js#L166) · [ContractsController](../../../hrm/src/Controller/ContractsController.php#L234) · [OptionService](../../../hrm/src/Service/OptionService.php#L210)

## Chọn dữ liệu theo thời điểm

| Consumer V1 | Quy tắc đọc đã xác minh |
| --- | --- |
| `WorkdayAnalysisService` | Nạp WorkHistories theo Employee, chỉ nhận cờ xóa `0` hoặc `NULL`. Nạp OrgRosters theo các đơn vị xuất hiện trong lịch sử, Rosters theo Employee và AttGrades theo phạm vi kỳ. |
| `AttendanceLegacyRoster::getShifts` | Xét Roster cá nhân tại đầu ngày. `Off` trả rỗng, tiếp theo ưu tiên `Switch` rồi `Daily` khi có roster cá nhân. Khi vắng roster cá nhân, `latestOnOrBefore` lấy lịch sử có `date_effective` gần nhất không sau `00:00:00` của ngày. Từ `org_structure_id` lịch sử, lấy OrgRoster có hiệu lực theo cùng mốc, rồi chọn ca theo thứ/ngày và tuần chẵn/lẻ. Hàm này không xét `date_expiry` và không lấy đơn vị hiện tại thay thế. |
| `AttendanceCalculationService::calculate` | Nạp WorkHistories hiệu lực theo cờ xóa `0/NULL`. Tại mỗi kỳ, sắp giảm dần theo `date_effective` và lấy bản ghi đầu tiên có ngày hiệu lực không sau `attendance_to`. Truyền ID vào `AttendanceLegacyEngine`, ghi tham chiếu `attendances.work_history_id`. Đoạn chọn này không dùng `date_expiry`. |
| `AttendanceLegacyGrade::available` | Chọn `AttGrades` hiệu lực cho cửa sổ kỳ và tra `AttGradeTypes` từ các hàng đó. Phương thức tính công vẫn đi theo AttGrades khi ảnh chụp WorkHistory có `att_grade_type_id` khác. |
| `DutyCatalogService::checkPolicyScope` | So phạm vi chính sách theo đơn vị từ WorkHistories và phương thức công từ AttGrades. Điều kiện `date_effective < 23:59:59` ngày trực, gần nhất trước. Riêng WorkHistories có `date_expiry IS NULL` hoặc `date_expiry >= 00:00:00` ngày đó. |
| Payroll | DDL lịch sử có bảng lương, nhóm lương, trung tâm chi phí. Chưa xác minh thuật toán Payroll hoặc nguồn chốt giá trị theo kỳ. |

Ba đường đọc dùng các ranh giới khác nhau. Các biểu thức sắp xếp hiện thấy đều thiếu khóa phụ khi trùng `date_effective`. Không có quy tắc chọn một bản ghi hiện tại dùng chung được xác minh. [WorkdayAnalysisService](../../../hrm/src/Service/WorkdayAnalysisService.php#L94) · [AttendanceLegacyRoster](../../../hrm/src/Service/AttendanceLegacyRoster.php#L22) · [AttendanceCalculationService](../../../hrm/src/Service/AttendanceCalculationService.php#L212) · [AttendanceLegacyGrade](../../../hrm/src/Service/AttendanceLegacyGrade.php#L14) · [DutyCatalogService](../../../hrm/src/Service/DutyCatalogService.php#L301)

## Các câu hỏi tại thời điểm khảo sát V1

1. Nguồn tạo lịch sử đầu tiên và nguồn ghi quyết định điều chuyển. Xác nhận người thao tác, điểm vào, permission, scope theo hồ sơ và trường snapshot.
2. Nguồn ngày hiệu lực, giờ, lịch sử hồi tố, điều chuyển tương lai, cách xác định bản ghi hiện tại và thời điểm đồng bộ Employees. Xác nhận cách xử lý một ngày có nhiều quyết định, khoảng chồng lấn, khoảng trống và `date_expiry`.
3. Sửa, hủy hoặc xóa mềm lịch sử khi Contracts, AppendixContracts, Attendances hoặc kỳ đã chốt đang tham chiếu. Xác nhận quyền, quy tắc khóa, tác động tính lại và nhật ký.
4. Điểm vào phù hợp cho tra cứu theo một Employee và luân chuyển nhiều Employee. Sau khi duyệt writer đa bảng, dùng cùng connection, transaction thủ công, đọc lại trạng thái khi giữ lock và rollback cả hai bảng nếu bất kỳ bước nào lỗi. Thiết kế chống gửi lặp và xử lý cạnh tranh dựa trên khóa nghiệp vụ đã xác nhận.

## Bộ ca hồi quy để triển khai Attendance và Duty

| Fixture | Expected theo source hiện thấy |
| --- | --- |
| Chuyển A sang B lúc `2026-10-15 13:30:00`, Employees hiện là B | Roster suy từ A ở đầu ngày 15 và B ở đầu ngày 16. Kiểm thêm đúng ranh giới 00:00. Attendance gắn ID lịch sử gần nhất tại mốc cuối kỳ. |
| Lịch sử tương lai hoặc không có ngày hiệu lực | Chưa được chọn trước thời điểm hiệu lực. Roster rỗng nếu không có lịch cá nhân hoặc bản ghi lịch sử đủ điều kiện. |
| Lịch sử hết hạn, chưa có bản mới | Kiểm riêng cách Roster và Attendance giữ lựa chọn theo ngày bắt đầu, còn Duty loại lịch sử hết hạn trước đầu ngày trực. |
| Roster cá nhân Off/Switch/Daily và có OrgRoster cùng ngày | Off không fallback, Switch trước Daily. Nếu không có roster cá nhân thì dùng OrgRoster theo đơn vị lịch sử và tuần chẵn/lẻ. |
| Hai hàng đồng ngày hiệu lực, `0/NULL/1` và AttGrades đổi kỳ | Loại cờ 1 trong consumer chấm công, nhận 0/NULL. Ghi nhận thứ tự thực tế khi hòa ngày, giữ quyết định khóa phụ chờ phê duyệt. Tính công theo AttGrades, không lấy snapshot để thay. |
| WorkHistory thuộc Employee khác hoặc bị xóa | Contract phải từ chối liên kết theo kiểm tra ở V1. Kiểm cả danh mục và gửi trực tiếp ID qua API khi triển khai. |

Phase 6.10 kiểm hồi quy bảo toàn lịch sử qua Employees trên SQLite độc lập. Các ca Attendance, Duty, Contracts và rollback đa bảng ghi ở trên dành cho triển khai sau.

Phase 9 xác nhận WorkHistories V2 vẫn là nguồn lookup của hợp đồng. Cây đơn vị hiện tại dùng cho scope danh sách, còn bộ chọn ca dùng ID đơn vị lịch sử ở mốc 00:00. Attendance gắn WorkHistory cuối kỳ và Duty xét cả expiry với ranh giới riêng. Source V1 không xác định khóa phụ cho cùng `date_effective`. [Review vòng đời và phụ thuộc](../migration/attendance-dependencies.md) · [Kiểm đối soát](../testing/attendance-regression-plan.md)
