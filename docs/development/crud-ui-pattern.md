# Quy chuẩn giao diện CRUD

Dùng DemoCategories làm mẫu cùng các phần tử và CSS hiện có. Starter hiện tải Bootstrap 5.0.2 cùng Pcoded, jQuery và jqxWidgets. Kiểm tra asset thật đang tải trước khi đổi cú pháp widget hoặc modal.

1. `common/page_header` hiển thị breadcrumb, tiêu đề, mô tả, tổng số và nút thêm theo quyền.
2. `common/crud_toolbar` dùng form submit cho tìm kiếm và nút `data-action="reset-search"` để reset. `FormSearch.bind()` và `getData()` quản lý tìm kiếm.
3. `common/search_panel` quản lý mở/đóng, số điều kiện và trường lọc trong cùng form. Giữ dữ liệu khi đóng panel.
4. `common/grid_container` kết hợp `GridCommon.create()`, `GridLayout` và `CrudUI`. Dùng `GridCommon.textCell` cho giá trị text và `CrudUI.actionButtons()` cho thao tác theo quyền. Cấu hình client paging cho tập dữ liệu phù hợp.
5. `common/modal_form` chứa một form. Dùng `FormCommon` để lấy, nạp và xóa dữ liệu. Xem khóa field và ẩn nút lưu. `CrudCommon.withButton()` khóa lưu lặp.

Dùng `webroot/css/common/crud-ui.css` trong scope `.crud-page` và giữ các style token hiện có. Chọn các kích thước grid và modal theo mẫu DemoCategories. Dùng thông báo từ backend với fallback cụ thể, gọi `showSuccess`, `showWarning` hoặc `showError` trực tiếp. Backend kiểm tra quyền độc lập với menu và nút hiển thị.

URL API lấy từ view đã sinh bằng Router. Kiểm tra các request phản hồi ngược thứ tự, escape text, trạng thái tải/rỗng/lỗi, reset, nút theo quyền và resize theo [checklist nghiệm thu](starter-acceptance.md).
