# Ethnics — Reference CRUD Module của HRM V2

Người dùng đã nghiệm thu giao diện và tổ chức màn hình Ethnics. Ethnics là mẫu CRUD danh mục nhân sự chính thức cho HRM V2, dùng cùng skill `cakephp-crud` và chuẩn Starter. DemoCategories vẫn là mẫu Core để đối chiếu API, Policy và Common. [Skill cakephp-crud](../../.agents/skills/cakephp-crud/SKILL.md) · [Review Phase 4.1](../migration/phase-04-01-ethnics-review.md)

## Bản đồ triển khai

| Phần | Vị trí trong Ethnics | Áp dụng khi chuyển danh mục khác |
| --- | --- | --- |
| Controller và routes | [EthnicsController](../../src/Controller/EthnicsController.php) · [routes](../../config/routes.php) · [API opt-in](../../config/api.php) | Trang riêng, API method rõ, authorize trước truy vấn hoặc ghi. Sinh URL theo Router, dùng helper AppController và whitelist đọc/ghi. |
| Table và Entity | [EthnicsTable](../../src/Model/Table/EthnicsTable.php) · [Ethnic](../../src/Model/Entity/Ethnic.php) | Xác nhận kiểu, nullable, default, index và hành vi xóa. Table giữ finder, validator và rules. Entity mở rõ field form. |
| Policy, menu và quyền | [EthnicsTablePolicy](../../src/Policy/EthnicsTablePolicy.php) · [menu](../../config/menu.php) · [SQL đăng ký quyền](../../data/ethnics_permissions.sql) | Kế thừa CrudTablePolicy theo prefix. Kiểm quyền menu và nút theo action, giữ kiểm server cho cả URL gọi trực tiếp. Đối chiếu catalog trước khi đề nghị đăng ký mã. |
| View và form | [Trang Ethnics](../../templates/Ethnics/index.php) · [form](../../templates/element/Ethnics/form.php) · [search](../../templates/element/Ethnics/search.php) · [filters](../../templates/element/Ethnics/filters.php) | Trang danh sách độc lập, cùng Modal cho xem/thêm/sửa, form tìm kiếm riêng. Nạp CrudUI/CSS qua block của layout. |
| JavaScript | [ethnics.js](../../webroot/js/modules/ethnics.js) | Khởi tạo widget trước khi nạp dữ liệu. Dùng Common, event delegation, response guard khi request dễ đến muộn và renderer escape nội dung. |
| Kiểm thử | [HTTP và Policy](../../tests/TestCase/Controller/EthnicsControllerTest.php) · [Validation và query](../../tests/TestCase/Model/Table/EthnicsValidationTest.php) | Phân biệt mock, browser với API giả lập và nghiệm thu database. Fixture ghi chỉ dùng datasource test độc lập được duyệt. |

## Hành vi dùng lại từ Starter

- **Danh sách.** `page_header`, `crud_toolbar`, `search_panel`, `grid_container` và CrudUI lo bố cục, nút, bộ lọc và trạng thái. FormSearch đọc form thật, submit/reset đúng semantics. JqxCommon khởi tạo datepicker. GridCommon và GridLayout quản lý jqxGrid, phân trang client cho tập nhỏ và escape text. Tìm/đặt lại về trang đầu. Khi lưu/xóa, tải lại theo bộ lọc đã áp dụng và giữ trang nếu trang đó còn tồn tại. [Quy chuẩn UI](hrm-ui-standard.md)
- **Modal.** Dùng `common/modal_form` với một Form Element. Thêm xóa dữ liệu cũ và lỗi, mở Modal và focus control chính. Sửa lấy bản ghi rồi bind, lưu đúng field thay đổi. Xem khóa điều khiển nhập và ẩn nút lưu. [CRUD UI](crud-ui-pattern.md)
- **Lưu và xóa.** Axios gửi request qua cấu hình CSRF. CrudCommon.withButton khóa gửi lặp. Hiển thị trạng thái lưu, giải phóng khi kết thúc. Thành công đóng Modal và tải lại. Validation/lỗi giữ nguyên giá trị đã nhập và báo qua Notification Common. Xóa dùng xác nhận theo mẫu DemoCategories và chỉ gọi endpoint sau đồng ý. [Chuẩn Controller](controller-standard.md)
- **API và lỗi.** Dùng `setJsonResponse`, `setEntityErrorResponse` và middleware opt-in theo route. Envelope gồm `success`, `message`, `data`, `error_code`, `errors` tùy kết quả. Kiểm quyền, ID và payload trước khi ghi. Lỗi validation 422, duplicate 409, ID sai 400, thiếu/xóa rồi 404 và lỗi ngoài dự kiến 500 đã lọc thông tin nội bộ. [API Error Handling](api-error-integration.md)

## Hợp đồng riêng của Ethnics

- Bốn field nghiệp vụ là `code`, `name`, `description`, `order_no`. Dải signed INT áp dụng cho ID, thứ tự và audit actor. Mã giữ số 0 đầu. Mô tả NULL từ dữ liệu cũ giữ nguyên khi PUT bỏ qua. Mã unique toàn bảng kể cả xóa mềm, theo collation thực. Giữ tên rule `uniqueCode` và xử lý lỗi 1062 sau rollback. [Schema và quy tắc](../requirements/ethnics.md#hợp-đồng-dữ-liệu)
- Audit lấy ID tài khoản, chỉ lấy từ server. Timestamp Behavior điền ngày. Sửa/xóa giữ người tạo và ngày tạo. Xóa đặt `is_deleted=1`, giữ liên kết lịch sử. Không áp đặt rule chặn xóa theo hồ sơ khi V1 chưa có quy tắc này.
- Danh sách lọc theo mã, tên, ngày tạo và keyword. Mặc định `order_no ASC, id ASC`. Lookup cho Employees/Candidates khi port dùng lại finder `visible`, chọn `id/name/code` và sắp `name ASC, id ASC` theo OptionService V1. Duyệt quyền ở consumer trước khi cung cấp dropdown. Phase 4.1 chuẩn bị hợp đồng qua finder hiện có.
- Đọc [bộ ca Phase 4.1](../migration/phase-04-01-ethnics-review.md#kiểm-thử) và [checklist Starter](starter-acceptance.md) khi dùng làm mẫu. Rà lại khác biệt schema, audit, unique, soft delete và scope của mỗi danh mục trước khi áp dụng pattern.

Batch 1 dùng cùng bố cục và Modal lifecycle. Chín bảng Batch 1 giữ audit chuỗi, xem `0`/NULL là còn hiệu lực, kiểm mã trùng trên các bản ghi còn hiệu lực và chặn xóa theo tham chiếu của V1. [Review Batch 1](../migration/phase-04-02-master-data-review.md)
