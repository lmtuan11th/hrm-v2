# Payroll Phase 07 — Sản lượng, hiệu suất, quỹ nhóm và thưởng

Nền `f732133` · 28/12/2026 · Kiểm thử trên SQLite cô lập. Datasource ứng dụng `hrm_test` ở ngoài local. Đối chiếu DDL [17 bảng](HRM_V2_Payroll_Business.sql), [danh mục](../../data/reference/payroll/HRM_V2_Payroll_Catalogs.sql) và metadata MariaDB 10.4.27 đã lưu ở Phase 00. Chưa chạy SQL trên datasource ứng dụng.

## 07A — Cấu hình và nhập liệu · IMPLEMENTED / UAT_PENDING

- [D07_ProductAnalysisService](legacy/D07_ProductAnalysisService.cs#L769) chọn `seniority_month` bằng số tháng từ ngày bắt đầu đến kỳ, tính cả tháng đầu. Cột `month1…month12` ứng với tháng bắt đầu tính thâm niên. V2 lấy `employees.date_employment` vì chưa có mốc thâm niên toàn công ty được xác nhận. Mức yêu cầu của V2 tính theo sản lượng/giờ. Mỗi năm và mức thâm niên có các khoảng không giao nhau.
- `product_bonus_rates` theo đơn vị thực hiện, sản phẩm, phiên bản và ngày hiệu lực. `total_unit_price` là tiền cho một đơn vị sản lượng theo tiền tệ của sản phẩm. `quantity` là mốc tham khảo, `bonus_plan` là định mức gốc. Các giá trị thưởng theo vai trò cũ chỉ đọc, chờ xác nhận đơn vị. Không suy ra tỷ lệ từ số 10 hoặc 0,1.
- `product_personals` nhập mã giao dịch, nhân viên, ngày, đơn vị thực hiện, sản phẩm, phiên bản, sản lượng và ghi chú. Mã giao dịch duy nhất, cho phép nhiều lượt giống nhau có mã khác. Số 0 hợp lệ. Hệ thống chọn lịch sử tại ngày làm việc, kiểm tra phạm vi nhân viên, đơn vị thực hiện và đơn vị theo lịch sử. Kết quả do engine quản lý. Chưa có import.
- `C07_Procedure` đã chuyển thành `procedures`. Chưa có bảng đích xác nhận cho `C07_Operation`. Chỉ hỗ trợ sản phẩm không cần công đoạn. Nếu cần công đoạn, phải xác minh danh mục và ID nguồn trước. Chưa cần SQL mới để triển khai phạm vi đơn giản.
- Ba trang `/efficiencies`, `/product-bonus-rates`, `/product-personals` sử dụng PayrollSetupActionsTrait, PayrollCatalogUI, jqxGrid, modal và Policy. [SQL quyền](../../data/payroll_phase07_permissions.sql) chờ đăng ký thủ công. Kiểm thử nền Payroll 120 test / 1.346 assertion. 07A đạt 2 test / 21 assertion trên SQLite, gồm quyền, số 0, ngày hiệu lực, trùng phạm vi, công đoạn, sản phẩm sai và bảo vệ kết quả.

## 07B — Phân tích sản lượng · IMPLEMENTED / UAT_PENDING

[ProductAnalysisCalculation](legacy/D07_ProductAnalysisService.cs#L377) → `product_personals`, `product_bonus_rates`, `procedures`, `attendances`, `attendance_items` → ProductAnalysisService → `product_analyses`. `Quality` là lượng giao dịch, `TotalQuality` là tổng theo nhân viên, sản phẩm, đơn vị và kỳ. `ProductPrice` là đơn giá hiệu lực theo phiên bản. Công thức `formula_price` biến đổi đơn giá, `formula_amount1` tính tiền. Khi để trống dùng đơn giá và phép nhân số lượng với đơn giá. Không lấy giá tương lai.

| Field | Legacy | Quy ước V2 |
| --- | --- | --- |
| amount1 | Giá trị công đoạn | Tiền theo công thức trên từng giao dịch, cộng theo phạm vi, tối đa 14 chữ số nguyên |
| amount2 | Quy đổi theo hệ số thưởng | Số lượng gốc, cộng theo phạm vi |
| amount3 | Quy đổi GSD | Giữ NULL, không tính |
| amount4 | Quy đổi theo vai trò | Giữ NULL |
| amount5 | Quy đổi theo vai trò | Giữ NULL |
| amount6 | Quy đổi theo vai trò | Giữ NULL |
| amount7 | Sản lượng theo điều kiện riêng | Giữ NULL |
| amount8 | Sản lượng theo điều kiện riêng | Giữ NULL |

Cá nhân `Employee` theo lịch sử, `EmployeeGroup` tổng theo nhân viên, `Department` tổng đơn vị. Mỗi phép tổng hợp lấy từ giao dịch gốc. Chỉ dùng Employee cho tiền lương. Hiệu suất tháng và tuần dùng sản lượng chia tổng `work_paid_hours` đã lưu, một loại sản phẩm, không dùng GSD. Tuần đầu từ ngày 1 đến Chủ nhật, tuần cuối kết thúc cuối tháng. Mẫu số 0, không đủ giờ hoặc nhiều loại sản phẩm trả NULL. `total_leave_hours` chỉ có khi đủ giờ nghỉ có và không lương. Phép năm, đào tạo, tăng ca chưa xác nhận cách phân bổ riêng nên giữ NULL, không cộng vào mẫu số.

Tại `/product-analyses`, chọn tháng và đơn vị, xem trước, kiểm tra chi tiết và lưu. Lọc nhân viên chỉ lọc hiển thị. Transaction cập nhật toàn đơn vị, không đụng đến đơn vị khác. Mã kết quả ổn định theo khóa nghiệp vụ. `description` giữ dấu phiên bản nguồn. Kiểm thử 07A–B đạt 4 test / 42 assertion trên SQLite, gồm đơn giá đổi giữa kỳ, công thức, hiệu suất, 0 giờ, tổng phòng ban, xem trước và tính lại.

## 07C — Phân bổ nhóm · IMPLEMENTED / UAT_PENDING

[CalculateProductGroup](legacy/D07_ProductGroupService.cs#L497) → `product_groups`, `product_group_details`, `product_group_types`, `attendances` → ProductGroupService → trọng số, hai khoản tiền và chênh lệch. Chọn nhóm theo kỳ và đơn vị, nhập quỹ, tiền tệ và khoảng ngày, thêm thành viên hoặc tổng hợp từ lịch sử. `Machine` do hệ thống thêm, `AddNew` nhập hệ số/KPI, `Manual` giữ khoản phân bổ và trọng số đã nhập. Tự động thêm chỉ bổ sung người còn thiếu. Từ chối dữ liệu chồng lấn, thiếu lịch sử, chuyển đơn vị hoặc thiếu công nếu công thức cần công. `PaidWorkDay` dùng tổng cuối cùng đã lưu khi nhóm phủ đủ tháng. Không chia công tháng cho nhóm một phần kỳ.

Ví dụ cấu hình `formula_work_day = PaidWorkDay * PersonalRate * Point`, `formula_amount = SalaryBudget * ConversedWorkHours / TotalConversedWorkHours` và `formula_amount2 = SalaryBudget2 * ConversedWorkHours / TotalConversedWorkHours`. `PersonalRate` là hệ số, `Point` và `FinalResult` lấy điểm KPI khai báo trên thành viên. Quỹ 2 có thể dùng kết quả quỹ 1. Từ chối công thức vòng hoặc tham chiếu nhóm khác. `Full` yêu cầu khớp quỹ, bù sai số làm tròn theo thứ tự ID nhân viên, tối đa một đơn vị 0,0001 trên mỗi dòng đủ điều kiện. `Partial` theo dõi chênh lệch. Không tự phân bổ năng suất chung.

Tại `/product-groups`, mở biểu tượng thành viên, xem trước và lưu toàn nhóm. Kiểm tra quyền, token, tổng trọng số, tổng quỹ và cảnh báo khi đã có bảng lương. Giao dịch dùng khóa ghi danh mục lương. Lỗi một dòng hoàn tác toàn nhóm. 07A–C đạt 6 test / 62 assertion, gồm tính lại, 2 quỹ, bảo vệ nhập tay, khác phạm vi, làm tròn và rollback. Lỗi SQLite trả số thực đã xử lý bằng đọc giá trị decimal dạng chuỗi.

## 07D — Bảng thưởng và tích hợp tính lương · IMPLEMENTED / UAT_PENDING

[CalculatePayroll](legacy/D07_PayrollService.cs#L76) và [phần tử nhóm theo mã](legacy/D07_PayrollService.cs#L1603) → ProductPayrollProvider → PayrollContextService → PayrollFormulaService → PayrollCalculationService. Nguồn của 07A–C được kiểm tra lại theo đơn vị và nhóm đầy đủ. Chỉ dùng kết quả đã lưu của nhân viên trong phạm vi. Truy vấn đầu vào theo lô tối đa 50 người, dùng lại kết quả kiểm tra theo đơn vị, nhóm và kỳ gốc. Phân tích và quỹ được kiểm tra với nguồn hiện hành trước khi tính. Dữ liệu thiếu, trùng hoặc thay đổi cần đối soát. Giá trị 0 đã lưu là hợp lệ. Nhóm lương không yêu cầu biến sản phẩm tiếp tục dùng luồng Phase 05–06.

### Phần tử và điều kiện sử dụng

Các phần tử dưới đây là kiểu Number. Tra cứu mô tả, đơn vị và ví dụ trong phần trợ giúp của màn hình Công thức lương. Mã danh mục tối đa 32 ký tự ASCII gồm chữ, số và dấu gạch dưới. Mã trùng khi bỏ qua hoa/thường bị loại khỏi danh sách. Dùng đúng chữ hoa/thường trong biểu thức.

| Mã | Tên, ý nghĩa | Đơn vị | Nguồn và điều kiện | Ví dụ |
| --- | --- | --- | --- | --- |
| ProductQuantity | Tổng sản lượng cá nhân | Sản phẩm | product_analyses.amount2, dòng Employee đã lưu | ProductQuantity * 2000 |
| CountProduct_A | Sản lượng sản phẩm A | Sản phẩm | product_personals.quantity, mã products.code | CountProduct_A * 1000 |
| ProductSalary | Tiền sản lượng cá nhân | Tiền | product_analyses.amount1, dòng Employee theo lịch sử | ProductSalary + [LUONG_CONG] |
| Efficiency | Hiệu suất thực tế | Sản phẩm/giờ | EmployeeGroup.efficiency, một đơn vị và một loại sản phẩm | IF(Efficiency >= 1, 50000, 0) |
| EfficiencyRequest | Hiệu suất yêu cầu | Sản phẩm/giờ | EmployeeGroup.efficiency_request, cấu hình thâm niên đủ kỳ | IF(Efficiency >= EfficiencyRequest, 50000, 0) |
| KPIMonthFinalResult | Điểm cá nhân tháng | Điểm | Một điểm product_group_details.kpi của nhóm trong kỳ hoặc điểm nhập khi tính thưởng | KPIMonthFinalResult * 100000 |
| ProductGroupSalary | Tổng quỹ 1 cá nhân trong kỳ | Tiền | product_group_details.amount_salary, nhóm chưa chuyển kỳ | ProductGroupSalary * 0.9 |
| ProductGroupSalary2 | Tổng quỹ 2 cá nhân trong kỳ | Tiền | product_group_details.amount_salary2, quỹ 2 có cấu hình | ProductGroupSalary + ProductGroupSalary2 |
| ProductGroupType_TEAM | Quỹ 1 loại TEAM | Tiền | amount_salary theo product_group_types.code | ProductGroupType_TEAM * 1 |
| ProductGroup2Type_TEAM | Quỹ 2 loại TEAM | Tiền | amount_salary2 theo product_group_types.code | ProductGroup2Type_TEAM * 1 |
| TotalAmoutSalaryTransfer_TEAM | Hai quỹ chuyển từ kỳ trước theo loại TEAM | Tiền | product_groups.month_transfer đúng kỳ nhận, giữ chính tả mã V1 | TotalAmoutSalaryTransfer_TEAM + [LUONG_CONG] |
| ProductBonus | Thưởng trong lương tháng và chuyển đến | Tiền | payroll_bonuses.value1, hình thức Monthly hoặc Transfer đã lưu | [LUONG_CONG] + ProductBonus |

Dùng `Efficiency` và `EfficiencyRequest` hiện có cho hiệu suất thực tế và mục tiêu. Các mã A và TEAM chỉ minh họa. Khi kết hợp quỹ nhóm và lương sản phẩm cá nhân, nguồn cá nhân phải nằm ngoài khoảng phân bổ nhóm. Hệ thống chặn cộng trùng tổng quỹ với chi tiết cùng quỹ, thêm trực tiếp cùng khoản tiền hai lần kể cả qua mã công thức và các khoản khác tiền tệ. Phép nhân hoặc quy đổi tùy ý vẫn cần HR kiểm tra tính độc lập của khoản thu nhập.

### Bảng thưởng nhân viên

Vào `/payroll-bonuses`. Quy ước V2 trên bảng hiện hữu `payroll_bonuses` cần HR xác nhận khi UAT.

- `year`, `month` là kỳ gốc. `payroll_month` là ngày đầu kỳ nhận. `work_history_id` gắn với lịch sử công tác kỳ gốc. Chuyển kỳ cần cùng lịch sử còn hiệu lực và đủ quyền ở cả hai kỳ.
- `status` chọn rõ `Monthly` (trong lương tháng), `Separate` (tính riêng) hoặc `Transfer` (chuyển sang tháng sau kỳ gốc). Bản ghi tính riêng chỉ phục vụ đối soát. Thưởng chuyển kỳ chỉ có mặt trong kỳ nhận.
- `payroll_bonus_name` lấy tên phần tử tổng. `element1/value1` lưu mã và tổng thưởng, `element2/value2` lưu CurrencyId, `element3/value3` lưu điểm KPI nếu nhập riêng. Vị trí 4–30 lưu các bước trung gian. `description` giữ dấu phiên bản 07D của cấu hình, đầu vào và kết quả.
- Mỗi nhân viên có tối đa một bản ghi hoạt động cho mỗi kỳ gốc. Tính lại giữ ID, hình thức và kỳ nhận. Bản ghi trùng, cũ, khác kỳ, khác lịch sử hoặc kỳ nhận có bảng lương đã khóa cần đối soát thủ công. Preview chỉ đọc. Lưu tính lại trên server trong transaction, kiểm tra token và khóa ghi danh mục cùng nhân viên.
- Chọn `is_bonus` cho các bước tính riêng trên màn hình thưởng. Chỉ bật `is_save_payroll` cho một tổng kiểu Number không âm trong tối đa 28 bước. Công thức thưởng dùng đầu vào gốc, tránh tham chiếu vòng qua ProductBonus hoặc mã lương tháng. Thưởng tính trực tiếp trong lương tháng dùng phần tử thường. Ví dụ tổng thưởng `IF(Efficiency >= EfficiencyRequest, ProductSalary * 0.1, 0)`, `ProductGroupSalary * 0.05` hoặc `KPIMonthFinalResult * 100000`. Tỷ lệ và mức tiền là dữ liệu minh họa.
- Chỉ đưa `ProductBonus` vào công thức lương tháng theo cấu hình của doanh nghiệp. Dùng phần tử thu nhập độc lập, ví dụ `THUONG = ProductBonus`, rồi đưa `THUONG` vào tổng thu nhập đúng một lần. Với Phase 06, khai báo từng mã thu nhập trong chính sách thuế đã xác nhận. PayrollDeductionService và PayrollTaxService xử lý phân loại, ngưỡng miễn và thuế một lần trên tổng. Căn cứ bảo hiểm lấy theo Phase 06.
- Bảng lương lưu dấu phiên bản nguồn trong `payrolls.description`. Khi có cột snapshot Phase 05, `inputs_snapshot` lưu thêm ID giao dịch, phân tích, thành viên hoặc thưởng và dấu phiên bản. Chi tiết và preview cảnh báo khi nguồn lệch. Người có quyền chọn tính lại bản nháp. Các thay đổi nguồn chỉ cập nhật bảng nguồn.

### Kiểm thử thủ công trên môi trường được phép

1. Đối chiếu các bảng trong DDL hiện hữu. Đăng ký [29 mã quyền](../../data/payroll_phase07_permissions.sql) và gán quyền theo đơn vị. Chỉ cấp `.scope_all` cho người có quyền toàn công ty. `.view`, `.preview` và `.calculate` lần lượt cho phép xem, xem trước và lưu kết quả, riêng nhóm cần `.edit` để quản lý thành viên.
2. Tạo sản phẩm A có tiền tệ, đơn giá phiên bản 1 bằng 20 từ 01/12/2026. Nhập giao dịch sản lượng 2,5 ngày 05/12. Mở phân tích tháng 12, chọn đơn vị, lọc nhân viên, xem trước và lưu. Cá nhân có tiền 50. Với 9 giờ hưởng lương và một sản phẩm, hiệu suất tháng là 0,277777. Kiểm tra giao dịch 0, đơn giá khác phiên bản và trường hợp chưa có giờ.
3. Cấu hình TEAM loại Full với ba công thức 07C. Quỹ 1 bằng 100, quỹ 2 bằng 200. Hai nhân viên có 7 công, hệ số 1 và 2, KPI đều 1. Tổng trọng số 21. Người thứ hai nhận 66,6667 và 133,3333. Xem trước, lưu hai lần, kiểm tra số thành viên và chênh lệch. Đổi hệ số sau preview để kiểm tra token hết hiệu lực.
4. Cấu hình thưởng KPI `KPIMonthFinalResult * 100`. Chọn nhân viên, kỳ gốc, tiền tệ, hình thức và KPI 1,25. Xem trước, lưu, mở chi tiết và tính lại. Tổng là 125. Thử chuyển sang tháng 01/2027 cho kỳ gốc tháng 12/2026 trên bộ dữ liệu độc lập. Kiểm tra thưởng tính riêng và thưởng chuyển kỳ ở từng tháng.
5. Kiểm tra đầu vào lương và preview tháng. Với `PaidWorkDay + ProductBonus`, 7 công và 125 tiền thưởng, kết quả mẫu là 132. Lưu bản nháp, thay đổi nguồn, kiểm tra cảnh báo và tính lại. Kiểm tra nhân viên nhóm lương thời gian riêng, người thiếu quyền, bảng lương đã khóa và nhóm có thành viên ngoài phạm vi.
6. Với chính sách thử nghiệm đã xác nhận, kiểm tra khoản thưởng có hạn mức miễn và khoản chịu thuế toàn phần. Đối chiếu từng khoản với snapshot và tổng thực lĩnh. Kiểm tra nhóm lương chỉ dùng thời gian trên cùng bộ dữ liệu.

### Giới hạn và quyết định cần HR xác nhận

C07_Operation chưa có bảng đích đã xác minh. Sản phẩm bắt buộc công đoạn bị chặn. GSDMain, GSDSupport, GSDGroupEmp, GSDEmpFaultQuality, quỹ năng suất chung, vai trò sản xuất, chuyền may, KCS, BWACO và nhiều công đoạn nằm ngoài phạm vi. Phân bổ kiêm nhiệm, chuyển đơn vị hoặc thay đổi hệ số trong một khoảng cần dữ liệu chi tiết hơn. Mỗi kỳ thưởng dùng một tổng, một tiền tệ và một hình thức. Khi thiếu nguồn thưởng, cần khai báo khoản 0 thực sự hoặc dùng nhóm công thức phù hợp. Tách nhóm công thức khi doanh nghiệp có người hưởng lương thời gian độc lập. HR cần xác nhận định mức, cách phân loại thu nhập, khoảng phân bổ độc lập, quy ước chuyển kỳ và kỳ thưởng của dữ liệu cũ. Chưa có nghiệm thu trên dữ liệu ứng dụng, tải lớn hoặc cạnh tranh ghi trên MariaDB. Phase 08 chờ đặc tả.

### Kết quả kiểm thử và danh sách thay đổi

- 07A–D, `PayrollPhase07Test` đạt 13 test / 126 assertion. Kiểm tra quyền, phạm vi, phiên bản đơn giá, công thức, thiếu dữ liệu, phân bổ hai quỹ, chuyển kỳ, làm tròn, rollback, nguồn cũ, tính lại, trùng thưởng và bản ghi đã khóa.
- Payroll đạt 134 test / 1.515 assertion. Test bổ sung trên Phase 06 kiểm tra khoản thưởng miễn có hạn mức, chịu thuế toàn phần, bảo hiểm, snapshot và trùng nguồn. Toàn bộ PHPUnit đạt 620 test / 7.551 assertion trên PHP 8.2.0 và SQLite cô lập.
- Kiểm tra cú pháp 69 file PHP và 7 file JS đạt. Chrome headless với API mô phỏng và dữ liệu fixture đạt 6/6 màn hình. Kiểm tra mở danh sách, chi tiết, preview, lưu và chọn kỳ chuyển. Đã sửa khởi tạo bộ chọn nhân viên trên trang nhóm.
- SQL quyền chạy hai lần trên SQLite cô lập, mỗi lần có 29 mã, không cấp quyền cho vai trò. Không cần DDL hoặc migration bổ sung. `git diff --check` và kiểm tra khoảng trắng file mới đạt.

**Thêm mới (54 file)**

- `data/` `payroll_phase07_permissions.sql`
- `docs/payroll/` `phase-07.md`
- `src/Controller/` `EfficienciesController.php`, `PayrollBonusesController.php`, `ProductAnalysesController.php`, `ProductBonusRatesController.php`, `ProductCalculationTrait.php`, `ProductGroupsController.php`, `ProductPersonalsController.php`
- `src/Model/Entity/` `Efficiency.php`, `ProductBonusRate.php`, `ProductGroup.php`, `ProductPersonal.php`
- `src/Model/Table/` `EfficienciesTable.php`, `PayrollBonusesTable.php`, `ProductAnalysesTable.php`, `ProductBonusRatesTable.php`, `ProductCatalogTable.php`, `ProductGroupsTable.php`, `ProductPersonalsTable.php`
- `src/Policy/` `EfficienciesTablePolicy.php`, `PayrollBonusesTablePolicy.php`, `PayrollProductPolicy.php`, `ProductAnalysesTablePolicy.php`, `ProductBonusRatesTablePolicy.php`, `ProductCalculationPolicy.php`, `ProductGroupsTablePolicy.php`, `ProductPersonalsTablePolicy.php`
- `src/Service/Payroll/` `PayrollBonusService.php`, `ProductAnalysisService.php`, `ProductGroupService.php`
- `src/Service/Payroll/Provider/` `ProductPayrollProvider.php`
- `templates/Efficiencies/` `index.php`
- `templates/PayrollBonuses/` `index.php`
- `templates/ProductAnalyses/` `index.php`
- `templates/ProductBonusRates/` `index.php`
- `templates/ProductGroups/` `index.php`
- `templates/ProductPersonals/` `index.php`
- `templates/element/Efficiencies/` `filters.php`, `form.php`
- `templates/element/PayrollCatalogs/` `product_calculation.php`
- `templates/element/ProductBonusRates/` `filters.php`, `form.php`
- `templates/element/ProductGroups/` `filters.php`, `form.php`, `members.php`
- `templates/element/ProductPersonals/` `filters.php`, `form.php`
- `tests/TestCase/Controller/` `PayrollPhase07Test.php`
- `webroot/js/modules/` `efficiencies.js`, `product-bonus-rates.js`, `product-calculation.js`, `product-groups.js`, `product-personals.js`

**Chỉnh sửa (29 file)**

- `config/` `api.php`, `menu.php`, `routes.php`
- `docs/handover/` `ai-project-context.md`, `development-roadmap.md`, `project-status.md`
- `docs/migration/` `migration-progress.md`, `phase-17-readiness-review.md`
- `src/Controller/` `PayrollSetupActionsTrait.php`
- `src/Model/Table/` `PayrollCatalogTable.php`, `ProductGroupTypesTable.php`, `ProductsTable.php`, `SalaryHistoryTable.php`
- `src/Service/Payroll/` `PayrollCalculationService.php`, `PayrollContextService.php`, `PayrollContextValidator.php`, `PayrollDeductionService.php`, `PayrollFormulaEngine.php`, `PayrollFormulaRegistry.php`, `PayrollFormulaValidator.php`, `PayrollResultService.php`
- `src/Service/Payroll/Provider/` `EmployeeProvider.php`
- `templates/element/PayrollCatalogs/` `page.php`
- `templates/element/PayrollFormulas/` `form.php`
- `templates/element/ProductGroupTypes/` `form.php`
- `tests/TestCase/Controller/` `PayrollPhase06Test.php`
- `tests/TestCase/Service/` `PayrollFormulaTest.php`
- `webroot/js/modules/` `payroll-catalog.js`, `payrolls.js`
