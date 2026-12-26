# Payroll Phase 01 — Thiết lập lương nhân viên

Ngày 26/12/2026 · Nền `c328212` · **IMPLEMENTED / UAT_PENDING**. Đây là bước thiết lập lương nhân viên sau [Phase 00](phase-00.md) và [chín danh mục đã có](../requirements/payroll-catalogs.md).

Người dùng xác nhận đã hoàn tất Phase 00 bằng Navicat. Đối chiếu metadata chỉ đọc trên `hrm` local, MariaDB 10.4.27, xác nhận 17 bảng, 426 cột, 66 index, 19 cột tiền DECIMAL(20,4) nullable và hai index riêng trên `work_histories`. Cấu hình ứng dụng sau đó trỏ tới `hrm_test` ngoài local. Môi trường này chưa được truy cập. Phase 01 dùng schema sẵn có.

## Màn hình và mã nguồn

| Màn hình | Route | Controller, Table và Policy theo module | Entity | JS trong `webroot/js/modules` | Bảng và tiền tố quyền |
| --- | --- | --- | --- | --- | --- |
| Nhóm lương | `/payroll-groups` | PayrollGroups | PayrollGroup | payroll-groups.js | payroll_groups |
| Phương thức lương nhân viên | `/sal-grades` | SalGrades | SalGrade | sal-grades.js | sal_grades |
| Lương cơ bản | `/basic-salaries` | BasicSalaries | BasicSalary | basic-salaries.js | basic_salaries |
| Lương bảo hiểm | `/insurance-salaries` | InsuranceSalaries | InsuranceSalary | insurance-salaries.js | insurance_salaries |

Mỗi module có `src/Controller/<Module>Controller.php`, `src/Model/Table/<Module>Table.php`, `src/Model/Entity/<Entity>.php`, `src/Policy/<Module>TablePolicy.php`, `templates/<Module>/index.php` và `templates/element/<Module>/form.php`. Ba màn hình nhân viên có thêm `filters.php`.

- [Menu](../../config/menu.php), [route](../../config/routes.php) và [API](../../config/api.php) đăng ký bốn màn hình. Nhóm lương nằm trong Danh mục lương. Ba lịch sử nằm trong Thiết lập lương nhân viên.
- [PayrollSetupActionsTrait](../../src/Controller/PayrollSetupActionsTrait.php) và [SalaryHistoryActionsTrait](../../src/Controller/SalaryHistoryActionsTrait.php) dùng Policy, AppController và ExcelResponseService. [PayrollCatalogTable](../../src/Model/Table/PayrollCatalogTable.php) và [SalaryHistoryTable](../../src/Model/Table/SalaryHistoryTable.php) dùng transaction, khóa ghi danh mục theo database, kiểm tra trùng và tham chiếu. SalGradeTypesTable và CurrenciesTable kiểm tra thêm liên kết từ lịch sử lương.
- [Trang chung](../../templates/element/PayrollCatalogs/page.php), [bộ lọc](../../templates/element/PayrollCatalogs/history_filters.php) và [payroll-catalog.js](../../webroot/js/modules/payroll-catalog.js) dùng jqxGrid, GridCommon, JqxCommon, EmployeeLookup, TreeDropdownSingle, FormCommon và CrudUI. Phân trang 50 dòng, sắp xếp trên server. Nhóm lương tìm theo mã/tên. Lịch sử lọc theo bộ phận, nhân viên, khoảng ngày và phương thức nếu có.
- [Lịch sử công tác](../../templates/element/WorkHistories/form.php) dùng hai dropdown hiện có với nhãn Nhóm lương và Mẫu bảng lương. Hai ID `payroll_group_id`, `payroll_table_id` cho phép NULL. Chọn mới từ danh mục đang hoạt động. Luồng lưu lịch sử hiện có xử lý cả hai trường.

## Quyền và phạm vi

[SQL đăng ký 23 mã quyền](../../data/payroll_employee_setup_permissions.sql) là file SQL duy nhất của đợt này. Quản trị viên kiểm tra database đích và duyệt đăng ký mã trước khi gán quyền theo vai trò. Script chỉ thêm mã thiếu, chưa chạy trên database ứng dụng. Phase 01 không có migration.

| Tiền tố | Xem, thêm, sửa, xóa, xuất | Phạm vi toàn công ty |
| --- | --- | --- |
| payroll_groups | .view, .create, .edit, .delete, .export | Danh mục dùng chung |
| sal_grades | .view, .create, .edit, .delete, .export | sal_grades.scope_all |
| basic_salaries | .view, .create, .edit, .delete, .export | basic_salaries.scope_all |
| insurance_salaries | .view, .create, .edit, .delete, .export | insurance_salaries.scope_all |

