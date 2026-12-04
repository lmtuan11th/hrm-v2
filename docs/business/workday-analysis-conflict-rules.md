# Tình huống chồng lấn trong Workday

| Giao nhau | Cách xử lý được giữ | Golden case |
| --- | --- | --- |
| Full hoặc hai nửa phép + log | InOut vẫn phân tích log. Full điều chỉnh ngưỡng trễ/sớm; đủ hai log được Extraordinary. NoInOut hoặc WDeposit không tự gán giờ trong ngoại lệ. | WD-12, WD-13, WD-14 |
| Phép nửa/giữa ca + trễ hoặc về sớm | Nửa ca thay ngưỡng theo break, fallback theo work_hours; MiddleShift giảm số phút của khoảng giao. Pregnancy điều chỉnh mốc hợp lệ theo early_type/ca. | WD-10, WD-11 |
| Lễ + lịch + phép hoặc thai sản | Day type Holiday nếu có holiday đúng nửa đêm. Default leave type có điều kiện; Full remove_holiday và thai sản được xét trước phép tự động của lễ. Khi có roster, thai sản được xét với date_end hoặc date_end_real. Không ca dùng nhánh holiday riêng theo date_end, chỉ kiểm Full trực tiếp. | WD-09, WD-15, WD-20 |
| Công tác + phép hoặc holiday | Chuyến Approved lọc trên ngày thực tế; chỉ gán business_leave_id khi không holiday, maternity hay full leave. | WD-20 |
| Ngày nghỉ + log | Roster Off ngăn fallback. Ca dò từ log phải có đủ cặp In < Out; chọn độ dài lớn nhất trừ khi tie. Weekend vẫn giữ day type. | WD-05, WD-23 |
| Qua đêm + ngày sau | Mỗi ca đọc bộ log của nhân viên trong cửa sổ riêng. V1 không đánh dấu log đã dùng. Giờ trong đoạn ca giao lễ/ngày sau không có lịch được tách ngày/đêm, trừ break. | WD-01, WD-21, WD-25 |
| Phép/ca/holiday + đơn OT | Workday tính khoảng thô từ log + giờ ca + lịch, không đọc Overtimes. Đơn Approved và hệ số nằm ở Attendance. | WD-19 |
| Duty + nghỉ ra trực + log/OT/phép | Approved duty/rest chỉ thống kê khi bật dutyAnalysisEnabled. Mask bit 4 xác định ca trực đêm. Không đổi shift, giờ công, leave type hoặc snapshot. | WD-19 và test cờ đầu tháng |
| Manual + Machine | Ngày có Manual active bỏ sinh Machine. Chạy ghi thay toàn bộ Machine active trong cùng tháng của người đó, kể cả Machine cũ trùng ngày Manual. | WD-04 và test rollback |

Nguồn [analyseScheduledDay và analyseLateEarly](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L84) · [analyseOvertime](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L293) · [Runner](../../../hrm/src/Service/WorkdayAnalysisService.php#L142) · [OT và nghỉ phép](leave-overtime-attendance-dependencies.md) · [Duty](duty-attendance-dependencies.md). Các thay đổi precedence, khử lượt dùng chồng hay sửa tie ca thuộc NEEDS_BUSINESS_CONFIRMATION.
