# Hướng dẫn cấu hình công trực và ra trực

> Cập nhật 20/12/2026. Xem [xác nhận ca trực và đọc bảng công](../business/duty-verification-reporting.md) cho tùy chọn chấm công, điều kiện chỉ ghi nhận lượt, mã trực theo snapshot, kiểm thử và SQL mới. Mô tả dưới đây ghi lại phương án B ban đầu. Các ký hiệu minh họa phụ thuộc danh mục và dữ liệu từng kỳ.

HRM V2 · 19/12/2026 · Nền `e3a9c62` · Dành cho HR, quản trị cấu hình và người đối soát

**Tổng công mục tiêu là mức hưởng của ngày áp dụng.** Ví dụ đã có 1 công và cần hưởng tổng cộng 2 công thì nhập 2. Hệ thống bù 1 công.

Phương án B dùng chung `duty_daily_adjustments`. Nhóm thực hiện trực chỉ xuất hiện sau [bản mở rộng hai bảng Duty](../../data/duty_direct_credit.sql). Trước khi áp dụng cần duyệt theo môi trường, sao lưu và kiểm tra khôi phục, đối chiếu SHOW CREATE TABLE, tạm dừng tiến trình ghi. Kiểm tra cả hai ALTER và số dòng lịch sử, làm mới cache schema của V2 rồi mới mở ghi. MySQL tự commit DDL. Nếu gián đoạn giữa hai ALTER, giữ ngừng ghi và kiểm tra cấu trúc thực tế trước khi tiếp tục hoặc khôi phục từ bản sao. Không chạy lại cả tệp. Không có seed quyền lợi.

## 1. Bảng đánh giá

| Mức | Khả năng hiện tại |
| --- | --- |
| Đã hỗ trợ đầy đủ | Bảy tổ hợp buổi, chọn chính sách khi phân công, duyệt lịch và đơn, gợi ý nháp, ra trực ngày kế, mục tiêu theo buổi thực làm, đối soát kết quả đã lưu |
| Hỗ trợ một phần | Phân biệt ngày thường, nghỉ lịch và lễ để phân tích, cảnh báo và chặn xung đột. Nhận diện lượt trực và giờ có căn cứ. Chính sách giới hạn theo đơn vị, phương thức công và ngày bắt đầu |
| Chưa hỗ trợ | Khoản cộng cố định, nghỉ theo giờ, dời ngày nghỉ, tích lũy ngày chưa nghỉ, cờ cấm ra trực riêng cho từng loại có phần đêm |
| Lỗi đã sửa trong báo cáo | Khi dữ liệu cũ có nhiều đơn cùng ngày, thống kê ngày ra trực từng lấy loại nghỉ của đơn đầu tiên. Nay tra đúng ID đơn của kết quả đã lưu và giữ cảnh báo |
| Cần quyết định lớn | Tách công hoặc phụ cấp cho từng lượt trực, thứ tự ưu tiên chính sách tự động, xử lý giao OT/lễ, phiên bản kỳ đã chốt cho Payroll |

## 2. Dữ liệu và quan hệ

Đối chiếu [DDL tham chiếu](../../data/reference/hrm.sql), [mã nghiệp vụ](../../src/Service/DutyFields.php) và [luồng phê duyệt](../../src/Service/DutyWorkflowService.php). Quan hệ dưới đây thể hiện cách ứng dụng đọc dữ liệu. Không giả định mọi liên kết đều có khóa ngoại vật lý.

