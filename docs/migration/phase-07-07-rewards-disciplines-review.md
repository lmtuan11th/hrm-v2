# Phase 7.7 — Employee Rewards & Disciplines Management

Ngày 03/12/2026 (Asia/Bangkok). Bắt đầu từ working tree sạch tại `69273a9`. Rewards và Disciplines chuyển từ Phase 9 sang Phase 7.7 trước Contract Management. Phase 9 tiếp tục review và hoàn thiện các nghiệp vụ Employee Records còn thiếu.

## Kết quả theo module

| Module | Bảng và URL | Kết quả |
| --- | --- | --- |
| Rewards | `rewards`, `/rewards` | Danh sách, filter, sắp xếp và phân trang server. Modal quản lý số quyết định, nhân viên, loại thưởng, nội dung, giá trị, ngày hiệu lực và tệp. |
| Disciplines | `disciplines`, `/disciplines` | Danh sách và modal độc lập. Loại kỷ luật, loại vi phạm và người ký là ba liên kết riêng trong form. Giữ giá trị ghi nhận, mốc vi phạm, xử lý và hiệu lực. |

Hai module có cột Thao tác ghim đầu grid và filter mã, Employee, loại quyết định và khoảng ngày quyết định như V1. Dùng GridCommon, GridLayout, CrudUI, FormSearch, FormCommon, JqxCommon, CrudCommon, OptionService và Employee Lookup. Menu đặt dưới **Quản lý nhân sự**. Route dùng quy ước fallback DashedRoute của ứng dụng. [Rewards](../requirements/rewards.md) · [Disciplines](../requirements/disciplines.md)

## API, dữ liệu và quyền

| Cả hai prefix URL | Hợp đồng và quyền |
| --- | --- |
| GET `/get-list`, `/view/{id}`, `/get-options` | `.view`, projection JSON rõ ràng, phân trang server và sắp xếp qua allowlist. |
| GET `/download/{id}` | `.view` và bản ghi còn hiệu lực. Tệp tải dưới dạng attachment từ kho đã kiểm soát path. |
| POST `/add` | `.create`. JSON cho metadata, multipart khi có tệp mới. |
| PUT `/edit/{id}` hoặc POST multipart `/edit/{id}` | `.edit`. PUT cập nhật một phần và gỡ tệp, POST gửi tệp mới vì PHP nhận multipart qua POST. |
| DELETE `/delete/{id}` | `.delete`. Xóa mềm, audit actor và thời điểm sửa. Tệp tiếp tục được lưu. |
| GET `/employees/lookup` | Dùng ngữ cảnh `rewards` hoặc `disciplines` và quyền `.view` tương ứng. Dùng chung để chọn nhân viên hoặc người ký. |

Mã hồ sơ và số quyết định bắt buộc. Unique code tính luôn bản ghi đã xóa, trả `409 DUPLICATE_CODE`. Số quyết định có thể trùng. Cả hai bảng có PK INT signed, `is_deleted=0` là đang hiệu lực, audit varchar và giá trị `DECIMAL(18,2)`. Ngày theo lịch như V1, DATETIME giữ giờ đã lưu khi chỉnh ngày. Liên kết lịch sử chưa đổi giữ nguyên trên PUT. Chỉ liên kết mới/đổi phải có `is_deleted=0`. Employee nghỉ việc vẫn có thể được chọn nếu hàng nguồn còn hiệu lực. [Phân tích nguồn và kho tệp](../business/employee-rewards-disciplines.md)

