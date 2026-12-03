# Phase 6.10 — Employee Management Refinement & Business Review

Ngày 03/12/2026 (Asia/Bangkok). Tiếp tục từ working tree Phase 6 của HRM V2. Phạm vi gồm danh sách Employees, hồ sơ, widget cây và review nghiệp vụ WorkHistories.

**READY_FOR_MANUAL_ACCEPTANCE** cho danh sách, profile, date controls và cây. **NEEDS_BUSINESS_CONFIRMATION** cho quy trình WorkHistories.

## Kết quả theo feedback

| Feedback | Nguyên nhân và cách xử lý | File và Common |
| --- | --- | --- |
| Cột Thao tác nằm cuối | Grid thêm cột sau nhóm field. Đã đưa cột lên đầu, ghim trái rộng 132 px và giữ ba nút xem/sửa/xóa theo quyền. V1 cũng ghim cột đầu. | `webroot/js/modules/employees.js`, GridCommon, GridLayout, CrudUI. |
| Bộ lọc xếp dọc | `common/search_panel` chỉ bọc nội dung. Các Bootstrap col thiếu `.row`. Đã áp mẫu Ethnics cho 13 bộ lọc, 4/3/2/1 cột theo breakpoint, cây có thể dùng hai cột. Giữ toggle, tìm kiếm, reset và đưa tìm mới về trang 1. | `templates/element/Employees/filters.php`, `webroot/js/modules/employees.js`, Bootstrap, CrudUI, FormSearch. |
| Textbox trạng thái và giá trị `-1` trên dropdown | V1 dùng `VARCHAR(32)` nullable và lọc chuỗi chính xác. Chưa xác minh enum trong schema, controller hoặc form V1. Các dropdown V2 dùng item ID rỗng làm giá trị mặc định. Đã đặt placeholder có nghĩa, gỡ giá trị trình bày khỏi params, giữ mã `0` và nhãn nghiệp vụ cho mã lịch sử kỹ thuật nếu có thật. | `src/Model/Table/EmployeesTable.php`, `webroot/js/modules/employees.js`, API `getOptions`, JqxCommon. Nguồn các danh mục khác tiếp tục qua OptionService. |
| Ngày và ngày giờ chưa đồng nhất | Danh sách và profile dùng native `type=date`. Profile cắt chuỗi lúc bind. jqxDateTimeInput đăng ký native reset và đặt hôm nay sau khi FormSearch đã clear. Đã dùng JqxCommon cho 4 date filters và 16 ngày hồ sơ, giữ giờ đã lưu khi chỉnh ngày, chặn handler đặt hôm nay riêng trong form lọc Employees. Giữ NULL khi Add bỏ trống hoặc Edit xóa ngày. Server vẫn validate ngày và chấp nhận DATETIME. | `templates/element/Employees/{filters,field}.php`, `webroot/js/modules/{employees,employees-profile}.js`, JqxCommon, FormCommon, FormSearch. |
| Hồ sơ cần gọn, thống nhất | Profile có khối nút, khối nhận diện và tab tách rời, nhiều khoảng đệm, placeholder danh mục dùng chung. Đã gom khối nhận diện và nút, tinh chỉnh tám tab và độ rộng, đặt placeholder theo nhãn nghiệp vụ, focus vào input widget ở tab lỗi. Giữ cùng form cho Add/Edit/View, 109 field và hai chuỗi địa chỉ. Trạng thái và hôn nhân giữ textbox theo nguồn. | `templates/Employees/profile.php`, `templates/element/Employees/{field,form}.php`, `webroot/css/employees-profile.css`, `webroot/js/modules/employees-profile.js`, FormCommon, JqxCommon, CrudCommon. |
| Cây thiếu Chọn tất cả và cha–con | Multi tắt `hasThreeStates` và thiếu nút Check All. Đã bật three-state, gắn thao tác bulk của jqxTree, gộp callback sau một thao tác và chuẩn hóa ID đầu nhánh. Node cha tự checked do chọn con chỉ đổi trạng thái hiển thị. Khi người dùng chọn cả nhánh, server mở rộng descendants theo hợp đồng hiện tại. Khi một nhánh chỉ còn được chọn một phần, gửi các nhánh con đủ điều kiện. | `webroot/js/common/tree-dropdown.js`, `templates/element/Employees/organization_picker.php`, `webroot/js/modules/employees.js`, jqxTree, FormCommon, OrgStructureHierarchyService. |
| Popup cây và single selection | Popup trượt theo chiều cao cố định có thể che vùng checkbox. Đã đổi sang popup hiện ngay, giới hạn chiều rộng theo viewport, đặt search và nút theo Bootstrap, cuộn trong vùng cây. Single giữ scalar, nhãn đã bind và popup nằm trong modal của OrgStructures để giữ focus. | `webroot/css/common/site.controls.css`, `webroot/js/common/tree-dropdown.js`, `templates/element/Employees/organization_picker.php`, jqxDropDownButton. |
| Vòng đời WorkHistories | V1 ghi Employees trong add/edit/delete. Tab Quá trình công tác chứa dữ liệu thử việc, nghỉ việc và bàn giao của hồ sơ. DDL và các consumer xác minh được; nguồn tạo lịch sử, ngày hiệu lực, chỉnh sửa, quyền và đồng bộ còn mở. Phần ghi lịch sử **NEEDS_BUSINESS_CONFIRMATION**. SQLite xác minh giữ nguyên lịch sử khi ghi Employee. | `docs/business/work-history-management.md`, `docs/requirements/work-histories.md`, `tests/TestCase/Controller/EmployeesTest.php`. |

