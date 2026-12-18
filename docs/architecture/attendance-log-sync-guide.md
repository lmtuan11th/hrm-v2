# Nhật ký chấm công và đồng bộ máy

Ngày 18/12/2026 · Nền `1fc8a67` · PHP 8.2, CakePHP 5.4. Đã triển khai tải theo yêu cầu. Việc kết nối SQL Server, cấp quyền và mở ghi tại từng môi trường cần nghiệm thu riêng.

## Chuẩn bị

1. Xác nhận đích MySQL, backup, quyền ghi và danh sách các tiến trình đang nhập dữ liệu. Đối chiếu log mẫu giữa máy, SQL Server và HRM, gồm ca đêm, serial, mã thẻ có số 0 đầu, loại vào/ra và độ chính xác thời gian. Xác nhận `CHECKTIME` là thời gian địa phương Việt Nam. Nếu nguồn dùng UTC, có offset hoặc nhiều múi giờ, dừng và thống nhất quy tắc chuyển đổi. MySQL lưu `DATETIME` theo giờ hiển thị, không tự cộng 7 giờ theo múi giờ session.
2. Kiểm tra `php --ri pdo_sqlsrv`, driver ODBC và PHP của web server. Xác nhận chứng thư máy chủ hợp lệ, tài khoản chỉ đọc được `CHECKINOUT`, `USERINFO` và metadata cần thiết. Kiểm tra khóa chính, tính duy nhất của USERID phía USERINFO, kiểu dữ liệu, phân bố CHECKTYPE, serial và index CHECKTIME. Không đưa mật khẩu vào Git hay dòng lệnh.
3. Cấp biến môi trường theo [mẫu](../../config/.env.example) cho tiến trình PHP. Kiểm tra cấu hình hiệu lực sau khi nạp `app_local.php`. Datasource `attlog` dùng `Sqlserver`, mã hóa kết nối, xác thực chứng thư, thời hạn đăng nhập 8 giây. MySQL giữ nguyên `default`.
4. Đối chiếu danh mục quyền trước khi áp dụng [seed](../../data/attendance_logs_permissions.sql) trên môi trường được phép. Seed chỉ thêm mã thiếu. Quản trị viên gán quyền theo nhiệm vụ. Không cấp quyền mặc định cho nhân viên hay vai trò.

| Biến | Ý nghĩa |
| --- | --- |
| `ATTLOG_HOST`, `ATTLOG_PORT`, `ATTLOG_DATABASE` | DNS khớp chứng thư, cổng mặc định 1433, tên database nguồn |
| `ATTLOG_USERNAME`, `ATTLOG_PASSWORD` | Tài khoản đọc từ kho bí mật của môi trường |
| `ATTLOG_TIMEZONE` | Chỉ đặt `Asia/Ho_Chi_Minh` sau khi đối chiếu máy và SQL Server. Ứng dụng phải cùng múi giờ |
| `ATTLOG_DEVICES` | Mảng JSON các đối tượng có `serial` dạng chuỗi, `location_id` dạng số nguyên. Ví dụ giả lập `[{"serial":"DEMO-A","location_id":101}]`. Thay cả hai bằng dữ liệu đã đối chiếu với `locations` còn hoạt động của V2 |
| `ATTLOG_SOURCE_ID` | Tên cột ID sự kiện duy nhất, ổn định và không rỗng của CHECKINOUT nếu đã xác minh. Để trống khi dùng khóa tự nhiên. USERID là mã người dùng, không phải ID sự kiện |

Cấu hình máy rỗng, trùng serial, địa điểm bị xóa hoặc chưa xác nhận múi giờ sẽ chặn đồng bộ. Danh sách và CRUD thủ công vẫn hoạt động khi thiếu SQL Server. Chưa có danh mục máy riêng trong V2. Cần quản lý thay đổi cấu hình nếu máy di chuyển cơ sở, mã thẻ được cấp lại hoặc nguồn thay đổi.

## Sử dụng và phân quyền

Mở **Chấm công → Dữ liệu chấm công → Nhật ký chấm công** tại `/attendance-logs`. Quyền `attendance_logs.view` cho phép xem danh sách, chi tiết và tra cứu. Trang mặc định tháng hiện tại, 100 dòng mỗi trang, mới nhất trước. Lọc theo ngày, nhân viên, mã NV, tên, mã thẻ đã lưu, đơn vị hiện tại và các đơn vị con, nơi làm việc hiện tại, máy, loại, nguồn. Phạm vi quyền theo module như Workdays. Bộ lọc tổ chức không phải cơ chế phân quyền theo đơn vị. Chỉ cấp cho người được phép truy cập phạm vi này.

