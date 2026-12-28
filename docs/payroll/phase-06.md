# Payroll Phase 06 — Bảo hiểm, thuế TNCN, khấu trừ và thực lĩnh

28/12/2026 · Nền `feb586d` · IMPLEMENTED / UAT_PENDING

Phạm vi gồm tính lương tháng theo chính sách được HR xác nhận, bốn màn hình quản lý, kiểm tra công thức, preview và snapshot. Dữ liệu test là giả lập. Môi trường ứng dụng đang trỏ tới `hrm_test` ngoài local. Kết quả kiểm tra schema dựa trên metadata MariaDB local của [Phase 00](phase-00.md), DDL trong repo và MariaDB cô lập. Chưa kết nối database ứng dụng, chưa kích hoạt chính sách thật.

## Đối chiếu nguồn và chính sách

- [Phase 01](phase-01.md) và [Phase 04](phase-04.md) cung cấp `SalaryInsurance`, `InsuranceRate` và các khoảng lương đóng từ `insurance_salaries`. Tỷ lệ gốc chưa rõ đơn vị. Chính sách dùng tỷ lệ phần trăm riêng. `contracts` gắn nhân viên và lịch sử, `contract_types` có ba cờ bảo hiểm. Đối chiếu cả hồ sơ tham gia, điều kiện kỳ và hợp đồng. Mức lương cơ bản và chuỗi lương lưu trên hợp đồng không thay thế lương đóng đã xác nhận.
- [Phase 02](phase-02.md) cung cấp `employee_usual_allowances`, `employee_unusual_allowances` và loại phụ cấp. Khoản khấu trừ trỏ tới ID bất thường đã tồn tại. Chính sách phân loại rõ từng khoản. Cờ `is_charge_pit` nếu có phải khớp phân loại. Khi có `formula_pit` chưa được xác nhận, hệ thống yêu cầu đối soát. `statistic_type`, `is_bonus` và cấu hình phiếu lương giữ ý nghĩa riêng.
- [V1](legacy/D07_PayrollService.cs) đọc số tiền từ D08_InsuranceMonthly và đếm đăng ký người phụ thuộc giao kỳ. V2 dùng hồ sơ và xác nhận riêng, giữ mã phần tử của [Phase 03](phase-03.md). Bảng người thân và mã số thuế không phải căn cứ tự động cấp giảm trừ.
- Đối chiếu kỳ 2026 với [Luật Thuế TNCN 109/2025/QH15](https://vanban.chinhphu.vn/?docid=216495&pageid=27160), [Luật sửa đổi 09/2026/QH16](https://vanban.chinhphu.vn/?docid=218095&pageid=27160) và [giải thích về kỳ tính thuế](https://chinhsachonline.chinhphu.vn/tu-2026-tien-luong-tien-cong-tinh-thue-thu-nhap-ca-nhan-theo-quy-dinh-nao-84703.htm). Luật 109 có hiệu lực chung từ 01/07/2026, riêng thu nhập từ tiền lương, tiền công của cá nhân cư trú áp dụng từ kỳ tính thuế năm 2026. Cần xác nhận ngày chi trả khi lương và nghĩa vụ thuế khác kỳ.
- Đối chiếu [Luật BHXH 41/2024/QH15](https://vanban.chinhphu.vn/?docid=211199&pageid=27160), [Nghị định 158/2025/NĐ-CP](https://vanban.chinhphu.vn/?docid=214189&pageid=27160), [Nghị định 188/2025/NĐ-CP về BHYT](https://vanban.chinhphu.vn/?docid=214515&pageid=27160), [Luật Việc làm 74/2025/QH15](https://vanban.chinhphu.vn/?docid=214560&pageid=27160) và [Nghị định 374/2025/NĐ-CP về BHTN](https://vanban.chinhphu.vn/?docid=216493&pageid=27160). HR cần xác nhận quy định còn hiệu lực tại kỳ áp dụng, đối tượng, căn cứ, tỷ lệ, ngưỡng, ngoại lệ và làm tròn trước khi xác nhận từng chính sách. Không nạp sẵn bảng tỷ lệ hoặc biểu thuế.

## Navicat và quyền

1. Chọn đúng schema được duyệt, sao lưu và chạy [đối chiếu chỉ đọc](../../data/payroll_phase06_preflight.sql). Kiểm tra tên bảng, kiểu, cột, snapshot và mã quyền. Cần có 17 bảng nghiệp vụ Phase 00 và các bảng nguồn. Nếu bốn bảng mới đã tồn tại hoặc có cấu trúc tương đương, dừng và đối chiếu trước.
2. Chạy [DDL bốn bảng](../../data/payroll_phase06_proposal.sql) trên bản sao test, kiểm tra lại trước khi áp dụng thủ công. DDL dùng InnoDB, utf8mb4, audit số, xóa mềm, quan hệ logic và CHECK. MariaDB 10.4.27 đã kiểm thử. MySQL cần bản thực thi CHECK, từ 8.0.16. DDL có thể tự commit.
3. Nếu cả năm cột snapshot đều thiếu, chạy [SQL snapshot](../../data/payroll_detail_snapshot_optional.sql). Nếu đã đủ, bỏ qua. Nếu chỉ có một phần, đối chiếu thủ công. Dữ liệu cũ giữ NULL. Phase 06 yêu cầu đủ năm cột trước khi tính và lưu.
4. Chạy [SQL quyền](../../data/payroll_phase06_permissions.sql) đăng ký 23 mã, kiểm tra từng mã rồi gán cho vai trò theo nhu cầu. Không gán quyền tự động. Tài khoản tính lương vẫn cần [quyền Phase 05](../../data/payroll_monthly_permissions.sql). Kiểm tra cache schema và quyền sau triển khai.
5. Mỗi màn hình có `.view`, `.create`, `.edit`, `.delete`, `.confirm`. Ba màn hình theo nhân viên có thêm `.scope_all`, mặc định dùng cây đơn vị của nhân viên liên kết với tài khoản. Xác nhận yêu cầu cả quyền xem, sửa và xác nhận. Danh sách loại thông tin định danh người phụ thuộc và nội dung JSON theo kỳ. Chỉ người có quyền chi tiết trong phạm vi mới được xem hồ sơ.

| Màn hình | Bảng và nguồn |
| --- | --- |
| Cấu hình tính lương → Chính sách bảo hiểm và thuế | `payroll_policies` theo nhóm, loại SI/HI/UI/Tax, phạm vi, ngày hiệu lực, căn cứ và quy tắc JSON |
| Thiết lập lương nhân viên → Hồ sơ bảo hiểm và thuế | `payroll_employee_profiles` theo nhân viên, hợp đồng, ba cờ tham gia, cư trú, phương pháp và phạm vi |
| Thiết lập lương nhân viên → Người phụ thuộc | `payroll_dependents` theo nhân viên, mã đối tượng hex 64 ký tự từ nguồn đã duyệt, ngày hiệu lực và trạng thái |
| Thiết lập lương nhân viên → Xác nhận kỳ lương | `payroll_period_confirmations` theo nhân viên, ngày đầu tháng lương, ngày chi trả, điều kiện và ID khoản phát sinh |

Bốn màn hình dùng jqxGrid, lọc theo ngày, phân trang, modal và API theo PayrollSetupActionsTrait. Mỗi màn hình có URL theo tên bảng đổi gạch dưới thành gạch ngang. Bản nháp được chỉnh sửa và xóa mềm. Xem chi tiết rồi chọn **Xác nhận áp dụng**. Server đối chiếu phiên bản và ghi người, thời điểm xác nhận. Khoảng ngày gồm cả hai đầu. Mỗi phạm vi chính sách, hồ sơ nhân viên hoặc mã đối tượng chỉ có một khoảng giao nhau. Bản đã xác nhận chỉ được kết thúc khoảng mở bằng quyền xác nhận nếu chưa có bảng lương trong khoảng cần điều chỉnh. Kỳ lương giữ một bản ghi duy nhất kể cả khi xóa mềm.

## Cấu hình và tính toán

PayrollPolicyProvider tải theo lô nhân viên đã được kiểm tra phạm vi. Nhóm chưa có chính sách được xác nhận trong kỳ tiếp tục dùng Phase 05. Nếu công thức cần biến dịch vụ mà thiếu chính sách, hệ thống báo lỗi. Khi đã áp dụng Phase 06, cần đầy đủ chính sách Tax, hồ sơ, xác nhận kỳ và bảo hiểm tương ứng với từng loại tham gia. Các chính sách trùng, hồ sơ thay đổi giữa kỳ hoặc thiếu căn cứ đều chặn lưu.

**Bảo hiểm** dùng `SI`, `HI`, `UI` độc lập. Mỗi cấu hình cần `currency_id`, `employee_rate`, `employer_rate`, `floor`, `cap`, `precision`. Tỷ lệ là chuỗi phần trăm. Sàn và trần là chuỗi tiền hoặc null khi đã xác nhận không áp dụng. Hệ thống kiểm tra lương đóng, tiền tệ, mức sàn và trần từng loại. Nhân viên và doanh nghiệp được tính riêng, làm tròn nửa ra xa 0 theo độ chính xác 0–4 chữ số. Không tham gia phải có cờ xác nhận rõ ràng.

**Thuế** chọn theo ngày chi trả, phạm vi thuế, cư trú, loại hợp đồng và phương pháp đã xác nhận. Nếu hợp đồng có trạng thái, cần khai báo `contract_statuses`. Đăng ký người phụ thuộc được kiểm tra theo ngày chi trả. Chặn hồ sơ chờ xác nhận, trùng mã hoặc nhiều kỳ trả trong một tháng của cùng nhân viên. Một khoản thu nhập được phân loại `taxable`, `exempt` hoặc `{"limit":"100"}` để miễn đến mức đã cấu hình. Thu nhập chịu thuế bằng tổng phần còn lại. Thu nhập tính thuế trừ giảm trừ bản thân, người phụ thuộc, bảo hiểm nhân viên đủ điều kiện và khoản trước thuế, tối thiểu 0. `Progressive` dùng các bậc liên tục có bậc cuối mở. `Flat` dùng tỷ lệ riêng. `None` không khấu trừ. So sánh ngưỡng trên thu nhập tính thuế rồi làm tròn tổng thuế một lần.

**Khấu trừ** dùng số tiền dương. `advance` vào tạm ứng. `recovery`, `other`, `pre_tax` vào khấu trừ khác. `pre_tax` đồng thời giảm căn cứ tính thuế. `employer` chỉ đối soát. Mỗi khoản phải thuộc nhân viên, cùng tiền tệ và nằm trọn trong kỳ. Khoản đã xác nhận khấu trừ không được dùng làm thu nhập. Khoản chưa phân loại, tham chiếu trùng, số âm hoặc phụ cấp cần công thức riêng bị chặn.

**Registry và công thức** giữ `SalaryInsurance`, `InsuranceRate`, `DependantCount`, `EmpSocialInsAmount`, `EmpHealthInsAmount`, `EmpUnemployAmount`, `ComSocialInsAmount`, `ComHealthInsAmount`, `ComUnemployAmount`, `MaxInsSocial`, `MaxInsHealth`. Bổ sung `MaxInsUnemployment`, `EmployeeInsuranceTotal`, `EmployerInsuranceTotal`, `TaxableIncome`, `TaxExemptIncome`, `PersonalDeduction`, `DependentDeduction`, `TaxDeductibleInsurance`, `OtherTaxDeductions`, `TaxableAssessableIncome`, `PersonalIncomeTax`, `SalaryAdvance`, `OtherDeductions`. Các phần tử dịch vụ là Number, có tên, nguồn, đơn vị và ví dụ trong màn hình công thức. Mã hệ thống được bảo vệ. Tổng thu nhập, tổng khấu trừ và thực lĩnh dùng mã cấu hình của từng nhóm.

PayrollDeductionService kiểm tra cây biểu thức của engine hiện có. Tổng thu nhập cộng đúng một lần từng phần tử đã phân loại. Cấm phụ thuộc vòng với khấu trừ. Tổng khấu trừ cộng đúng bốn khoản, thực lĩnh lấy tổng thu nhập trừ tổng khấu trừ. PayrollCalculationService dùng chung preview và save, tính lại và đối chiếu token gồm chính sách, hồ sơ, công thức và nguồn. Giữ transaction theo nhân viên và kiểm tra trạng thái Phase 05. Master chỉ lưu phần tử có `is_save_payroll`, tối đa 30. Chi tiết lưu cả kết quả dịch vụ, chia nhóm 200. Snapshot chứa phân nhóm, chính sách, căn cứ, điều kiện, khoản phát sinh và bậc thuế. Chi tiết bảng lương đọc kết quả đã lưu.

## Kiểm thử thủ công với dữ liệu giả lập

Chỉ dùng bản sao test. Các số dưới đây là dữ liệu giả lập, không dùng làm chính sách thực tế.

1. Dùng nhân viên có bảng công tháng 12/2026, hợp đồng và lịch sử hợp lệ, loại hợp đồng ID 1, tiền tệ ID 1, lương bảo hiểm 8.000.000 hiệu lực đầu kỳ. Tạo khoản bất thường mã A, số tiền 200, ngày thuộc kỳ. Cấu hình ba cờ tham gia lần lượt có, có, không. Chọn phạm vi TEST cho cả bảo hiểm và thuế. Chọn Resident và Progressive. Xác nhận một người phụ thuộc có hiệu lực tại ngày chi trả.
2. Tạo SI và HI cùng nhóm, phạm vi TEST, hiệu lực từ 01/01/2026. Dùng JSON sau cho SI. Với HI đổi cap thành "500". UI không tham gia.

```json
{"currency_id":1,"employee_rate":"10","employer_rate":"20","floor":"100","cap":"1000","precision":2}
```

3. Tạo chính sách Tax cùng nhóm, phạm vi TEST, có hiệu lực vào 05/01/2027. Nhập căn cứ giả lập tại môi trường test. Nếu hợp đồng có trạng thái, bổ sung danh sách `contract_statuses` tương ứng.

```json
{
  "currency_id":1, "precision":2, "method":"Progressive", "residency":"Resident",
  "contract_types":[1], "personal":"100", "dependent":"50", "eligible_insurance":["SI","HI"],
  "income":{"F":"taxable","EX":{"limit":"100"}}, "deductions":{"A":"advance"},
  "gross":"G", "total":"D", "net":"N",
  "brackets":[{"upper":"500","rate":"10"},{"upper":null,"rate":"20"}],
  "rate":null, "threshold":"0"
}
```

4. Tạo công thức Number `F = 1000`, `EX = 150`, `G = F + EX`, `D = EmployeeInsuranceTotal + PersonalIncomeTax + SalaryAdvance + OtherDeductions`, `N = G - D`, thứ tự tăng dần. Bật lưu tổng hợp cho G, D và N. Kiểm tra công thức trên màn hình Phase 03. Tạo xác nhận kỳ 01/12/2026, ngày trả 05/01/2027. Nhập danh sách ID khoản A, ví dụ `[1]`. Dùng `[]` nếu đã xác nhận không có khoản khấu trừ khác.

```json
{"dependents_reviewed":true,"maternity":false,"insurance":{"SI":true,"HI":true,"UI":false},"basis_date":null,"reason":"Giả lập"}
```

5. Kiểm tra nháp và xác nhận từng bản ghi. Mở **Bảng lương nhân viên**, preview và đối chiếu G = 1.150, bảo hiểm nhân viên 150, doanh nghiệp 300, miễn 100, thu nhập tính thuế 750, thuế 100, D = 450, N = 700. Kiểm tra preview không ghi. Lưu rồi đối chiếu chi tiết, bậc thuế và snapshot. Thay đổi nguồn sau preview để kiểm tra từ chối lưu. Tính lại nháp và thử bản khóa, quyền ngoài đơn vị, trùng người phụ thuộc và thiếu chính sách.
6. Thử thiếu lương bảo hiểm, nghỉ không lương, thai sản, vào hoặc nghỉ giữa kỳ. Trường hợp đặc biệt cần lý do và xác nhận riêng theo loại. Nếu lương đóng thay đổi, chọn `basis_date` trong khoảng làm việc hoặc đối tượng ngày riêng cho SI, HI, UI. Không tự chia tỷ lệ. Kiểm tra nhóm chưa cấu hình vẫn chạy theo Phase 05.

## Giới hạn và nghiệm thu

HR cần chốt phạm vi, mã trạng thái hợp đồng, căn cứ đóng, cách xử lý nghỉ việc, nghỉ không lương, thai sản, dữ liệu định danh, thời điểm giảm trừ, phân loại từng khoản, ngưỡng và quy tắc làm tròn. Tạm chặn nhiều lần trả trong tháng, thay đổi hồ sơ giữa kỳ, đổi tiền tệ, công thức PIT cũ hoặc phân bổ chưa có quy tắc. Khấu trừ dựa trên ID nguồn được xác nhận, không tạo nghiệp vụ phạt. Chưa triển khai quyết toán năm, duyệt và khóa lương, phiếu lương, sản phẩm, thưởng hoặc kết nối cơ quan nhà nước.

## File thay đổi và kết quả

- SQL mới trong `data/` gồm `payroll_phase06_preflight.sql`, `payroll_phase06_proposal.sql`, `payroll_phase06_permissions.sql`. Dùng lại `payroll_detail_snapshot_optional.sql`.
- Mới trong `src/Service/Payroll/` gồm `PayrollInsuranceService.php`, `PayrollTaxService.php`, `PayrollDeductionService.php`, `PayrollPolicyRules.php` và `Provider/PayrollPolicyProvider.php`. Sửa `PayrollContextService.php`, `PayrollContextValidator.php`, `PayrollFormulaRegistry.php`, `PayrollFormulaService.php`, `PayrollAllowanceResolver.php`, `PayrollCalculationService.php`, `PayrollResultService.php`. Thêm tùy chọn lọc DATE vào `src/Service/AttendanceConfigurationRules.php`, giữ mặc định DATETIME.
- Bốn module `PayrollPolicies`, `PayrollEmployeeProfiles`, `PayrollDependents`, `PayrollPeriodConfirmations` có Controller, Entity, Table, Policy, template index, form, filters và JS riêng. Dùng chung `PayrollConfirmationActionsTrait`, `PayrollConfirmationTrait`, `PayrollEmployeeRecordTable`, `PayrollConfirmationPolicy` và hai element `PayrollCatalogs/confirmation_form.php`, `PayrollCatalogs/policy_filters.php`.
- Sửa `config/api.php`, `config/routes.php`, `config/menu.php`, `PayrollSetupActionsTrait.php`, `PayrollGroupsTable.php`, `templates/element/PayrollCatalogs/page.php`, `templates/element/Payrolls/{calculation,detail}.php` và ba module JS `payroll-catalog.js`, `payroll-formulas.js`, `payrolls.js`.
- Test mới `tests/TestCase/Controller/PayrollPhase06Test.php` và `tests/TestCase/Service/Payroll/PayrollPhase06ServiceTest.php`. Cập nhật hồ sơ này, `docs/handover/{development-roadmap,project-status}.md` và `docs/migration/{migration-progress,phase-17-readiness-review}.md`.

| Kiểm tra | Kết quả |
| --- | --- |
| PHPUnit Phase 06 | 14 test, 139 assertion, gồm biên bậc thuế, làm tròn, hiệu lực, quyền, snapshot và rollback |
| PHPUnit Payroll, gồm Phase 00–05 | 120 test, 1.346 assertion |
| PHPUnit toàn dự án | 606 test, 7.382 assertion |
| MariaDB 10.4.27 cô lập | DDL bốn bảng, năm cột snapshot, SQL quyền chạy hai lần vẫn đủ 23 mã. Preview, lưu và tính lại cùng ID, 26 dòng chi tiết có snapshot. Truy vấn đếm quyền theo nhóm khiến instance test dừng bất thường. Đã chuyển sang liệt kê mã quyền, khởi động lại và chạy thành công toàn bộ preflight cùng tính lại. |
| Chrome headless | Bốn trang CRUD và chi tiết bảng lương, fixture SQLite và API mô phỏng. Kiểm tra grid, mở modal, xác nhận, tạo nháp và chi tiết chính sách. |
| Kiểm tra tĩnh | PHP lint 57 file, JS syntax 7 file, PHPCS nhóm file Payroll và git diff --check đạt. |

Chờ UAT với bản sao schema đích, quy tắc được HR xác nhận, quyền thực tế và các trường hợp đặc biệt. Chưa kiểm thử trên MySQL khác MariaDB 10.4.27.
