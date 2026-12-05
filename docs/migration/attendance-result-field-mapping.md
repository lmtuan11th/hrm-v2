# Mapping toàn bộ kết quả Attendance

DDL tham chiếu `hrm.attendances`, `hrm.attendance_items` và `hrm.duty_daily_adjustments`. Không có bảng kết quả mới. Nêu cột theo nhóm khi các cột có cùng kiểu và assignment. Các cột header/item đều NULL DEFAULT NULL trừ ID tự tăng và `is_deleted` nullable default 0. ID kết quả và tham chiếu dùng INT UNSIGNED; mọi cột số giờ/công trong header/item bên dưới là DECIMAL(10,2). Giữ float tính toán V1 trước khi MySQL áp scale; UI giữ giá trị đã lưu và phân biệt NULL/0.

| Bảng / cột | Phân loại, đơn vị và nơi gán |
| --- | --- |
| Attendances `id`, `employee_id`, `attendance_month`, `work_history_id` | SYSTEM/CONTEXT. PK; ID người; DATETIME đầu tháng lịch của khóa; WorkHistory gần nhất ≤ cuối kỳ riêng của grade. Manual nhập employee/month, không sinh WorkHistory. |
| Attendances `code`, `description` | MANUAL, VARCHAR(32/100); form header của V1. Engine không gán. |
| Attendances `std_work_day`, `real_work_day`, `paid_work_day` | CALCULATED và MANUAL. Công chuẩn từ formula, công thực đếm item có tổng giờ dương, công hưởng Addition/Subtraction và có thể cộng duty delta. Manual header có nhận cả ba. |
| Attendances `night_shift_hours`, `weekend_hours`, `weekend_night_hours`, `holiday_hours`, `holiday_night_hours` | CALCULATED đơn vị giờ, cộng các item; giữ day/night buckets theo giờ ca và biến Workday. |
| Attendances `paid_leave_hours`, `un_paid_leave_hours`, `leave_type_id1…6`, `leave_hours1…6` | CALCULATED phân nhóm giờ nghỉ, trả lương khi company_rate >0. Cùng loại cộng lại, không gán slot trống. |
| Attendances `overtime_type_id1…8`, `overtime_hours1…8` | CALCULATED. Nhóm giờ OT đã duyệt theo ID danh mục, mapping từ cặp `overtime_type_id1…4/register_hours1…4` của Overtimes, giới hạn approved_hours. |
| Attendances `late_hours`, `early_hours`, `late_early_count INT` | CALCULATED. Cộng phút round / 60 và số lượt có phút round >0. |
| Attendances `sick_day_taken,sick_day_remain,anl_day_available,anl_day_addin,anl_day_using,anl_day_remain` | LEGACY_COMPATIBILITY số ngày. V1 engine không gán hoặc điều chỉnh số dư. Cần giữ dữ liệu có giá trị khi phát hiện trước replace. |
| AttendanceItems `id`, `attendance_id`, `attendance_date`, `shift_id`, `workday_type`, `is_holiday` | SYSTEM/CONTEXT. PK và header ID của mỗi lần lưu, date DATETIME từ Workday, shift nullable, type VARCHAR(32), holiday TINYINT(1) 1/NULL theo type. Không unique theo ngày. |
| AttendanceItems `first_time_in,last_time_out,break_time_start,break_time_end` | CALCULATED/CONTEXT DATETIME đến giây. IN/OUT đã xử lý từ Workday; cặp break từ getShiftTimes khác nhau mới gán. |
| AttendanceItems `late_min,early_min,late_min_round,early_min_round,late_early_count` | CALCULATED từ Workday đã xử lý phút và đếm mỗi chiều có round >0. Count INT. |
| AttendanceItems `work_hours,work_paid_hours` | CALCULATED từ giờ ca/giờ trả công trừ các khoảng nghiệp vụ của engine. Giờ thực có thể NULL khi thiếu lượt IN/OUT; giờ hưởng có thể vẫn tính. |
| AttendanceItems `pregnancy_hours,night_shift_hours,weekend_hours,weekend_night_hours,holiday_hours,holiday_night_hours` | CALCULATED/CONTEXT giờ. Thai kỳ và bốn bucket được mang từ Workday; NightShiftMin tính theo phần giao và nhánh type. |
| AttendanceItems `paid_leave_hours,un_paid_leave_hours,leave_type_id1…3,leave_hours1…3`, `overtime_type_id1…4,overtime_hours1…4` | CALCULATED giờ và bucket riêng/ngày, cộng header sau phân nhóm. |
| AttendanceItems `code,description` | LEGACY_COMPATIBILITY VARCHAR(32/100). Engine không gán và V1 không có form sửa item. |
| Header và item `created_by,modified_by`, `created,modified`, `is_deleted` | AUDIT/SYSTEM. Actor chuỗi VARCHAR(32), Timestamp DATETIME. Writer tạo active 0, archive cũ đổi cờ và actor. |
| DutyDailyAdjustments `id,duty_rest_id,employee_id,attendance_id,duty_policy_id,work_date,worked_mask` | SYSTEM/CONTEXT. Id và FK logic INT UNSIGNED; attendance_id nullable, còn lại NOT NULL. DATE hạch toán là ngày ra trực, mask TINYINT UNSIGNED. Unique duty_rest_id, upsert trên cùng source. |
| DutyDailyAdjustments `base_paid_days,target_paid_days,adjustment_paid_days` | CALCULATED DECIMAL(6,2)/(6,2)/(7,2) NOT NULL. Công gốc, rule, chênh; round 2 theo DutyCreditEngine. |
| DutyDailyAdjustments `calculated_at,created,modified,created_by,modified_by,is_deleted` | AUDIT. DATETIME calculated_at NOT NULL, hai timestamp còn lại nullable; actor chuỗi nullable, cờ NOT NULL default 0. Cùng transaction header/item. |