- `attendance_logs.create` cho thêm thủ công. Chọn nhân viên từ danh sách, ngày, giờ, loại và ghi chú. Server lấy mã thẻ từ nhân viên. Mã nhật ký bắt đầu bằng `MAN:`.
- `attendance_logs.edit` cho sửa log thủ công. Đổi nhân viên sẽ lấy lại mã thẻ. Ngày tính công cũ và mới đều được kiểm tra. Bảng chỉ có thông tin người tạo và lần cập nhật cuối, không có lịch sử từng phiên bản.
- `attendance_logs.delete` cho xóa mềm log thủ công hoặc log đồng bộ mới. Giữ mã sự kiện kể cả khi xóa. Log máy không sửa trực tiếp. Để điều chỉnh, đối soát trước rồi xóa mềm và nhập bổ sung nếu được phép. Log cũ chưa phân loại chỉ đọc. Chưa xác định được cờ khóa kỳ riêng. Để bảo vệ ca qua ngày, thao tác thủ công bị chặn nếu đã có chi tiết công còn hiệu lực ngày đó hoặc ngày liền trước. Tải log bổ sung chỉ ghi nhật ký, không mở kỳ hay cập nhật công.
- Để tải cần cả `attendance_logs.view` và `attendance_logs.sync`. Chọn **Tải log từ máy chấm công**, xác nhận khoảng 1–31 ngày, chọn đơn vị hiện tại, nhân viên, máy hoặc địa điểm đặt máy nếu cần, rồi **Bắt đầu tải log**. Hộp tải mở với tháng hiện tại và phạm vi tất cả. Đọc kết quả ngay trong hộp. Danh sách tải lại theo bộ lọc đã áp dụng. Nếu tháng khác, chỉnh ngày trên danh sách để xem dữ liệu vừa nhập.

Các API dưới `/attendance-logs` dùng session, policy và CSRF hiện có. GET `get-options`, `lookup?keyword=...`, `get-list`, `view/{id}`. POST `add`, PUT `edit/{id}`, DELETE `delete/{id}`. POST `sync-attendance-log` nhận `date_from`, `date_to` dạng YYYY-MM-DD cùng các trường tùy chọn `employee_id`, `org_structure_ids[]`, `machine_no`, `location_id`. Bộ lọc không hợp lệ trả 422. Phạm vi hợp lệ không có đối tượng phù hợp không được tự mở rộng.

## Dữ liệu và quy tắc đối chiếu

[Schema hiện có](../../data/reference/hrm.sql) có PK `id INT UNSIGNED AUTO_INCREMENT`, `code VARCHAR(32)`, `employee_id` và `miss_scan_reason_id` kiểu INT UNSIGNED, `card_code`, `location` dài 50, `machine_no`, `log_type`, `status_type`, `created_by`, `modified_by` dài 32, `description` dài 100, `time_log`, `created`, `modified` kiểu DATETIME, `is_deleted` kiểu TINYINT. Năm index phụ không unique gồm ba cặp employee_id, card_code hoặc machine_no với time_log, cùng miss_scan_reason_id và is_deleted.

`AttCheckInOutTable::events()` dùng ORM `find()`, `select()`, `leftJoin()` theo USERID, `where()`, `orderByAsc()`, không hydrate hoặc buffer toàn bộ nguồn. Khoảng 01–18/12 lấy từ 00 giờ 01/12 đến trước 00 giờ 19/12. Phép chuyển CHECKTIME sang chuỗi ISO chỉ ở SELECT để giữ phần giây. Điều kiện lọc dùng trực tiếp cột thời gian. Lọc máy và mã thẻ được đẩy sang nguồn khi có. Lọc đơn vị áp dụng trên nhân viên đã đối chiếu, nên số dòng đọc có thể lớn hơn phạm vi được lưu.

| Nguồn | Đích và xử lý |
| --- | --- |
| USERINFO.Badgenumber | So khớp chuỗi với `employees.card_code`, giữ số 0 đầu, lưu `employee_id` và `card_code`. Bỏ người xóa mềm. Tính từ ngày vào làm và ngày cấp thẻ nếu có, trước ngày nghỉ việc |
| CHECKINOUT.sn | `machine_no` là serial. `location` là tên địa điểm đã cấu hình vào lúc tải |
| CHECKINOUT.CHECKTIME | `time_log` lưu đến giây. Khi dùng khóa tự nhiên, phần lẻ đến 7 chữ số tham gia nhận diện sự kiện |
| CHECKINOUT.CHECKTYPE | I, In → In. O, Out → Out. Không phân biệt hoa thường. Loại khác bị bỏ qua, không suy diễn theo giờ |
| ID hoặc khóa tự nhiên | `code` có tiền tố `SQL:` và 28 chữ số hex đầu của SHA-256. Trạng thái `Valid`, audit theo ID người thực hiện, `is_deleted=0` |

