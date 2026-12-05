# Phase 16.3.B — Common frontend components

| Thành phần | Hợp đồng, lifecycle và consumer | Bằng chứng và giới hạn |
| --- | --- | --- |
| JqxCommon / jqxDropDownList / jqxListBox | Init hoặc nạp source trước bind. get/set/clear giữ 0 và null, vendor hiển thị label/giá trị text. Dùng cho Employees, OrgStructures, nhóm danh mục, hợp đồng, hồ sơ, role và Attendance fields. | Fixture label vô hại tái hiện node HTML và nhãn sai, sửa tại renderer phía vendor và bỏ các callback cục bộ sai chữ ký. Giữ cấu hình placeholder, ID, behavior custom renderer, API và phiên bản. |
| JqxCommon Date/DateTime, time input | Init trước FormCommon, DATE và DATETIME ở widget, time native giữ HH:mm:ss ở các form ca. | Kiểm leap, invalid date, DATETIME có giây, TIME 00:00:23 và clear rỗng trên Chrome. |
| FormCommon / FormSearch | getData/setData/clear/reset, group native, bỏ disabled, giữ readonly và password. Search events dùng namespace và thay handler khi bind lại. | Kiểm giá trị 0, readonly, disabled, password spacing, missing field, reset handler đơn và widget clear. |
| GridCommon / GridLayout | Grid load giữ version để bỏ kết quả cũ, xử lý lỗi, refresh chiều cao và destroy tháo listener. | Giả lập response đảo thứ tự, escape text cell và thao tác sau destroy. Grid có pagination riêng theo module. |
| CrudCommon / CrudUI / Modal | withButton giữ nút trong request, hoàn tác ở finally. UI filter badge, trạng thái và action theo quyền. Bootstrap events cho open/close và form mode. | Kiểm chống lặp, bật lại nút, ca modal/reopen/422 ở Ethnics. |
| TreeDropdownSingle/Multi | Init/bind theo consumer, selectable descendant, clear/reset/search. Popup modal 11.9 tách vùng cuộn và giữ focus. | Fixture cơ sở và popup kiểm riêng. Dùng tại Employees, OrgStructures, OrgRosters, Duty, Workdays và Attendance. |
| EmployeeLookup | Debounce và revision, raw ID, dự phòng option lịch sử, scope consumer và disabled. | Dùng synthetic response qua từng context. Role và dữ liệu runtime chưa nghiệm thu. |
| Notification / Axios config | PNotify, SweetAlert2, timeout, Accept JSON, CSRF header theo meta. Server contract giữ nguyên. | Kiểm request mock CSRF và thông báo lỗi/partial ở ca tương tác. Browser auth token thật và session expiry còn manual. |
| Common CSS | site.custom, site.controls và CRUD block của module. Flow tab, card, modal và responsive. | Smoke layout ở các viewport, grid scroll trong card. Không đổi theme hay CSS global. |

Patch jqx v14 ở hai asset text-rendering đã vendored. Nhánh cung cấp HTML chủ động và renderer custom vẫn giữ hợp đồng. Các option dạng text dùng textContent và highlight escape từng đoạn. [Fixture dropdown](../../tests/browser/dropdown-label.html) · [Baseline](frontend-regression-baseline.md)
