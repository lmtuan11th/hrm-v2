# Trực trong Workday, Attendance và Payroll

| Dữ liệu | Điều kiện và consumer V1 |
| --- | --- |
| EmployeeDuties, DutyTypes | `WorkdayAnalysisService::analyse/load` khi dutyAnalysisEnabled bật, lọc Approved trong tháng, gom employee và dùng bit đêm. Chỉ ghi/thông báo metadata thống kê, lịch chọn ca vẫn do roster và log. |
| DutyRests, EmployeeDuties | `DutyAdjustmentService::preload` lấy nghỉ Approved theo `rest_date` và truy ngược phân công theo ID, kể cả trực bắt đầu tháng trước. `DutyCreditEngine::calculate` kiểm cùng nhân viên, nguồn Approved và đúng phần đêm, D+1. |
| DutyPolicies | Thông tin phiên bản, kỳ hiệu lực và thời gian dùng khi xác thực worked_mask. Scope lúc lưu duty đọc WorkHistories (xét expiry) và AttGrades trước 23:59:59. Roster có quy tắc đầu ngày riêng. |
| DutyCreditRules | `findRule` theo policy, rest_type và worked_mask. Cần đúng một quy tắc hợp lệ. Khi trực lẫn OT/phép hoặc không thể xác thực công gốc, `assertNoConflict/assertRestConsistency` chặn theo từng quy tắc nguồn. |
| Công gốc và snapshot | `baseDayCredit` theo Addition/Subtraction, `apply` cộng chênh lệch target−base vào paid_work_day của Attendance. `assertSourcesStillApproved/syncSnapshots` kiểm lại nguồn và ghi snapshot duy nhất theo duty_rest_id cùng transaction. Workdays/Items giữ nguyên. |
| Payroll | Có đường gián tiếp qua paid_work_day đã tổng hợp ở Attendance. Chưa thấy consumer Payroll đọc bảng Duty trực tiếp hoặc công thức phụ cấp trực có thể port. |

Hai cờ `HRM.dutyAnalysisEnabled` và `HRM.dutyCreditEnabled` độc lập, fallback false. Lệnh nguồn là `AnalyseWorkdaysCommand::execute` và `CalculateAttendancesCommand::execute`. V2 Phase 13 có CRUD và đọc snapshot. Workday, Attendance và quy đổi công vẫn chờ phase tương ứng. [Workday](../../../hrm/src/Service/WorkdayAnalysisService.php) · [Attendance](../../../hrm/src/Service/AttendanceCalculationService.php) · [Adjustment](../../../hrm/src/Service/DutyAdjustmentService.php) · [Engine](../../../hrm/src/Service/DutyCreditEngine.php)
