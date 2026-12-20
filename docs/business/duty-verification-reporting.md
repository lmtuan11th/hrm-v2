# Xác nhận ca trực và đọc bảng công

20/12/2026 · HRM V2 · Nền `57a72a1` · Phương án B

## Cấu hình cho HR

1. Tại **Loại trực** (`/duty-types`), dùng `duty_types.code` làm ký hiệu. Mã duy nhất, dài tối đa 32 ký tự, bắt đầu bằng chữ hoặc số, có thể dùng thêm dấu chấm, gạch dưới, gạch ngang. Ưu tiên mã ngắn, khác ký hiệu công và nghỉ. Mỗi tổ hợp buổi vẫn chỉ có một loại. Liên kết dùng ID và mặt nạ buổi. Giữ bảo vệ sửa/xóa loại đã sử dụng.
2. Tại **Chính sách trực và ra trực** (`/duty-policies`), chọn ngày hiệu lực và phạm vi. **Yêu cầu chấm công khi trực** mặc định bật, lưu 1. Tắt để lưu 0. Nếu chính sách đã được phân công, tạo phiên bản với mã và ngày hiệu lực phù hợp, khai báo quy tắc cho phiên bản đó. Không sửa ngược lịch sử.
3. Tại **Quy tắc công trực và ra trực**, chọn đúng chính sách, nhóm trực, loại ngày, tổ hợp buổi và ngày bắt đầu. `duty_credit_rules.target_paid_days` là tổng mục tiêu. Nhóm ra trực vẫn dùng kiểu nghỉ và buổi thực làm. [Bảng mặt nạ và cách chọn mục tiêu](../architecture/duty-calculation-guide.md).
4. Tại **Phân công trực NV**, chọn loại, chính sách và ngày. Gửi duyệt, duyệt lịch. Chỉ lịch Approved chưa xóa, loại và chính sách hoạt động, đúng hiệu lực và phạm vi mới đủ điều kiện. Ưu tiên duy nhất là ID chính sách trên lịch. Không tự đổi sang chính sách khác. Đơn ra trực ở ngày kế tiếp cần được duyệt riêng.

## Luồng nghiệp vụ

```mermaid
flowchart TD
    A[Lịch làm việc, ngày lễ, log, đơn] --> W[WorkdayAnalysisService]
    W --> D[(workdays)]
    D --> C[AttendanceCalculationService tính công gốc]
    S[employee_duties đã duyệt] --> P{Loại và chính sách hợp lệ?}
    P -->|Không| F[Cảnh báo, không xác nhận]
    P -->|Có| L{Yêu cầu chấm công?}
    L -->|Có| E[Đối chiếu log gốc và căn cứ đêm hiện hành]
    D --> E
    E -->|Thiếu| F
    E -->|Đủ| V[Ca đã xác nhận theo ngày bắt đầu]
    L -->|Không| V
    R[duty_rests đã duyệt và giờ làm thực ngày sau] --> B[Áp quy tắc ra trực]
    C --> B
    B --> T[Đối chiếu mục tiêu trực sau phần ra trực nếu có]
    V --> T
    T --> G{Được phép ghi và nguồn còn khớp?}
    G -->|Không| X[Giữ kết quả trước]
    G -->|Có| H[(Transaction bảng công, chi tiết và snapshot kể cả 0)]
    H --> I[Bảng công nhân viên]
    H --> J[Dữ liệu báo cáo theo bộ lọc]
    J --> K[Web và chi tiết ngày]
    J --> M[Excel]
```

Workday vẫn sinh ngày theo roster từng người, kể cả ngày nghỉ thiếu log. Ngày lễ ưu tiên khi trùng ngày nghỉ. Không dùng thứ trong tuần để chọn quy tắc. Hai cờ `HRM.dutyAnalysisEnabled` và `HRM.dutyCreditEnabled` độc lập, giữ nguyên mặc định và cấu hình môi trường. Bước phân tích chỉ đối chiếu khi được bật. Bước tính cần bật công trực để ghi kết quả mới.

