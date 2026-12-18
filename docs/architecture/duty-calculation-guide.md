# Hướng dẫn cấu hình trực và công ra trực

HRM V2 · 18/12/2026 · Nền `7e688e8` · Dành cho HR, quản trị cấu hình và người đối soát

**Ô “Tổng công mục tiêu” quy định tổng công hưởng của ngày ra trực.** Nếu ngày này đã có 1 công và cần hưởng tổng cộng 2 công thì nhập 2. Hệ thống tính chênh lệch +1. Giá trị 2 không phải khoản cộng thêm cho ngày bắt đầu trực.

## 1. Bảng đánh giá

| Mức | Khả năng hiện tại |
| --- | --- |
| Đã hỗ trợ đầy đủ | Bảy tổ hợp buổi, chọn chính sách khi phân công, duyệt lịch và đơn, gợi ý nháp, ra trực ngày kế, mục tiêu theo buổi thực làm, đối soát kết quả đã lưu |
| Hỗ trợ một phần | Phân biệt ngày thường, nghỉ lịch và lễ để phân tích, cảnh báo và chặn xung đột. Nhận diện lượt trực và giờ có căn cứ. Chính sách giới hạn theo đơn vị, phương thức công và ngày bắt đầu |
| Chưa hỗ trợ | Định mức trực riêng theo loại trực kết hợp loại ngày, khoản cộng cố định, nghỉ theo giờ, dời ngày nghỉ, tích lũy ngày chưa nghỉ, cờ cấm ra trực riêng cho từng loại có phần đêm |
| Lỗi đã sửa trong báo cáo | Khi dữ liệu cũ có nhiều đơn cùng ngày, thống kê ngày ra trực từng lấy loại nghỉ của đơn đầu tiên. Nay tra đúng ID đơn của kết quả đã lưu và giữ cảnh báo |
| Cần quyết định lớn | Tách công hoặc phụ cấp cho từng lượt trực, thứ tự ưu tiên chính sách tự động, xử lý giao OT/lễ, phiên bản kỳ đã chốt cho Payroll |

## 2. Dữ liệu và quan hệ

Đối chiếu [DDL tham chiếu](../../data/reference/hrm.sql), [mã nghiệp vụ](../../src/Service/DutyFields.php) và [luồng phê duyệt](../../src/Service/DutyWorkflowService.php). Quan hệ dưới đây thể hiện cách ứng dụng đọc dữ liệu. Không giả định mọi liên kết đều có khóa ngoại vật lý.

| Bảng | Nhóm | Trường và ý nghĩa |
| --- | --- | --- |
| `duty_types` | Danh mục | `code, duty_type_name` nhận diện và hiển thị. `legacy_value` là tổ hợp chọn trên form. `period_mask` là các buổi theo bit. `is_active` cho phép sử dụng khi phân công |
| `duty_policies` | Chính sách | `code, policy_name, is_active, date_effective` định danh và ngày bắt đầu. `org_structure_id, att_grade_type_id` giới hạn phạm vi. Ba cặp `morning_start/end, afternoon_start/end, night_start/end` xác định khung. `night_end_next_day` đặt mốc kết thúc đêm. `auto_suggest_rest, default_rest_type` điều khiển gợi ý. `overtime_handling` hiện chỉ nhận SEPARATE |
| `duty_credit_rules` | Quy đổi ngày ra trực | Một dòng cho bộ khóa duy nhất `duty_policy_id, rest_type, worked_mask`. `target_paid_days` là tổng hưởng, DECIMAL(6,2), từ 0 đến 3. Không có khóa loại ngày, loại trực hoặc cột công cộng thêm |
| `employee_duties` | Phân công | `employee_id, duty_date` là người và ngày bắt đầu. `duty_type_id, duty_policy_id` trỏ tới cấu hình đã chọn. `night_shift_id` tùy chọn. `status, approved_by, approved_at` lưu duyệt lịch |
| `duty_rests` | Đơn thực tế | `employee_duty_id` trỏ tới lịch, `employee_id` phải khớp. `rest_date, rest_type` là ngày và phần nghỉ. `is_suggested` cho biết nguồn gợi ý. `status, approved_by, approved_at` lưu duyệt đơn |
| `duty_daily_adjustments` | Kết quả tính | `duty_rest_id` duy nhất, `attendance_id` gắn bản tổng. `employee_id, work_date, duty_policy_id, worked_mask` xác định người, ngày ra trực, chính sách và buổi làm. `base_paid_days, target_paid_days, adjustment_paid_days, calculated_at` lưu gốc, đích, chênh lệch và thời điểm tính |

