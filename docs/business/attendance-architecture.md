# Kiến trúc Attendance theo HRM V1

## Hai đường xử lý

```mermaid
flowchart LR
  SRC["Nguồn log thiết bị chưa xác định"] -.-> LOG["AttendanceLogs"]
  LOG --> WD["WorkdayAnalysisService"]
  CFG["Employees, WorkHistories, lịch và grade"] --> WD
  WD --> D["Workdays Machine và Manual"]
  D --> AT["AttendanceCalculationService"]
  CFG --> AT
  LV["Phép, lễ, OT, thai kỳ, thai sản, công tác"] --> AT
  AT --> H["Attendances"]
  AT --> I["AttendanceItems"]
  AT -. "dutyCreditEnabled" .-> SNAP["DutyDailyAdjustments"]
```

| Đường vào | Quyền, input, chế độ | Ranh giới ghi |
| --- | --- | --- |
| POST `/attendances/analyse-workdays`, `bin/cake analyse_workdays` | Web `attendances.calculate`, tháng YYYY-MM, tối đa 100 explicit Employee IDs hoặc all, preview mặc định khi web thiếu field. CLI nhận tháng, `--user-id`, `--employee-id` tùy chọn, `--preview` opt-in. Chia lô 100. | Theo nhân viên, soft-delete dòng Machine cờ 0/NULL trong tháng, giữ Manual, ghi Workdays mới trong cùng transaction. Rollback và trả skipped nếu một nhân viên lỗi. |
| POST `/attendances/calculate`, `bin/cake calculate_attendances` | Cùng quyền web. Tháng và danh sách ID hoặc all, có preview. Explicit list web tối đa 100. Service kiểm đủ explicit IDs, all chạy lô 100. CLI mặc định ghi khi thiếu `--preview`. | Theo nhân viên, khóa hàng Employees bằng `FOR UPDATE`, xóa mềm header/detail tháng cũ và ghi header/detail mới. Khi bật duty credit, xác thực lại Approved và sync snapshot trong giao dịch. |
| GET danh sách/chi tiết và add/edit/delete header | Danh sách có server paging, scope cây theo bộ lọc đã xác minh. Quyền `attendances.view/create/edit/delete` tương ứng. | Ghi thủ công qua `saveAttendance` là luồng riêng. Header có thể bị thay bởi lượt tính lại cùng tháng vì luồng thay tháng chưa ghi nhận phân biệt Manual/Auto. |

[Web V1](../../../hrm/src/Controller/AttendancesController.php#L73) · [AnalyseWorkdays](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L17) · [CalculateAttendances](../../../hrm/src/Command/CalculateAttendancesCommand.php#L16) · [Ghi Workdays](../../../hrm/src/Service/WorkdayAnalysisService.php#L227) · [Ghi bảng công](../../../hrm/src/Service/AttendanceCalculationService.php#L295)

Workday preview trả số dòng, kết quả/skip theo Employee. Attendance preview dùng engine và trả thống kê công, cảnh báo và chi tiết duty. Đối soát từng cột phải có capture đầu ra đã duyệt hoặc fixture DB độc lập, vì response preview không biểu diễn toàn bộ hàng cần so. `process_id` hiện là NULL trong kết quả tính công. Snapshot có bảng `processes`, workflow hàng đợi và retry chưa có chứng cứ nối vào hai runner. CLI hiện xuất từng ID/kết quả qua console. Cần kiểm quyền vận hành và cách lưu log tổng hợp trước khi tích hợp. [Workday response](../../../hrm/src/Service/WorkdayAnalysisService.php#L65) · [Attendance response](../../../hrm/src/Service/AttendanceCalculationService.php#L67)

## Log thiết bị và các ranh giới vận hành

Trong workspace V1 đã thấy hai command nghiệp vụ kể trên và `CreateAdminCommand`. `AttendanceLogsTable` khai báo bảng, quan hệ Employee và kiểu dữ liệu, còn `WorkdayAnalysisService` đọc log theo ID đã liên kết và ngày giờ. Chưa xác minh được command/writer nhập máy, nguồn SQL Server, cursor tăng dần, scheduler, de-dup, giao dịch import, múi giờ nguồn hoặc bảng ánh xạ thẻ. Các cột `card_code`, `machine_no`, `location`, `log_type`, `status_type` là cấu trúc dữ liệu của snapshot. Chưa có căn cứ suy ra ý nghĩa mapping hay khóa nhập từ tên cột. [Model log](../../../hrm/src/Model/Table/AttendanceLogsTable.php) · [Đọc log](../../../hrm/src/Service/WorkdayAnalysisService.php#L89) · [DDL](../../data/reference/hrm.sql#L283)

Điều kiện mở Phase 14 cho tích hợp gồm chủ sở hữu nguồn, tên/bảng/phiên bản nguồn đã duyệt, cách ánh xạ employee theo thời điểm, key de-dup thực tế, cursor với bản ghi trễ và retry, timezone và sai lệch DST nếu có, số lượng và mã lỗi trong log, quản lý quyền, lịch/vận hành và rollback. Khi chuyển runtime dùng đúng một chủ thể ghi trong từng cửa sổ đã duyệt. Hai lệnh tính hiện chỉ là entry point xử lý, không dùng làm writer nhập log. Kết nối tích hợp, scheduler, Workday và Attendance runtime đều chưa được chạy trong Phase 9.

## Dấu vết C#

Source PHP tự mô tả `csharp_workday_to_attendance` và tham chiếu `D06_RosterService.GetShifts/GetShiftTimes`. Lịch đơn vị dùng tuần ISO 8601 mặc định, có móc `weekNumberResolver` cho khác biệt .NET. Parser công thức xử lý cú pháp giới hạn, comment nêu chưa có RedCalcEngine gốc. Workspace V1 được khảo sát chưa có mã C# để chứng minh đồng nhất. Lấy PHP V1 làm mốc parity cho đợt chuyển đổi, giữ kết quả chứng minh C# ở trạng thái chờ nếu cần đối soát liên hệ thống. [Roster](../../../hrm/src/Service/AttendanceLegacyRoster.php#L12) · [Formula](../../../hrm/src/Service/AttendanceLegacyFormula.php#L8) · [Kế hoạch đối soát](../testing/attendance-regression-plan.md)