| Bảng | Nhóm | Trường và ý nghĩa |
| --- | --- | --- |
| `duty_types` | Danh mục | `code, duty_type_name` nhận diện và hiển thị. `legacy_value` là tổ hợp chọn trên form. `period_mask` là các buổi theo bit. `is_active` cho phép sử dụng khi phân công |
| `duty_policies` | Chính sách | `code, policy_name, is_active, date_effective` định danh và ngày bắt đầu. `org_structure_id, att_grade_type_id` giới hạn phạm vi. Ba cặp `morning_start/end, afternoon_start/end, night_start/end` xác định khung. `night_end_next_day` đặt mốc kết thúc đêm. `auto_suggest_rest, default_rest_type` điều khiển gợi ý. `overtime_handling` hiện chỉ nhận SEPARATE |
| `duty_credit_rules` | Hai nhóm quy đổi | Cùng `duty_policy_id`, ra trực dùng `rest_type, worked_mask`, trực dùng `day_type, duty_mask, date_effective`. Mỗi bộ khóa duy nhất. `target_paid_days` từ 0 đến 3, hai chữ số thập phân |
| `employee_duties` | Phân công | `employee_id, duty_date` là người và ngày bắt đầu. `duty_type_id, duty_policy_id` trỏ tới cấu hình đã chọn. `night_shift_id` tùy chọn. `status, approved_by, approved_at` lưu duyệt lịch |
| `duty_rests` | Đơn thực tế | `employee_duty_id` trỏ tới lịch, `employee_id` phải khớp. `rest_date, rest_type` là ngày và phần nghỉ. `is_suggested` cho biết nguồn gợi ý. `status, approved_by, approved_at` lưu duyệt đơn |
| `duty_daily_adjustments` | Kết quả tính | Gắn `employee_id, attendance_id, work_date, duty_policy_id, duty_credit_rule_id`. Ra trực có `duty_rest_id, worked_mask`. Trực có `employee_duty_id` là ID nhỏ nhất của các lượt ghép, `source_duty_ids` lưu đủ ID, `verified_mask` lưu các buổi xác nhận. Mỗi khóa nguồn riêng biệt và duy nhất. Các dòng cũ giữ nguyên, có thể thiếu ID quy tắc. Lưu cả khi chênh lệch bằng 0 |

Các bảng dùng `id`, trường audit và xóa mềm. Kết quả xác nhận lượt trực được đối chiếu từ lịch, đơn và công đã lưu. Không có bảng riêng đóng băng toàn bộ giờ và trạng thái thực hiện của từng lượt đêm. `attendance_symbols` quản lý mã và trọng số tham chiếu theo ngày, không đặt số công hưởng cho Attendance.

## 3. Thao tác trên phần mềm

Trong [menu](../../config/menu.php), mở **TRỰC VÀ RA TRỰC → Cấu hình trực** cho ba bước đầu. Dùng quyền tương ứng. Các số trong ví dụ chỉ dùng để kiểm thử ở môi trường riêng.

1. **Loại trực**. Chọn mã, tên, tổ hợp buổi và trạng thái sử dụng. [DutyTypesTable](../../src/Model/Table/DutyTypesTable.php) điền mặt nạ khi lưu. Mã và `legacy_value` có khóa duy nhất. Không tạo thêm mã thứ hai cho cùng một tổ hợp đã tồn tại.
2. **Chính sách trực và ra trực**. Chọn mã, tên, ngày bắt đầu và phạm vi nếu có. Ví dụ sáng 08:00–12:00, chiều 13:00–17:00, đêm 18:00–07:00 và bật kết thúc ngày hôm sau. Đặt đủ từng cặp giờ cần dùng. Nếu cần gợi ý nghỉ cả ngày, chọn gợi ý sau khi duyệt và kiểu 3. Tắt gợi ý vẫn cho phép lập đơn thủ công hợp lệ.
3. Trong **Quy tắc công trực và ra trực**, chọn chính sách của lịch. Với **Công thực hiện trực**, chọn loại ngày, buổi trực, hiệu lực từ và mục tiêu. Muốn đổi mức đã áp dụng, thêm phiên bản mới với ngày hiệu lực mới. Với **Công ra trực**, chọn kiểu ra trực, buổi thực làm và mục tiêu. Quy tắc ra trực có lịch đã duyệt giữ bảo vệ sửa/xóa theo chính sách cũ.
4. **Phân công trực NV**. Chọn nhân viên, ngày bắt đầu, loại trực, chính sách và ca trực đêm nếu có. Lưu nháp, gửi duyệt, duyệt. Ứng dụng chặn trùng nhân viên/ngày khi nhập mới. Báo cáo vẫn đọc nhiều lượt lịch sử, cảnh báo các phần ca trùng và không cộng trùng lượt.
5. **Đăng ký ra trực**. Kiểm tra đơn nháp gợi ý hoặc chọn lịch đêm Approved để lập đơn. Hệ thống lấy nhân viên và ngày kế tiếp từ lịch. Chọn đúng phần nghỉ thực tế, gửi duyệt và duyệt. Nháp hoặc chờ duyệt chưa đủ căn cứ. Sửa khi Draft hoặc Rejected. Không có thao tác tự dời ngày hoặc hủy Approved trong luồng này.
6. Trong **Phân tích ngày công**, chọn đúng tháng và nhân viên. Xem trước, kiểm tra lịch, giờ gốc và cảnh báo rồi ghi khi được phép. Đến **Bảng công nhân viên**, tính thử kỳ chứa ngày trực và kỳ chứa ngày ra trực nếu khác nhau. Kiểm tra từng khoản bù trước khi ghi. Tôn trọng kỳ đã chốt và các bảo vệ thay thế kỳ.
7. **Đối soát công trực**. Kiểm tra ngày, đơn, buổi làm, gốc, mục tiêu, điều chỉnh và thời điểm. Mở **BÁO CÁO → Báo cáo chấm công → Bảng chấm công**, chọn tháng, kỳ và nhân viên. Nhấn ô ngày để xem nguồn, nhấn tên để xem tổng hợp. Excel dùng cùng dữ liệu.

