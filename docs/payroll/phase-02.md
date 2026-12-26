# Payroll Phase 02 — Quản lý phụ cấp nhân viên

Ngày 26/12/2026 · Nền `661bb42` · **IMPLEMENTED / UAT_PENDING**. Kế tiếp [Phase 00](phase-00.md) và [Phase 01](phase-01.md). Hai màn hình quản lý dữ liệu đầu vào, truy xuất theo ngày và khoảng thời gian, xuất Excel theo quyền.

## Dữ liệu và mã nguồn

Đối chiếu [DDL](HRM_V2_Payroll_Business.sql) với metadata MariaDB local `hrm` đã lưu ở Phase 00. Cả hai bảng nghiệp vụ có 14 cột, 4 index, `amount DECIMAL(20,4)`, `date_start`, `date_end` kiểu DATETIME, ID nhân viên, loại phụ cấp, tiền tệ, ghi chú, audit và cờ xóa mềm. Cột `code` của bản ghi nhân viên giữ nguyên theo schema. Mã phần tử lấy từ danh mục. Cấu hình hiện trỏ tới `hrm_test` ngoài local. Chưa truy cập database này. Phase 02 dùng bảng hiện có và không cần migration cấu trúc.

| Màn hình | Route | Module | Entity | Bảng và tiền tố quyền |
| --- | --- | --- | --- | --- |
| Phụ cấp thường xuyên | `/employee-usual-allowances` | EmployeeUsualAllowances | EmployeeUsualAllowance | employee_usual_allowances |
| Phụ cấp bất thường | `/employee-unusual-allowances` | EmployeeUnusualAllowances | EmployeeUnusualAllowance | employee_unusual_allowances |

Hai màn hình nằm trong **Tiền lương → Thiết lập lương nhân viên**. Mỗi module có Controller tại `src/Controller/<Module>Controller.php`, Table tại `src/Model/Table/<Module>Table.php`, Entity tại `src/Model/Entity/<Entity>.php`, Policy tại `src/Policy/<Module>TablePolicy.php`, trang `templates/<Module>/index.php` và hai element `templates/element/<Module>/{form,filters}.php`.

- JS riêng [employee-usual-allowances.js](../../webroot/js/modules/employee-usual-allowances.js) và [employee-unusual-allowances.js](../../webroot/js/modules/employee-unusual-allowances.js). [payroll-catalog.js](../../webroot/js/modules/payroll-catalog.js) dùng jqxGrid, JqxCommon, EmployeeLookup, TreeDropdown, FormCommon, CrudUI và CrudCommon. [history_filters.php](../../templates/element/PayrollCatalogs/history_filters.php) bổ sung bộ lọc loại và trạng thái.
- [EmployeeAllowanceTable](../../src/Model/Table/EmployeeAllowanceTable.php) dùng chung với [SalaryHistoryTable](../../src/Model/Table/SalaryHistoryTable.php) và [PayrollCatalogTable](../../src/Model/Table/PayrollCatalogTable.php). [PayrollSetupActionsTrait](../../src/Controller/PayrollSetupActionsTrait.php) xử lý cảnh báo trùng. [AttendanceConfigurationRules](../../src/Service/AttendanceConfigurationRules.php) bổ sung tham số cột kết thúc tùy chọn cho bộ lọc ngày. Lời gọi chỉ có một cột ngày giữ hành vi cũ.
- [UsualAllowancesTable](../../src/Model/Table/UsualAllowancesTable.php), [UnusualAllowancesTable](../../src/Model/Table/UnusualAllowancesTable.php) và [CurrenciesTable](../../src/Model/Table/CurrenciesTable.php) kiểm tra tham chiếu của phụ cấp nhân viên. [Menu](../../config/menu.php), [route](../../config/routes.php), [API](../../config/api.php) đăng ký hai module.
- [PayrollAllowanceResolver](../../src/Service/Payroll/PayrollAllowanceResolver.php) là service nội bộ. [PayrollSetupTest](../../tests/TestCase/Controller/PayrollSetupTest.php) bổ sung năm test Phase 02.

## Quyền và phạm vi

