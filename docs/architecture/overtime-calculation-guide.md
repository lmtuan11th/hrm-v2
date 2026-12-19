# Tăng ca từ danh mục đến bảng chấm công

HRM V2 · 19/12/2026 · Nền Git `0bb5dec` · PHP 8.2 / CakePHP 5.4

## Cấu hình loại tăng ca

Vào **Chấm công → Cấu hình chấm công → Loại tăng ca** (`/overtime-types`). Tìm theo mã hoặc tên, lọc theo nhóm và phương thức chi trả. Chọn Thêm, nhập mã và tên, điền các giá trị được đơn vị xác nhận rồi lưu. Mở lại màn hình đăng ký tăng ca để nạp danh mục mới. Dùng dấu chấm cho phần thập phân. Để trống giá trị chưa biết, giữ số 0 nếu chủ đích là 0.

| Cột `overtime_types` | Ý nghĩa và cách nhập |
| --- | --- |
| `id` | Khóa tự tăng, các đơn và kết quả lưu ID |
| `code` | Mã tối đa 32 ký tự, bắt buộc, duy nhất trong các loại đang dùng theo quy tắc ứng dụng |
| `overtime_type_name` | Tên hiển thị, bắt buộc, tối đa 100 ký tự |
| `overtime_type` | Phân loại tăng ca theo [OvertimeType](../../src/Enum/OvertimeType.php), được để trống |
| `payment_type` | Hình thức thanh toán theo [OvertimePaymentType](../../src/Enum/OvertimePaymentType.php), được để trống |
| `overtime_rate` | Hệ số hoặc tỷ lệ tăng ca |
| `cash_rate` | Tỷ lệ quy đổi thanh toán tiền |
| `compensatory_rate` | Tỷ lệ quy đổi nghỉ bù |
| `tax_rate` | Tỷ lệ thuế liên quan |
| `description` | Ghi chú tối đa 100 ký tự |
| `created_by`, `modified_by` | Người tạo và người cập nhật, do hệ thống ghi |
| `created`, `modified` | Thời điểm tạo và sửa |
| `is_deleted` | 0 đang dùng, 1 đã xóa mềm |

Form và bộ lọc dùng chung 6 phân loại (ngày thường, ngày nghỉ, ngày lễ và các ca đêm tương ứng) và 3 hình thức thanh toán (tiền mặt, nghỉ bù, tiền mặt và nghỉ bù). Hai cột vẫn là `VARCHAR(32)` cho phép NULL. API nhận mã đúng chữ hoa và chữ thường. Với bản ghi hiển thị “Mã cũ”, có thể sửa trường khác mà vẫn giữ mã đã lưu. Chỉ chọn lại phân loại sau khi đối chiếu nghiệp vụ. Ví dụ, chỉ đổi `Workday` sang `OTNormal` nếu xác nhận là tăng ca ban ngày của ngày thường.

Bốn tỷ lệ là `DECIMAL(10,4)` tùy chọn. Form nhận từ 0 đến 999999.9999. Chưa có quy ước dùng phần trăm hay hệ số chung cho mọi tỷ lệ. Không suy ra tiền, nghỉ bù hay thuế từ các cột này. Hệ số ở chi tiết ngày là giá trị danh mục hiện tại, có thể khác lúc tính. Nếu cần giữ diễn giải cũ, tạo mã riêng cho chính sách mới.

Phân quyền qua `overtime_types.view/create/edit/delete`. [SQL danh mục quyền](../../data/overtime_types_permissions.sql) chỉ bổ sung mã thiếu sau khi được duyệt cho môi trường. Quản trị viên phân quyền riêng. Chỉ mục mã hiện có không phải UNIQUE. V2 dùng khóa ghi chung và kiểm tra trùng, cần đối soát khi có hệ thống khác cùng ghi. Chặn xóa nếu còn đơn, chi tiết ngày hoặc bảng tổng đang sử dụng. Đơn cũ và báo cáo tra được loại đã lưu trữ. Dropdown thêm mới chỉ lấy loại đang dùng.

## Đăng ký, duyệt và tính