- Giá trị 1 hoặc chưa nâng cấp giữ kiểm tra cặp giờ gốc bao phủ khung. Phần đêm vẫn có ngoại lệ đã duyệt trước đây khi có đơn ra trực Approved đúng người, lịch và ngày kế. Đơn không xác nhận thay phần ban ngày.
- Giá trị 0 xác nhận các buổi thuộc loại trực theo lịch đã duyệt. Khung chính sách chỉ để đối chiếu. Không sinh log, giờ thực, IN/OUT hay miễn chấm công ngày thường hoặc ngày ra trực. Thiếu chính sách không được miễn.
- `duty_rests` dùng `workedMask()` và quy tắc cũ. Khi khai ở lại làm, vẫn phải chứng minh giờ làm thực của ngày đó. Chênh lệch ra trực có dấu bằng mục tiêu trừ gốc.
- Ghép các lịch cùng ngày, cùng chính sách và không trùng buổi. Dùng một quy tắc sau khi ghép, chọn hiệu lực gần nhất không sau ngày trực. Phần bù trực bằng phần dương của mục tiêu trừ công đã có sau ra trực. Chỉ cộng tổng chênh lệch một lần vào `paid_work_day`.
- Thiếu quy tắc trực sau nâng cấp vẫn lưu lượt đã xác nhận với ID quy tắc NULL, mục tiêu lưu bằng công gốc để giữ nguyên công, có cảnh báo. Khi chỉ giao nghỉ phép, lưu lượt và mức quy tắc nếu có, điều chỉnh bằng 0 để HR đối soát. Không cấp thêm quyền lợi nghỉ. Thiếu hoặc trùng quy tắc ra trực vẫn dừng xử lý nhân viên. Trùng buổi, khác chính sách, Manual, thiếu chi tiết, giao công tác, thai sản hoặc OT đã duyệt có giờ vẫn cần đối soát theo bảo vệ hiện hành.

## Dữ liệu đã lưu và thống kê

`duty_daily_adjustments` giữ ID nhân viên, bảng công, ngày, chính sách, quy tắc, số gốc, mục tiêu và chênh lệch. Nguồn trực dùng `employee_duty_id` nhỏ nhất, `source_duty_ids` chứa từng lượt, `verified_mask` là tổ hợp xác nhận. Ra trực dùng `duty_rest_id` và `worked_mask`. Hai nguồn có thể cùng ngày.

Cột `verification_snapshot` chứa JSON vì mỗi kết quả có thể có nhiều ca và nhiều mã. Lưu loại ngày, tên chính sách, từng ID lịch, loại, mã, tên, khung dự kiến, căn cứ xác nhận, lựa chọn kiểm tra log, thông tin cặp giờ đã ghi nhận, giờ trực khi xác định được, kết quả sau điều chỉnh và dấu chỉ ghi nhận. Với ra trực lưu loại ngày, tên chính sách, kiểu nghỉ và kết quả. Đọc dòng cũ theo ID nguồn, có thể tra mã hiện tại nếu còn đúng người và ngày, kèm cảnh báo. Không suy phương thức xác nhận cũ từ chính sách hiện nay. Mã cũ không lưu trước nâng cấp không thể phục dựng chắc chắn.

- **Bảng công nhân viên** (`/attendances`) hiển thị số ngày, số ca và công điều chỉnh. Mở **Chi tiết** để xem từng ngày và các ca trong cùng một khoản. Khi có cả hai nguồn, dòng trực hiển thị tổng cuối ngày sau ra trực.
- **Bảng chấm công** (`/reports/attendance-timesheet`) dùng cùng snapshot. Đếm ngày bắt đầu duy nhất, số ID lịch riêng biệt và tổng chênh lệch có dấu của cả trực và ra trực. Ra trực riêng không tăng ngày hoặc ca trực. Ca qua đêm chỉ tính ở ngày bắt đầu. Không cộng chỉ tiêu giải thích vào tổng chính thức.
- Nhấn tên nhân viên để xem số ca theo loại. Nhấn ô ngày để xem loại, chính sách, quy tắc và số liệu. Lịch chưa ghi nhận chỉ cảnh báo trên schema phương án B. Trước phương án B, giữ đối chiếu đêm theo bằng chứng cũ để xem lịch sử.
- Ký hiệu nền từ `attendance_symbols`, chi tiết công và `leave_types`. Ghép mã snapshot theo thứ tự ID lịch, bỏ mã trực lặp. Giữ phần công thật, nghỉ, lễ hoặc ra trực. Ví dụ có công ngày X và ca mã NIGHT sẽ hiện X/NIGHT. Nếu chỉ trực ngày nghỉ thì hiện mã trực. Trùng chuỗi giữa nghỉ và trực vẫn giữ hai nguồn, cảnh báo và phân nhóm ở **Ký hiệu công**. Dữ liệu Excel dùng cùng bộ lọc, mã, chú giải, tổng đơn vị và toàn bộ kết quả trước phân trang. Các mã là văn bản.