- Mỗi quyền đầy đủ ghép tiền tố và hậu tố, ví dụ `basic_salaries.create`. Route tương ứng gồm `GET get-list`, `GET view/{id}`, `POST add`, `PUT edit/{id}`, `DELETE delete/{id}` và `GET export`. Ba lịch sử có thêm `GET get-options` và `GET employee-lookup` dùng quyền xem. Tra cứu nhân viên chỉ trả ID, mã, tên và parent_id theo hợp đồng OptionService.
- **Quy tắc phạm vi cần HR duyệt khi UAT.** Tài khoản thường được giới hạn theo bộ phận hiện tại của nhân viên liên kết qua `users.employee_id` và các đơn vị con. Phạm vi theo từng màn hình áp dụng cả khi truy cập trực tiếp API. Thiếu liên kết hoặc đơn vị hợp lệ trả 403, ID ngoài phạm vi trả 404. Quyền `.scope_all` mở rộng phạm vi cho đúng module và vẫn cần quyền hành động. Quản trị viên theo PermissionService hiện có.
- Xuất cần cả `.view` và `.export`. Excel áp dụng cùng bộ lọc, thứ tự, phạm vi và các trường của grid. Giới hạn 5.000 dòng mỗi lần. Nội dung ô được ghi dạng chuỗi để giữ đủ chữ số và tránh thực thi công thức từ ghi chú.

## Cấu hình mẫu và đối soát