Cấu hình kỹ thuật nằm trong [config/app.php](../../config/app.php). `HRM_DUTY_ANALYSIS_ENABLED` cho phép đối chiếu ở Workdays. `HRM_DUTY_CREDIT_ENABLED` cho phép bước tính áp quy tắc. Mặc định mã nguồn của cả hai là false. Báo cáo vẫn đọc kết quả hiện hữu. Quyền ghi còn phụ thuộc `HRM_WORKDAY_WRITE_ENABLED`, `HRM_ATTENDANCE_WRITE_ENABLED` và bảo vệ thay thế kỳ. Không dùng màn hình quy tắc để bật các cờ này.

## 4. Chọn chính sách và giải mã các buổi

| Tổ hợp | Sáng | Chiều | Sáng và chiều | Đêm | Cả ngày và đêm | Sáng và đêm | Chiều và đêm |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| legacy_value | 1 | 2 | 3 | 4 | 5 | 6 | 7 |
| period_mask | 1 | 2 | 3 | 4 | 7 | 5 | 6 |

[EmployeeDutiesTable](../../src/Model/Table/EmployeeDutiesTable.php) kiểm tra loại và chính sách đang hoạt động, ngày hiệu lực không sau ngày bắt đầu trực. Có giới hạn đơn vị thì kiểm tra lịch sử công tác hiệu lực, có giới hạn phương thức thì kiểm tra phương thức được gán theo ngày. Để trống một phạm vi nghĩa là không ràng buộc chiều đó. Không có bộ lọc chính sách trực riêng theo chức danh, loại nhân viên, loại ngày hoặc ID nhân viên.

Chính sách do người phân công chọn bằng ID. Nếu đồng thời có chính sách chung và riêng, ứng dụng kiểm tra bản được chọn. Không tự chọn bản riêng hay bản có ngày mới nhất. Không có `date_expiry` trên chính sách trực. Kiểm tra trùng cùng phạm vi và ngày bắt đầu tại [DutyPoliciesTable](../../src/Model/Table/DutyPoliciesTable.php).

| rest_type trên đơn | Ý nghĩa | worked_mask có thể qua kiểm tra nhất quán |
| --- | --- | --- |
| 0 | Đi làm, không sử dụng phần nghỉ | 1, 2 hoặc 3 |
| 1 | Ra trực sáng | 0 hoặc 2 |
| 2 | Ra trực chiều | 0 hoặc 1 |
| 3 | Ra trực cả ngày | 0 |

