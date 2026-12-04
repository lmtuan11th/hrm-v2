# Bộ kiểm thử Attendance Calculation

Bộ hồi quy Workday Phase 14 cung cấp dữ liệu trung gian và 23 ca roster. Phase 15 nạp cùng dữ liệu vào runner PHP V1/V2 ở hai database SQLite in-memory, so header và các item trước/sau persist, giữ key nghiệp vụ và loại audit/ID phát sinh khỏi phép so số liệu. Người đã nghỉ việc, thay đổi grade và WorkHistory được thử theo kỳ. Số ca chạy và sai biệt ở [đối soát](attendance-calculation-parity-report.md).

| Nhóm | Ca kiểm tra và kỳ vọng cần xác nhận |
| --- | --- |
| Kỳ | Month/calendar fallback, vắt tháng/năm, end-of-month, from=to, tháng 2 và end second; kỳ phép/OT có thể khác. Grade chỉ hợp lệ khi ngày hiệu lực ≤ cuối kỳ của type. |
| Context | Thiếu grade/Workdays, lifecycle, explicit IDs, All, NoInOut dựng tạm; lịch sử cuối kỳ và ca qua đêm từ Workdays. |
| Giờ và công | Ca thường, ca qua nửa đêm, break, late/early, trễ sát giây, NULL, 0, default paid_hours, công chuẩn có formula và Addition/Subtraction. |
| Phép/lễ | Approved, có/không hưởng, cả ngày, nửa/giữa ca, RemoveHoliday, thai sản và công tác chồng nhau. Kiểm giờ và loại trước/sau persist. |
| OT | Khớp chính xác DATETIME, Approved dương, số đăng ký/giờ duyệt, loại trùng, hết slot, không tự phát sinh từ log. |
| Duty | Cả hai cờ độc lập, Approved rest đầu kỳ từ trực tháng trước, valid/invalid masks, conflict leave/OT, snapshot đồng nhất theo duty_rest_id. |
| Persistence | Insert lần đầu, chạy lặp, thay kỳ sau khi dữ liệu nguồn đổi, bảo vệ dữ liệu cần giữ, archive trong phạm vi, rollback lỗi header/detail/snapshot, không đổi item khỏi scope. |
| UI và CLI | Quyền view/calculate/manual, scope, validation, preview, thiếu config, action đang chạy, phân trang, filter, modal và exit code. |
| Cạnh tranh | Chỉ coi PASS MySQL sau khi thực thi hai processes trên test datasource đã xác minh. [Trạng thái](attendance-calculation-concurrency-report.md) |

Nguồn kỳ vọng [Period/Grade](../../../hrm/src/Service/AttendanceLegacyGrade.php) · [Engine](../../../hrm/src/Service/AttendanceLegacyEngine.php) · [Runner](../../../hrm/src/Service/AttendanceCalculationService.php) · [Duty](../../../hrm/src/Service/DutyCreditEngine.php) · [PHP V1 Workday](workday-analysis-parity-report.md).
