# HRM V2 — Release Smoke Test Report

Ngày 2026-12-06. V2 code baseline `53665ae`, working tree có sửa quy tắc ignore và bộ icon hiện hữu. Dữ liệu synthetic. Browser Chrome Headless 158.0.8127.108, profile tạm. [Regression](final-regression-report.md)

| Nhóm | Bằng chứng mới | Kết quả |
| --- | --- | --- |
| Login, main layout và menu | HTTP render fixture Phase 16.3 chạy lại với bootstrap test và SQLite memory. | GET /users/login và Dashboard trả 200. Kiểm tham chiếu asset layout. |
| Standard, business và full-page | HTTP render Ethnics, LeaveDays, Employees Add, Contracts Add, OrgStructures. | 5/5 điểm vào 200, gồm thêm biến thể Ethnics view-only 200. |
| Workday và Attendance | HTTP render /workdays và /attendances với actor fixture, biến thể quyền view và cờ ghi vắng. | 5/5 lượt 200. Guard ghi API/CLI kiểm riêng trong PHPUnit. |
| TreeDropdown | Fixture Chrome local với tree single/multi và cascade. | PASS, không có lỗi CDP. |
| TreeDropdown Modal | Fixture Chrome local với vị trí popup, chọn và đóng modal. | PASS, không có lỗi CDP. |
| Dropdown label | Fixture Chrome local kiểm nhãn, chọn ID, placeholder và dữ liệu literal. | PASS, không có lỗi CDP. |
| SweetAlert2 và PNotify | Fixture Chrome local, chạy timers thời gian thực, confirm/cancel/focus/backdrop/toast. | PASS 16 assertions, không có lỗi CDP. |
| Layout asset | 49 đường dẫn tuyệt đối quy về manifest code, 3 CSS icon và 12 font references. | 0 reference thiếu khi dùng Git files cộng bộ icon hiện hữu được bỏ ignore. |
| Browser runtime và quyền thật | Login form submit, menu theo grants, API browser thật, Employee Lookup và live data. | NOT_TESTED, chưa có môi trường và tài khoản được duyệt. |

13/13 lượt HTTP render gồm 9 đường dẫn duy nhất và 4 biến thể. Dùng lại `FrontendFixtureTest.php` và danh sách routes của harness local Phase 16.3, thu gọn routes trước chạy. Bốn fixture HTML chạy từ `tests/browser` bằng Chrome local, theo dõi `Runtime.exceptionThrown`, `Log` error và `Network.loadingFailed`. Lượt dump DOM đầu trả sớm trước khi fixture async xong, nên kết quả chính dùng CDP đợi dòng PASS/FAIL trong thời gian thực. Nhóm tương tác full-page, Employee Lookup, quyền menu/nút, network/API mocks, modal/loading/empty/confirmation, mobile và loading dùng bằng chứng 60/60, 83 assertions và 12 responsive từ Phase 16.3. Các interaction này chưa chạy lại trọn bộ ở Phase 16.9. [Browser regression](browser-regression-report.md) · [Manual checklist](manual-uat-checklist.md)

P16-46 do quy tắc bỏ qua thư mục `Icon` áp dụng cho `webroot/assets/admin/icon`. Layout tại HEAD tham chiếu Feather, Icofont và Themify nhưng Git chưa có các file. Thêm ngoại lệ riêng ba bộ và để các bộ khác tiếp tục dùng local. Static check xác nhận 15 file đã xuất hiện trong danh sách file Git có thể nhận. Trạng thái artifact vẫn chờ revision bao gồm các file này và smoke từ checkout sạch. [Release blocker register](../migration/release-blocker-register.md)