Nạp nhân viên theo lô, trước khi lọc theo ID người dùng yêu cầu. Nếu nhiều người hợp lệ cùng mã, xét địa điểm của `work_histories` có hiệu lực trong ngày, gồm ngày hết hạn. Chỉ dùng địa điểm hiện tại khi nhân viên chưa có lịch sử. Cần duy nhất một người phù hợp. Không có lịch sử đổi thẻ riêng. Không thể khôi phục badge cũ từ dữ liệu hiện tại nếu đã bị thay thế.

## Chống trùng, lỗi và vận hành

Khóa băm gồm định danh nguồn `attlog` và ID ổn định đã xác nhận, hoặc bộ mã thẻ, thời điểm nguồn có phần lẻ và serial. Không dùng loại vào/ra. Không đổi chế độ ID, tên nguồn hoặc cách chuẩn hóa giữa các đợt nếu chưa đối soát khóa cũ. Khi thiếu ID, hai lần quẹt giống hoàn toàn ba thành phần được xem là một. Log cũ không có mã nguồn được đối chiếu thêm bằng nhân viên, giây và máy. Cần xác minh máy cũ lưu cùng serial trước khi tải chồng lịch sử. Khi thiếu serial hoặc máy dùng mã khác, không thể kết luận tự động.

Mỗi lô tối đa 500 dòng. `AttendanceConfigurationRules::write()` giữ GET_LOCK theo database trên MySQL trong lúc đọc lại khóa trên kết nối ghi và lưu bằng `newEntities()`, `saveManyOrFail()` trong transaction. Xét cả log xóa mềm. Không cập nhật log trùng. Không có transaction phân tán. Lỗi dừng lô hiện tại, giữ các lô đã commit. Tải lại cùng khoảng để bổ sung. Khóa chỉ bảo vệ luồng cùng quy ước trên cùng MySQL writer. Phải xác minh writer ngoài V2 và mô hình nhiều máy chủ trước khi bật.

Chưa có unique index cho sự kiện. Tra cứu code có thể quét bảng lớn. Khi cần ràng buộc database, đề xuất cột sinh nullable chỉ lấy `code` của sự kiện SQL, unique index trên cột đó kể cả bản ghi xóa mềm. Đánh giá phiên bản MySQL/MariaDB, chi phí khóa bảng, EXPLAIN, trùng tiền tố và trùng khóa trước khi xin duyệt. Không có DDL hoặc sửa dữ liệu lịch sử trong checkpoint này.

- `success`, `partial`, `failed` nằm trong `data.status`. Đối chiếu `read`, `inserted`, `existing`, `unknown_employee`, `ambiguous_employee`, `unknown_device`, `invalid`, `filtered`, `failed`, `elapsed_ms`. Cảnh báo bỏ qua dòng vẫn có thể trả 200. Nếu tác vụ bị gián đoạn, HTTP 409 kèm `success=false` và `error_stage`. Số đã đọc chỉ tính đến lúc dừng.
- Với mã thiếu hoặc trùng, thu hẹp ngày và máy, đối chiếu USERID, Badgenumber với hồ sơ, ngày cấp thẻ, hợp đồng làm việc và lịch sử địa điểm. Với máy lạ, xác minh serial và địa điểm. Với dữ liệu không hợp lệ, kiểm tra CHECKTYPE, thời gian, ID. Giao diện chỉ trả số tổng hợp, không xuất danh sách lỗi chứa dữ liệu nhân sự.
- Lỗi `source` cần kiểm tra driver, DNS, cổng, TLS, quyền đọc, schema và ID nguồn. Lỗi `batch` cần kiểm tra khóa, kiểu dữ liệu và quyền ghi MySQL. Log ứng dụng chỉ ghi giai đoạn và lớp lỗi. Khi mất phản hồi HTTP, kiểm tra danh sách rồi tải lại khoảng nhỏ. Đo tải trước khi mở phạm vi lớn.
- Chưa tìm thấy scheduler nhập log trong repo. Không tạo tác vụ mới. Mọi tác vụ được duyệt sau này phải gọi cùng `AttendanceLogSyncService::sync()` với tài khoản được ủy quyền và cùng cấu hình. Xem [bàn giao scheduler](../setup/attendance-sync-scheduler.md).

Sau đối soát, thực hiện riêng **Tải log → Phân tích ngày công → Tính công → Báo cáo bảng chấm công** theo quyền và điều kiện ghi từng bước. Đồng bộ không gọi engine hoặc ghi vào ba bảng kết quả.
