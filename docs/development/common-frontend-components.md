# HRM V2 — Common frontend components

Rà soát 2026-12-06 tại `2ffa674`. Giữ thứ tự asset trong layout. Khởi tạo widget và nạp options trước bind dữ liệu, dùng lifecycle của modal/grid và handler của module. [Layout](../../templates/layout/default.php) · [Chuẩn UI](hrm-ui-standard.md) · [Mẫu CRUD](crud-ui-pattern.md)

| Component | Interface và vòng đời | Consumers, giới hạn và kiểm thử |
| --- | --- | --- |
| [JqxCommon](../../webroot/js/common/jqx-common.js) | `initDropdown(selector, data = [], options = {})`, `initDate(selector, options = {})`, `initCheckbox(selector, options = {})`. Get/set dropdown, multi, date, checkbox. `getDate(selector, format = 'YYYY-MM-DD')` trả chuỗi hoặc null, `setDate(selector, value, format)` bind chuỗi hợp lệ. | jqxWidgets, moment, theme chung. Mapping legacy getFormData/setFormData/resetForm giữ cho consumer cũ. [Browser component review](../testing/common-frontend-component-review.md) |
| [FormCommon](../../webroot/js/common/form.js) | `getData(formSelector)` → object, `setData(formSelector, data = {})`, `clear(formSelector)`, `reset(formSelector)`. Native dùng name. jqx dùng data-field/data-control, type và format theo markup. | Dùng với form thật; giữ disabled/readonly, NULL, 0, password, arrays theo contract. Body phase ghi dùng partial payload nếu API yêu cầu. |
| FormSearch | `bind(formSelector, callback)`, `getData(formSelector)`, `reset(formSelector)` gọi cùng implementation FormCommon. | Native submit và nút reset-search. Handler namespace tránh gắn lặp. |
| [GridCommon](../../webroot/js/common/grid-common.js) | `create(selector, config)` nhận url, columns, datafields, options/layout và callbacks. Trả `load(params = {}, resetPage = true): Promise<boolean>`, `refreshLayout()`, `destroy()`. `textCell(row, column, value)`, `numberColumn(width = 55)`. | Envelope success/data array, client paging. Bỏ phản hồi cũ, chặn update sau destroy. Workdays/Attendances có cơ chế server paging riêng. |
| [GridLayout](../../webroot/js/common/grid-layout.js) | `getGridHeight(id, options = {})` trả pixel. `bindAutoHeight(id, options = {})` trả refresh/refreshNow/destroy. Gọi khi DOM có widget, autoheight false. | Resize viewport/card, đăng ký dọn handler/observer khi destroy. |
| [CrudCommon](../../webroot/js/common/crud.js) | `confirmAction(message, options)`, `confirmDelete(message, options = {})` trả Promise<boolean>. `withButton(selector, callback)` giữ trạng thái nút trong async. | SweetAlert2 xác nhận/dismiss, chờ service, chống gửi lặp. [Dialog standardization](../migration/phase-16-03-01-sweetalert2-dialog-standardization.md) · [Fixture](../../tests/browser/sweetalert-dialog.html) |
| [CrudUI](../../webroot/js/common/crud-ui.js) | `bind(pageSelector, searchSelector, onResize)` điều phối vùng tìm kiếm/grid. `actionButtons(id, permissions = {})` render quyền UI, `dateCell(row, column, value)` hiển thị ngày. | Dùng với delegated action và kiểm quyền server. [Ethnics JS](../../webroot/js/modules/ethnics.js) |
| Cây đơn vị | [TreeDropdown và TreeDropdownMulti](../../webroot/js/common/tree-dropdown.js). `init(selector, options = {})`, setData/getValue/setValue, clear, setDisabled, setLoading, refresh. Single trả một ID hoặc null, multi trả mảng IDs. | OrgStructures, Employees, OrgRosters, Workdays và Attendances. Multi cascade/Check All, popup trong modal có lifecycle riêng. [Tree standard](organization-tree-standard.md) · [Fixture](../../tests/browser/tree-dropdown-modal.html) |
| [EmployeeLookup](../../webroot/js/common/employee-lookup.js) | `init(container, url, context)` trả `bind(row = {})`, `resetSearch()`, `setDisabled(disabled)`. Tra theo context, debounce input, bỏ response cũ và giữ nhãn của ID đã lưu. | [Element](../../templates/element/common/employee_lookup.php) ở Employees consumers và Attendance. Bảo vệ ở endpoint của consumer. |
| Common Modal | [modal_form](../../templates/element/common/modal_form.php), [admin/crud_modal](../../templates/element/admin/crud_modal.php) dùng Bootstrap lifecycle. | Một modal Add/Edit cho danh mục. Reset state sau hide và giữ draft/focus khi xác nhận. Form nghiệp vụ nhiều tab đọc hướng dẫn full-page. |
| DATE/DATETIME/TIME | JqxCommon initDate + FormCommon theo `data-format`, datetime ra YYYY-MM-DD HH:mm:ss. TIME dùng binding/data-format theo form nghiệp vụ, giữ 00:00 và giây khi schema yêu cầu. | Ca qua đêm, NULL, kiểu DATE và timezone cần test theo module. [Shift handling](../business/shift-time-handling.md) |
| [PNotify helpers](../../webroot/js/common/notify-common.js) | `showSuccess(message, delay = 2000)`, `showError`, `showWarning`, `showInfo` mặc định 3000 ms. | Toast thông thường, ưu tiên message API với fallback cụ thể. |
| [HttpProgress](../../webroot/js/common/http-progress.js) | `HttpProgress.install(axios)` ở [axios-config.js](../../webroot/js/common/axios-config.js). Dùng `showProgress: false` cho tác vụ nền. | Một thanh 3px ở mép trên của layout chính. [CSS](../../webroot/css/common/http-progress.css) · [Fixture](../../tests/browser/http-progress.html) |
| Common CSS | [crud-ui.css](../../webroot/css/common/crud-ui.css), [site.controls.css](../../webroot/css/common/site.controls.css), cùng site.custom/search/crud. | Giữ Pcoded, padding full-page, lưới filter ngang, control responsive và cột Thao tác đầu theo pattern module. |

