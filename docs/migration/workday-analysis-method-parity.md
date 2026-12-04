# Method parity của Workday

Baseline HRM V1 PHP `a762abf`. Code tương thích trong V2 dùng cùng namespace và tên lớp để Attendance có thể tái sử dụng. [Call graph](workday-analysis-call-graph.md) · [Fixture](../testing/workday-analysis-test-cases.md)

| V1 | V2 | Input/output và kiểm thử |
| --- | --- | --- |
| `AttendancesController::analyseWorkdays` | `WorkdaysController::analyse` | POST tháng/IDs/preview → summary. Quyền giữ attendances.calculate. V2 thêm validation, scope selection server, chặn all mặc định, gate ghi, phản hồi lỗi không lộ exception. IntegrationTest. |
| `AnalyseWorkdaysCommand::{buildOptionParser,execute}` | Cùng tên | Giữ CLI name/month/user-id/employee-id/preview và mã thoát. V2 kiểm sớm tháng/ID, gate ghi và thông báo an toàn. IntegrationTest/CLI help. |
| `WorkdayAnalysisService::__construct/table/load/rows/mine/byId` | `__construct/load/rows/group`, TableLocator và index ID | Nạp active 0/NULL, chia 100 như V1, projection theo consumer/grouping giữ thứ tự nhóm. 27 log selected và benchmark. |
| `WorkdayAnalysisService::analyse` | `analyse/generate/replaceMachineRows/summarizeDuty` | Tháng → tổng, ngày → intermediate, có thể thay Machine. V2 khóa employee và đọc lại Manual khi ghi, kiểm gate, bỏ chi tiết exception tùy ý. Test rollback, retry, cờ trực và 594 dòng. |
| `hasManualWorkday` | `WorkdaysTable::findManual` + `generate` | Thu Manual trong tháng, PHP so đúng enum, ngày cho lookup. WD-04/rollback. |
| `gradeOnDay` | Cùng tên | Type tại D 0h; sort một lần/nhân viên, cùng thứ tự input khi hòa. WD-03/17/18/22. |
| `detectUnscheduledLogs` | Cùng tên | Window cả hai biên, thời lượng và tie, không thay ca roster. WD-05/23. |
| `AttendanceLegacyRoster::{__construct,getShifts,getShiftTimes,applyTime,latestOnOrBefore,dateTime}` | Chép nguyên PHP V1 | Lịch/hiệu lực → ca, ca → 6 mốc. 23 ca resolver và golden xuyên tháng/năm. |
| `AttendanceLegacyWorkday::{__construct,analyseScheduledDay,analyseLateEarly,analyseOvertime,roundMinutes,getFirstLast,dataType,baseWorkday,notEmployed,onDate,hasMaternity,hasFullLeave,hasDuration,overlap,hours}` | Chép nguyên PHP V1 | Ngữ cảnh/log/phép → intermediate, giữ chính xác thứ tự tính và toán tử. Golden và kiểm raw window. |
| `AttendanceLegacyWorkday::synthesizeNoInOut` | Chép nguyên PHP V1 cùng lớp | Fallback `AttendanceCalculationService` nếu kỳ thiếu Workday và đúng grade. Chưa gọi từ Workday V2. Phase 15 phải test đường vào này. |
| `AttendanceLegacyFormula::{evaluate,parseExpression,parseTerm,parseFactor,peek,next}` | Chép nguyên PHP V1 | Số học an toàn, không eval và giữ giới hạn RedExpress. Golden WD-10/11. StdWorkDay consumer Phase 15. |
| `AttendanceLegacyPeriod::{build,range}` | Chép nguyên PHP V1 | Giữ inclusive kỳ và clamp .NET về cuối tháng. WDeposit dùng hiện tại, kỳ phép/OT chờ consumer Phase 15. WD-14. |
| `AttendanceLogsTable` | Reader `findForAnalysis` | Khóa/3 cột tiêu thụ và điều kiện SQL đã đối chiếu. Table chỉ phục vụ Workday; validation writer V1 chỉ liên quan khi xác minh ingress tương lai. |
| `AttendanceCalculationService,AttendanceLegacyGrade,AttendanceLegacyEngine,AttendancesController::calculate` | Phase 15 | Chờ chính thức. Workday dùng lớp period/formula/roster/workday đã port. |

Các cụm engine thuần không thay đổi. Thay đổi tích hợp nằm ở projection/batch, HTTP, gate ghi và khóa; báo cáo fixture ghi rõ phạm vi đối chiếu PHP V1 và khoảng trống C#/MySQL.