[Grid V1](../../../hrm/webroot/js/modules/employees.js#L475) · [Form V1](../../../hrm/templates/element/Employees/form.php) · [Mẫu Ethnics](../../templates/element/Ethnics/filters.php) · [Cây V2](../development/organization-tree-standard.md)

## WorkHistories và Attendance

`work_histories` có 31 cột, PK unsigned và bốn index thường. Có liên kết logic tới Employee, đơn vị, vị trí, chức danh và các danh mục công tác. `date_effective`, `date_expiry`, `date_quit` và hai mốc audit cho phép NULL. Workday chọn lịch cá nhân trước rồi đến đơn vị lịch sử tại đầu ngày, Attendance gắn ID lịch sử tại cuối kỳ, Duty xét thêm ngày hết hạn. AttGrades là nguồn phương thức tính công theo kỳ. Cần xác nhận nguồn ghi điều chuyển, cách xử lý hồi tố/tương lai, nhiều quyết định cùng thời điểm, quyền và phụ thuộc khi đã chốt kỳ. [DDL](../../data/reference/hrm.sql#L3491) · [Phân tích, flow và ca đối chiếu](../business/work-history-management.md)

## Kiểm thử

- PHPUnit ngoại tuyến **PASS** với 169 tests và 1.611 assertions. Bootstrap không nạp datasource runtime. Ca ghi Employees dùng `PDO SQLite :memory:`. Hồi quy bao gồm System Core, Ethnics, Master Data, OrgStructures, OptionService và Employees.
- Hai ca tích hợp mới kiểm quyền đọc status, giá trị `0/-1`, loại dòng đã xóa, ngày nhuận, ngày không hợp lệ, NULL, khoảng ngày cuối ngày, giữ giờ DATETIME, rollback khi lỗi, và bảo toàn hàng lịch sử khi thêm/sửa/xóa Employee.
- Chrome headless ngoại tuyến **PASS** với trang dựng từ integration fixtures và API mô phỏng. Kiểm bố cục 4/3/2/1 cột ở kích thước cửa sổ 1440/1024/768/500, ghim cột thao tác khi cuộn, trạng thái, paging, reset ngày, popup, checkbox và payload ID. Add/Edit/View đã duyệt đủ tám tab ở từng chế độ, giữ dữ liệu qua tab và điều hướng lỗi date. Modal OrgStructures đã kiểm focus, bind và xóa lựa chọn single. [Fixture hồi quy cây dùng jqx thật](../../tests/browser/tree-dropdown.html)
- Live HRM, MySQL/MariaDB, quyền catalog và quy trình ghi trên môi trường tích hợp **NOT_TESTED**. Hai cấp địa chỉ vẫn **BLOCKED** theo kết luận Phase 6. Attendance, Duty, Contracts, Scheduler và rollback đa bảng WorkHistories ngoài các ca đã chạy.

## Nghiệm thu thủ công

1. Mở **Quản lý nhân sự → Nhân viên**. Cuộn ngang và thử mở chi tiết, sửa hoặc xóa theo role tương ứng. Thử role chỉ xem để kiểm giới hạn nút. Thực hiện thao tác ghi trên datasource test độc lập.
2. Mở Bộ lọc, thử màn hình rộng và hẹp, chọn trạng thái, kiểm bộ lọc ngày và pagination. Bấm Làm mới, kiểm ngày bỏ trống, dropdown về `-- Tất cả --`, trang về 1.
3. Trong cây chọn một phòng con và quan sát cha bán chọn. Chọn trực tiếp nhánh cha, tìm node, thu gọn/mở rộng, chọn toàn bộ rồi bỏ chọn. Sau mỗi thao tác, bấm Tìm kiếm và đối chiếu kết quả theo đơn vị. Kiểm cây single trong profile và modal OrgStructures.
4. Mở Add/Edit, duyệt từng tab, đổi dữ liệu rồi chuyển tab. Để ngày sinh trống khi Add. Mở hồ sơ có giờ lịch sử, đổi ngày hoặc xóa ngày, lưu và mở lại trên datasource test. Thử lỗi validation ở tab khác. Kiểm cả địa chỉ thường trú và tạm trú nếu datasource có đủ bốn cấp.
5. Đối chiếu các điểm cần quyết định trong review WorkHistories. Xác nhận nguồn quy trình nhân sự hoặc tài liệu điều chuyển trước khi thiết kế writer.

## File thay đổi trong Phase 6.10

- Backend và test `src/Model/Table/EmployeesTable.php`, `tests/TestCase/Controller/EmployeesTest.php`, `tests/browser/tree-dropdown.html`.
- View `templates/Employees/profile.php`, `templates/element/Employees/{field,filters,form,organization_picker}.php`.
- JavaScript và CSS `webroot/js/modules/{employees,employees-profile}.js`, `webroot/js/common/tree-dropdown.js`, `webroot/css/{employees-profile,common/site.controls}.css`.
- Đặc tả và nghiệp vụ `docs/requirements/{employees,work-histories}.md`, `docs/business/{employee-profile,work-history-management}.md`.
- Chuẩn phát triển `docs/development/{employee-profile-standard,organization-tree-standard}.md`.
- Báo cáo `docs/migration/{employee-field-mapping,phase-06-employee-review,phase-06-10-employee-refinement-review,phase-07-readiness-review,migration-progress}.md`.

Phase 6.10 dùng quyền Employees hiện có. Patch quyền đã bàn giao từ Phase 6 thuộc quy trình duyệt môi trường hiện tại. [Patch Phase 6](../../data/employees_permissions.sql)
