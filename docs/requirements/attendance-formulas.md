# Cấu hình công thức chấm công HRM V2

Ngày 25/12/2026 · Nền `121e776` · Đã triển khai, chờ duyệt schema và nghiệm thu MySQL.

## Thao tác trên màn hình

1. Mở **Loại phương thức tính công** tại `/att-grade-types`, chọn **Thêm** hoặc **Sửa**. Để áp dụng công thức ngày, chọn **Cộng công** (Addition) và **Có quẹt thẻ** (InOut).
2. Tại trường cần sửa, đặt con trỏ trong biểu thức rồi mở **Hướng dẫn và tính thử**. Tìm theo tên, ý nghĩa hoặc đơn vị. Chọn dòng rồi bấm **Chèn biến** hoặc nhấp đúp. **Sao chép tên biến** dùng clipboard của trình duyệt.
3. Chọn tên hàm để chèn ví dụ có thể chạy. Với **Sử dụng** ở công thức mẫu, xác nhận thay thế nếu ô đang có nội dung. Mẫu giảm công chỉ có hiệu lực sau khi lưu cấu hình.
4. Bấm **Kiểm tra công thức** để xem lỗi cú pháp, biến và hàm. Nhập giá trị cho các biến được liệt kê rồi bấm **Tính thử**. Dùng dấu chấm cho phần thập phân. Kết quả kèm đơn vị. Thử cả hai phía của ngưỡng, đặc biệt tại 0, 5 và 30 phút.
5. Bấm **Lưu dữ liệu**. Nếu thay đổi công thức trễ hoặc sớm, phân tích lại ngày công theo quy trình được duyệt trước khi xem trước bảng công. Nếu chỉ thay công thức ngày, xem trước kỳ công và kiểm tra số dòng áp dụng, số dòng giữ công gốc và chênh lệch trực.
6. Đối chiếu **Công sau công thức ngày** trong chi tiết bảng công với tổng tháng. Để ngừng áp dụng, xóa nội dung trường và lưu. Bảng công lịch sử giữ kết quả đã lưu cho đến lần tính lại được phép.

Quyền xem cho phép mở hướng dẫn và tính thử. Quyền thêm hoặc sửa áp dụng khi lưu. Tính thử dùng dữ liệu giả lập và không ghi bảng công. Khi thiếu cột lưu kết quả, ô công thức ngày bị khóa và vẫn có thể xem hướng dẫn.

## Cú pháp

Tên biến phân biệt chữ hoa và chữ thường. Viết `LateMin` hoặc `[LateMin]`. Tên hàm và từ khóa logic không phân biệt hoa thường. Số dùng chữ số và dấu chấm thập phân, ví dụ `0.5`. Dấu phẩy phân cách tham số.

Thứ tự ưu tiên từ cao xuống thấp gồm ngoặc và hàm, dấu một ngôi `+` và `-`, nhân chia `* /`, cộng trừ `+ -`, so sánh `> < >= <= == !=`, `NOT`, `AND`, `OR`. Viết `A > 0 AND A < 10` thay cho so sánh nối chuỗi. So sánh và logic trả 0 hoặc 1. Số khác 0 là đúng.

`IF` chỉ tính nhánh được chọn. `AND` dừng khi vế trái sai, `OR` dừng khi vế trái đúng. Mọi nhánh đều phải đúng cú pháp, tên biến và số tham số. Ví dụ `IF(ShiftPaidHours > 0, WorkPaidHours / ShiftPaidHours, 0)` tránh chia cho 0. `IF(1, 0, Unknown)` vẫn báo lỗi.

| Hàm | Cú pháp | Ý nghĩa | Ví dụ |
| --- | --- | --- | --- |
| IF | `IF(điều kiện, đúng, sai)` | Chỉ tính nhánh được chọn. | `IF(1 > 0, 1, 0)` |
| MIN | `MIN(a, b, ...)` | Giá trị nhỏ nhất. | `MIN(8, 10)` |
| MAX | `MAX(a, b, ...)` | Giá trị lớn nhất. | `MAX(0, 5 - 10)` |
| ROUND | `ROUND(số, độ chính xác)` | Làm tròn từ -15 đến 15 chữ số. | `ROUND(0.9479167, 2)` |
| CEIL | `CEIL(số)` | Làm tròn lên số nguyên. | `CEIL(25 / 15)` |
| FLOOR | `FLOOR(số)` | Làm tròn xuống số nguyên. | `FLOOR(25 / 15)` |
| ABS | `ABS(số)` | Giá trị tuyệt đối. | `ABS(-10)` |

