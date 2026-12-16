# HRM V2 · Attendance Enhancement · AE.1–AE.7

Ngày 16/12/2026. Bắt đầu tại `f9b8fcf`, kiểm tra cuối trên `d4749d5` cùng thay đổi trong working tree. Giữ nguyên thay đổi cấu hình độc lập của người dùng. Mã nguồn và kiểm tra offline đã hoàn tất. Chưa áp dụng quyền hoặc nghiệm thu ghi trên MySQL.

## Kết quả theo checkpoint

| Mốc | Nguồn và kết quả | Bằng chứng |
| --- | --- | --- |
| AE.1 | So với CREATE TABLE của cả bốn bảng trong `data/reference/hrm.sql`, metadata cục bộ khớp tên, kiểu, nullable, mặc định, ghi chú và chỉ mục. Không chạy dump. | MySQL driver local, cổng 3306, database `hrm`, kiểm tra DSN và đích hiệu lực, chỉ đọc. Cả bốn bảng trống khi khảo sát. |
| AE.2 | [Thai kỳ](../requirements/pregnancies.md) · 17 cột | 08–12/12/2025, có hiệu lực 09–11. Đã kiểm tra đảo ưu tiên Late sang Early theo ca, giữ 0 và NULL. |
| AE.3 | [Thai sản](../requirements/maternities.md) · 13 cột | 09–11/12, thực tế 12/12 kéo dài hiệu lực đến 12/12. Thực tế 10/12 vẫn áp dụng ngày 11/12 khi có ca. |
| AE.4 | [Công tác](../requirements/business-trips.md) · 33 cột | Trước duyệt không gán nghỉ. Sau duyệt áp dụng cả hai biên khi không log. Ngày trùng lễ nhận loại nghỉ lễ. Dữ liệu giao cả ba nhận loại nghỉ thai sản khi không nghỉ trọn ca. |
| AE.5 | [Ngày lễ](../requirements/holidays.md) · 12 cột | Đã kiểm ngày thường, ngày lễ, không ca có hoặc không log, dòng sai giờ, xóa mềm và trùng giữa quốc gia. |
| AE.6 | [Menu](../development/hrm-menu-structure.md), quyền và regression | Kiểm tra trực tiếp endpoint, CRUD, selector, 400/403/404/405/409/422, ADMIN, Deny, phân trang, bảo toàn dữ liệu Manual và bảng công. |
| AE.7 | Cập nhật tài liệu nghiệp vụ và bàn giao | Giữ hồ sơ trước AE, ghi các giới hạn và phạm vi chưa nghiệm thu ở dưới. |

## Vận hành và quyền

Trong Chấm công, nhóm Nghiệp vụ chấm công giữ Nghỉ phép và Tăng ca, sau đó là ba màn hình theo nhân viên. Ngày lễ, ngày nghỉ nằm cuối Cấu hình chấm công. Mỗi module có quyền riêng theo tên bảng, gồm `.view`, `.create`, `.edit`, `.delete`. Duyệt công tác cần thêm `business_trips.approve`. [Danh mục 17 quyền](../../data/attendance_inputs_permissions.sql) chỉ bổ sung mã còn thiếu vào `hrm.permissions`. Không gán cho role hay user. Không cần migration schema. Chờ duyệt đúng môi trường và backup trước khi áp dụng. ADMIN hoạt động có quyền theo cơ chế sẵn có.

| HTTP | Action | Điều kiện |
| --- | --- | --- |
| GET | index, getList, getOptions, view/{id} | .view của module. Danh sách phân trang server 20, 50 hoặc 100. Khoảng lọc tính cả ngày đầu và cuối. Hiệu lực hôm nay là thông tin theo ngày, độc lập với duyệt. |
| GET | Employees/lookup | .view của đúng consumer trong ba màn hình nhân viên. Chỉ tra cứu danh sách có giới hạn. |
| GET | BusinessTrips/addressOptions | business_trips.view, giới hạn cấp và ID cha |
| POST | add | .create, tạo bản ghi hoạt động |
| PUT | edit/{id} | .edit, chỉ trường thay đổi, không nhận audit, khóa chính và cờ xóa |
| DELETE | delete/{id} | .delete, xóa mềm |
| POST | BusinessTrips/approve/{id} | .view và .approve, ghi Approved và ID nhân viên của người duyệt. Sửa hoặc xóa chuyến đã duyệt cần thêm .approve ngoài quyền tương ứng. |

