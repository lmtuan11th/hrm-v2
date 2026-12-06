# HRM V2 — Kiến thức bàn giao chấm công

Rà soát 2026-12-06 tại `2ffa674`. Summary V2, tham chiếu PHP V1 trong các call graph lịch sử và parity tests. Bằng chứng ở mức fixture, runtime writes và xác nhận chủ nghiệp vụ theo gate.

```mermaid
flowchart LR
    Source["SQL Server / nguồn máy công chưa xác minh"] -.-> Logs["AttendanceLogs"]
    Logs --> WD["WorkdayAnalysisService"]
    History["Employees, WorkHistories, grade, roster, shifts"] --> WD
    Events["Leave, holiday, thai sản, công tác"] --> WD
    WD --> Stored["Workdays đã lưu: Machine và Manual"]
    Stored --> AT["AttendanceCalculationService"]
    History --> AT
    Events --> AT
    OT["Approved Overtimes"] --> AT
    Duty["Duty / Post-duty theo hai cờ riêng"] -.-> WD
    Duty -.-> AT
    AT --> Results["Attendances, AttendanceItems, snapshot Duty theo cờ"]
```

## Đường vào, resolver và kết quả

| Bước | Source V2 và gọi hàm | Input → output và nghiệp vụ |
| --- | --- | --- |
| Ingress | [AttendanceLogsTable](../../src/Model/Table/AttendanceLogsTable.php) `findForAnalysis()` | Reader theo employee IDs và cửa ngày giờ. Ingress/scheduler chưa xác minh. Xử lý late arrival/replay qua integration change riêng. |
| Bối cảnh | [AttendanceLegacyRoster](../../src/Service/AttendanceLegacyRoster.php) `getShifts()`, `getShiftTimes()`, [AttendanceLegacyGrade](../../src/Service/AttendanceLegacyGrade.php) `available()` | Lifecycle Employees, History theo mốc, grade, lịch cá nhân/đơn vị và ca. Bảo toàn precedence và biên hiệu lực. Ties/grammar C# cần chủ nghiệp vụ. |
| Phân tích ngày | [WorkdaysController](../../src/Controller/WorkdaysController.php) `analyse()` POST /workdays/analyse, CLI [analyse_workdays](../../src/Command/AnalyseWorkdaysCommand.php), [WorkdayAnalysisService](../../src/Service/WorkdayAnalysisService.php) `analyse(string $month, array $employeeIds, int $userId, bool $preview): array` | Lấy raw logs, lịch/phép/ngày lễ, ca qua đêm. Trả tổng/skip và tạo Workdays nếu được ghi. Không đọc đơn OT Approved để cấp giờ kỳ ở bước này. Duty analysis thống kê theo cờ. Giữ ngày có Manual, chỉ thay bộ Machine theo scope. |
| Tính kỳ | [AttendancesController](../../src/Controller/AttendancesController.php) `calculate()`, CLI [calculate_attendances](../../src/Command/CalculateAttendancesCommand.php), [AttendanceCalculationService](../../src/Service/AttendanceCalculationService.php) `calculate(string $month, array $employeeIds, int $userId, bool $preview, ?Closure $capture = null): array` | Workdays đã lưu, có nhánh dựng NoInOut trong bộ nhớ khi đủ điều kiện. Resolve kỳ grade, roster, history, holiday, Approved Leave/OT và nguồn nghiệp vụ. Explicit scope ở HTTP/CLI hiện tại. |
| Engine và credit | [AttendanceLegacyEngine](../../src/Service/AttendanceLegacyEngine.php) `calculateEmployee()`, [DutyAdjustmentService](../../src/Service/DutyAdjustmentService.php) | Theo thứ tự ngày/ID, xử lý ca/break/đêm, trễ sớm, phép, OT theo slot, sau đó tổng hợp công. Trả header/items. Duty credit optional điều chỉnh công hưởng và snapshot gắn nguồn nghỉ. |
| Lưu kết quả | AttendanceCalculationService `saveEmployee()`, `assertReplaceable()` | *employee_id + tháng lịch* là khóa nghiệp vụ. Header có PK id, item theo attendance_id, snapshot liên kết duty_rest_id. Preview không ghi. Transaction theo Employee, lock và đọc lại dữ liệu liên quan. Replace đã duyệt có thể đổi header ID. Giữ Manual/ambiguous, cảnh báo hoặc từ chối khi guard không đạt. |

Xem [Call graph Workday V1](../migration/workday-analysis-call-graph.md) · [Call graph Attendance V1](../migration/attendance-calculation-call-graph.md) · [Workday fields](../migration/workday-analysis-field-mapping.md) · [Attendance fields](../migration/attendance-result-field-mapping.md) · [Conflict rules](workday-analysis-conflict-rules.md).

## Đơn vị, ngày giờ và bảo vệ dữ liệu

- Workday lưu date/time, giờ theo ca và phút trễ/sớm, qua đêm có cửa đọc liên ngày. Cắt cửa tháng/grade/roster giữ theo behavior chứng minh trong fixture. Giờ đêm và giao khoảng xuất phát từ giây. Header/items DECIMAL(10,2), snapshot có scale riêng. Engine không chèn round(2) toàn cục. Giữ NULL và 0 cùng precision từng trường. [Thời gian Workday](workday-analysis-time-handling.md) · [Rounding](attendance-rounding-rules.md)
- `workdayWriteEnabled`, `attendanceWriteEnabled`, `attendanceReplaceEnabled` mặc định false; `dutyAnalysisEnabled` và `dutyCreditEnabled` độc lập mặc định false. WEB và CLI giữ guard. Audit fields chỉ có ích cho bảo vệ thận trọng. Provenance Manual, kỳ khóa và downstream ID cần quyết định tường minh. [Tính lại](attendance-recalculation-safety.md)
- Atomic theo từng Employee. Lỗi rollback người đó, các giao dịch đã commit giữ lại. Employee lock MySQL cần writer theo cùng quy ước. Cross-process InnoDB, input thay đổi, một writer giữa V1/V2, idempotency replay và backup/restore còn phải thử ở môi trường cô lập đã duyệt. [Concurrency](attendance-concurrency.md) · [DB compatibility](shared-database-compatibility.md)

Phase 16.9 chạy 25/25 Workday, 25/25 Attendance ISO, 32/32 pipeline synthetic. LOC-11/12 là khác biệt locale V1 đã biết. Hạng mục MySQL, ingress, production writes và Manual UAT giữ BLOCKED/PENDING_USER_ACCEPTANCE theo loại. Bằng chứng V1 có các CLI đọc MySQL và xử lý công, ownership của ingress/writer SQL Server thực tế còn NEEDS_VERIFICATION. [Attendance acceptance](../testing/attendance-business-acceptance-report.md) · [Final regression](../testing/final-regression-report.md) · [AB-01–08](attendance-business-decision-register.md)