`MIN` và `MAX` cần ít nhất hai số. `ROUND` nhận độ chính xác nguyên từ -15 đến 15, làm tròn nửa đơn vị ra xa 0. Độ chính xác âm làm tròn hàng chục, hàng trăm. Các hàm trên áp dụng cho công chuẩn, phút trễ/sớm/đêm và công ngày. Phép năm chỉ dùng số học, biến và ngoặc.

Mỗi biểu thức có tối đa 512 thành phần, 32 cấp lồng nhau và giới hạn độ dài của trường. Chỉ nhận số hữu hạn và cờ 0/1. Kiểm tra cú pháp không chứng minh biểu thức hợp lệ cho mọi đầu vào. Lỗi chia cho 0, giá trị thiếu, tràn số hoặc công ngày âm sẽ dừng tính cho nhân viên đó. Xem trước và lưu cùng dùng một thuật toán.

## Nhóm công thức và biến

| Trường | Nhóm | Giới hạn ký tự | Đầu ra |
| --- | --- | ---: | --- |
| `std_work_day` | Công chuẩn | 1000 | công |
| `late_min_formular` | Đi trễ | 300 | phút |
| `early_min_formular` | Về sớm | 300 | phút |
| `night_shift_formular` | Giờ đêm | 300 | phút |
| `annual_leave_formula` | Phép năm | 1000 | ngày phép |
| `paid_work_day_formula` | Công thức công hưởng lương theo ngày | 500 | công |

### Công chuẩn và xử lý phút

| Biến | Tên | Ý nghĩa | Đơn vị | Ví dụ |
| --- | --- | --- | --- | --- |
| `CountDay` | Tổng ngày | Tính cả ngày đầu và cuối kỳ. | ngày | 30 |
| `CountSat` | Thứ Bảy | Số thứ Bảy trong kỳ. | ngày | 4 |
| `CountSun` | Chủ nhật | Số Chủ nhật trong kỳ. | ngày | 4 |
| `CountHoliday` | Ngày lễ | Số bản ghi lễ trong kỳ, kể cả lễ trùng ngày nghỉ. | ngày | 1 |
| `LateMin` | Đi trễ | Số phút trễ trước khi xử lý công thức. | phút | 25 |
| `EarlyMin` | Về sớm | Số phút sớm trước khi xử lý công thức. | phút | 15 |
| `NightShiftMin` | Làm đêm | Thời lượng làm đêm trước khi làm tròn. | phút | 90 |

### Phép năm

| Biến | Tên | Ý nghĩa | Đơn vị | Ví dụ |
| --- | --- | --- | --- | --- |
| `Year` | Năm | Năm phân tích. | năm | 2026 |
| `MonthNumber` | Tháng | Tháng đang xét. | tháng | 6 |
| `Budget` | Định mức | Hạn mức cơ sở của tháng đang xét. | ngày phép | 12 |
| `AccruedBudget` | Lũy kế | Hạn mức cơ sở tính đến hết tháng đang xét. | ngày phép | 6 |
| `DaySeniority` | Ngày lẻ | Số ngày lẻ của thâm niên. | ngày | 5 |
| `MonthSeniority` | Thâm niên | Số tháng tròn của thâm niên. | tháng | 24 |
| `IsQuit` | Nghỉ việc | Đã nghỉ đến cuối tháng. | 0/1 | 0 |
| `IsHire` | Vào làm | Vào làm trong tháng. | 0/1 | 0 |
| `IsProbation` | Thử việc | Ngày hết thử việc từ đầu tháng trở đi. | 0/1 | 0 |

### Công hưởng lương theo ngày