Các bảng dùng `id`, trường audit và xóa mềm. Kết quả xác nhận lượt trực được đối chiếu từ lịch, đơn và công đã lưu. Không có bảng riêng đóng băng toàn bộ giờ và trạng thái thực hiện của từng lượt đêm. `attendance_symbols` quản lý mã và trọng số tham chiếu theo ngày, không đặt số công hưởng cho Attendance.

## 3. Thao tác trên phần mềm

Trong [menu](../../config/menu.php), mở **TRỰC VÀ RA TRỰC → Cấu hình trực** cho ba bước đầu. Dùng quyền tương ứng. Các số trong ví dụ chỉ dùng để kiểm thử ở môi trường riêng.

1. **Loại trực**. Chọn mã, tên, tổ hợp buổi và trạng thái sử dụng. [DutyTypesTable](../../src/Model/Table/DutyTypesTable.php) điền mặt nạ khi lưu. Mã và `legacy_value` có khóa duy nhất. Không tạo thêm mã thứ hai cho cùng một tổ hợp đã tồn tại.
2. **Chính sách trực và ra trực**. Chọn mã, tên, ngày bắt đầu và phạm vi nếu có. Ví dụ sáng 08:00–12:00, chiều 13:00–17:00, đêm 18:00–07:00 và bật kết thúc ngày hôm sau. Đặt đủ từng cặp giờ cần dùng. Nếu cần gợi ý nghỉ cả ngày, chọn gợi ý sau khi duyệt và kiểu 3. Tắt gợi ý vẫn cho phép lập đơn thủ công hợp lệ.
3. **Quy tắc công ra trực**. Chọn chính sách, kiểu ra trực, buổi thực làm và tổng công mục tiêu cho từng tổ hợp HR đã duyệt. Kiểm tra đủ tổ hợp trước khi duyệt lịch. Chính sách đã phân công và quy tắc đang gắn chính sách có lịch Approved có bảo vệ sửa/xóa. Khi thay đổi, dùng chính sách mới với ngày hiệu lực phù hợp, khai báo lại các tổ hợp và chọn đúng phiên bản cho lịch mới.
4. **Phân công trực NV**. Chọn nhân viên, ngày bắt đầu, loại trực, chính sách và ca trực đêm nếu có. Lưu nháp, gửi duyệt, duyệt. Ứng dụng chặn trùng nhân viên/ngày khi nhập mới. Báo cáo vẫn đọc nhiều lượt lịch sử, cảnh báo các phần ca trùng và không cộng trùng lượt.
5. **Đăng ký ra trực**. Kiểm tra đơn nháp gợi ý hoặc chọn lịch đêm Approved để lập đơn. Hệ thống lấy nhân viên và ngày kế tiếp từ lịch. Chọn đúng phần nghỉ thực tế, gửi duyệt và duyệt. Nháp hoặc chờ duyệt chưa đủ căn cứ. Sửa khi Draft hoặc Rejected. Không có thao tác tự dời ngày hoặc hủy Approved trong luồng này.
6. **Phân tích ngày công**. Chọn tháng và phạm vi nhân viên, xem trước, kiểm tra lịch, giờ gốc và cảnh báo rồi mới ghi khi được phép. **Bảng công nhân viên** thực hiện tính công theo kỳ của ngày ra trực. Xem trước và đối chiếu chênh lệch trước khi ghi. Không tính lại kỳ cần bảo toàn chỉ để thay ký hiệu.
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
- [DutyCreditEngine](../../src/Service/DutyCreditEngine.php) chỉ xét đơn Approved nằm trong kỳ, nguồn Approved có phần đêm, cùng người và đúng ngày kế tiếp. Cần Workday và AttendanceItem tương ứng. Không phát sinh điều chỉnh chỉ vì có lịch. Không có đơn đồng nghĩa không có điều chỉnh từ luồng này.
- Engine yêu cầu đúng một quy tắc cho bộ ba đã nêu. Thiếu, trùng quy tắc hoặc nhiều đơn đã duyệt cùng ngày thì dừng xử lý nhân viên để đối soát. Không cộng nhiều mục tiêu và không lấy quy tắc gần nhất thay thế.
- Ngày lễ ưu tiên khi trùng nghỉ lịch. Engine chặn điều chỉnh tự động khi ngày ra trực là lễ, có giờ làm lễ/nghỉ, Manual, NoInOut, đơn nghỉ, công tác, thai sản hay OT được duyệt có giờ trong dữ liệu đầu vào. Weekend trống giờ có thể qua nếu đủ các điều kiện còn lại. Xem [phân loại theo lịch](attendance-reporting-architecture.md).

