# Phase 11.9 — Căn popup cây đơn vị trong OrgRosters

Ngày 04/12/2026 (Asia/Bangkok). Công việc tiếp nối mã Phase 11 trong working tree. Phạm vi gồm Common Tree Dropdown và modal lịch đơn vị. [Báo cáo Phase 11](phase-11-roster-management-review.md)

## Nguyên nhân

Trong `TreeDropdown.init()`, Common dùng `dropDownContainer: 'element'` cho widget trong Modal. Khi mở, `jqxDropDownButton.open()` lấy tọa độ theo trang qua `coord(true)` và `_findPos()`, rồi gán vào `left/top` của popup absolute. Popup khi đó là con của trigger, ở bên trong vùng có containing block và overflow riêng. Hai hệ tọa độ lệch nhau và vùng cuộn cắt popup. OrgRosters đã refresh chiều rộng sau `shown.bs.modal`. Fixture Chrome trước sửa đo cạnh trái/đáy trigger **267/115 px**, còn cạnh trái/đỉnh popup **512/154 px**. [Common](../../webroot/js/common/tree-dropdown.js) · [jqxDropDownButton](../../webroot/assets/jqwidgets/js/jqxdropdownbutton.js) · [CSS Modal](../../webroot/css/common/crud-ui.css)

CSS Common còn đặt `overflow: hidden` trên vùng jqxTree. Với bộ script hiện tại, cây dài cần thanh cuộn native để truy cập các node cuối.

## Xử lý

- Dùng popup do jqx tạo, chuyển thành con trực tiếp của `.modal`. Popup ở ngoài vùng cuộn của form và trong Bootstrap focus trap. Common đo hình chữ nhật của trigger và Modal trong viewport, chuyển sang hệ tọa độ của Modal và bù scroll của container.
- Ưu tiên mở xuống và mở lên khi phía dưới thiếu chỗ, giới hạn theo viewport. Phần tìm kiếm, nút và trạng thái được đo sau khi wrap. Danh sách node cuộn riêng.
- Common khởi tạo một lần và refresh sau `shown.bs.modal`. Cuộn Modal, resize hoặc đóng Modal đều đóng popup. Cuộn bên trong cây giữ popup mở. Tab từ trigger đang mở chuyển focus vào popup và Escape trả focus về trigger.
- `FormCommon.clear()` và `reset()` dùng `TreeDropdown.clear()` để xóa lựa chọn và từ khóa. OrgRosters dùng vòng đời Common và thêm placeholder tìm đơn vị. Form giữ DateTime đến giây, 14 ô ca, bố cục hiện tại, padding và footer. V1 khai báo trạng thái là text tùy chọn. [Đặc tả OrgRosters](../requirements/org-rosters.md) · [Metadata V1](../../../hrm/src/Service/AttendanceCatalogConfig.php)

## Kiểm thử

- **PHPUnit ngoại tuyến PASS** với 197 test và 2.302 assertion.
- **Chrome dùng trang render từ CakePHP và API mô phỏng PASS** ở OrgRosters, OrgStructures, Employees List và Employee Profile. OrgRosters đạt 23 kiểm tra mỗi lượt ở viewport 1.348 × 768 và 504 × 358 px. Các ca gồm căn cạnh, đáy popup nhìn thấy, search nhận focus, cuộn Modal đóng popup, mở lại, lọc một đơn vị, bind ID lịch sử, giữ giây và giữ chuỗi trạng thái `0`.
- **Single Selection** giữ nhãn và ID, đóng sau khi chọn, bỏ chọn và reset xóa từ khóa. **Multiple Selection** đạt Check All, Uncheck All, cascade cha/con, indeterminate và giữ nhánh khi search, expand hoặc collapse. Employees List gửi ID gốc đúng phạm vi và reset cả chữ tìm trong popup.
- **Browser fixtures PASS** trong Common Tree và hai kích thước cửa sổ ở ca Modal. Ca Modal kiểm vùng cây cuộn riêng, phím Tab/Escape, popup mở lên khi thiếu chỗ, dọn popup khi đóng/mở lại và phản ứng với sự kiện resize. Các lượt đạt không ghi nhận lỗi JavaScript.
- **NOT_TESTED** với phiên đăng nhập Apache/HRM thật, thiết bị cảm ứng và bàn phím ảo, trình duyệt ngoài Chrome, MySQL/MariaDB runtime và thao tác ghi thật. Dữ liệu browser và PHPUnit là dữ liệu tổng hợp.

## Tệp Phase 11.9

- [tree-dropdown.js](../../webroot/js/common/tree-dropdown.js), [form.js](../../webroot/js/common/form.js), [site.controls.css](../../webroot/css/common/site.controls.css)
- [org-rosters.js](../../webroot/js/modules/org-rosters.js), [organization.php](../../templates/element/OrgRosters/organization.php)
- [tree-dropdown-modal.html](../../tests/browser/tree-dropdown-modal.html)
- [organization-tree-standard.md](../development/organization-tree-standard.md), [hrm-ui-standard.md](../development/hrm-ui-standard.md), [migration-progress.md](migration-progress.md), [technical-backlog.md](technical-backlog.md) và báo cáo này.

Để nghiệm thu UI, mở **Chấm công → Lịch làm việc đơn vị**, kiểm popup ở cả Thêm và Sửa, gồm đơn vị đã lưu, cuộn trong cây, cuộn form và mở lại Modal ở cửa sổ hẹp.

Phase 11.9 ở `READY_FOR_MANUAL_ACCEPTANCE`. Phase 12 giữ `NOT_STARTED`.