| Biến | Tên | Ý nghĩa | Đơn vị | Ví dụ |
| --- | --- | --- | --- | --- |
| `LateMinRaw` | Trễ gốc | Phút đi trễ trước xử lý. | phút | 25 |
| `EarlyMinRaw` | Sớm gốc | Phút về sớm trước xử lý. | phút | 0 |
| `LateMin` | Trễ | Phút trễ sau xử lý. | phút | 25 |
| `EarlyMin` | Sớm | Phút sớm sau xử lý. | phút | 0 |
| `LateEarlyMin` | Tổng trễ sớm | Tổng phút trễ và sớm sau xử lý. | phút | 25 |
| `ShiftHours` | Giờ ca | Giờ làm việc theo ca. | giờ | 8 |
| `ShiftPaidHours` | Giờ hưởng lương ca | Mặc định theo giờ ca khi chưa khai báo. | giờ | 8 |
| `WorkHours` | Giờ làm | Giờ làm việc đã tính. | giờ | 7.5833333 |
| `WorkPaidHours` | Giờ hưởng lương | Giờ hưởng lương gốc trước công thức. | giờ | 7.5833333 |
| `PaidLeaveHours` | Nghỉ có lương | Giờ nghỉ có lương, bằng 0 trong phạm vi áp dụng. | giờ | 0 |
| `UnpaidLeaveHours` | Nghỉ không lương | Giờ nghỉ không lương, bằng 0 khi áp dụng. | giờ | 0 |
| `BasePaidDays` | Công gốc | WorkPaidHours chia cho ShiftPaidHours. | công | 0.9479167 |
| `HasTimeIn` | Có giờ vào | Có giờ vào đã phân tích. | 0/1 | 1 |
| `HasTimeOut` | Có giờ ra | Có giờ ra đã phân tích. | 0/1 | 1 |
| `HasFullInOut` | Đủ vào/ra | Có cả giờ vào và giờ ra. | 0/1 | 1 |
| `IsWorkday` | Ngày làm việc | Loại ngày là Workday. | 0/1 | 1 |
| `IsWeekend` | Ngày nghỉ | Ngày nghỉ theo lịch. | 0/1 | 0 |
| `IsHoliday` | Ngày lễ | Ngày lễ theo lịch. | 0/1 | 0 |

Mỗi trường chỉ nhận biến của nhóm tương ứng. `LateMin` và `EarlyMin` trong công thức xử lý phút là giá trị đầu vào. Trong công thức ngày, hai biến này là kết quả sau xử lý. Ngày đủ IN/OUT có phút gốc và phút xử lý cùng NULL biểu thị không phát sinh, được đọc thành 0 trong ngữ cảnh ngày. Nếu có phút gốc mà thiếu giá trị xử lý, biến tương ứng và tổng trễ sớm là NULL. Nhánh cần dùng giá trị thiếu sẽ báo lỗi.

`Budget` là hạn mức cơ sở do bộ phân tích phép xác định. `AccruedBudget` tính lũy kế đến cuối tháng đang xét. `IsProbation` theo điều kiện ngày kết thúc thử việc từ đầu tháng đang xét trở đi. Công thức phép năm giữ tập số học của `LeaveBudgetFormula`, không hỗ trợ `AddinLastYear`, biến ngày, vị trí hay chức danh. Xem [quy tắc phép năm](leave-budgets.md).

## Mẫu kiểm tra

Kết quả dưới đây dùng các giá trị ví dụ trong bảng biến. Với công chuẩn, `CountHoliday` đếm bản ghi lễ. Khi lễ trùng ngày nghỉ, công thức trừ cả hai có thể trừ hai lần. Kiểm tra lịch trước khi dùng. Phân bổ trực theo Subtraction yêu cầu công chuẩn tuyến tính đồng nhất.

| Mục đích | Công thức | Kết quả |
| --- | --- | --- |
| Làm từ thứ Hai đến thứ Sáu | `CountDay - CountSat - CountSun` | 22 công |
| Làm từ thứ Hai đến thứ Bảy | `CountDay - CountSun` | 26 công |
| Trừ Chủ nhật và ngày lễ | `CountDay - CountSun - CountHoliday` | 25 công |
| Cho phép trễ tối đa 5 phút | `IF(LateMin <= 5, 0, LateMin)` | 25 phút |
| Chỉ tính phần vượt 5 phút | `MAX(0, LateMin - 5)` | 20 phút |
| Làm tròn lên mỗi 15 phút | `CEIL(LateMin / 15) * 15` | 30 phút |
| Cho phép về sớm tối đa 5 phút | `IF(EarlyMin <= 5, 0, EarlyMin)` | 15 phút |
| Chỉ tính phần vượt 10 phút | `MAX(0, EarlyMin - 10)` | 5 phút |
| Giữ nguyên phút làm đêm | `NightShiftMin` | 90 phút |
| Giữ định mức cơ sở | `[Budget]` | 12 ngày phép |
| Giữ công gốc | `BasePaidDays` | 0.947917 công |
| Trễ hoặc sớm thì mất công làm việc | `IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)` | 0 công |
| Mất công khi tổng vượt 30 phút | `IF(LateEarlyMin > 30, 0, BasePaidDays)` | 0.947917 công |
| Giảm nửa công khi tổng vượt 30 phút | `IF(LateEarlyMin > 30, BasePaidDays / 2, BasePaidDays)` | 0.947917 công |
| Làm tròn công đến hai chữ số | `ROUND(BasePaidDays, 2)` | 0.95 công |

