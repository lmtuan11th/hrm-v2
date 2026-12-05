# Quy chuẩn kiến trúc module và giao diện HRM V2

HRM V1 cung cấp nghiệp vụ, schema, validation, công thức, phụ thuộc và quy trình để đối chiếu. Application Starter v1.0.0 quy định kiến trúc, Authentication/Authorization, API, Common, coding conventions, Design System và layout. [Phân tích nguồn](../migration/source-analysis.md) · [Chuẩn module](module-pattern.md)

## Màn hình quản lý độc lập

Mỗi module quản lý độc lập có Controller, Table/Entity theo schema, Policy, routes, mã quyền, template, JS, menu, requirements và test cases riêng. Dùng Router và DashedRoute để sinh URL theo base path. Chỉ mở menu khi action đích đã có và quyền đã đối chiếu Policy. Lookup, command, bảng trung gian và dữ liệu chỉ được tham chiếu cần consumer hoặc use case đã duyệt trước khi có màn hình.

Tab chỉ phân chia dữ liệu thuộc cùng một đối tượng. Hồ sơ Employees được giữ tám tab. Chi tiết và phụ lục của hợp đồng được hiển thị theo cha. Bốn module Employees, Contracts, Rewards, Disciplines có danh sách riêng. LeaveDays, Overtimes, Workdays và Attendances có luồng và đặc tả riêng. Các nhóm menu là điều hướng, mỗi danh mục trong nhóm mở trang riêng. [Mapping màn hình](../migration/screen-mapping.md)

| Nhóm | Quy chuẩn V2 |
| --- | --- |
| A — Standard CRUD | Mỗi bảng danh mục đơn giản có trang riêng, thêm/sửa qua cùng Bootstrap Modal. Dùng DemoCategories và skill `cakephp-crud`. |
| B — Tree CRUD | Trang cây riêng, form Modal khi phù hợp. Giữ parent, cascade, vòng lặp, quyền và kiểm tham chiếu. |
| C — Business CRUD | Trang riêng, form Modal với luồng ngắn và Full-page với dữ liệu nhiều nhóm, tệp hoặc quy trình phức tạp. Giữ transaction, trạng thái và khóa nghiệp vụ. |
| D — Full-page Profile | Trang danh sách, trang thêm và trang sửa riêng. Chia tab theo cùng hồ sơ, giữ lỗi theo trường và điều hướng tới tab có lỗi. |
| E — Master–Detail | Trang Master riêng, form Full-page nếu phức tạp, Grid Detail trong ngữ cảnh bản ghi cha và Modal Detail khi phù hợp. Kiểm quyền và khóa/ID cha ở server. |
| F — Calendar | Màn hình lịch riêng, thống nhất scope với danh sách. Dùng thư viện đã có; chỉ trình bày trạng thái và thao tác đã xác minh. |
| G — Business Processing | Preview, xác nhận, chạy theo lô, báo kết quả từng đối tượng. Dùng Common cho phần form/grid phù hợp. Giữ thuật toán, trạng thái, giao dịch và khả năng chạy lại. |
| H — Report | Màn hình độc lập theo từng báo cáo đã xác minh, có bộ lọc, phạm vi và chế độ đọc riêng. |
| I — Integration / Command | Giữ giao diện CLI/API hoặc quan hệ dữ liệu tùy consumer. |

Các bảng phân loại dùng G cho xử lý và H cho báo cáo theo yêu cầu UI bổ sung. [Danh mục module](../migration/module-inventory.md)

## Danh mục đơn giản

- Dùng `common/page_header`, `crud_toolbar`, `search_panel`, `grid_container`, `modal_form`, CrudUI và `crud-ui.css`. Trang có phân trang phù hợp, trạng thái đang tải/rỗng/lỗi và nút theo quyền. Thêm xuất Excel khi use case được xác nhận.
- Dùng form submit, `FormSearch.bind()/getData()` và reset `data-action="reset-search"`. Dùng GridCommon/GridLayout, escape text và phân trang client khi khối lượng phù hợp. Giữ server paging và tổng dòng ở luồng đã cần phân trang máy chủ.
- **Thêm.** Reset form, áp mặc định đã xác nhận, khởi tạo widget/nạp options rồi mở Modal. **Sửa.** Kiểm ID, lấy bản ghi từ API, nạp options trước `FormCommon.setData()`, dùng lại form. **Xem.** Khóa theo chế độ đọc khi cần.
- **Lưu.** Dùng Axios và `CrudCommon.withButton()`. Thành công thì thông báo, đóng Modal, tải lại grid theo điều kiện lọc hiện tại khi phù hợp và reset form. Khi lỗi giữ dữ liệu và Modal mở, hiển thị thông báo/lỗi theo trường, khôi phục nút lưu.
- **Xóa.** Xác nhận trên UI, kiểm quyền và ràng buộc tại server, áp dụng soft delete theo schema và nghiệp vụ đã xác minh. Tải lại grid khi thành công.

Kiểm method, quyền, status và envelope trước khi opt-in lỗi JSON. Kiểm base path, 0/null, reset, lỗi lưu, gửi lặp, escape và quyền theo bản ghi. [CRUD UI](crud-ui-pattern.md) · [Controller](controller-standard.md) · [API errors](api-error-integration.md) · [Nghiệm thu](starter-acceptance.md)