```text
mục tiêu = round(target_paid_days, 2)
điều chỉnh = round(mục tiêu − công gốc của ngày, 2)
công hưởng kỳ = round(công hưởng trước điều chỉnh + tổng điều chỉnh, 2)
```

Công thức cuối áp dụng khi có kết quả điều chỉnh. Addition lấy gốc từ tổng tỷ lệ giờ hưởng trên giờ hưởng chuẩn của từng ca. Subtraction cần công thức ngày chuẩn tuyến tính mà engine tách được đóng góp của ngày rồi trừ phần nghỉ không lương. Nếu không tách an toàn, engine dừng. [DutyAdjustmentService](../../src/Service/DutyAdjustmentService.php) ghi ba số đối soát theo ngày và tổng hưởng kỳ vào `attendances.paid_work_day`. Với gốc 1, các mục tiêu 2, 1, 0,5 và 0 lần lượt cho +1, 0, −0,5 và −1. Không có chế độ luôn cộng thêm 1,5 bất kể công gốc.

## 6. Ví dụ và giới hạn áp dụng

Các ví dụ dùng màn hình ở mục 3. D là ngày trên `employee_duties.duty_date`, R là `duty_rests.rest_date`. Bộ ba trong bảng theo thứ tự `rest_type / worked_mask / target_paid_days` của cùng chính sách. Ký hiệu minh họa dùng danh mục khởi tạo, còn phụ thuộc phiên bản hiệu lực và chứng cứ đã lưu.

| Nhu cầu | Nhập trên phần mềm | Engine, nơi lưu và kết quả có thể thấy |
| --- | --- | --- |
| Trực ngày thường hưởng 1 | Phân công loại sáng và chiều, legacy 3. Lịch có ca bình thường | Với Addition, 8 giờ hưởng trên ca 8 giờ cho 1 công từ AttendanceLegacyEngine. Bản tổng và chi tiết giữ công ca, thường thấy X nếu đủ căn cứ. Không có định mức riêng cho trực ngày |
| Trực ngày nghỉ hưởng 2 | Phân công loại 3 đúng ngày không có ca | Không có trường đặt 2 công cho D. Theo dõi giờ nghỉ lịch trên chi tiết và bản tổng. OFF chỉ khi thỏa điều kiện nghỉ, có giờ làm cần đối soát. Không nhập 2 vào quy tắc ra trực để trả cho D |
| Trực ngày lễ | Phân công đúng ngày lễ và loại thực tế | AttendanceLegacyEngine giữ giờ lễ. Có thể thấy TL (HolidayWork) nếu đủ chứng cứ hoặc Tn/T nếu đủ cả ngày và đêm. Chưa cấu hình mức hưởng theo lượt ngày lễ. RT/L chỉ cho kết quả lịch sử đủ căn cứ |
| Trực đêm ngày thường muốn 1,5 hoặc đêm ngày nghỉ muốn 2 | Phân công loại 4, ca đêm phù hợp nếu có. Kiểm tra R | Không có hệ số tự động cho D theo loại ngày. Làm đủ ngày rồi trực đêm có thể là X/T. Chỉ trực đêm cần phiên bản NightDuty nếu muốn hiện T. Số hưởng chỉ thay đổi theo công ca và điều chỉnh R hợp lệ |
| Trực đêm và nghỉ cả ngày | Loại 4, gợi ý 3, duyệt đơn R. Quy tắc 3 / 0 / 1 | Gốc 0 cho điều chỉnh +1 ở R. Có thể hiện RT hoặc RT/T nếu tối tiếp tục trực. Xem bản đối soát của R |
| Nghỉ nửa đầu, làm chiều | Đơn 1, quy tắc 1 / 2 / 0,5 | Gốc 0,5 cho chênh 0. Nếu trọng số RestWork khác 0,5 thì báo cáo cảnh báo, không ép RT/X |
| Làm sáng, nghỉ nửa cuối | Đơn 2, quy tắc 2 / 1 / 1,5 | Gốc 0,5 cho chênh +1. X/RT khi WorkRest có trọng số khớp |
| Sau trực vẫn làm cả ngày | Đơn 0, quy tắc 0 / 3 / 2 | Gốc 1 cho +1 ở R, có thể hiện RT/X. Không phải quy tắc 2 công cho mọi lượt trực |
| Trực cả ngày và đêm | Loại 5, mask 7. Có thể đăng ký R như loại 4 | Tn/T khi đủ ba phần. Không tự hưởng 2 công ở D. Nếu R nghỉ đủ và mục tiêu 1, dùng bộ 3 / 0 / 1 |
| Trực không được nghỉ | Loại 1–3 không có phần đêm | Không đủ điều kiện lập đơn. Với loại có đêm hiện chưa có cờ cấm riêng. Tắt gợi ý chỉ tắt tạo nháp |
| Trực qua kỳ | D là 31/12, R là 01/01, ca 18:00–07:00 hôm sau | Báo cáo tính lượt theo D, tra thêm ngày biên. DutyAdjustmentService lấy đơn theo kỳ chứa R rồi đọc lịch qua ID kể cả tháng trước. Kiểm cả hai kỳ thực tế theo phương thức |