Mặt nạ làm việc 0 là không làm, 1 sáng, 2 chiều, 3 cả hai. Người dùng khai báo tổ hợp trong quy tắc. Engine tự xác định buổi thực tế từ giờ vào, ra có trong chi tiết công và khung chính sách. Không có log và không có giờ làm có thể cho mask 0. Thiếu một đầu log, phủ một phần buổi, giờ thực tế không đủ hoặc buổi làm mâu thuẫn với đơn đều cần kiểm tra. Không tự suy nửa ngày chỉ từ số giờ.

## 5. Quy tắc xác nhận và tính công

- [DutyEvidenceService](../../src/Service/DutyEvidenceService.php) lấy ngày bắt đầu D cho lượt qua đêm. Theo xác nhận HR, lịch có phần đêm và đơn ra trực cùng Approved, cùng nguồn, nhân viên, chính sách hợp lệ và đúng D+1 đủ xác nhận phần đêm dù thiếu log đêm. Cũng có thể đối chiếu cặp giờ đúng ca đêm được chỉ định bao phủ khung trực. Log ra muộn, ca đêm hoặc OT đơn lẻ chưa đủ. Phần trực ban ngày cần bằng chứng tương ứng. Không suy giờ thực hiện từ giờ dự kiến.
- [DutyCreditEngine](../../src/Service/DutyCreditEngine.php) nhận kết quả xác nhận từ Workday đã lưu. Ngày D cần lịch Approved, loại và chính sách hoạt động, đủ bằng chứng cả lượt và chi tiết công. Không dùng giờ giả lập. Lấy `Workday`, `Weekend` hoặc `Holiday` từ kết quả phân tích, kể cả khi ngày lễ trùng ngày nghỉ. Ngày trong tuần không quyết định loại ngày.
- Ghép các lượt đã xác nhận cùng chính sách, không trùng buổi. Sáng 1 và chiều 2 tra đúng một quy tắc 3. Chọn phiên bản có ngày hiệu lực gần nhất không sau D. Thiếu quy tắc, trùng buổi, khác chính sách, Manual hoặc xung đột nghỉ, công tác, thai sản, OT đã duyệt có giờ thì bỏ qua bù trực và hiển thị lý do khi tính. Giữ nghiệp vụ OT độc lập.
- Ngày R cần đơn Approved trong kỳ, nguồn Approved có phần đêm, cùng người, đúng ngày kế tiếp, Workday và AttendanceItem tương ứng. Đơn chỉ dùng để xác nhận phần đêm ở D và làm nguồn ra trực ở R.
- Với ra trực, thiếu hoặc trùng quy tắc theo bộ ba, hoặc nhiều đơn duyệt cùng ngày sẽ dừng xử lý nhân viên để đối soát.
- Ngày lễ ưu tiên khi trùng nghỉ lịch. Engine chặn điều chỉnh tự động khi ngày ra trực là lễ, có giờ làm lễ/nghỉ, Manual, NoInOut, đơn nghỉ, công tác, thai sản hay OT được duyệt có giờ trong dữ liệu đầu vào. Weekend trống giờ có thể qua nếu đủ các điều kiện còn lại. Xem [phân loại theo lịch](attendance-reporting-architecture.md).

```text
mục tiêu = round(target_paid_days, 2)
điều chỉnh ra trực = round(mục tiêu ra trực − công gốc, 2)
gốc trước bù trực = công sau ra trực nếu có, còn lại là công gốc
điều chỉnh trực = max(0, round(mục tiêu trực − gốc trước bù trực, 2))
công hưởng kỳ = round(công hưởng trước điều chỉnh + tổng điều chỉnh, 2)
```

Công thức cuối áp dụng khi có kết quả điều chỉnh. Addition lấy gốc từ tổng tỷ lệ giờ hưởng trên giờ hưởng chuẩn của từng ca. Subtraction cần công thức ngày chuẩn tuyến tính mà engine tách được đóng góp của ngày rồi trừ phần nghỉ không lương. Nếu không tách an toàn, engine dừng. [DutyAdjustmentService](../../src/Service/DutyAdjustmentService.php) ghi ba số đối soát theo ngày và tổng hưởng kỳ vào `attendances.paid_work_day`. Riêng ra trực, với gốc 1, các mục tiêu 2, 1, 0,5 và 0 lần lượt cho +1, 0, −0,5 và −1. Không có chế độ luôn cộng thêm 1,5 bất kể công gốc. Hai nghiệp vụ cùng ngày lưu hai dòng. Cộng các chênh lệch đúng một lần. Không cộng hai mục tiêu hoặc cộng lại kết quả kỳ trước.