[SQL đăng ký 12 mã quyền](../../data/payroll_employee_allowance_permissions.sql) thêm mã thiếu, không gán vai trò hay người dùng. Chờ duyệt môi trường trước khi chạy.

| Thao tác | Thường xuyên | Bất thường |
| --- | --- | --- |
| Xem, tra cứu, bộ lọc | employee_usual_allowances.view | employee_unusual_allowances.view |
| Thêm | employee_usual_allowances.create | employee_unusual_allowances.create |
| Sửa | employee_usual_allowances.edit | employee_unusual_allowances.edit |
| Xóa mềm | employee_usual_allowances.delete | employee_unusual_allowances.delete |
| Xuất Excel | employee_usual_allowances.export | employee_unusual_allowances.export |
| Toàn công ty | employee_usual_allowances.scope_all | employee_unusual_allowances.scope_all |

Cả hai dùng `get-list`, `view/{id}`, `get-options`, `employee-lookup`, `add`, `edit/{id}`, `delete/{id}`, `export` theo Phase 01. Quyền thêm dùng hậu tố `.create`. Xuất cần cả `.view` và `.export`. API tra cứu nhân viên chỉ trả thông tin nhận diện.

Backend kiểm tra quyền từng thao tác. Theo mặc định, bộ phận hiện tại của nhân viên gắn với tài khoản và các đơn vị con xác định phạm vi. Quyền `.scope_all` mở rộng phạm vi theo từng màn hình. Truy cập thiếu quyền trả 403. Xem, sửa hoặc xóa ID ngoài phạm vi trả 404. Excel dùng bộ lọc và phạm vi của grid, tối đa 5.000 dòng, giữ tiền dạng chuỗi chính xác.

## Hướng dẫn cấu hình và kiểm tra

1. Trong danh mục lương, chuẩn bị loại thường xuyên mã `PC_TRACH_NHIEM` và loại bất thường mã `THUONG_DOT_XUAT`. Dùng nhân viên và tiền tệ đang hoạt động. Hai mã chỉ là ví dụ.
2. **Phụ cấp thường xuyên** — Thêm 1.000.000 từ 01/01/2027, để trống ngày kết thúc. Để đổi mức từ 15/01, sửa dòng cũ và xác nhận ngày kết thúc 14/01. Sau đó thêm dòng mới 1.500.000 từ 15/01 với ngày kết thúc để trống. Hai lần lưu độc lập. Kiểm tra cả hai dòng sau khi lưu. Nếu thêm trước khi kết thúc dòng cũ, backend trả 409.
3. Lọc từ 14/01 đến 15/01 để thấy cả hai dòng. Ngày 14/01 vẫn hưởng mức cũ, ngày 15/01 áp dụng mức mới. Có thể thêm loại khác cùng thời gian. Trạng thái Chưa hiệu lực, Đang hiệu lực, Hết hiệu lực được tính theo ngày hiện tại của ứng dụng. Ngày kết thúc được tính trong khoảng hiệu lực.
4. **Phụ cấp bất thường** — Thêm 500.000 ngày 10/01 và 700.000 ngày 20/01. Điền cùng ngày bắt đầu và kết thúc cho từng khoản một ngày. Có thể thêm một khoản độc lập từ 08/01 đến 12/01. Khi lọc ngày 10/01, grid trả hai khoản giao ngày đó.
5. Cảnh báo trùng xét nhân viên, loại, hai ngày, giá trị, tiền tệ và ghi chú sau chuẩn hóa. API trả 409 `DUPLICATE_ALLOWANCE` trước khi ghi. Chọn Hủy để giữ nguyên dữ liệu hoặc Lưu thêm để gửi lại với `confirm_duplicate: true`. Xác nhận chỉ áp dụng cho thao tác đang gửi.

Cả hai yêu cầu loại, nhân viên, tiền tệ, ngày bắt đầu và số tiền. Bất thường bắt buộc ngày kết thúc. Số tiền không âm, cho phép 0, tối đa 16 chữ số nguyên và 4 chữ số lẻ. Giao diện dùng dấu phẩy phân nhóm nghìn và dấu chấm thập phân. Số tiền NULL bị từ chối. Giữ audit theo ID tài khoản và xóa mềm. Áp dụng bảo vệ tạm thời của Phase 01 khi có bảng lương active từ tháng bắt đầu trở đi. Quy tắc này có thể chặn cả kỳ chưa chốt hoặc nằm sau ngày kết thúc.