Ví dụ ngày 10/12 làm đủ ca ban ngày, đêm trực đến sáng 11/12 và đơn ngày 11/12 đã duyệt đúng lịch. Ngày 10 có thể hiện X/T. Nếu ngày 11 có log làm cả ngày nhưng đơn xin nghỉ cả ngày, phải kiểm tra xung đột riêng. Báo cáo không tự chuyển ngày 11 thành RT. Khi biết mốc tính công, dữ liệu duyệt hoặc thay đổi loại, chính sách sau mốc này có thể khiến báo cáo giữ ký hiệu gốc và cảnh báo. Xem thêm [cách đối chiếu trên Web](../business/attendance-timesheet-report.md).

## 7. Kiểm tra dữ liệu chỉ đọc

Trước tiên kiểm tra **Đối soát công trực** và chi tiết từng ô. Khi có quyền đọc database đã xác minh, dùng truy vấn tham số sau cho một ID bảng công và một nhân viên. Một dòng tương ứng một điều chỉnh. Các cột điều chỉnh trống khi bản tổng không có kết quả liên kết. Không cộng cột công hưởng lặp theo số dòng.

```sql
SELECT a.id, a.employee_id, a.attendance_month, a.real_work_day, a.paid_work_day,
       j.work_date, j.duty_rest_id, j.duty_policy_id, j.worked_mask,
       j.base_paid_days, j.target_paid_days, j.adjustment_paid_days, j.calculated_at,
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
       ON d.id = r.employee_duty_id AND d.employee_id = a.employee_id
      AND COALESCE(d.is_deleted, 0) = 0
LEFT JOIN duty_types t ON t.id = d.duty_type_id AND COALESCE(t.is_deleted, 0) = 0
WHERE a.id = :attendance_id AND a.employee_id = :employee_id
  AND COALESCE(a.is_deleted, 0) = 0
ORDER BY j.work_date, j.id
```

Đối chiếu ngày R với D+1, hai trạng thái, ID chính sách và gốc cộng chênh lệch với mục tiêu. Khi thiếu liên kết, không kết luận nhân viên không trực. Tra thêm lịch, đơn theo nhân viên và ngày ở màn hình nghiệp vụ. Không áp quy tắc mới để viết lại kỳ cũ. Xem [nguồn dữ liệu cho Payroll](attendance-reporting-architecture.md).