## 6. Ví dụ và giới hạn áp dụng

Các ví dụ dùng màn hình ở mục 3. D là ngày trên `employee_duties.duty_date`, R là `duty_rests.rest_date`. Bộ ba trong bảng theo thứ tự `rest_type / worked_mask / target_paid_days` của cùng chính sách. Ký hiệu minh họa dùng danh mục khởi tạo, còn phụ thuộc phiên bản hiệu lực và chứng cứ đã lưu.

| Nhu cầu | Nhập trên phần mềm | Engine, nơi lưu và kết quả có thể thấy |
| --- | --- | --- |
| Trực ngày thường hưởng 1 | Ngày làm việc, sáng và chiều, mục tiêu 1 | Công ca 1 thì lưu chênh lệch 0 |
| Trực sáng và chiều ngày nghỉ | Chọn Ngày nghỉ theo lịch, Sáng và chiều, ngày hiệu lực không sau D, mục tiêu 1 | Gốc 0 bù 1. Nếu HR duyệt mức 2 cho kỳ sau, thêm phiên bản cùng tổ hợp, hiệu lực mới, mục tiêu 2 |
| Trực ngày lễ | Chọn Ngày lễ, đúng tổ hợp và mức HR duyệt | Dùng riêng quy tắc Holiday. Giữ giờ lễ đã tính. RT/L chỉ dùng với kết quả ra trực lịch sử đủ căn cứ |
| Trực đêm ngày thường hoặc ngày nghỉ | Chọn từng loại ngày và Đêm, đặt mục tiêu tương ứng | Hạch toán theo ngày bắt đầu. Có thể hiện X/T khi đã làm ngày hoặc NightDuty nếu chỉ trực đêm |
| Trực đêm và nghỉ cả ngày | Loại 4, gợi ý 3, duyệt đơn R. Quy tắc 3 / 0 / 1 | Gốc 0 cho điều chỉnh +1 ở R. Có thể hiện RT hoặc RT/T nếu tối tiếp tục trực. Xem bản đối soát của R |
| Nghỉ nửa đầu, làm chiều | Đơn 1, quy tắc 1 / 2 / 0,5 | Gốc 0,5 cho chênh 0. Nếu trọng số RestWork khác 0,5 thì báo cáo cảnh báo, không ép RT/X |
| Làm sáng, nghỉ nửa cuối | Đơn 2, quy tắc 2 / 1 / 1,5 | Gốc 0,5 cho chênh +1. X/RT khi WorkRest có trọng số khớp |
| Sau trực vẫn làm cả ngày | Đơn 0, quy tắc 0 / 3 / 2 | Gốc 1 cho +1 ở R, có thể hiện RT/X. Không phải quy tắc 2 công cho mọi lượt trực |
| Trực cả ngày và đêm | Loại 5, mask 7. Có thể đăng ký R như loại 4 | Tn/T khi đủ ba phần. Không tự hưởng 2 công ở D. Nếu R nghỉ đủ và mục tiêu 1, dùng bộ 3 / 0 / 1 |
| Trực không được nghỉ | Loại 1–3 không có phần đêm | Không đủ điều kiện lập đơn. Với loại có đêm hiện chưa có cờ cấm riêng. Tắt gợi ý chỉ tắt tạo nháp |
| Trực qua kỳ | D là 31/12, R là 01/01, ca 18:00–07:00 hôm sau | Báo cáo tính lượt theo D, tra thêm ngày biên. DutyAdjustmentService lấy đơn theo kỳ chứa R rồi đọc lịch qua ID kể cả tháng trước. Kiểm cả hai kỳ thực tế theo phương thức |

