# Ethnics — Danh mục dân tộc

## Phạm vi và bằng chứng

Chuyển màn hình quản lý dân tộc từ HRM cũ tại `a762abf`. Sử dụng các phần tử, cách phân quyền và hợp đồng lỗi của Starter theo DemoCategories. Employees và Candidates có tham chiếu ORM đến `ethnic_id` ở source cũ. OptionService cũ có danh mục `ethnics` dùng bảng này. Các consumer được chuyển ở phase riêng.

Nguồn [Controller cũ](../../../hrm/src/Controller/EthnicsController.php) · [Table cũ](../../../hrm/src/Model/Table/EthnicsTable.php) · [Entity cũ](../../../hrm/src/Model/Entity/Ethnic.php) · [Policy cũ](../../../hrm/src/Policy/EthnicsTablePolicy.php) · [Templates cũ](../../../hrm/templates/Ethnics/index.php) · [JS cũ](../../../hrm/webroot/js/modules/ethnics.js) · [Fixture cũ](../../../hrm/tests/Fixture/EthnicsFixture.php).

Hành vi V1 được xác minh từ source. Form/modal gọi getEthnics, view, add, edit và delete với method tương ứng GET, GET, POST, PUT và DELETE. getEthnics lọc code, name, date_from và date_to, trả theo order_no rồi id. Tìm nhanh keyword là hợp đồng ở V2. [List V1](../../../hrm/src/Controller/EthnicsController.php#L51) · [Lưu V1](../../../hrm/src/Controller/EthnicsController.php#L242)

## Hợp đồng dữ liệu

Tên bảng `ethnics`. ORM cũ dùng `id` làm khóa chính và `name` làm trường hiển thị. Danh mục có phạm vi dùng chung theo quyền module trong source cũ, không có bộ lọc bản ghi theo tổ chức. Các loại và giới hạn bên dưới mô tả hợp đồng ứng dụng đã đọc được. Snapshot xác minh `id INT AUTO_INCREMENT`, `code VARCHAR(32)` với unique `uq_ethnics_code`, `name VARCHAR(50)` có index và `description VARCHAR(100)` nullable. Audit actor dùng `INT` có dấu nullable, timestamp `DATETIME` nullable, `is_deleted TINYINT(1) NOT NULL DEFAULT 0`. Bảng dùng collation `utf8mb4_unicode_ci`. [Bằng chứng vật lý](../migration/database-schema-evidence.md#ethnics)

| Trường | Quy tắc ứng dụng |
| --- | --- |
| `id` | Định danh bản ghi. API ghi lấy ID từ URL khi sửa/xóa. ID phải là số nguyên dương trong miền PHP. |
| `code` | Mã bắt buộc, tối đa 32 ký tự. Giữ số 0 đầu và trim khoảng trắng ở biên. Mã duy nhất trên toàn bảng, kể cả bản ghi đã xóa mềm. |
| `name` | Tên bắt buộc, tối đa 50 ký tự. |
| `description` | Tối đa 100 ký tự. Thêm thiếu mô tả hoặc gửi mô tả rỗng/null lưu chuỗi rỗng theo Controller cũ. Bản ghi có sẵn giá trị NULL vẫn đọc được và giữ NULL khi PUT bỏ qua trường. |
| `order_no` | Tùy chọn. Thiếu khi thêm, để trống hoặc gửi null cho giá trị NULL. Chấp nhận 0 và số nguyên không âm theo form cũ. Kiểm miền PHP để tránh ép kiểu tràn. Dòng cũ vẫn đọc được nếu có giá trị âm, sửa trường khác qua PUT không áp lại validation cho trường bỏ qua. |
| `created_by`, `modified_by` | V2 lấy ID tài khoản từ session. Khi thêm điền cả hai theo quy chuẩn Starter. Sửa/xóa mềm chỉ cập nhật `modified_by`. |
| `created`, `modified` | CakePHP Timestamp điền theo thao tác. Grid hiển thị cả hai mốc theo kiểu `dd/MM/yyyy HH:mm:ss`. |
| `is_deleted` | Khi thêm đặt 0. Xóa bằng cập nhật cờ 1 và audit. Finder hiển thị chỉ đọc 0. Giữ ID, mã và quan hệ lịch sử của bản ghi đã xóa. |

Entity chỉ mở bốn trường nghiệp vụ cho mass assignment. API dùng allowlist đọc/ghi. Các trường audit và cờ xóa không nhận từ client. Bảng cũ không có hành vi khôi phục trong module. Khi có dữ liệu liên kết, cần đối soát hiển thị lịch sử qua Employees/Candidates và lựa chọn danh mục cho hồ sơ mới.

## Tìm kiếm, UI và quyền

- Lọc riêng `code` và `name` theo chứa chuỗi, kết hợp AND. Tìm nhanh `keyword` khớp mã hoặc tên theo toolbar Starter. Bộ lọc ngày áp theo `created`: từ đầu ngày bắt đầu, đến trước đầu ngày kế tiếp của ngày kết thúc. API nhận `YYYY-MM-DD`. Điều kiện ngược hoặc sai kiểu trả 400.
- Grid sắp `order_no ASC, id ASC`, hiển thị mã/tên/mô tả/thứ tự và hai mốc audit. Giữ client paging 20 dòng mặc định và các mức 10/20/50/100. Điều kiện tìm và reset dùng một form. Các ngày dùng jqx với metadata của FormSearch và tên truy cập từ nhãn trên mỗi ô nhập.
- Sử dụng modal chung cho xem/thêm/sửa. Xem khóa trường và ẩn nút lưu. Edit gửi phần người dùng thay đổi. Có xác nhận xóa, khóa gửi lặp và lỗi theo trường. Dữ liệu từ DB render qua `GridCommon.textCell`.
- Sidebar **Danh mục nhân sự → Dân tộc** theo `ethnics.view`. `CrudTablePolicy` kiểm quyền tương ứng tại mỗi action. Seed quyền chỉ đăng ký bốn mã, cấp quyền theo quy trình quản trị.

| HTTP | Đường dẫn tương đối với base path | Quyền |
| --- | --- | --- |
| GET | `/ethnics` | `ethnics.view` |
| GET | `/ethnics/get-ethnics`, `/ethnics/view/{id}` | `ethnics.view` |
| POST | `/ethnics/add` | `ethnics.create` |
| PUT | `/ethnics/edit/{id}` | `ethnics.edit` |
| DELETE | `/ethnics/delete/{id}` | `ethnics.delete` |

Routes dùng DashedRoute fallback hiện có. View sinh URL qua Router. Opt-in lỗi JSON cho năm action API. Trang HTML tiếp tục dùng redirect login. JSON thành công có `success`, `data` hoặc `message` theo action. List và detail công bố `id,code,name,description,order_no,created,modified`. Thao tác tạo/sửa trả ID. Validation trả 422 với `errors`. ID hoặc payload sai trả 400, bản ghi xóa/không tồn tại trả 404, mã trùng trả 409 `DUPLICATE_CODE`. Xung đột unique khác trả 409 `DUPLICATE_DATA`. Lỗi hệ thống trả qua middleware.

## Nghiệm thu và điều kiện database

1. Kiểm quyền view/create/edit/delete, mất phiên 401 JSON, CSRF 403, sai method 405 và URL dưới thư mục con. Kiểm no-op PUT 400 và dữ liệu thiếu hoặc sai kiểu 422.
2. Kiểm lọc bằng giá trị “0”, ngày nhuận, mốc cuối ngày, kết hợp lọc, reset, dữ liệu tải muộn và trạng thái danh sách lỗi/rỗng. Kiểm ô text với dữ liệu có ký tự HTML.
3. Kiểm audit chống payload giả, sửa một phần, số thứ tự NULL/0, xóa mềm và đọc/sửa/xóa lại sau xóa. Edit và delete dùng transaction cùng khóa dòng đang hiển thị. Rule unique tên `uniqueCode` dùng chung cho thêm/sửa. Khi DB báo duplicate key, API kiểm mã trên connection ghi sau rollback để phân biệt mã trùng với xung đột khác theo hành vi phân loại lỗi hiện có.
4. Trước khi nghiệm thu, đối chiếu giới hạn ID qua PHP và Common grid, kiểm ID tài khoản development vừa dải `INT` của cột audit và dùng fixture kiểm mẫu `NULL`, `0`, actor và timestamp. Thử tạo mã trùng đồng thời và tạo lại mã đã xóa mềm trên MySQL/MariaDB đã duyệt. Với bảng lớn, kiểm lại tải client paging.

DDL bảng nằm trong [schema nghiệp vụ](../../data/hrm_v1_business_schema.sql). Nghiệm thu database chờ Phase 3.4 và môi trường test được duyệt. [Seed quyền](../../data/ethnics_permissions.sql) · [Kế hoạch database](../migration/database-migration-guide.md) · [Checklist Starter](../development/starter-acceptance.md) · [Tiến độ](../migration/migration-progress.md).
