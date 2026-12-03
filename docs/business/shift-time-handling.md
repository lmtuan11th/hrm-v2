# Giờ ca làm việc

## Lưu trữ và form

- Sáu cột `time_start/time_end`, `break_time_start/break_time_end`, `night_shift_start/night_shift_end` dùng DATETIME nullable. Màn hình tạo/sửa bắt buộc giờ bắt đầu và kết thúc ca theo V1. Giờ nghỉ hoặc khung đêm được để trống cả cặp hoặc nhập đủ cả cặp. [DDL](../../data/reference/hrm.sql#L3354) · [validateDateRanges V1](../../../hrm/src/Service/AttendanceCatalogService.php#L215)
- Form dùng native time với `step=1` và đọc dữ liệu qua FormCommon. Request chấp nhận `HH:mm`, `HH:mm:ss` hoặc DATETIME chính xác. Khi sửa bằng giờ, server ghép với ngày đã lưu của chính cột. Với một giờ mới chưa có ngày lịch sử, server dùng `2000-01-01` theo dòng snapshot Shifts. Thao tác nhập giờ không đưa ngày hiện tại vào database. [Dữ liệu tham chiếu](../../data/reference/hrm.sql#L3389) · [expandTimeInputs V2](../../src/Model/Table/ShiftsTable.php)
- `00:00` hợp lệ và lưu thành `00:00:00`. Chuỗi `0`, `24:00`, `12:30:60` và ngày lịch không hợp lệ được từ chối. Sửa ghi chú giữ nguyên DATETIME và phần giây. Khi clear một cặp optional, cả hai cột về NULL. `work_hours`, `paid_hours`, `before_hours`, `after_hours` là số **giờ** theo DECIMAL(10,2), giữ số đã nhập khi đổi mốc thời gian. [Mapping](../migration/attendance-configuration-field-mapping.md)

## Consumer V1

1. `AttendanceLegacyRoster::getShiftTimes` ghép phần giờ của từng DATETIME vào ngày làm việc. Nếu kết thúc <= bắt đầu, dời giờ kết thúc sang ngày sau. Ca 22:00–06:00 vắt ngày. Hai mốc bằng nhau cũng sinh mốc kết thúc ở ngày sau trong resolver, bất biến với số giờ cấu hình đã lưu. [getShiftTimes/applyTime](../../../hrm/src/Service/AttendanceLegacyRoster.php#L73)
2. Giờ nghỉ sớm hơn bắt đầu ca được dời sang ngày sau. Giờ kết thúc nghỉ trước giờ bắt đầu nghỉ cũng chuyển sang ngày sau. Thiếu cặp nghỉ thì hai mốc nghỉ trùng tại giữa ca. Khung đêm ghép tương tự theo biên ca. [getShiftTimes](../../../hrm/src/Service/AttendanceLegacyRoster.php#L86)
3. `AttendanceLegacyWorkday::analyseScheduledDay` và `WorkdayAnalysisService::detectUnscheduledLogs` đổi cửa nhận log từ giờ sang giây và áp trước/sau ca. Công thực tế lấy từ raw IN/OUT và giao break. `AttendanceLegacyEngine::calculateEmployee` lấy giờ làm từ cấu hình, giờ hưởng NULL kế thừa giờ làm trong nhánh đã xác minh. [ScheduledDay](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L97) · [Unscheduled](../../../hrm/src/Service/WorkdayAnalysisService.php#L274) · [Engine](../../../hrm/src/Service/AttendanceLegacyEngine.php#L90)
4. DateTime được đọc/lưu trong timezone HRM theo cấu hình hiện hành. Chọn ngày diễn ra ở resolver về sau, không phải trong form. Engine và số liệu ngày công nằm ngoài giai đoạn kiểm thử CRUD Phase 10. [Quy tắc cấu hình](attendance-configuration.md)