Standard CRUD dùng modal Add/Edit, profile phức tạp dùng full-page và tab theo cùng đối tượng. Bind dữ liệu qua native name hoặc widget data-field, tránh hidden input đồng bộ. Escape nội dung khi render. Nghiệm thu fixture 16.3/16.3.1 và smoke 16.9 có phạm vi riêng. [Browser report](../testing/browser-regression-report.md) · [RC smoke](../testing/release-smoke-test-report.md)

## Thanh tiến trình HTTP

[Layout chính](../../templates/layout/default.php) đặt một phần tử `#http-progress` ở đầu body. Thanh phủ ngang viewport, dùng `pointer-events: none`, hỗ trợ `prefers-reduced-motion` và giữ nguyên chiều cao header. Các màn hình dùng Axios chung nhận trạng thái tự động. Nếu thêm instance riêng, gọi `HttpProgress.install(client)` ngay sau `axios.create()` và trước khi đăng ký interceptor của nghiệp vụ. Mỗi instance chỉ được đăng ký một lần.

Mỗi config Axios đang xử lý là một phần tử trong Set. Khi có phản hồi hoặc lỗi, interceptor xóa đúng config đó rồi trả lại phản hồi hoặc reject lỗi gốc. Request hoàn tất trước 120 ms bỏ qua hiệu ứng tải. Thanh đã xuất hiện giữ tối thiểu 250 ms, chuyển sang hoàn thành trong 200 ms sau request cuối. Request mới hủy lịch ẩn cũ. Khi rời trang, `reset()` dọn timer và các request đang theo dõi.

HTTP 5xx, lỗi mạng và timeout hiển thị đỏ 1.200 ms sau khi nhóm kết thúc. Hủy request, HTTP 401/403/422 và lỗi nghiệp vụ trong JSON HTTP 200 giữ nguyên cách xử lý của màn hình. Thanh chỉ biểu thị hoạt động HTTP. Tiến độ theo lô trong modal lương và phân tích phép vẫn được cập nhật theo nghiệp vụ.

```js
axios.get(url, { showProgress: false });
```

Dùng tùy chọn này cho tác vụ nền như tra cứu tự động khi nhập tên nhân viên. Cơ chế theo dõi bao gồm cả tải Excel bằng Axios và chỉ áp dụng cho instance đã đăng ký. Điều hướng trang, mở bản in, tải tài nguyên tĩnh, jQuery AJAX, fetch và XMLHttpRequest riêng nằm ngoài phạm vi. Dự án hiện dùng Axios mặc định và chưa có retry tự động.

Mở [fixture kiểm tra](../../tests/browser/http-progress.html) trong Chrome để kiểm tra đồng thời, lỗi, hủy, bỏ qua, reset, kiểm tra đăng ký trùng và mở lại modal. Fixture dùng Axios của dự án với adapter mô phỏng, không cần kết nối database.

Kiểm tra trên nền `7208e47` với Axios 1.13.2. Fixture Chrome headless đạt 39 kiểm tra desktop và 40 kiểm tra mobile có giảm chuyển động. Các màn hình Employees, Contracts, phụ lục hợp đồng, WorkHistories, Workdays, Attendances, Payrolls, báo cáo thử việc và Ethnics đã chạy trên SQLite cô lập. Kiểm tra xác nhận một thanh, một response interceptor, trạng thái tải và tự ẩn. Regression PHPUnit đạt 668 test và 8.770 assertion.