1. Dùng nhân viên test đang hoạt động trong phạm vi tài khoản. Chuẩn bị hai phương thức A, B và tiền tệ đang hoạt động. Tạo nhóm lương với mã riêng, tên và ghi chú. Nếu cần, chọn nhóm và mẫu bảng lương tại lịch sử công tác. Cả hai đều tùy chọn.
2. Ở Phương thức lương nhân viên, thêm A từ 01/01/2027 và B từ 01/03/2027. Mỗi lần thay đổi dùng **Thêm** để tạo dòng mới. Sửa dùng cho việc đính chính dòng đã chọn. Nhân viên được khóa khi sửa.
3. Ở Lương cơ bản, thêm ba dòng cho cùng nhân viên. Nhập `15,000,000` từ 01/01/2027, `18,000,000` từ 15/01/2027 và `20,000,000` từ 25/01/2027. Chọn tiền tệ và nhập hệ số nếu đã có cấu hình. Mở phần Phụ cấp bổ sung để nhập riêng từng cặp `allowance_value1…9` và `allowance_currency_id1…9`.
4. Ở Lương bảo hiểm, thêm `8,000,000` từ 01/02/2027. `insurance_rate` giữ giá trị gốc, nhãn Hệ số/tỷ lệ. Nguồn [V1](legacy/D07_PayrollService.cs#L1409) đọc giá trị số nhưng chưa xác định đơn vị. Để trống nếu chưa có quy ước. Tiền tệ tùy chọn.
5. Lọc theo nhân viên và tháng 01/2027, sắp xếp ngày hiệu lực tăng dần. Lương cơ bản phải có đủ ba dòng. Mở chi tiết để xem chín vị trí phụ cấp. So sánh kết quả Excel với grid và kiểm tra lịch sử theo bảng dưới.

| Ngày truy xuất | Phương thức | Lương cơ bản | Lương bảo hiểm |
| --- | --- | --- | --- |
| 31/12/2026 | NULL | NULL | NULL |
| 14/01/2027 | A | 15.000.000 | NULL |
| 15/01/2027 | A | 18.000.000 | NULL |
| 25/01/2027 | A | 20.000.000 | NULL |
| 15/02/2027 | A | 20.000.000 | 8.000.000 |
| 15/03/2027 | B | 20.000.000 | 8.000.000 |

[PayrollSalaryResolver](../../src/Service/Payroll/PayrollSalaryResolver.php) dùng nội bộ sau khi caller xác thực quyền và phạm vi nhân viên. `resolveSalGrade`, `resolveBasicSalary`, `resolveInsuranceSalary` nhận ID nhân viên và ngày ISO hoặc DateTimeInterface. Chọn bản ghi active mới nhất đến cuối ngày, theo `date_effective DESC, id DESC`. Thiếu cấu hình trả NULL. `resolveSalaryPeriods` nhận thêm ngày cuối kỳ và trả các khoảng bao gồm cả hai đầu với `from`, `to`, `sal_grade`, `basic_salary`, `insurance_salary`. Mỗi ngày thay đổi của bất kỳ nguồn nào mở một khoảng mới.

Trong ví dụ, `resolveSalaryPeriods($employeeId, '2027-01-10', '2027-01-31')` trả 10–14, 15–24 và 25–31/01. Khoảng đầu dùng mức từ 01/01. Các thay đổi cùng ngày được gộp vào một mốc. Dữ liệu lịch sử không có nguồn tương ứng giữ NULL.

## Kiểm tra nghiệp vụ

- Mã và tên nhóm bắt buộc. Kiểm trùng mã sau trim với cờ xóa 0 hoặc NULL. Chặn xóa nhóm có tham chiếu đang hoạt động từ lịch sử công tác, công thức, nhân viên, chức danh hoặc vị trí. Nhóm dùng tên tài khoản để audit, lịch sử lương dùng ID người dùng.
- Mỗi lịch sử yêu cầu nhân viên và ngày hiệu lực hợp lệ, cho phép ngày tương lai. Mỗi nhân viên chỉ có một dòng active mỗi ngày trong từng bảng. Tạo mới ghi đầu ngày. Xóa mềm và loại bản ghi đã xóa khỏi danh sách, Excel và resolver.
- Tiền lương bắt buộc, không âm. Số tiền là chuỗi thập phân tối đa 16 chữ số nguyên và 4 chữ số lẻ. Dấu phẩy phân nhóm nghìn, dấu chấm tách phần lẻ. Backend loại dấu phân nhóm hợp lệ trước khi lưu. Hệ số và tỷ lệ tùy chọn, tối đa 14 chữ số nguyên và 6 chữ số lẻ. Giá trị chưa cấu hình giữ NULL. Chín vị trí phụ cấp lưu riêng theo lương cơ bản.
- Khi chưa có quy tắc chốt kỳ, hệ thống chặn sửa/xóa nếu nhân viên có bản ghi `payrolls` active từ tháng hiệu lực trở đi. Khi đổi ngày, lấy tháng sớm hơn giữa ngày cũ và ngày mới. Đây là quy tắc bảo vệ tạm thời, có thể chặn cả kỳ chưa chốt.

## Kết quả kiểm thử

| Kiểm tra | Kết quả |
| --- | --- |
| [PayrollSetupTest](../../tests/TestCase/Controller/PayrollSetupTest.php) và [WorkHistoriesTest](../../tests/TestCase/Controller/WorkHistoriesTest.php) | SQLite độc lập, 18 test, 259 assertion. CRUD, audit, trùng, tham chiếu, hiệu lực, nhiều mốc, số tiền, NULL, xóa mềm, quyền trực tiếp, phạm vi, Excel và lịch sử công tác. |
| Toàn bộ PHPUnit | `php vendor/bin/phpunit --do-not-cache-result` đạt 507 test, 6.646 assertion, gồm hồi quy nhân sự, chấm công và danh mục lương. |
| Chrome headless | 4/4 trang với template, jqxGrid và Axios giả lập. Kiểm tra phân trang, sắp xếp, tìm kiếm, bộ lọc, modal, định dạng tiền, CRUD và yêu cầu tải Excel. |
| SQL và cú pháp | SQL quyền chạy hai lần trên SQLite bộ nhớ với NOW mô phỏng, mỗi lần đủ 23 mã. PHP lint 43 file, JS syntax 5 file đạt. |

## Điều kiện trước Phase 02

- Nghiệm thu trên bản sao MySQL được duyệt với tài khoản HR theo bộ phận, quyền toàn công ty và quyền xuất riêng. Kiểm tra ghi đồng thời, phân quyền sau chuyển bộ phận và độ chính xác DECIMAL trên driver thực.
- Chốt ý nghĩa `insurance_rate`, nguồn lương ưu tiên, ngày cắt kỳ và quy tắc khóa kỳ. Xác nhận xử lý thêm mới hồi tố, điều chỉnh sau chốt và bảo vệ lịch sử đã dùng trong kết quả lương.
- Chưa có cơ chế import dùng chung phù hợp với lịch sử lương. Để triển khai riêng sau khi chốt mẫu, kiểm tra mã nhân viên, ngày, tiền, tiền tệ, phạm vi, trùng lặp và lỗi từng dòng.
- Phạm vi Phase 01 kết thúc ở dữ liệu thiết lập và truy xuất hiệu lực. Công thức, tính lương, bảo hiểm, thuế, phụ cấp theo nhân viên, sản phẩm, thưởng, báo cáo, phiếu lương và chốt kỳ cần đặc tả riêng.