Kết quả preview giữ summary `mode,preview,month,requested,calculated,skipped,details,process_id`, có `duty_enabled` sau khi nhận tập nhân viên. Chi tiết người gồm status/message, std/real/paid, duty_adjustment_days, duty_adjustments và duty_checks theo nhánh. Preview không cấp ID hay lưu audit/snapshot. [DDL header](../../data/reference/hrm.sql#L358) · [DDL item](../../data/reference/hrm.sql#L191) · [DDL duty](../../data/reference/hrm.sql#L1097) · [Engine](../../../hrm/src/Service/AttendanceLegacyEngine.php) · [Handler Manual V1](../../../hrm/src/Controller/AttendancesController.php#L405)

## Kiểm lại tính toàn vẹn Phase 15.11

Golden so trường trước SQL và persisted gồm 18 header, 26 item, 2 snapshot sau tính lại, với key NULL/0, ca, ngày, ID và audit logic. Kiểm scale MySQL riêng sau khi có datasource độc lập. Các trường số công có thể sửa tay và schema chưa có provenance; inspect audit chỉ để chặn ghi rủi ro. Guard lúc khóa Employee chỉ ảnh hưởng eligibility ghi, giữ mọi assignment, cột và kiểu. [An toàn tính lại](../business/attendance-recalculation-safety.md) · [Đối soát](../testing/attendance-parity-review.md)

## Phase 16.6 — Verification

E2E fixture khớp 25 header, 34 item, 3 duty snapshots, bao gồm AT-26 context lịch sử, AT-27 giờ Approved 0,25/0,75, AT-28 delta +0,50 và AT-29 qua kỳ. AT-20 đổi header ID khi cho phép replace cô lập, công hưởng từ 0 lên 1 sau lần phân tích lại. Không đổi nghĩa field. Round trip MySQL DECIMAL, Date/Time runtime và Manual provenance chưa xác minh. [Evidence](../testing/attendance-end-to-end-parity-report.md).