Tám mã quyền xuất hiện trong snapshot và Controller V1. Chưa xác nhận catalog live thiếu mã nào. Patch có thể lặp cho môi trường đã duyệt, chỉ bổ sung mã thiếu và không gán quyền cho User/Role. [Mapping quyền](permission-mapping.md#phase-77--rewards--disciplines) · [SQL Phase 7.7](../../data/phase_07_07_permissions.sql)

## Tệp và dữ liệu Payroll

Tệp V1 dùng tên riêng theo module và kho `storage/hrm-files`. V2 giữ hành vi thêm, thay, gỡ, tải theo quyền và giữ lại khi xóa mềm. Chỉ dùng các định dạng đã xác minh PDF/JPG/PNG/DOCX tối đa 10 MB. Dùng kho riêng tư chung qua `HRM_RECORD_ATTACHMENT_ROOT` khi triển khai khác đường dẫn mặc định. Cần kiểm quyền filesystem, giới hạn PHP upload và một tệp V1 đã có trên môi trường nghiệm thu. Khi rollback, file mới được dọn. Việc dọn file cũ thực hiện sau commit và sau khi kiểm còn tham chiếu hay không.

Payroll cần xác nhận đơn vị của hai giá trị, mốc chọn kỳ và điều kiện sau chốt. Chưa có bằng chứng về bút toán thưởng, khấu trừ, thay đổi trạng thái Employee hay khóa tài khoản trong `saveAjax` của V1. Nguồn dữ liệu tương lai gồm Employee, loại, thời hạn và số DECIMAL trên từng quyết định. [Dependencies](module-dependencies.md#cập-nhật-phase-77)

## Kiểm thử

- PHPUnit ngoại tuyến **PASS 180 tests, 1.831 assertions** cho System Core, Master Data, OrgStructures, Employees, Phase 7 và Phase 7.7. Năm ca tích hợp mới dùng `PDO SQLite :memory:` và kho tệp tạm độc lập. Kiểm tra liên kết hợp lệ/sai/lịch sử, ngày rỗng/sai, chuỗi tiền sát ngưỡng, mã trùng, audit giả mạo, quyền, xóa mềm, thay/gỡ/tải tệp, DOCX, giới hạn dung lượng và rollback. SQLite lưu chuỗi tiền trong fixture để kiểm hợp đồng chính xác. Kiểu DECIMAL của MySQL/MariaDB chờ kiểm trên test DB.
- Chrome headless với HTML từ integration fixtures và API mô phỏng **PASS** cho Rewards và Disciplines trên desktop, thêm Disciplines ở 500 px. Kiểm sắp xếp server, bốn filter ở màn rộng, reset ngày không tự đặt hôm nay, lookup người ký, nhãn lịch sử, upload multipart, trạng thái đang lưu và chặn gửi lặp, lỗi giữ modal, PUT partial và tải lại grid. Hồi quy bốn màn hình Phase 7 và fixture Common Tree Dropdown cũng PASS.
- PHP lint, phân tích cú pháp JavaScript và `git diff --check` đạt. Runtime `hrm`, catalog quyền live, tệp thật từ V1, Apache/ACL và ghi/cạnh tranh MySQL/MariaDB **NOT_TESTED**. Các tiêu chí Payroll chờ nghiệp vụ. [Ca tích hợp](../../tests/TestCase/Controller/EmployeeDecisionsTest.php)

## Nghiệm thu giao diện

1. Vào **Quản lý nhân sự → Khen thưởng** và **Kỷ luật**. Thử tìm theo mã, Employee, loại và ngày, bấm Làm mới. Sắp xếp cột Giá trị, chuyển trang và cuộn ngang để kiểm cột thao tác.
2. Trong modal, thử ngày trống hoặc sai, số thập phân nhiều hơn hai chữ số lẻ và mã đã dùng. Mở hồ sơ có người ký hoặc danh mục lịch sử. Dùng datasource test độc lập để xác minh ngày và giá trị sau lưu.
3. Dùng một tệp mô phỏng để kiểm thêm, tải, thay và gỡ. Thử role thiếu `.view` trên URL download và role chỉ xem trên màn hình. So tệp V1 đã có trên môi trường đúng kho riêng tư trước khi dùng chung.

## Danh sách file

- Tạo `src/Controller/{Rewards,Disciplines}Controller.php`, `src/Model/Table/{Rewards,Disciplines}Table.php`, `src/Model/Entity/{Reward,Discipline}.php`, `src/Policy/{Rewards,Disciplines}TablePolicy.php` và `src/Service/HrmRecordAttachmentService.php`.
- Tạo `templates/{Rewards,Disciplines}/index.php`, `templates/element/{Rewards,Disciplines}/{form,filters}.php`, `webroot/js/modules/{rewards,disciplines}.js`, `data/phase_07_07_permissions.sql` và `tests/TestCase/Controller/EmployeeDecisionsTest.php`.
- Tạo `docs/business/employee-rewards-disciplines.md` và báo cáo này. Cập nhật `docs/requirements/{rewards,disciplines}.md`, `docs/migration/{module-inventory,module-dependencies,screen-inventory,screen-mapping,permission-mapping,migration-plan,migration-progress,phase-08-readiness-review}.md`.
- Chỉnh `config/{api,app,menu}.php`, `src/Controller/EmployeesController.php`, `templates/element/common/employee_lookup.php`, `webroot/js/common/{employee-lookup,grid-common}.js` để nối quyền, kho tệp, lookup người ký và sắp xếp phía server.

**READY_FOR_MANUAL_ACCEPTANCE** cho cả hai module. Phase 8 chờ phạm vi Contracts được giao, điều kiện WorkHistories/Employee Lookup, xác minh quyền theo hồ sơ, nguồn hợp đồng/phụ lục và storage của hợp đồng. [Readiness Phase 8](phase-08-readiness-review.md)