Ví dụ ngày 10/12 làm đủ ca ban ngày, đêm trực đến sáng 11/12 và đơn ngày 11/12 đã duyệt đúng lịch. Ngày 10 có thể hiện X/T. Nếu ngày 11 có log làm cả ngày nhưng đơn xin nghỉ cả ngày, phải kiểm tra xung đột riêng. Báo cáo không tự chuyển ngày 11 thành RT. Khi biết mốc tính công, dữ liệu duyệt hoặc thay đổi loại, chính sách sau mốc này có thể khiến báo cáo giữ ký hiệu gốc và cảnh báo. Xem thêm [cách đối chiếu trên Web](../business/attendance-timesheet-report.md).

### Ký hiệu và kết quả đã lưu

Trong danh mục **Ký hiệu công**, HR có thể thêm các khóa `MorningDuty`, `AfternoonDuty`, `DayDuty` và `NightDuty`. Mã gợi ý lần lượt là TS, TC, TD, T. Chọn mã, nhãn, trọng số tham chiếu và hiệu lực đã được duyệt, kiểm tra trùng mã trước khi lưu. Giữ mã đang áp dụng cho X/T, RT, RT/X, X/RT, RT/T, RT/L và Tn/T. Thiếu ký hiệu sẽ cảnh báo và giữ ô gốc. Web và Excel dùng cùng dữ liệu. Số công chính thức lấy từ bản tổng đã lưu.

## 7. Kiểm tra dữ liệu chỉ đọc

Dùng [bộ SELECT trước khi mở rộng](../../data/duty_credit_check_20261213.sql) hoặc [đối chiếu hai nguồn sau khi mở rộng](../../data/duty_direct_check_20261213.sql). Truy vấn sau dành cho cấu trúc mới.

Trước tiên kiểm tra **Đối soát công trực** và chi tiết từng ô. Khi có quyền đọc database đã xác minh, dùng truy vấn tham số sau cho một ID bảng công và một nhân viên. Một dòng tương ứng một điều chỉnh. Các cột điều chỉnh trống khi bản tổng không có kết quả liên kết. Không cộng cột công hưởng lặp theo số dòng.

```sql
SELECT a.id, a.employee_id, a.attendance_month, a.real_work_day, a.paid_work_day,
       j.work_date, j.duty_rest_id, j.duty_policy_id, j.worked_mask,
       j.base_paid_days, j.target_paid_days, j.adjustment_paid_days, j.calculated_at,
       j.employee_duty_id, j.source_duty_ids, j.verified_mask, j.duty_credit_rule_id,
       r.rest_date, r.rest_type, r.status AS rest_status,
       d.id AS duty_id, d.duty_date, d.status AS duty_status,
       d.duty_policy_id AS assigned_policy_id, t.period_mask
FROM attendances a
LEFT JOIN duty_daily_adjustments j
       ON j.attendance_id = a.id AND j.employee_id = a.employee_id
      AND COALESCE(j.is_deleted, 0) = 0
LEFT JOIN duty_rests r
       ON r.id = j.duty_rest_id AND r.employee_id = a.employee_id
      AND COALESCE(r.is_deleted, 0) = 0
LEFT JOIN employee_duties d
       ON d.id = COALESCE(j.employee_duty_id, r.employee_duty_id) AND d.employee_id = a.employee_id
      AND COALESCE(d.is_deleted, 0) = 0
LEFT JOIN duty_types t ON t.id = d.duty_type_id AND COALESCE(t.is_deleted, 0) = 0
WHERE a.id = :attendance_id AND a.employee_id = :employee_id
  AND COALESCE(a.is_deleted, 0) = 0
ORDER BY j.work_date, j.id
```

Đối chiếu D và R riêng. Kiểm tra ID nguồn, chính sách, quy tắc, mốc duyệt, gốc và chênh lệch. Với công trực, nếu mục tiêu thấp hơn gốc thì giữ gốc. Khi thiếu liên kết, tra lịch và đơn theo ngày. Không áp quy tắc mới để viết lại kỳ cũ. Xem [nguồn dữ liệu cho Payroll](attendance-reporting-architecture.md).
