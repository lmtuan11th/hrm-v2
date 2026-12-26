# Payroll Phase 03 — Bộ phần tử và công thức lương động

Ngày 26/12/2026 · Nền `3bd666c` · **IMPLEMENTED / UAT_PENDING**. Kế tiếp [Phase 00](phase-00.md), [Phase 01](phase-01.md) và [Phase 02](phase-02.md). Phạm vi gồm cấu hình, kiểm tra, chạy thử bằng dữ liệu mẫu và xuất danh sách cấu hình.

## Môi trường và schema

Đối chiếu [DDL](HRM_V2_Payroll_Business.sql#L188) với metadata đã lưu của MariaDB local ở Phase 00. `payroll_formulas` có 23 cột, 3 index, mã dài 32, tên dài 500, biểu thức và ghi chú dài 1.000 ký tự. `formula_type` và `statistic_type` là VARCHAR(32). Các cột cấu hình ngoại trừ cờ xóa cho phép NULL ở database. Backend yêu cầu thông tin tối thiểu khi tạo.

Datasource hiện trỏ tới `hrm_test` ngoài local. Chưa truy cập môi trường này. Phase 03 sử dụng bảng hiện có và không cần migration. Môi trường PHP 8.2 có BCMath. Cần bật `ext-bcmath` trên PHP CLI và web khi nghiệm thu. Không thêm thư viện mới.

## Màn hình, API và quyền

**Tiền lương → Cấu hình tính lương → Công thức lương** tại `/payroll-formulas`. jqxGrid dùng sắp xếp mặc định theo thứ tự tính, phân trang 50 dòng, lọc mã, tên, nhóm, kiểu, dùng chung, lưu kết quả và thưởng. Tìm nhanh theo mã hoặc tên. Xem đầy đủ công thức qua tooltip hoặc modal.

| HTTP | Đường dẫn sau /payroll-formulas | Quyền |
| --- | --- | --- |
| GET | trang, get-list, view/{id}, get-options | payroll_formulas.view |
| GET | get-formula-metadata | payroll_formulas.view |
| POST | validate-formula | payroll_formulas.view |
| POST | add | payroll_formulas.create |
| PUT | edit/{id} | payroll_formulas.edit |
| DELETE | delete/{id} | payroll_formulas.delete |
| POST | test-formula, test-set | payroll_formulas.view và payroll_formulas.test |
| GET | export | payroll_formulas.view và payroll_formulas.export |

[SQL quyền](../../data/payroll_formula_permissions.sql) đăng ký sáu mã còn thiếu, chưa chạy trên database ứng dụng. Quản trị viên gán quyền sau khi duyệt. Excel chỉ chứa cấu hình theo bộ lọc, tối đa 5.000 dòng. Biểu thức được ghi dạng văn bản.

## Cấu hình và chạy thử

1. Chọn **Thêm**, điền mã, tên, kiểu và thứ tự. Mã dùng chữ ASCII, chữ số hoặc gạch dưới, bắt đầu bằng chữ hoặc gạch dưới. Dùng chung chọn Có và để nhóm trống. Công thức riêng chọn Không và một nhóm đang hoạt động.
2. Trong **Nội dung công thức**, mở trợ giúp, tìm mã hoặc tên, chọn nhóm và nhấn mã để chèn tại con trỏ. Mốc lương cho phép xem thêm biến theo chỉ số. Các ví dụ là dữ liệu hướng dẫn. Khi dùng biến theo danh mục, chọn đúng mã đang hoạt động.
3. Chọn **Kiểm tra công thức**. Backend trả kiểu, biến và phụ thuộc từng bước. Khi thử biểu thức mới chưa đặt tên hoặc thứ tự, hệ thống dùng mã tạm và thứ tự cuối riêng cho lần thử. Lưu chính thức yêu cầu đủ thông tin.
4. Chọn **Chạy thử**, nhập giá trị mẫu rồi nhấn **Tính thử**. Với `ROUND(BasicSalaryNew / StdWorkDay * PaidWorkDay, 0)` và các giá trị `15000000`, `27`, `20`, kết quả Number là `11111111`. Ví dụ xử lý công chuẩn bằng 0 dùng `IF(StdWorkDay > 0, ROUND(BasicSalaryNew / StdWorkDay * PaidWorkDay, 0), 0)`.
5. Để thử bộ công thức, chọn **Chạy thử bộ công thức** ở trang danh sách, chọn nhóm, kiểm tra bộ công thức và điền các đầu vào được yêu cầu. Kết quả từng bước gồm thứ tự, mã, biểu thức, giá trị đầu vào, kết quả, kiểu và trạng thái. Một bước lỗi trả NULL và thông báo theo mã. Bước phụ thuộc bị dừng, bước độc lập vẫn chạy.
6. Trường `is_save_payroll` đánh dấu phần tử có thể được tham chiếu từ kỳ trước. Khi bật `is_get_back`, nhập số tháng lùi dương và một mã đã bật lưu, ví dụ `[LUONG_CONG]`. Kiểu phải trùng mã nguồn. Giá trị thử nhập riêng theo khóa `previous:1:LUONG_CONG`. Mã giữ nguyên dấu gạch dưới. Tham chiếu kỳ trước không tạo cạnh phụ thuộc trong kỳ hiện tại.
7. Cờ thưởng, hiển thị, in đậm, thứ tự phiếu, chỉ số tab và kiểu thống kê được lưu theo schema. Kiểu thống kê giữ chuỗi gốc. Các trường hiển thị phụ thuộc cờ hiển thị. Trường số tháng lùi phụ thuộc cờ lấy kỳ trước.

### Ví dụ liên kết

| Thứ tự | Mã | Biểu thức | Phạm vi |
| --- | --- | --- | --- |
| 10 | LUONG_CB | `[BasicSalaryNew]` | Chung |
| 20 | CONG_CHUAN | `[StdWorkDay]` | Chung |
| 30 | CONG_HL | `[PaidWorkDay]` | Chung |
| 40 | LUONG_CONG | `IF(CONG_CHUAN > 0, ROUND(LUONG_CB / CONG_CHUAN * CONG_HL, 0), 0)` | Chung |
| 50 | PC_DT | `[UsualAllowance_DT]` | Nhóm A, nếu có mã DT |
| 60 | TONG_THU_NHAP | `[LUONG_CONG] + [PC_DT]` | Nhóm A |

Ví dụ điều kiện kết hợp `IF(PaidWorkDay >= StdWorkDay AND LateEarlyCount == 0, 1000000, 0)`. Các giá trị minh họa do người dùng quyết định. Hệ thống không tạo sẵn danh mục hay dòng công thức mẫu.

### Hợp đồng chạy thử

- Metadata nhận `payroll_group_id` tùy chọn và `index` từ 1 đến 2147483647. Công thức đã cấu hình hiển thị theo phạm vi áp dụng.
- Kiểm tra một công thức gửi `{draft: {...}}` với các trường cấu hình, kèm `draft.id` khi sửa. Kiểm tra bộ gửi `{payroll_group_id: 1}`. Kết quả gồm `steps` và `inputs`.
- Chạy thử gửi thêm `values` dạng map theo tên biến. Số truyền dạng chuỗi thập phân, Boolean dạng true/false, ngày dạng YYYY-MM-DD, Text dạng chuỗi. Không nhận giá trị dư. Một công thức chỉ chạy cùng các bước tiên quyết của nó. Mỗi lần tạo context riêng.
- Lỗi cấu hình trả 422 hoặc 409 khi thay đổi làm hỏng cấu hình. Lỗi từng bước được trả trong danh sách kết quả với `status=error`. Quyền thiếu trả 403.

## Engine và độ chính xác

- Parser dùng token và cây biểu thức có kiểu, tối đa 1.000 ký tự, 512 token và độ sâu 32. Tên biến phân biệt hoa thường, chấp nhận `[A]` hoặc `A`. Tên hàm, từ khóa không phân biệt hoa thường. Chuỗi dùng nháy đơn hoặc kép, lặp dấu nháy để biểu diễn dấu nháy trong chuỗi.
- Thứ tự ưu tiên từ cao đến thấp gồm ngoặc và hàm, dấu một ngôi và NOT, nhân/chia, cộng/trừ, so sánh, AND, OR. So sánh sử dụng `==`, `!=`, `>`, `>=`, `<`, `<=`. Hai vế phải cùng kiểu. Boolean chỉ so sánh bằng hoặc khác. Ngày so sánh theo ISO, chuỗi theo thứ tự byte. `=` đơn không được hỗ trợ.
- `IF(điều kiện, đúng, sai)` yêu cầu Boolean và hai nhánh cùng kiểu. IF, AND, OR đánh giá ngắn mạch. Kiểm tra cú pháp, biến và kiểu trên toàn bộ cây. `MIN`, `MAX` nhận 2–32 số. `ROUND(số, chữ_số_lẻ)` nhận 0–24 chữ số lẻ, mặc định 0. `ABS`, `CEIL`, `FLOOR` nhận một số.
- BCMath dùng độ chính xác trung gian 24 chữ số lẻ, cắt về 0 khi vượt scale. Giới hạn phần nguyên 16 chữ số. Kết quả Number của từng bước làm tròn đến 4 chữ số lẻ theo quy tắc nửa ra xa 0, sau đó chuyển cho bước sau. `ROUND` dùng cùng quy tắc, kể cả số âm. Số âm hợp lệ. Tràn, chia cho 0, NULL, chuỗi sai định dạng và JSON float báo lỗi. Không có phép tính tiền ở frontend.
- Mỗi nhóm gồm công thức dùng chung và công thức riêng active. Mã phải duy nhất không phân biệt hoa thường trong bộ cuối. Từ khóa, hàm, mã biến và họ biến động được bảo lưu. Phụ thuộc cùng kỳ phải có thứ tự nhỏ hơn. Hai bước độc lập cùng thứ tự chạy theo mã. Vòng lặp được báo theo đường đi. Thêm, sửa, đổi mã, đổi nhóm, xóa mềm đều kiểm tra lại cấu hình trong khóa ghi danh mục lương. Chặn xóa nếu còn tham chiếu từ `payslip_visibilities`.

## Đối chiếu với .NET

[CalculatePayroll](legacy/D07_PayrollService.cs#L76) lọc theo nhóm và `IsAllPayrollGroup`, sắp xếp `OrderNo`, dùng [CreateDefaultElements](legacy/D07_PayrollService.cs#L3111) và [UpdateElement](legacy/D07_PayrollService.cs#L3389). [V1](legacy/D07_PayrollService.cs#L2981) bỏ dấu ngoặc vuông, chạy RedCalcEngine, đưa kết quả vào biến tiếp theo và lưu theo `IsSavePayroll`. [GetBack](legacy/D07_PayrollService.cs#L2002) lấy từ các vị trí header và cắt mã tại dấu gạch dưới. V2 phân tích từng token, giữ mã đầy đủ, yêu cầu dữ liệu mẫu và báo thiếu thay vì gán 0.

V1 chỉ xác nhận literal `Number` qua `FormulaType.Number.ToString()`. `Text`, `Date`, `Boolean` là quy ước V2 cho cấu hình mới. Chưa có enum đầy đủ hoặc bộ công thức thật để đối chiếu RedCalcEngine. [Phân tích sản phẩm](legacy/D07_ProductAnalysisService.cs#L373) và [nhóm sản phẩm](legacy/D07_ProductGroupService.cs#L541) có context và công thức riêng, để xử lý ở phase tương ứng.

## Danh mục phần tử

[Registry](../../src/Service/Payroll/PayrollFormulaRegistry.php) cung cấp mã, nhãn, nhóm, kiểu, đơn vị, nguồn, mô tả, ví dụ và trạng thái. Có nguồn V2 nghĩa là đã xác định trường hoặc dịch vụ tham chiếu. Mẫu chỉ dùng thử. Phase sau cần nghiệp vụ bổ sung. Mọi giá trị đều được nhập thử, chưa ánh xạ dữ liệu thực. Danh sách dưới đây lấy từ registry không kết nối database, gồm 119 mục hiển thị ở mốc mặc định, trong đó 58 có nguồn, 41 mẫu và 20 thuộc phase sau.

`PaidWorkDay` là công hưởng lương cuối cùng từ bảng công. `DutyAdjustmentDays` dùng đối soát nếu đã cộng trực. `AllowanceValue1…9` là vị trí trên lương cơ bản. Phụ cấp theo loại là nguồn riêng. Các mốc đánh số từ 1, không giới hạn hai mức. Việc ghép mốc công và mức lương chờ Phase 04.

### Các họ sinh theo danh mục active

| Mã | Ý nghĩa và đơn vị | Nguồn | Trạng thái |
| --- | --- | --- | --- |
| `LeaveHours_CODE` | Giờ nghỉ theo loại | leave_types, attendances.leave_hours1…6 | Có nguồn V2 |
| `LeaveCount_CODE` | Số lượt nghỉ | leave_types, quy tắc đếm V1 | Mẫu |
| `OvertimeHours_CODE` | Giờ tăng ca theo loại trên header | overtime_types, attendances.overtime_hours1…8 | Có nguồn V2 |
| `OvertimeHoursItem_CODE` | Giờ tăng ca trên chi tiết | attendance_items.overtime_hours1…4 | Có nguồn V2 |
| `CountShiftType_CODE_8` | Số ca đủ ngưỡng giờ, 8 là ví dụ | shifts, V1 WorkPaidHours | Mẫu |
| `UsualAllowance_CODE` | Tiền phụ cấp thường xuyên | usual_allowances, PayrollAllowanceResolver | Có nguồn V2 |
| `UnusualAllowance_CODE` | Tiền phụ cấp bất thường | unusual_allowances, PayrollAllowanceResolver | Có nguồn V2 |
| `ProductGroupType_CODE`, `ProductGroup2Type_CODE`, `ProductGroupPublicType_CODE`, `TotalAmoutSalaryTransfer_CODE` | Tiền theo nhóm sản phẩm | product_group_types | Phase sau |
| `CountProduct_CODE` | Số sản phẩm | products | Phase sau |

Các họ trên có kiểu Number. CODE lấy từ bản ghi active, chấp nhận chữ ASCII, số, gạch dưới. Mã lỗi hoặc trùng được cảnh báo và loại khỏi danh sách. Giờ trên header và chi tiết là hai nguồn đối chiếu, không cộng hai lần hoặc tự áp hệ số. Chưa có mã tỷ giá được xác nhận để tạo `ExchangeRate_CODE` từ currencies.

### Phần tử legacy cần xác minh

- Các ngưỡng `WorkPaidNormalShiftGreater`, `WorkPaidNightShiftGreater`, `WorkPaidSunGreater`, `OTNormalNightGreater`, `OTWeekendNightGreater`, `OTHolidayNightGreater`, `OTWeekendNightSunGreater` phụ thuộc chuỗi tham số của V1. Cần chốt ngưỡng, loại ca, đơn vị và cách đếm.
- `AttPointDutyNormal`, `AttPointDutyWeekend`, `AttCountPointDuty` là chỉ tiêu điểm legacy. V2 dùng số ngày, lượt và điều chỉnh trực theo DutySnapshot. Cần đối chiếu trước khi dùng điểm.
- `DisciplineCount`, `CountLineManage`, `IsWalkedOff`, `SocicalInsNoJoin`, `EmpLevelBonusRate`, `LaborFormBonusRate`, `JobTitleBonusRate`, `EfficiencyRateRequest`, `CompetBudgetOrg` cần xác minh nguồn và enum. Các chỉ tiêu GSD, lỗi chất lượng, số nhân viên, số giờ và nghỉ việc theo tuyến quản lý cần thiết kế ở phase sản phẩm. Tên `AppConstants.Leave` và `AppConstants.Overtime` theo chỉ số chưa xác nhận literal.
- Các mã trên chưa được ánh xạ thành giá trị giả. Đối chiếu đầy đủ cần dữ liệu cấu hình thật đã ẩn danh.

## Mã nguồn và kiểm thử

- [PayrollFormulaRegistry](../../src/Service/Payroll/PayrollFormulaRegistry.php), [PayrollFormulaEngine](../../src/Service/Payroll/PayrollFormulaEngine.php), [PayrollFormulaParser](../../src/Service/Payroll/PayrollFormulaParser.php), [PayrollDecimal](../../src/Service/Payroll/PayrollDecimal.php), [PayrollFormulaValidator](../../src/Service/Payroll/PayrollFormulaValidator.php), [PayrollFormulaService](../../src/Service/Payroll/PayrollFormulaService.php).
- [Controller](../../src/Controller/PayrollFormulasController.php), [Table](../../src/Model/Table/PayrollFormulasTable.php), [Entity](../../src/Model/Entity/PayrollFormula.php), [Policy](../../src/Policy/PayrollFormulasTablePolicy.php), [index](../../templates/PayrollFormulas/index.php), [form](../../templates/element/PayrollFormulas/form.php), [filters](../../templates/element/PayrollFormulas/filters.php), [trial](../../templates/element/PayrollFormulas/trial.php), [JS](../../webroot/js/modules/payroll-formulas.js).
- Cập nhật [menu](../../config/menu.php), [API](../../config/api.php), [routes](../../config/routes.php), [PayrollSetupActionsTrait](../../src/Controller/PayrollSetupActionsTrait.php), [PayrollCatalogTable](../../src/Model/Table/PayrollCatalogTable.php), [page](../../templates/element/PayrollCatalogs/page.php) và [payroll-catalog.js](../../webroot/js/modules/payroll-catalog.js).
- [PayrollFormulaTest](../../tests/TestCase/Service/PayrollFormulaTest.php) đạt 52 test, 87 assertion. [PayrollSetupTest](../../tests/TestCase/Controller/PayrollSetupTest.php) đạt 17 test, 346 assertion, gồm ba test API Phase 03. Kiểm tra dữ liệu mẫu, phạm vi, sửa/xóa, Excel, quyền và không ghi bảng lương.
- Toàn bộ `php vendor/bin/phpunit --do-not-cache-result` đạt 567 test, 6.935 assertion, gồm chấm công, phép năm, công ngày, trực, ra trực, danh mục và Phase 01–02. Chrome headless với Axios giả lập đạt cấu hình, chèn biến, kiểm tra, thử riêng và thử nhóm. PHP lint 22 file, JS syntax 2 file và PHPCS file mới đạt. Script quyền chạy hai lượt trên SQLite bộ nhớ, mỗi lượt 6 mã.

## Trước Phase 04

Nghiệm thu MySQL bản sao được duyệt, kiểm tra BCMath trên web, quyền, khóa ghi và bộ công thức thực tế. Chốt enum, quy tắc làm tròn, ngày đầu kỳ, cách chọn các mốc lịch sử, biến trực, giờ tăng ca, phụ cấp, tỷ giá và điều kiện lấy lại kỳ trước. Cần xác nhận cơ chế lưu phần tử giữa header và chi tiết trước khi triển khai truy xuất kết quả thật. Phase 03 chưa tạo kết quả lương, tính bảo hiểm, thuế, sản phẩm, thưởng, phiếu lương hay chốt kỳ.

## Chi tiết biến mặc định

### Nhân sự

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `EmployeeCode` | Mã nhân viên | Text | mã | employees.code | Có nguồn V2 | NV001 |
| `Gender` | Giới tính | Text | mã | employees.gender | Có nguồn V2 | M |
| `DOB` | Ngày sinh | Date | ngày | employees.dob | Có nguồn V2 | 1990-01-01 |
| `DateQuit` | Ngày nghỉ việc | Date | ngày | work_histories.date_quit | Có nguồn V2 | 2027-02-28 |
| `OrgStructureCode` | Mã đơn vị | Text | mã | org_structures.code | Có nguồn V2 | DV01 |
| `JobTitleCode` | Mã chức danh | Text | mã | job_titles.code | Có nguồn V2 | CD01 |
| `PositionCode` | Mã vị trí | Text | mã | positions.code | Có nguồn V2 | VT01 |
| `LaborFormCode` | Mã hình thức lao động | Text | mã | labor_forms.code | Có nguồn V2 | LD01 |
| `LocationCode` | Mã địa điểm | Text | mã | locations.code | Có nguồn V2 | CS01 |
| `PayrollGroupCode` | Mã nhóm lương | Text | mã | payroll_groups.code | Có nguồn V2 | G01 |
| `PayrollTableCode` | Mã mẫu bảng lương | Text | mã | payroll_tables.code | Có nguồn V2 | BL01 |
| `DateEmployment` | Ngày vào làm | Date | ngày | V1 DateEmployment | Mẫu | 2025-01-01 |
| `DateEndProbation` | Ngày hết thử việc | Date | ngày | V1 DateEndProbation | Mẫu | 2025-03-01 |
| `IsProbation` | Trạng thái thử việc | Number | mã | V1 DateEndProbation | Mẫu | 2 |
| `IsFirstMonth` | Tháng đầu làm việc | Number | cờ | V1 DateEmployment | Mẫu | 1 |
| `IsTerminal` | Nghỉ việc trong kỳ | Number | cờ | V1 DateQuit | Mẫu | 0 |
| `SeniorityMonth` | Thâm niên | Number | tháng | V1 DateEmployment | Mẫu | 25 |
| `DependantCount` | Số người phụ thuộc | Number | người | V1 người phụ thuộc | Mẫu | 1 |
| `IsAfter15Terminal` | Nghỉ việc sau giữa tháng | Number | cờ | V1 DateQuit | Mẫu | 0 |
| `IsNextWFromTerminal` | Nghỉ ngày sau cuối kỳ | Number | cờ | V1 DateQuit | Mẫu | 0 |
| `ChildrenCount` | Số con | Number | người | V1 hồ sơ gia đình | Mẫu | 1 |
| `ChildrenSupportCount` | Số con được hỗ trợ | Number | người | V1 hỗ trợ con | Mẫu | 1 |
| `EmpLevelCode` | Mã cấp nhân viên | Text | mã | V1 EmpLevelCode | Mẫu | L1 |
| `IsBirth` | Sinh nhật trong kỳ | Boolean | cờ | V1 DOB | Mẫu | false |

### Lương

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `BasicSalaryNew` | Mức lương cơ bản mới | Number | tiền | basic_salaries.basic_salary | Có nguồn V2 | 15000000 |
| `BasicSalaryOld` | Mức lương cơ bản cũ | Number | tiền | basic_salaries.basic_salary | Có nguồn V2 | 12000000 |
| `PersonalRateNew` | Hệ số cá nhân mới | Number | hệ số | basic_salaries.personal_rate | Có nguồn V2 | 1.2 |
| `PersonalRateOld` | Hệ số cá nhân cũ | Number | hệ số | basic_salaries.personal_rate | Có nguồn V2 | 1.1 |
| `AllowanceValue1` | Phụ cấp vị trí 1 của mức lương mới | Number | tiền | basic_salaries.allowance_value1 | Có nguồn V2 | 100000 |
| `AllowanceValue1Old` | Phụ cấp vị trí 1 của mức lương cũ | Number | tiền | basic_salaries.allowance_value1 | Có nguồn V2 | 100000 |
| `AllowanceValue2` | Phụ cấp vị trí 2 của mức lương mới | Number | tiền | basic_salaries.allowance_value2 | Có nguồn V2 | 100000 |
| `AllowanceValue2Old` | Phụ cấp vị trí 2 của mức lương cũ | Number | tiền | basic_salaries.allowance_value2 | Có nguồn V2 | 100000 |
| `AllowanceValue3` | Phụ cấp vị trí 3 của mức lương mới | Number | tiền | basic_salaries.allowance_value3 | Có nguồn V2 | 100000 |
| `AllowanceValue3Old` | Phụ cấp vị trí 3 của mức lương cũ | Number | tiền | basic_salaries.allowance_value3 | Có nguồn V2 | 100000 |
| `AllowanceValue4` | Phụ cấp vị trí 4 của mức lương mới | Number | tiền | basic_salaries.allowance_value4 | Có nguồn V2 | 100000 |
| `AllowanceValue4Old` | Phụ cấp vị trí 4 của mức lương cũ | Number | tiền | basic_salaries.allowance_value4 | Có nguồn V2 | 100000 |
| `AllowanceValue5` | Phụ cấp vị trí 5 của mức lương mới | Number | tiền | basic_salaries.allowance_value5 | Có nguồn V2 | 100000 |
| `AllowanceValue5Old` | Phụ cấp vị trí 5 của mức lương cũ | Number | tiền | basic_salaries.allowance_value5 | Có nguồn V2 | 100000 |
| `AllowanceValue6` | Phụ cấp vị trí 6 của mức lương mới | Number | tiền | basic_salaries.allowance_value6 | Có nguồn V2 | 100000 |
| `AllowanceValue6Old` | Phụ cấp vị trí 6 của mức lương cũ | Number | tiền | basic_salaries.allowance_value6 | Có nguồn V2 | 100000 |
| `AllowanceValue7` | Phụ cấp vị trí 7 của mức lương mới | Number | tiền | basic_salaries.allowance_value7 | Có nguồn V2 | 100000 |
| `AllowanceValue7Old` | Phụ cấp vị trí 7 của mức lương cũ | Number | tiền | basic_salaries.allowance_value7 | Có nguồn V2 | 100000 |
| `AllowanceValue8` | Phụ cấp vị trí 8 của mức lương mới | Number | tiền | basic_salaries.allowance_value8 | Có nguồn V2 | 100000 |
| `AllowanceValue8Old` | Phụ cấp vị trí 8 của mức lương cũ | Number | tiền | basic_salaries.allowance_value8 | Có nguồn V2 | 100000 |
| `AllowanceValue9` | Phụ cấp vị trí 9 của mức lương mới | Number | tiền | basic_salaries.allowance_value9 | Có nguồn V2 | 100000 |
| `AllowanceValue9Old` | Phụ cấp vị trí 9 của mức lương cũ | Number | tiền | basic_salaries.allowance_value9 | Có nguồn V2 | 100000 |
| `BasicSalary_1` | Lương cơ bản theo mốc 1 | Number | tiền | basic_salaries.basic_salary | Mẫu | 15000000 |
| `WorkHours_1` | Giờ làm việc theo mốc 1 | Number | giờ | attendance_items.work_hours | Mẫu | 8 |
| `WorkPaidHours_1` | Giờ hưởng lương theo mốc 1 | Number | giờ | attendance_items.work_paid_hours | Mẫu | 8 |
| `PaidLeaveHours_1` | Giờ nghỉ hưởng lương theo mốc 1 | Number | giờ | attendance_items.paid_leave_hours | Mẫu | 8 |
| `UnPaidLeaveHours_1` | Giờ nghỉ không lương theo mốc 1 | Number | giờ | attendance_items.un_paid_leave_hours | Mẫu | 8 |
| `LateMinRound_1` | Phút trễ sau xử lý theo mốc 1 | Number | phút | attendance_items.late_min_round | Mẫu | 8 |
| `EarlyMinRound_1` | Phút sớm sau xử lý theo mốc 1 | Number | phút | attendance_items.early_min_round | Mẫu | 8 |
| `LateEarlyCount_1` | Số lượt trễ/sớm theo mốc 1 | Number | lượt | attendance_items, cần xác nhận cách đếm | Mẫu | 8 |
| `NightShiftHours_1` | Giờ ca đêm theo mốc 1 | Number | giờ | attendance_items.night_shift_hours | Mẫu | 8 |
| `BasicSalary_2` | Lương cơ bản theo mốc 2 | Number | tiền | basic_salaries.basic_salary | Mẫu | 15000000 |
| `WorkHours_2` | Giờ làm việc theo mốc 2 | Number | giờ | attendance_items.work_hours | Mẫu | 8 |
| `WorkPaidHours_2` | Giờ hưởng lương theo mốc 2 | Number | giờ | attendance_items.work_paid_hours | Mẫu | 8 |
| `PaidLeaveHours_2` | Giờ nghỉ hưởng lương theo mốc 2 | Number | giờ | attendance_items.paid_leave_hours | Mẫu | 8 |
| `UnPaidLeaveHours_2` | Giờ nghỉ không lương theo mốc 2 | Number | giờ | attendance_items.un_paid_leave_hours | Mẫu | 8 |
| `LateMinRound_2` | Phút trễ sau xử lý theo mốc 2 | Number | phút | attendance_items.late_min_round | Mẫu | 8 |
| `EarlyMinRound_2` | Phút sớm sau xử lý theo mốc 2 | Number | phút | attendance_items.early_min_round | Mẫu | 8 |
| `LateEarlyCount_2` | Số lượt trễ/sớm theo mốc 2 | Number | lượt | attendance_items, cần xác nhận cách đếm | Mẫu | 8 |
| `NightShiftHours_2` | Giờ ca đêm theo mốc 2 | Number | giờ | attendance_items.night_shift_hours | Mẫu | 8 |

### Chấm công

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `StdWorkDay` | Công chuẩn | Number | công | attendances.std_work_day | Có nguồn V2 | 27 |
| `RealWorkDay` | Công thực tế | Number | công | attendances.real_work_day | Có nguồn V2 | 20 |
| `PaidWorkDay` | Công hưởng lương | Number | công | attendances.paid_work_day | Có nguồn V2 | 20 |
| `PaidLeaveHours` | Giờ nghỉ hưởng lương | Number | giờ | attendances.paid_leave_hours | Có nguồn V2 | 8 |
| `UnPaidLeaveHours` | Giờ nghỉ không lương | Number | giờ | attendances.un_paid_leave_hours | Có nguồn V2 | 4 |
| `LateHours` | Giờ đi trễ | Number | giờ | attendances.late_hours | Có nguồn V2 | 0.5 |
| `EarlyHours` | Giờ về sớm | Number | giờ | attendances.early_hours | Có nguồn V2 | 0.25 |
| `LateEarlyCount` | Lượt trễ/sớm | Number | lượt | attendances.late_early_count | Có nguồn V2 | 0 |
| `NightShiftHours` | Giờ ca đêm | Number | giờ | attendances.night_shift_hours | Có nguồn V2 | 8 |
| `WeekendHours` | Giờ ngày nghỉ | Number | giờ | attendances.weekend_hours | Có nguồn V2 | 8 |
| `WeekendNightHours` | Giờ đêm ngày nghỉ | Number | giờ | attendances.weekend_night_hours | Có nguồn V2 | 4 |
| `HolidayHours` | Giờ ngày lễ | Number | giờ | attendances.holiday_hours | Có nguồn V2 | 8 |
| `HolidayNightHours` | Giờ đêm ngày lễ | Number | giờ | attendances.holiday_night_hours | Có nguồn V2 | 4 |
| `PregnancyHours` | Giờ thai sản | Number | giờ | attendance_items.pregnancy_hours | Có nguồn V2 | 1 |
| `WorkingProbationHours` | Giờ làm thử việc | Number | giờ | V1 chi tiết công | Mẫu | 8 |
| `TrainingHours` | Giờ đào tạo | Number | giờ | V1 đào tạo | Mẫu | 8 |
| `CountShift` | Số ca | Number | ca | V1 chi tiết công | Mẫu | 20 |

### Trực

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `DutyDays` | Số ngày trực | Number | ngày | DutySnapshot.duty_days | Có nguồn V2 | 2 |
| `DutyCount` | Số lượt trực | Number | lượt | DutySnapshot.duty_turns | Có nguồn V2 | 2 |
| `DutyAdjustmentDays` | Chênh lệch công trực | Number | công | DutySnapshot.duty_adjustment | Có nguồn V2 | 1 |

### Nghỉ phép

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `SickDayTaken` | Nghỉ ốm đã dùng | Number | ngày | attendances.sick_day_taken | Có nguồn V2 | 1 |
| `SickDayRemain` | Nghỉ ốm còn lại | Number | ngày | attendances.sick_day_remain | Có nguồn V2 | 2 |
| `AnlDayAvailable` | Phép năm khả dụng | Number | ngày | attendances.anl_day_available | Có nguồn V2 | 12 |
| `AnlDayAddin` | Phép năm bổ sung | Number | ngày | attendances.anl_day_addin | Có nguồn V2 | 1 |
| `AnlDayUsing` | Phép năm đã dùng | Number | ngày | attendances.anl_day_using | Có nguồn V2 | 2 |
| `AnlDayRemain` | Phép năm còn lại | Number | ngày | attendances.anl_day_remain | Có nguồn V2 | 10 |

### Phụ cấp

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `UnAllowanceAllDescription` | Ghi chú phụ cấp bất thường | Text | văn bản | V1 mô tả các khoản phát sinh | Mẫu | Thưởng |

### Bảo hiểm

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `SalaryInsurance` | Lương bảo hiểm | Number | tiền | insurance_salaries.insurance_salary | Có nguồn V2 | 8000000 |
| `InsuranceRate` | Hệ số/tỷ lệ bảo hiểm | Number | giá trị gốc | insurance_salaries.insurance_rate | Có nguồn V2 | 1 |
| `EmpSocialInsAmount` | BHXH nhân viên | Number | tiền | V1 bảo hiểm | Phase sau | 100 |
| `EmpHealthInsAmount` | BHYT nhân viên | Number | tiền | V1 bảo hiểm | Phase sau | 100 |
| `EmpUnemployAmount` | BHTN nhân viên | Number | tiền | V1 bảo hiểm | Phase sau | 100 |
| `ComSocialInsAmount` | BHXH công ty | Number | tiền | V1 bảo hiểm | Phase sau | 100 |
| `ComHealthInsAmount` | BHYT công ty | Number | tiền | V1 bảo hiểm | Phase sau | 100 |
| `ComUnemployAmount` | BHTN công ty | Number | tiền | V1 bảo hiểm | Phase sau | 100 |
| `MaxInsSocial` | Trần BHXH | Number | tiền | V1 bảo hiểm | Phase sau | 100 |
| `MaxInsHealth` | Trần BHYT | Number | tiền | V1 bảo hiểm | Phase sau | 100 |
| `MinSalaryRegion1` | Lương tối thiểu vùng 1 | Number | tiền | V1 theo vùng | Phase sau | 100 |
| `MinSalaryRegion2` | Lương tối thiểu vùng 2 | Number | tiền | V1 theo vùng | Phase sau | 100 |
| `MinSalaryRegion3` | Lương tối thiểu vùng 3 | Number | tiền | V1 theo vùng | Phase sau | 100 |
| `MinSalaryRegion4` | Lương tối thiểu vùng 4 | Number | tiền | V1 theo vùng | Phase sau | 100 |

### Thời gian

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `PayrollMonth` | Tháng lương | Date | ngày | Kỳ lương | Mẫu | 2027-01-01 |
| `LastMonth` | Ngày cuối kỳ | Date | ngày | V1 toDate | Mẫu | 2027-01-31 |
| `CountDay` | Số ngày lịch | Number | ngày | V1 fromDate…toDate | Mẫu | 31 |
| `CountSat` | Số thứ Bảy | Number | ngày | V1 lịch kỳ | Mẫu | 5 |
| `CountSun` | Số Chủ nhật | Number | ngày | V1 lịch kỳ | Mẫu | 5 |
| `CountHLDInMonth` | Số ngày lễ | Number | ngày | V1 HolidayType.Holiday | Mẫu | 1 |

### Năng suất

| Mã | Ý nghĩa | Kiểu | Đơn vị | Nguồn tham chiếu | Trạng thái | Mẫu |
| --- | --- | --- | --- | --- | --- | --- |
| `Efficiency` | Hiệu suất | Number | giá trị gốc | V1 hiệu suất | Phase sau | 1 |
| `EfficiencyRequest` | Hiệu suất yêu cầu | Number | giá trị gốc | V1 hiệu suất | Phase sau | 1 |
| `GSDMain` | GSD chính | Number | GSD | V1 phân tích sản phẩm | Phase sau | 100 |
| `GSDSupport` | GSD hỗ trợ | Number | GSD | V1 phân tích sản phẩm | Phase sau | 50 |
| `FinalResult` | Kết quả cuối | Number | giá trị gốc | V1 KPI | Phase sau | 1 |
| `KPIMonthFinalResult` | KPI tháng cá nhân | Number | giá trị gốc | V1 KPI | Phase sau | 1 |
| `DeptKPIsMonthFinalResult` | KPI tháng đơn vị | Number | giá trị gốc | V1 KPI | Phase sau | 1 |
| `BonusAmountOrg` | Thưởng đơn vị | Number | tiền | V1 quỹ thưởng | Phase sau | 100 |