Ví dụ ca 8 giờ, trễ 25 phút, không sớm. Công gốc là `(8 - 25 / 60) / 8`, xấp xỉ 0,9479167. Mẫu trễ hoặc sớm trả 0 công, mẫu ngưỡng 30 phút giữ 0,947917 công. Với tổng 40 phút, mẫu giảm một nửa trả 0,458333 công. Các ví dụ này là lựa chọn cấu hình, cần được duyệt trước khi dùng cho nhân viên.

## Phạm vi tính công ngày

- Chỉ tính cho Addition, InOut, một dòng Workday trong ngày, có ca xác định và đủ giờ vào/ra. Giờ hưởng lương của ca lấy `shifts.paid_hours`, dùng `work_hours` của ca khi NULL. Ca thiếu hoặc giờ không hợp lệ theo quy tắc hiện hành không được tự tạo cho công thức.
- Ngày nghỉ, lễ, giờ chuyển sang ngày nghỉ/lễ, thiếu log, nghỉ nguyên ngày hoặc một phần, công tác, thai sản, ngày có lượt trực hoặc ra trực và nhiều ca giữ cách tính gốc. Lượt trực và ngày ra trực được đối chiếu theo ngày ngay cả khi cờ cộng công trực tắt. Cờ trực vẫn quyết định việc điều chỉnh.
- Nhiều ca cùng ngày giữ tổng công gốc từng dòng, không áp dụng công thức riêng từng ca. Chờ duyệt quy tắc gộp trước khi mở rộng. Tăng ca giữ cách phân bổ hiện hành. Công thức ngày chỉ tác động phần công làm việc.
- NoInOut và Subtraction giữ cách tính hiện tại. Subtraction lấy công chuẩn trừ giờ nghỉ không lương chia giờ ca. NULL, chuỗi rỗng hoặc chỉ có khoảng trắng giữ luồng cũ.
- Công ngày từ 0 đến 9.999,999999, lưu sáu chữ số thập phân. Addition cộng công làm việc, công nghỉ hưởng lương và điều chỉnh trực. Khi có kết quả công thức hoặc công nghỉ hưởng lương, tổng tháng được làm tròn hai chữ số sau điều chỉnh. `real_work_day`, `work_hours`, `work_paid_hours` và phút gốc giữ ý nghĩa cũ.
- Báo cáo lấy tổng đã lưu từ `attendances.paid_work_day`. Với kỳ không có giờ nghỉ hưởng lương, đối soát Addition dùng giá trị chi tiết đã lưu, kể cả 0. Với NULL, đối soát theo giờ gốc và giờ ca như trước. Cộng điều chỉnh trực đã lưu một lần. Kỳ có giờ nghỉ hưởng lương chỉ đối soát giờ nghỉ và các thành phần có thể xác minh từ dữ liệu đã lưu. Ký hiệu công là nguồn tham chiếu độc lập nên có thể chênh với công trả theo công thức. Excel dùng tổng tháng đã lưu.

## Review phép hưởng lương và công tối thiểu

`AttendanceLegacyEngine` xếp toàn bộ thời lượng phép vào `paid_leave_hours` khi `company_rate > 0`. Ví dụ tỷ lệ 50% vẫn ghi đủ 8 giờ phép của ca 8 giờ. Tỷ lệ 0, NULL hoặc loại nghỉ không xác định vào `un_paid_leave_hours`. Đây là phân nhóm giờ, tỷ lệ chi trả thực tế cần chính sách riêng.

Giờ hưởng lương làm việc trừ cả hai nhóm nghỉ và phần trễ, sớm, giờ cuối tuần/lễ. Nghỉ phép năm đủ ca có thể cho 0 giờ làm việc hưởng lương và 8 giờ nghỉ có lương. Addition cộng công nghỉ theo từng loại bằng số giờ nghỉ chia cho giờ làm việc của ca, nhân tỷ lệ công ty. Tỷ lệ 1,00 và 100,00 đều cho đủ công, 0,50 và 50,00 cho nửa công. Tỷ lệ bảo hiểm không tham gia.

Khi giờ hưởng lương khác giờ làm việc của ca, phần công làm việc còn lại trừ tỷ lệ thời gian nghỉ hưởng lương trên giờ làm việc của ca. Giờ gốc trên chi tiết được giữ nguyên. Các khoảng nghỉ có lương trùng nhau chỉ tính một lần theo tỷ lệ cao nhất trên từng phần thời gian. Các dòng ca cùng ngày dùng chung phạm vi công nghỉ. Duty dùng công gốc đã gồm công nghỉ để xác định phần bù. Ngày trực có đơn nghỉ chỉ ghi nhận lượt trực theo quy tắc hiện có. Subtraction tiếp tục trừ riêng giờ nghỉ không lương, kể cả khi loại nghỉ có tỷ lệ hưởng một phần.

