# Method parity Attendance Calculation

Các symbol được xác minh theo V1 PHP `a762abf`. Khối legacy thuần được giữ nguyên công thức, toán tử, thứ tự gọi và kiểu số hiện tại. Kết quả kiểm thử của bản port được ghi trong [đối soát](../testing/attendance-calculation-parity-report.md).

| V1 → V2 | Methods | Phân loại và phạm vi |
| --- | --- | --- |
| `AttendanceLegacyGrade` → cùng lớp | `__construct, available` | MIGRATED. Sắp giảm dần ngày hiệu lực, lấy tối đa một dòng trước cửa sổ tháng trước, kiểm end của chính kỳ kiểu tính công. |
| `AttendanceLegacyEngine` → cùng lớp | `calculateEmployee, addBucket, hasRange, hasFullLeave, hasDuration, hasMiddleLeave, middleLeaveHours, calculateNightHours, overlapSeconds, calculateStandardDays, date, dateOnly, formatOrNull, number` | MIGRATED. Chi tiết ngày và header, slot nghỉ/OT, công chuẩn và Addition/Subtraction. |
| `AttendanceLegacyPeriod`, `AttendanceLegacyFormula`, `AttendanceLegacyRoster`, `AttendanceLegacyWorkday` | `build/range`, `evaluate` và parser, `getShifts/getShiftTimes`, `synthesizeNoInOut` và helper ngày | REUSED_FROM_PHASE_14. Kỳ, số học, roster/shift, dựng Workday tạm. [Workday methods](workday-analysis-method-parity.md) |
| `AttendanceCalculationService` → cùng lớp | `__construct, calculate, saveEmployee, table, load, records, active, mine, byId, inPeriod` | FRAMEWORK_ADAPTATION cho TableLocator, khóa, mode ghi và lỗi. MIGRATED cho tuyển tập/period/filter ghép ngữ cảnh, tiếp tục lô 100. |
| `DutyCreditEngine` → cùng lớp | `calculate, baseDayCredit, standardDayContribution, workedMask, assertRestConsistency, assertNoConflict, findRule, onDay, index, policyTime, datetime, day` | MIGRATED. Chỉ chênh công ra trực. Giữ EPSILON, bitmask, ngưỡng và round. |
| `DutyAdjustmentService` → cùng lớp | `__construct, preload, apply, assertSourcesStillApproved, syncSnapshots, emptyContext, table, load` | FRAMEWORK_ADAPTATION cho Cake DATE và write read/transaction. MIGRATED cho nguồn, delta, unique duty_rest_id và lifecycle snapshot. |
| `AttendancesController` → cùng lớp | `index, getList, view, add, edit, saveAttendance, delete, calculate`; helper validation/serialization | FRAMEWORK_ADAPTATION. Scope All tường minh, tổ chức chỉ chọn tập người phía server, list và detail giữ nghiệp vụ V1. `analyseWorkdays` chuyển Phase 14, NOT_APPLICABLE trong controller Attendance V2. |
| `AttendancesTable`, `AttendanceItemsTable`, Entity và Policy | `initialize`, association, allowlist, `canIndex/canView/canAdd/canEdit/canDelete/canCalculate` | FRAMEWORK_ADAPTATION. Giữ bảng, quyền V1, validation cho field edit. |
| `CalculateAttendancesCommand` → cùng lớp | `buildOptionParser, execute` | FRAMEWORK_ADAPTATION. Giữ CLI + summary/exit; All tường minh và kiểm mode ghi. |
| C# RedCalcEngine/RedExpress mở rộng, khóa kỳ hoặc Payroll đang dùng ID | Không tìm thấy consumer hoặc implementation gốc trong repo | NEEDS_BUSINESS_CONFIRMATION / BLOCKED cho dữ liệu cấu hình ngoài giới hạn parser và cấp quyền ghi production. |

Nguồn [Runner](../../../hrm/src/Service/AttendanceCalculationService.php) · [Grade](../../../hrm/src/Service/AttendanceLegacyGrade.php) · [Engine](../../../hrm/src/Service/AttendanceLegacyEngine.php) · [Duty engine](../../../hrm/src/Service/DutyCreditEngine.php) · [Duty persistence](../../../hrm/src/Service/DutyAdjustmentService.php).

## Kiểm lại Phase 15.11

Bảy class thuần Roster, Grade, Engine, Period, Formula, Workday và DutyCredit trùng byte với PHP V1, 58 phương thức tương ứng. Tập 26 cặp file đối chiếu có 119 methods V1 và 139 V2. Các methods CRUD, writer và CLI có framework adaptations theo bảng trên. `saveEmployee` và `replaceMachineRows` bổ sung active condition tại khóa hàng Employee để từ chối bản ghi đã archive sau preload; đây là guard ghi an toàn. `DutyAdjustmentService` chuẩn hóa DATE/TIME trước khi vào engine. [Findings](phase-15-11-findings.md) · [Parity review](../testing/attendance-parity-review.md)

## Phase 16.6 — Acceptance evidence

Thêm 7 ca raw logs end-to-end bằng cờ acceptance, giữ golden default. Workday 25/25, Attendance 32/32 ISO, resolver 23/23 mỗi checkout. LOC-11/12 vẫn là khác biệt adapter DATE/TIME có bằng chứng trước đó. So Workdays trước/sau tháng công, snapshot business inputs, before_save và lưu lại. Không đổi engine. MySQL scale/concurrency và C# behavioral acceptance còn mở. [Parity report](../testing/attendance-end-to-end-parity-report.md).