## Truy xuất và tương thích legacy

[D07_PayrollService.cs](legacy/D07_PayrollService.cs#L580) lấy khoản bất thường giao kỳ và chỉ chọn một dòng thường xuyên mới nhất ở đầu kỳ. [Tên phần tử](legacy/D07_PayrollService.cs#L1573) ghép tiền tố với mã loại. Hai nguồn [phân tích sản phẩm](legacy/D07_ProductAnalysisService.cs) và [nhóm sản phẩm](legacy/D07_ProductGroupService.cs) xử lý nghiệp vụ sản phẩm riêng.

Sau khi caller xác thực quyền nhân viên, gọi resolver với ID và ngày ISO `YYYY-MM-DD` hoặc DateTimeInterface.

- `resolveUsualAllowances($employeeId, $date)` trả tất cả loại đang hiệu lực trong ngày.
- `resolveUsualAllowancePeriods($employeeId, $from, $to)` trả từng dòng giao kỳ, gồm cả dòng bắt đầu trước kỳ hoặc đổi giữa kỳ.
- `resolveUnusualAllowances($employeeId, $from, $to)` giữ từng khoản, kể cả chồng lấn. Khoảng giao tính cả hai đầu. Không có dữ liệu trả mảng rỗng.
- Mỗi dòng có khoảng gốc `date_start`, `date_end`, phần giao `from`, `to`, tiền dạng chuỗi, loại, mã tiền tệ và `element` theo mẫu `UsualAllowance_PC_TRACH_NHIEM` hoặc `UnusualAllowance_THUONG_DOT_XUAT`. Mã lấy động từ danh mục. Hàng đã xóa mềm bị loại. Dữ liệu thiếu danh mục, mã, tiền tệ, tiền hoặc ngày hợp lệ trong kết quả phát sinh lỗi rõ ràng theo ID bản ghi.

Cấu hình `formula`, `formula_pit`, `method_payroll_type`, `is_charge_pit`, `is_add_to_hourly_rate` giữ nguyên trong danh mục. Chín vị trí phụ cấp của `basic_salaries` là nguồn độc lập. Phase 02 chỉ truy xuất dữ liệu, chưa phân bổ, cộng tiền, tính thuế hay thực thi công thức.

## Kiểm thử và nghiệm thu

- PHPUnit `php vendor/bin/phpunit --do-not-cache-result` trên các fixture độc lập. Toàn bộ 512 test, 6.775 assertion, gồm hồi quy Phase 01, nhân sự và chấm công. PayrollSetupTest có 14 test, 273 assertion.
- Chrome headless với Axios giả lập đạt 2/2 màn hình. Kiểm tra jqxGrid, phân trang, sắp xếp, tìm kiếm, bộ lọc, modal, tiền, lưu, xóa, xuất và hai lựa chọn khi cảnh báo trùng.
- Kiểm tra XLSX thực từ API qua PhpSpreadsheet. Đối chiếu trạng thái, khoảng ngày, quyền, phạm vi, số dòng và kiểu ô tiền. PHP lint 28 file, JS syntax 3 file, PHPCS các file PHP mới đạt. SQL quyền chạy hai lượt trên SQLite bộ nhớ với NOW giả lập, mỗi lượt đủ 12 mã.

## Các điểm cần chốt trước Phase 03

- Nghiệm thu ghi trên bản sao MySQL được duyệt, kiểm tra đồng thời, độ chính xác DECIMAL, quyền theo bộ phận và quy tắc khi chuyển đơn vị.
- Xác nhận nghiệp vụ khoản âm, tiền tệ bắt buộc, nhiều mức thường xuyên cùng loại đồng thời, quyền xác nhận khoản trùng và quy tắc sửa khi có bảng lương hoặc kỳ đã chốt.
- Chốt cách chọn nguồn phụ cấp trên mức lương cơ bản và theo nhân viên, cách phân bổ giữa tháng và quy tắc tỷ giá trước khi thiết kế công thức. Import Excel chờ cơ chế phù hợp và quy trình kiểm tra từng dòng.