Payroll tương lai cần đọc riêng công tháng đã điều chỉnh, chi tiết công ngày, giờ phép theo loại và tỷ lệ áp dụng tại thời điểm nghỉ. Cần chốt cách quy đổi, bảo toàn tỷ lệ lịch sử và tránh cộng trùng khi dùng Subtraction. Báo cáo ký hiệu và số dư phép năm phục vụ đối chiếu riêng.

`min_work_day` là cấu hình DECIMAL(10,2) nullable. V2 hiện lưu, đọc và kiểm tra kiểu tại danh mục. Chưa thấy consumer tính công, Duty hoặc phép năm dùng làm ngưỡng. Workspace thiếu source .NET để xác nhận ngưỡng theo ngày hay theo kỳ. Giữ nguyên trạng thái và chờ xác minh nghiệp vụ. [Đối chiếu phương thức công](../business/att-grade-algorithm-dependencies.md)

## Triển khai và kiểm chứng

MySQL local `hrm` trên localhost:3306 đã kiểm tra metadata chỉ đọc. Hai cột mới đều chưa có. Trước UAT, kiểm tra schema, sao lưu, duyệt từng script theo môi trường và dừng ghi trong khi chạy DDL. MySQL tự commit từng ALTER. Sau khi cập nhật, làm mới metadata schema của ứng dụng và xác minh cả hai cột trước khi bật công thức.

1. [Cấu hình phương thức công](../../data/attendance_paid_work_day_formula.sql) thêm `att_grade_types.paid_work_day_formula VARCHAR(500) NULL`. Giữ toàn bộ cấu hình hiện có.
2. [Đề xuất lưu chi tiết cần duyệt riêng](../../data/attendance_paid_work_day_trace.sql) thêm `attendance_items.paid_work_day_formula_result DECIMAL(10,6) NULL`. Trường này tách công sau công thức khỏi giờ gốc mà Duty sử dụng. Khi thiếu trường, API từ chối lưu công thức ngày có nội dung và tính công báo lỗi nếu đã có cấu hình.

API `GET /att-grade-types/get-formula-metadata` trả metadata theo trường. `POST /att-grade-types/test-formula` nhận `field`, `expression` và tùy chọn `values`. Bỏ `values` để kiểm tra và liệt kê biến. Truyền đúng các biến được liệt kê để tính thử. POST dùng CSRF. Cả hai dùng quyền xem hiện tại. Lỗi biểu thức trả 422.

| Mốc | Kiểm tra |
| --- | --- |
| 1. Baseline | 433 test, 6.029 assertion. Lưu kết quả Workday và Attendance fixture V2 trước sửa. |
| 2. Parser và metadata | 86 test, 390 assertion gồm phép năm. Kiểm tra lazy, short-circuit, giới hạn, biến và payload không hợp lệ. |
| 3. Tích hợp | 45 test, 656 assertion. Kiểm tra preview, ghi SQLite, thay thế, lỗi công thức và trực. |
| 4. UI | 7 test API, 177 assertion. Chrome headless 1366×900 dùng template thật, jqxGrid và Axios mô phỏng. |
| 5. Hồi quy | 490 test, 6.272 assertion. Workday khớp từng byte. Attendance chỉ đổi hai thông báo lỗi hàm `UnavailableFn`. Smoke bảng công 100 nhân viên và XLSX đạt. |
| 6. Tài liệu | Đối chiếu biến, hàm và mẫu từ registry. Chờ UAT trên MySQL được duyệt và trình duyệt với dữ liệu thật. |

Các lệnh kiểm tra dùng fixture cô lập.

```powershell
php vendor/bin/phpunit --do-not-cache-result
php tests/smoke/workday-v1-parity.php v2
php tests/smoke/attendance-v1-parity.php v2
php tests/smoke/attendance-timesheet.php 100
git diff --check
```

[Parser](../../src/Service/AttendanceLegacyFormula.php) · [Metadata](../../src/Service/AttendanceFormulaRegistry.php) · [Công ngày](../../src/Service/AttendanceDailyFormula.php) · [Test parser](../../tests/TestCase/Service/AttendanceFormulaTest.php) · [Test ngoại lệ](../../tests/TestCase/Service/AttendanceDailyFormulaTest.php) · [Test lưu](../../tests/TestCase/Controller/AttendancesTest.php) · [Test báo cáo](../../tests/TestCase/Controller/AttendanceTimesheetTest.php)