Không thấy scope theo đơn vị đã duyệt cho bốn bảng này. Quyền xem cho phép xem toàn bộ module và chi tiết. Lọc đơn vị hiện tại không giới hạn quyền. Cần cấp quyền thai kỳ và thai sản riêng cho nhân sự được phép. Danh sách thai kỳ loại tên con, ngày sinh và ID thân nhân. Xung đột lịch công tác trả thông báo chung.

## Bảo vệ dữ liệu và giới hạn

- Ghi một bản ghi qua ORM trên cùng connection và transaction của `AttendanceConfigurationRules::write`. Khóa cấu hình dùng chung và khóa hàng khi ghi trên MySQL. Không có version để phát hiện mọi trường hợp hai người sửa cùng một trường. Không bảo đảm đồng bộ với tiến trình ngoài cơ chế khóa này.
- Chưa có khóa kỳ công hoặc lương dùng chung đã xác minh. Tạm chặn 409 khi khoảng cũ hoặc mới giao Workdays đang hoạt động, hoặc có Attendances trong các tháng liên quan đến hết tháng kế tiếp để bao phủ kỳ lệch tháng. Ngày lễ kiểm toàn hệ thống và lùi một ngày cho ca qua đêm. Có thể chặn cả sửa ghi chú, kế hoạch hoặc tháng không bị ảnh hưởng trực tiếp. Khoảng thiếu biên ở dữ liệu cũ cần đối soát riêng. Không tự phân tích lại hoặc ghi vào bảng kết quả.
- Chặn cùng nhân viên giao ngày trong một module. Công tác kiểm thêm nghỉ đã duyệt và thai sản, kể cả khi duyệt. Chưa có quy tắc tự hủy, xử lý nửa ca chồng nhau hay kiểm ngược từ LeaveDays. Ngày lễ trùng nghiệp vụ khác giữ thứ tự xử lý trong engine. Không có ID LeaveTypes cố định.
- Cần HR xác nhận danh mục mã chưa rõ, cách xử lý quay lại làm sớm, lịch khác quốc gia, trạng thái công tác cũ, quản lý kỳ và phạm vi người duyệt. Không tự thêm quy tắc giới tính, số tháng nghỉ, nghiệp vụ trực, công thức hoặc Payroll. Không đổi Common, LeaveDays, Overtimes, WorkHistories, Workday Analysis, Attendance Calculation hay feature flag.

## Kiểm tra có thể chạy lại

PHP 8.2.0, CakePHP 5.4.3, PHPUnit 10.5.66, SQLite trong bộ nhớ. Fixture chỉ đọc phần định nghĩa bảng từ snapshot. Không dùng dữ liệu nghiệp vụ của HRM.

- `php vendor/bin/phpunit --do-not-cache-result --filter AttendanceInputs` đạt 8 test, 247 assertions. `WorkdayAnalysisService::analyse('2025-12', [1], 42, true)` trả một nhân viên phân tích thành công cho từng module, không ghi Workdays. Do preview trả số lượng, test gọi thêm chính phương thức generate qua Reflection với dữ liệu tổng hợp để kiểm tra từng ngày.
- `php vendor/bin/phpunit --do-not-cache-result` đạt 270 test, 3.397 assertions. Bao gồm các bộ hồi quy hiện có. `php tests/smoke/roster-v1-parity.php .` đạt 23 ca trên resolver V2.
- `php -l` đạt 41 file. PHP_CodeSniffer đạt trên PHP tạo mới. Chạy trên cả file cũ còn lỗi quy chuẩn sẵn có ở EmployeesController và AttendanceFixture cùng cảnh báo dòng dài. Kiểm cú pháp năm JS bằng Node tích hợp VS Code do không có node trên PATH. Crashpad báo không có quyền ghi, các lệnh kiểm cú pháp trả 0.
- Chrome headless với HTML từ IntegrationTestTrait, script cục bộ và Axios mô phỏng. Bốn màn hình đều qua tải grid, tìm và reset, chi tiết, sửa một trường, chống submit lặp, thêm, lỗi validation, xóa, kiểm tra escape. Kiểm thêm địa chỉ liên cấp và duyệt công tác. Các nút xác nhận dùng kết quả mô phỏng.
- Chưa thử ghi MySQL, tranh chấp khóa MySQL, UAT trên phiên HR thật, màn hình di động thực, đối chiếu mới với checkout V1 độc lập hoặc chạy lại hai script parity Workday và Attendance có bật cờ ghi trên fixture. Không deploy. Bước tiếp theo đề xuất là UAT AE trên datasource test được duyệt với ma trận quyền và quy tắc bảo vệ kỳ do HR xác nhận. Phase 17 tiếp tục chờ đặc tả.

