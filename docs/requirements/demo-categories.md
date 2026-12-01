# DemoCategories

DemoCategories là danh mục mẫu của Application Starter. Module dùng chung theo ứng dụng, gồm màn hình danh sách, tìm kiếm, xem chi tiết, tạo, sửa một phần và xóa mềm. Mẫu giả định bảng đứng độc lập, chưa có bảng nghiệp vụ tham chiếu. Khi dùng mẫu cho danh mục đã có quan hệ dữ liệu, cần xác định lại điều kiện xóa.

## Schema và dữ liệu

| Trường | Kiểu và quy tắc |
| --- | --- |
| `id` | Khóa chính INT, tự tăng. ID API hợp lệ từ 1 đến 2147483647. |
| `code` | VARCHAR(45), bắt buộc. Unique theo collation của bảng trên cả bản ghi đang dùng và đã xóa mềm. |
| `name` | VARCHAR(255), bắt buộc. |
| `description` | VARCHAR(500), nullable. Chuỗi trống sau chuẩn hóa được lưu thành NULL. |
| `order_no` | INT không âm, mặc định 0. |
| `is_active` | TINYINT, 0 là ngừng sử dụng và 1 là hoạt động. Mặc định 1. |
| `created_by`, `modified_by` | BIGINT UNSIGNED, cùng kiểu với ID trong DDL Users. Lấy từ identity, trong miền số nguyên dương của PHP. |
| `created`, `modified` | DATETIME, do Timestamp Behavior quản lý. |
| `is_deleted` | TINYINT, mặc định 0. Xóa mềm đặt 1, giữ bản ghi và mã. |

Text loại khoảng trắng ở hai đầu, từ chối giá trị sai kiểu, UTF-8 không hợp lệ và ký tự NUL. Mã và tên phải còn nội dung sau chuẩn hóa và giữ nguyên cách viết đã nhập. Bảng dùng InnoDB và `utf8mb4_unicode_ci`. Unique index `uq_demo_categories_code` quyết định tính bằng nhau của mã. Index `(is_deleted, order_no, id)` hỗ trợ danh sách còn hiển thị.

Audit lưu ID tài khoản để giữ lịch sử khi thay đổi tài khoản. Schema chỉ tạo bảng module, không thêm khóa ngoại. Áp dụng các script trên môi trường được duyệt có schema System tương thích. Script quyền đăng ký mã trong bảng `permissions`. Việc gán role và quyền riêng dùng quy trình quản trị hiện có. [Schema](../../data/demo_categories.sql), [script đăng ký quyền](../../data/demo_categories_permissions.sql).

## HTTP và phân quyền

| Tác vụ | Method và URL chuẩn | Quyền |
| --- | --- | --- |
| Trang quản lý | GET `/demo-categories` | `demo_categories.view` |
| Danh sách | GET `/demo-categories/get-demo-categories` | `demo_categories.view` |
| Chi tiết | GET `/demo-categories/view/{id}` | `demo_categories.view` |
| Tạo | POST `/demo-categories/add` | `demo_categories.create` |
| Sửa | PUT `/demo-categories/edit/{id}` | `demo_categories.edit` |
| Xóa mềm | DELETE `/demo-categories/delete/{id}` | `demo_categories.delete` |

- List lọc `keyword` theo mã hoặc tên bằng LIKE của MySQL/MariaDB, kết hợp AND với `is_active`. Trạng thái nhận chuỗi rỗng để lấy tất cả, hoặc `0`/`1`. Mặc định lấy các dòng chưa xóa mềm, sort theo thứ tự tăng dần của `order_no, id`. Grid phân trang phía client cho tập dữ liệu nhỏ.
- Payload ghi chỉ nhận `code, name, description, order_no, is_active`. Hai trường số nhận số nguyên hoặc chuỗi chữ số trong miền tương ứng. PUT giữ trường bị bỏ qua và trả 400 khi payload không còn trường hợp lệ. Client không điều khiển ID, audit, timestamp hoặc cờ xóa.
- Đọc công bố ID, năm trường nhập và thời điểm tạo. Chi tiết thêm thời điểm sửa. Response thành công có `success` và `data` hoặc `message` theo tác vụ. Lỗi validation trả 422 với `error_code=VALIDATION_FAILED` và `errors`. Rule và DB constraint trùng mã cùng trả `409 DUPLICATE_CODE`.
- Xem, sửa hoặc xóa lại một ID đã xóa trả 404 với payload hợp lệ. Sửa và xóa khóa cùng bản ghi trên kết nối ghi trong transaction. Khi hai request cập nhật cùng một trường, lần ghi sau có hiệu lực nếu bản ghi vẫn còn hiển thị.
- Năm action JSON opt-in qua `config/api.php`. Middleware trả 401 khi mất phiên, 403 khi thiếu quyền hoặc CSRF sai, 405 với header `Allow` khi sai method và 500 với thông báo chung khi có lỗi ngoài dự kiến. Trang quản lý giữ redirect login cho HTML.

## Giao diện và nghiệm thu

Trang dùng các phần tử header, toolbar, search panel, grid container và modal chung. Search theo mã/tên, có bộ lọc trạng thái và nút reset. Quyền xem điều khiển menu và đọc chi tiết. Quyền thêm/sửa/xóa điều khiển các nút tương ứng và được kiểm tra lại ở server. Sửa từ grid cần thêm quyền xem để tải dữ liệu. Form hiển thị mã, tên, mô tả, thứ tự và trạng thái. Modal xem khóa trường và ẩn nút lưu.

Kiểm thử bao phủ trường bắt buộc, mô tả NULL, thứ tự và trạng thái 0, mã trùng kể cả dòng xóa mềm, sửa một phần, audit từ server, quyền từng action, CSRF, lỗi validation theo field và route dưới thư mục con. DemoCategories là mẫu tham chiếu được chấp nhận cho Starter. Mỗi lần áp dụng sang module mới cần nghiệm thu hành vi trên môi trường test được phép. [Checklist nghiệm thu](../development/starter-acceptance.md).