1. Tại `/overtimes`, chọn nhân viên, ngày công và ca nếu có. Đối chiếu `work_date` với Workday **đến giây**. Ví dụ nếu Workday là 00 giờ, giữ mốc đó và nhập giờ bắt đầu 18 giờ vào `in_time`. `in_time` và `out_time` đi theo cặp. Khi qua đêm, dùng đúng ngày kết thúc. Khoảng thời gian này không tự sinh số giờ.
2. Nhập tối đa bốn cặp `overtime_type_idN` và `register_hoursN`. Tổng giờ đăng ký là tổng các giờ đã nhập. Nếu trống toàn bộ thì chưa biết. Trạng thái và `approved_hours` được quản lý trên đơn theo quyền hiện hành. Chưa có quy trình duyệt riêng trong module này. Chỉ đơn còn hiệu lực, `status = 'Approved'` và có giờ duyệt dương mới có thể phát sinh giờ tính.
3. [WorkdayAnalysisService](../../src/Service/WorkdayAnalysisService.php) phân tích log, lịch, ca và ngoại lệ. [AttendanceLegacyWorkday::analyseOvertime](../../src/Service/AttendanceLegacyWorkday.php) xử lý Workday có IN/OUT, áp dụng chênh lệch trễ/sớm sau làm tròn, xét hai đoạn trong ca loại trừ giờ nghỉ, tách qua nửa đêm và giờ đêm. `holiday_hours`, `holiday_night_hours`, `weekend_hours`, `weekend_night_hours` phân loại giờ chạm ngày lễ hoặc phần sang ngày sau không có lịch. Bước này không đọc đơn OT. `workdays` không có cột giờ OT theo đơn.
4. [AttendanceCalculationService](../../src/Service/AttendanceCalculationService.php) nạp dữ liệu theo lô. `AttendanceLegacyGrade` chọn phương thức có hiệu lực. `AttendanceLegacyPeriod` xác định kỳ công `w_from/w_end` và kỳ OT `ot_from/ot_end`. Khi thiếu cặp mốc OT hợp lệ, dùng kỳ công. Đơn phải nằm trong kỳ OT và khớp chính xác `work_date` của dòng ngày công trong kỳ. Nếu có nhiều dòng trùng mốc, [AttendanceLegacyEngine](../../src/Service/AttendanceLegacyEngine.php) phân bổ từng đơn đúng một lần cho dòng khớp đầu tiên theo thứ tự ngày và ID. Các đơn khác ID vẫn được xét độc lập, kể cả khi khoảng đăng ký giao nhau. HR cần kiểm tra đơn trùng trước khi duyệt.
5. Với dữ liệu hợp lệ, bắt đầu mỗi đơn ở 0 giờ đã phân bổ. Duyệt nhóm 1 đến 4, lấy `min(register_hoursN, max(0, approved_hours - giờ đã phân bổ))`. Ví dụ đề nghị 2 + 2 và duyệt 3,25 thì lưu 2 + 1,25. Cộng theo ID loại bằng `addBucket`. Vượt số nhóm hoặc có giờ dương thiếu ID sẽ báo lỗi. Không có bước nhân hệ số, làm tròn theo block, trừ giờ nghỉ lần hai hoặc giới hạn theo độ dài log. Số giờ lưu có hai chữ số thập phân. Dữ liệu âm cũ có thể ảnh hưởng phần phân bổ tiếp theo, cần đối soát riêng.
6. Ngày thường, nghỉ, lễ, đêm và qua ngày đều theo loại đăng ký và giới hạn duyệt. Không tự đổi nhóm theo lịch hay tách đơn tại nửa đêm. Thiếu log vẫn có thể có OT nếu có dòng Workday phù hợp. Hệ thống chưa lưu riêng giờ OT thực tế theo log hay giờ quy đổi. Báo cáo không suy diễn hai giá trị này.

### Quyền ghi và trực

Các khóa `HRM.workdayWriteEnabled`, `HRM.attendanceWriteEnabled`, `HRM.attendanceReplaceEnabled` kiểm soát ghi và thay thế. Mặc định trong `config/app.php` là false, tùy môi trường. Giữ kiểm tra quyền, trạng thái kỳ và bảo vệ bảng đã sửa. Chưa thấy cờ xử lý OT riêng hoặc nhánh phân bổ theo `is_overtime`. Không chạy tính lại chỉ để cập nhật báo cáo.

`HRM.dutyAnalysisEnabled` và `HRM.dutyCreditEnabled` độc lập. Duty dùng lịch, đơn ra trực, chính sách và quy tắc riêng. `DutyCreditEngine::assertNoConflict` chặn điều chỉnh ra trực khi có OT đã duyệt dương cùng ngày cần đối soát. Báo cáo giữ ký hiệu và kết quả `duty_daily_adjustments`, không chuyển giờ trực thành OT.

## Nguồn báo cáo Web và Excel

