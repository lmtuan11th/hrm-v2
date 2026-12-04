# Đối soát Workday V1/V2

**PASS trên dữ liệu tổng hợp.** Chạy PHP V1 `a762abf` và V2 trên hai datasource SQLite :memory: với cùng cấu trúc fixture và timezone Asia/Ho_Chi_Minh. Tiến trình V1 nạp file runner/provider/engine thật từ checkout V1 read-only. So JSON chứa bộ log thực sự đã lọc, preview khi tắt cờ, summary chạy ghi khi bật cờ và từng trường của các bản ghi trung gian loại hai timestamp audit phát sinh lúc chạy.

| Điểm so | Kết quả |
| --- | --- |
| Employee và trạng thái pipeline | 25 ca, 22 calculated, 3 skipped đúng nghiệp vụ. Hồ sơ soft-delete bị loại. |
| Source log selection | 27 lượt trong cùng cửa truy vấn; giữ cùng giây và so employee, thời điểm, log_type. |
| Context WorkHistory, Roster, Shift, Grade | Kiểm kết quả thể hiện theo ngày chuyển, Off/Switch, absence, grade tie/deleted. 23 ca resolver PHP V1 PASS độc lập. Không ghi một bản trace context runtime. |
| IN/OUT đã chọn, giá trị root, precision và output lưu | 594 dòng kể cả các dòng Manual/Machine nguồn. JSON trùng nội dung. Dữ liệu đầu ra gồm type, shift/leave, phút gốc/làm tròn, workload, holiday/weekend và audit actor. |
| So khác biệt | 25/25 khớp, 0 sai biệt trên fixture ghi nhận. `duty_summary.night_duty_dates` dùng cùng format Cake Date của V1. |
| Khác biệt thiết kế | PRESENTATION_ONLY cho màn hình riêng/detail/nhãn. Xử lý scope, validation, khóa ghi và thông tin lỗi là bổ sung an toàn có kiểm thử. Không coi chúng là diff công thức. |

Đầy đủ 25 ca và các kỳ vọng theo từng bước tại [danh sách ca](workday-analysis-test-cases.md). Mỗi ca thuộc một Employee ID trong JSON. `cases`, `selected_logs`, `preview.details`, `write.details` và `rows` là các điểm so đầu vào/đầu ra có thể lọc theo ID. Nếu rerun phát hiện sai, định vị bước lọc log, context, cửa ca, business inputs, output và ghi kho trước khi phân loại MIGRATION_BUG, LEGACY_BEHAVIOR, DATA_DIFFERENCE, CONFIGURATION_DIFFERENCE, PRESENTATION_ONLY hoặc NEEDS_BUSINESS_CONFIRMATION.

Tái hiện từ thư mục repo, dùng PowerShell và PHP 8.2.

```powershell
php tests/smoke/workday-v1-parity.php v1 > tmp/workday-v1-parity.json
php tests/smoke/workday-v1-parity.php v2 > tmp/workday-v2-parity.json
Get-FileHash -LiteralPath tmp/workday-v1-parity.json,tmp/workday-v2-parity.json
php tests/smoke/roster-v1-parity.php
```

**NOT_TESTED** MySQL/SQL Server, Scheduler, tải/khóa nhiều tiến trình, round/period với cấu hình thật, C# gốc và RedExpress đầy đủ. Hàm tuần C# chưa xác minh. Golden thực tế của dữ liệu HRM cần có bộ ẩn danh hoặc nguồn nghiệp vụ an toàn; bộ này là đối soát PHP với fixture tổng hợp, không xác nhận toàn bộ dữ liệu runtime.