## Common đã có và điểm kiểm sau Foundation

- Cột Thao tác của jqxGrid đặt đầu, ghim trái khi grid cuộn ngang. Render qua `CrudUI.actionButtons` theo quyền của từng nút.
- Bộ lọc nâng cao dùng Bootstrap row và column như Ethnics. Desktop rộng bố trí 3–4 cột tùy số trường. Control dùng 100% chiều rộng trong cột. Dropdown dùng placeholder tiếng Việt, giữ giá trị `0` và để trống tham số khi chọn tất cả.
- Ngày dùng `JqxCommon.initDate`. Chọn format ngày hoặc ngày giờ theo DDL/nghiệp vụ. Với DATETIME có giờ nghiệp vụ, bind và serialize cả giờ. Khi xóa hoặc reset, giữ ngày nullable rỗng.
- Cây đơn vị dùng Common Tree Dropdown. Multi cho bộ lọc có Chọn tất cả và cascade. Single dành cho field lưu một ID. [Tiêu chuẩn cây](organization-tree-standard.md)
- Trong Modal có vùng cuộn, dùng Common Tree Dropdown theo cùng hợp đồng. Common giữ popup trong `.modal` và ngoài vùng cuộn của form. Khi nghiệm thu, kiểm vị trí cạnh trigger, search/focus, chỗ mở trên màn hình hẹp, cuộn đóng popup và mở lại Modal. [Tiêu chuẩn cây trong Modal](organization-tree-standard.md#cây-trong-bootstrap-modal)
- Chọn nhân viên trong hồ sơ nghiệp vụ dùng Employee Lookup với tìm mã và họ tên, projection tối thiểu và quyền của module sử dụng. [Mẫu hồ sơ nghiệp vụ](hrm-business-crud-reference.md)
- Card và pane Full-page dùng spacing utilities hoặc profile layout đã có. Vùng nội dung tab có padding khoảng 16–24 px theo breakpoint, để lề âm của Bootstrap row nằm trong vùng đệm. Kiểm chiều cao thực tế của native input, dropdown và date khi render.
- Dùng `data-field` cho widget và `name` cho HTML native, không dùng hidden input chỉ để đồng bộ. Giữ giá trị null/rỗng của ngày và lịch sử của lookup, hiển thị nhãn tiếng Việt thay cho sentinel kỹ thuật. Nếu ID cũ chưa mapping, cảnh báo rõ ở trường tương ứng.
- Numeric/Money tận dụng Common đã có. Hiển thị phân cách nghìn, lưu chuỗi chuẩn theo datatype và precision của schema. Khi khoản tiền có currency riêng, đặt amount và dropdown cùng hàng với lưới responsive. [Form hợp đồng](contract-form-standard.md)

Layout tải Axios với cấu hình CSRF, JqxCommon, FormCommon/FormSearch, GridLayout, GridCommon, CrudCommon và Notification. DemoCategories/Ethnics nạp CrudUI/CSS ở block của trang, dùng modal/toolbar/search/grid Common và khóa nút lưu qua CrudCommon.withButton(). Layout và card hiện tại phục vụ Dashboard cơ bản. [Layout](../../templates/layout/default.php) · [DemoCategories](../../templates/DemoCategories/index.php)

Khi chuyển Employees hoặc OrgStructures, kiểm tree-dropdown.js đã có và contract single/multi cùng quyền/scope trước khi dùng. Các nhu cầu chờ module gồm nạp lookup theo cha và dữ liệu lịch sử, grid server paging cho Attendances, lỗi theo tab của Full-page Profile, Grid Detail, tệp và lịch trực. Thiết kế trong từng use case và trích dùng chung khi các consumer có cùng contract. [Tree dropdown](../../webroot/js/common/tree-dropdown.js) · [Lookup](option-service-plan.md) · [Menu](hrm-menu-structure.md)


### Nhãn dropdown dạng văn bản

Label danh mục và lookup là dữ liệu hiển thị dạng text. Giữ nguyên raw ID, kể cả 0, và để jqx render label an toàn. Chỉ dùng renderer riêng khi cần formatting. Với jqxWidgets 14.0.0, chữ ký renderer là (index, label, value) và selectionRenderer là (element, index, label, value). Chạy fixture label bắt cả DOM tạm và label được chọn khi cập nhật thư viện hoặc Common. [Fixture Chrome](../../tests/browser/dropdown-label.html)

### Hộp thoại xác nhận

Mã ứng dụng dùng CrudCommon.confirmDelete hoặc CrudCommon.confirmAction cho thao tác tương tác qua SweetAlert2 cục bộ. Truyền thông điệp dạng text và chờ Promise trả về true rồi mới gửi request. Cancel, Escape và dismiss giữ dữ liệu đang nhập và không gọi API. Giữ khóa chống lặp từ lúc mở hộp thoại đến khi request kết thúc. Khi mở từ Bootstrap Modal giữ focus và vòng đời modal. Dùng PNotify cho trạng thái thường qua showSuccess, showError, showWarning và showInfo. Luồng cảnh báo cần người dùng đóng cần chờ SweetAlert2 qua Common. Native alert()/confirm() và cấu hình dialog riêng lặp ở từng module không nằm trong chuẩn. [Phase 16.3.1](../migration/phase-16-03-01-sweetalert2-dialog-standardization.md)