- Một dòng `attendance_items` có tối đa **4** cặp `overtime_type_idN/overtime_hoursN`. N là vị trí lưu, không cố định theo ngày thường, lễ hay đêm. Các nhóm cùng ID được cộng khi tính. Tổng ngày là tổng bốn cột giờ của từng chi tiết đang dùng thuộc đúng bảng công và ngày. Không có chi tiết thì chưa có kết quả ngày.
- `attendances` có **8** cặp theo kỳ, không có cột tổng đơn. `total_overtime_hours` lấy tổng tám cột giờ trên bảng tổng duy nhất của nhân viên và kỳ. Nếu cả tám cột đều NULL nhưng chi tiết trong kỳ có giờ dương, hiển thị tổng chi tiết kèm cảnh báo. Nếu bảng tổng có giá trị, kể cả 0, ưu tiên bảng tổng và báo chênh lệch. Không cộng hai cấp. Thiếu hoặc trùng bảng tổng hiển thị dấu —. Kỳ đã tính không phát sinh OT hiển thị 0.
- [Nguồn báo cáo](../../src/Service/Report/AttendanceTimesheetSource.php) đọc danh mục một lần và đơn riêng theo lô 100 nhân viên. [Service](../../src/Service/Report/AttendanceTimesheetReportService.php) cộng theo đơn vị và toàn bộ bộ lọc trước khi phân trang. KPI dùng `grand_total.total_overtime_hours`. Giờ OT không làm thay đổi `total_work_days` hoặc phép. Cột OT đứng trước Tổng công, Excel ghi số với định dạng `0.00`.
- Di chuột lên ngày để xem giờ đã tính. Bấm ngày để đối chiếu đơn, mốc thời gian, nhóm, trạng thái, giờ duyệt, giờ tính và cảnh báo. Chênh lệch có thể do thiếu nhóm, ngoài kỳ, sai mốc hoặc chưa tính lại. Không có liên kết một-một từ dòng kết quả đến đơn, đối soát thực hiện theo ngày. Khi phiên bản báo cáo đổi, tải lại bộ lọc trước khi xuất.

## Kiểm tra MySQL chỉ đọc

Trên nguồn local đã xác minh, chạy từng SELECT với tham số bind. Dùng `:d` là ngày cần xem dạng YYYY-MM-DD, `:emp` lần lượt là từng employee_id trả về, `:month` là ngày đầu tháng đại diện kỳ công đã chọn. Với ca qua đêm, mở rộng cửa sổ log theo cấu hình ca. So sánh từng cấp riêng để tránh nhân dòng.

```sql
SELECT employee_id, id, work_date, in_time, out_time, status, approved_hours,
       overtime_type_id1, register_hours1, overtime_type_id2, register_hours2,
       overtime_type_id3, register_hours3, overtime_type_id4, register_hours4
FROM overtimes
WHERE COALESCE(is_deleted, 0) = 0 AND work_date >= :d AND work_date < DATE_ADD(:d, INTERVAL 1 DAY)
ORDER BY employee_id, id;

SELECT id, code, overtime_type_name, overtime_type, overtime_rate, payment_type, is_deleted
FROM overtime_types ORDER BY id;

SELECT time_log, log_type, status_type FROM attendance_logs
WHERE employee_id = :emp AND COALESCE(is_deleted, 0) = 0
  AND time_log >= :d AND time_log < DATE_ADD(:d, INTERVAL 2 DAY) ORDER BY time_log;

SELECT work_date, shift_id, status, data_type, workday_type, in_time, out_time, work_hours,
       weekend_hours, weekend_night_hours, holiday_hours, holiday_night_hours
FROM workdays WHERE employee_id = :emp AND COALESCE(is_deleted, 0) = 0
  AND work_date >= :d AND work_date < DATE_ADD(:d, INTERVAL 1 DAY) ORDER BY work_date, id;

SELECT id, attendance_month, overtime_type_id1, overtime_hours1, overtime_type_id2, overtime_hours2,
       overtime_type_id3, overtime_hours3, overtime_type_id4, overtime_hours4,
       overtime_type_id5, overtime_hours5, overtime_type_id6, overtime_hours6,
       overtime_type_id7, overtime_hours7, overtime_type_id8, overtime_hours8,
       COALESCE(overtime_hours1,0) + COALESCE(overtime_hours2,0) + COALESCE(overtime_hours3,0)
       + COALESCE(overtime_hours4,0) + COALESCE(overtime_hours5,0) + COALESCE(overtime_hours6,0)
       + COALESCE(overtime_hours7,0) + COALESCE(overtime_hours8,0) AS header_hours
FROM attendances WHERE employee_id = :emp AND COALESCE(is_deleted, 0) = 0
  AND attendance_month >= :month AND attendance_month < DATE_ADD(:month, INTERVAL 1 MONTH);

SELECT i.attendance_id, i.attendance_date, i.overtime_type_id1, i.overtime_hours1,
       i.overtime_type_id2, i.overtime_hours2, i.overtime_type_id3, i.overtime_hours3,
       i.overtime_type_id4, i.overtime_hours4,
       COALESCE(i.overtime_hours1,0) + COALESCE(i.overtime_hours2,0)
       + COALESCE(i.overtime_hours3,0) + COALESCE(i.overtime_hours4,0) AS item_hours
FROM attendance_items i JOIN attendances a ON a.id = i.attendance_id
WHERE a.employee_id = :emp AND COALESCE(a.is_deleted, 0) = 0 AND COALESCE(i.is_deleted, 0) = 0
  AND a.attendance_month >= :month AND a.attendance_month < DATE_ADD(:month, INTERVAL 1 MONTH)
  AND i.attendance_date >= :d AND i.attendance_date < DATE_ADD(:d, INTERVAL 1 DAY)
ORDER BY i.attendance_id, i.attendance_date, i.id;
```
