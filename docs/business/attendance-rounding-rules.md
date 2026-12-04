# Precision và rounding Attendance

| Giá trị | Đơn vị, thời điểm tính và cách lưu |
| --- | --- |
| Late/early raw và round | Phút nullable từ Workday. Header cộng phút đã round / 60, đếm mỗi chiều round >0. Không làm tròn lại theo từng ngày. |
| NightShiftMin | Số giây giao theo ca/nghỉ/đêm chuyển phút, parser số học áp tại mỗi đoạn được V1 quy định, đổi lại giây rồi giờ. Với nhánh Weekend/Holiday chỉ xét ngày có Workday phù hợp và không nằm trong holiday set. |
| Giờ nghỉ và tăng ca | Tiếp tục dùng số giờ PHP float trong engine. MiddleShift trừ giao nghỉ giữa ca theo giây. OT giảm phần Approved còn lại theo thứ tự từng slot. |
| Công chuẩn và thực | Công chuẩn là formula với CountDay/CountHoliday/CountSat/CountSun, tính ở item đầu của kỳ. CountHoliday của biểu thức đếm từng bản ghi trong khoảng, không gộp ngày trùng. Công thực cộng theo từng item đạt ngưỡng >0. |
| Công hưởng | Addition cộng tỉ lệ theo từng item. Subtraction giảm dần theo giờ nghỉ không hưởng. Không thêm round(2) chung trước ghi. |
| Chênh lệch ra trực | Rule target, delta và tổng delta round 2 theo V1. Khi có snapshot, header paid_work_day = round(công hưởng gốc + tổng chênh, 2). |
| Kho và giao diện | Header/Item DECIMAL(10,2). Snapshot base/target DECIMAL(6,2), delta DECIMAL(7,2). 0 giữ giá trị; NULL hoặc key chưa gán khác 0. Lưu DATETIME đến giây và không dịch múi giờ raw data. |

Parser PHP V1 hỗ trợ +, −, ×, ÷, dấu ngoặc và biến đã khai báo. Cấu hình gọi hàm RedExpress/RedCalcEngine ngoài grammar phát sinh lỗi thay vì dùng số công 0 hoặc giá trị ước lượng. MySQL tự áp scale theo driver/schema. SQLite không ép scale như MySQL, cần kiểm thêm chính xác các case số sát nửa đơn vị của chữ số cuối. [Engine](../../../hrm/src/Service/AttendanceLegacyEngine.php#L263) · [Formula](../../../hrm/src/Service/AttendanceLegacyFormula.php#L20) · [Duty](../../../hrm/src/Service/DutyCreditEngine.php#L103)