## Nâng cấp và tính lại

1. Kiểm tra phiên bản máy chủ, DSN, tên database và môi trường. Sao lưu, thử khôi phục, thống kê số dòng từng trạng thái và xin duyệt riêng. Dừng tiến trình ghi. Kiểm tra cấu trúc trước khi áp dụng.

```sql
SELECT VERSION(), DATABASE();
SHOW CREATE TABLE duty_policies;
SHOW CREATE TABLE duty_daily_adjustments;
SHOW CREATE TABLE duty_credit_rules;
SELECT code, is_active FROM duty_types WHERE is_deleted = 0 ORDER BY id;
```

2. Nếu chưa có phương án B, xét duyệt và áp dụng [SQL phương án B](../../data/duty_direct_credit.sql) trước. Nếu đã có `employee_duty_id`, `source_duty_ids`, `verified_mask`, `duty_credit_rule_id`, khóa unique, CHECK `chk_duty_adjustment_source` và bộ quy tắc trực, bỏ qua bước này. Khi cấu trúc dở dang, dừng và đối chiếu.
3. Chạy [SQL xác nhận trực](../../data/duty_attendance_verification.sql) một lần trên bản sao đã duyệt trước khi áp dụng đúng môi trường. Xác minh máy chủ hỗ trợ DROP CONSTRAINT với CHECK. Tệp thay ràng buộc nguồn để cho phép thiếu quy tắc duy nhất khi có snapshot, mục tiêu bằng gốc và chênh lệch 0. Các dòng đã có giữ nguyên. Thêm cờ cuối cùng. DDL có thể khóa bảng và tự commit từng lệnh. Nếu lỗi, dừng ghi, kiểm tra phần đã thực thi và khôi phục bản sao khi cần. Không nạp dump tham chiếu lên database dùng chung.
4. Kiểm tra lại cấu trúc, số dòng, cờ mặc định 1 và tổng công trước/sau. Làm mới cache schema V2 và khởi động lại worker trước khi cho ghi. Không có seed mã, quyền, mức công hoặc thay đổi cờ vận hành.
5. Xác nhận kỳ chưa chốt, chưa chuyển lương và được phép thay thế. Schema hiện tại chưa có trường khóa kỳ độc lập. Giữ các bảo vệ thay kỳ, bản sửa tay và giao dịch trên từng nhân viên. Không chạy lại kỳ chốt. Chọn đúng người, tháng và kỳ theo phương thức. Phân tích lại khi Workday thiếu hoặc đầu vào thay đổi. Nếu chỉ đổi cấu hình trực và đã đủ Workday, xem trước tính công, đối soát, sau đó ghi khi được phép. Kiểm tra cả kỳ kế tiếp nếu có ra trực qua biên. Lịch bị hủy sẽ không còn snapshot hiệu lực khi tính lại thành công. Không ghi dữ liệu khi chỉ mở báo cáo.

## Nghiệm thu trên dữ liệu giả

- 13/12/2026 nghỉ theo roster, không có log, lịch sáng và chiều đã duyệt, cờ 0 và mục tiêu 1. Gốc 0, bù 1, tổng 1. Không phát sinh giờ thực. Một lịch tổ hợp tính một ca. Hai lịch riêng tính hai ca và chỉ một ngày.
- 10/12/2026 làm đủ ca ngày, trực đêm hợp lệ, mục tiêu 1. Gốc 1, bù 0, tổng 1, vẫn có dòng đối soát và mã trực.
- Thử lại khi cờ 1, thiếu log, đổi chính sách, đổi danh mục, ca đêm qua ngày, giao nghỉ, hủy lịch, tính lặp, tắt thay kỳ và đối chiếu Excel. Xem [kiểm thử xuyên suốt](../../tests/TestCase/Service/DirectDutyCreditTest.php), [CRUD](../../tests/TestCase/Controller/DutyManagementTest.php), [bảng công](../../tests/TestCase/Controller/AttendancesTest.php) và [báo cáo](../../tests/TestCase/Controller/AttendanceTimesheetTest.php).
