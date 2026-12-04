# Đối soát Attendance PHP V1/V2

**25/25 ca khớp với DATE/TIME ISO trong fixture SQLite cô lập.** Cùng DDL thu gọn, dữ liệu tổng hợp, timezone Asia/Ho_Chi_Minh và cấu hình. V1 nạp engine, runner, model và Workday thực từ checkout `a762abf`. Connection test bỏ đúng cú pháp FOR UPDATE không được SQLite hỗ trợ. Lỗi, bước chọn dữ liệu, giá trị trước SQL và dữ liệu sau lưu được so độc lập. [Bộ fixture](../../tests/smoke/attendance-v1-parity.php) · [DDL fixture](../../tests/Support/AttendanceFixture.php)

| Ca | Ngữ cảnh và điểm so V1 = V2 |
| --- | --- |
| 01–02 | Workday chạy từ log thật của fixture: trễ/sớm một giây, trùng máy và qua 31/12–01/01. So ngày/ca, IN/OUT đến giây, holiday spill và các giờ/công. |
| 03 | Kỳ công/phép/OT lệch nhau, WorkHistory cuối kỳ. So id bối cảnh, ngày included và slot OT/phép. |
| 04–05 | Nửa ngày hưởng, MiddleShift trừ break, Subtraction và Full không hưởng. |
| 06–08 | Thiếu OUT, nghỉ tự động, Holiday remove, Pending OT bị loại, Approved cap và DATETIME trùng chính xác. |
| 09–10 | NoInOut fallback dùng lịch lịch sử. InOut thiếu Workday skipped. |
| 11–14 | Rest từ trực tháng trước, ca sáng nghỉ chiều, snapshot và delta +1/+0,5, xung đột OT và duplicate approved bị chặn. |
| 15–19 | Công tác/thai sản, parser chưa hỗ trợ, quá slot, hai ca cùng ngày, thiếu grade. |
| 20–22 | Log muộn chưa đổi công trước khi chạy lại Workday, sau đó công hưởng từ 0 lên 1. Scope All loại người nghỉ trước kỳ. Workday Manual active tham gia, dòng archive bị loại. |
| 23–25 | Grade method lạ, Manual xung đột Duty và ca bắt đầu 00:00 giữ giây. |

Kỳ chọn 24/25 người. Mỗi phiên xử lý 16, bỏ qua 8 đúng fixture. So **18 header, 26 item, 2 snapshot** sau persistence, gồm chạy lại Workday và tính lại tại ca 20, lặp snapshot tại ca 11. Đối chiếu `Model.beforeSave` thấy 18/26/3 lần lưu tương ứng, không tính timestamp phát sinh. JSON ISO hai bên trùng SHA-256 `FA0D9BBCC17F10D4245D0A68BA1604AC736924F08512B320DEB8CA1937A63021` ở lần chạy PowerShell. Preview không phát sinh event ghi/record.

## Sai biệt đã phân loại

- **FRAMEWORK_ADAPTATION.** Chạy lại cả hai với định dạng locale. V1 có 15 thành công preview và 14 thành công khi lưu; V2 vẫn 16 ở cả hai. Ca 12 bị V1 bỏ qua do chuỗi TIME dạng AM/PM. Ca 11 tính preview được nhưng lỗi stale DATE khi lưu vì so chuỗi local với ISO. V2 chuyển DATE/TIME sang ISO từ object ORM trước khi so, giữ nguyên engine số học. Đây là hai ca lệch trên fixture locale, cùng 25 ca khớp khi dùng ISO.
- **LEGACY_BEHAVIOR.** V1 có thể ghi lại audit trên rows cũ đã archive; V2 chỉ archive rows đang active. Gate và kiểm bảo toàn manual/duplicate/stale chỉ chặn thao tác ghi, không đổi công thức. Output gần biên ở MySQL DECIMAL và sort khi source tie còn NOT_TESTED.
- **PRESENTATION_ONLY.** Bảng công tháng có cột đơn vị lịch sử, tên loại danh mục, modal chi tiết đến giây và xác nhận scope. Không có phép tính lại khi tìm kiếm.

```powershell
php tests/smoke/attendance-v1-parity.php v1 > tmp/attendance-v1.json
php tests/smoke/attendance-v1-parity.php v2 > tmp/attendance-v2.json
Get-FileHash tmp/attendance-v1.json,tmp/attendance-v2.json
php tests/smoke/attendance-v1-parity.php v1 --localized
php tests/smoke/attendance-v1-parity.php v2 --localized
```

Kết quả chỉ áp dụng cho bộ fixture. MySQL thực, dữ liệu lịch sử đã ẩn danh, RedExpress ngoài parser và khóa nhiều tiến trình còn chờ xác minh. [Mapping](../migration/attendance-result-field-mapping.md) · [Nghiệm thu](../migration/phase-15-attendance-calculation-review.md)