Kiểm tra bổ sung với bảng quyền tối giản trong SQLite riêng và hàm NOW mô phỏng. Chạy nội dung catalog lần đầu thêm 17 mã, chạy lại thêm 0 mã. Chưa chạy trên MySQL. `git diff --check` sạch.

## Danh sách file

Mỗi dòng sau có Controller, Table, Entity, Policy, index, hai element và JS riêng.

| Module | Backend | Giao diện |
| --- | --- | --- |
| Pregnancies | `src/Controller/PregnanciesController.php`, `src/Model/Table/PregnanciesTable.php`, `src/Model/Entity/Pregnancy.php`, `src/Policy/PregnanciesTablePolicy.php` | `templates/Pregnancies/index.php`, `templates/element/Pregnancies/filters.php`, `templates/element/Pregnancies/form.php`, `webroot/js/modules/pregnancies.js` |
| Maternities | `src/Controller/MaternitiesController.php`, `src/Model/Table/MaternitiesTable.php`, `src/Model/Entity/Maternity.php`, `src/Policy/MaternitiesTablePolicy.php` | `templates/Maternities/index.php`, `templates/element/Maternities/filters.php`, `templates/element/Maternities/form.php`, `webroot/js/modules/maternities.js` |
| BusinessTrips | `src/Controller/BusinessTripsController.php`, `src/Model/Table/BusinessTripsTable.php`, `src/Model/Entity/BusinessTrip.php`, `src/Policy/BusinessTripsTablePolicy.php` | `templates/BusinessTrips/index.php`, `templates/element/BusinessTrips/filters.php`, `templates/element/BusinessTrips/form.php`, `webroot/js/modules/business-trips.js` |
| Holidays | `src/Controller/HolidaysController.php`, `src/Model/Table/HolidaysTable.php`, `src/Model/Entity/Holiday.php`, `src/Policy/HolidaysTablePolicy.php` | `templates/Holidays/index.php`, `templates/element/Holidays/filters.php`, `templates/element/Holidays/form.php`, `webroot/js/modules/holidays.js` |

Tạo mới cùng bốn module

- `src/Controller/AttendanceInputActionsTrait.php`, `src/Model/Table/AttendanceInputQueriesTrait.php`, `src/Service/AttendanceInputService.php` dùng chung API, truy vấn và bảo vệ khi ghi.
- `src/Enum/PregnancyEarlyType.php` chứa ba mã có bằng chứng trong engine.
- `templates/element/AttendanceInputs/page.php`, `filters.php`, `groups.php` trong cùng thư mục và `webroot/js/modules/attendance-inputs.js` dùng chung bố cục, binding và phân trang.
- `data/attendance_inputs_permissions.sql`, `tests/TestCase/Controller/AttendanceInputsTest.php` và `docs/migration/attendance-inputs-review.md`.

Chỉnh sửa

- `config/api.php`, `config/menu.php`, `config/routes.php` đăng ký endpoint lỗi JSON, menu và route index. `src/Controller/EmployeesController.php` bổ sung ba consumer. `tests/Support/AttendanceFixture.php` cho phép thêm các bảng tham chiếu vào SQLite khi test yêu cầu.
- `docs/requirements/pregnancies.md`, `docs/requirements/maternities.md`, `docs/requirements/business-trips.md`, `docs/requirements/holidays.md` ghi nghiệp vụ và schema. `docs/prompts/prompt-phase-hrm-v2.md`, `docs/handover/project-status.md`, `docs/handover/development-roadmap.md`, `docs/development/hrm-menu-structure.md`, `docs/migration/migration-progress.md` cập nhật tiến độ.
