# HRM V2 · Payroll Phase 10 — Final Review, UAT và Production Readiness

29/12/2026 · Nền `981774d` · **Not ready** · Review hoàn tất, chờ duyệt danh sách vấn đề.

[UAT và benchmark](phase-10-uat.md) · [Danh sách vấn đề, cách tái hiện và test đề xuất](phase-10-findings.md) · [Vận hành 15 bước](operations.md) · [Roadmap](../handover/development-roadmap.md)

## Quyết định

Chưa đủ điều kiện đưa phân hệ lương vào production. Đã tái hiện lỗi cộng hai bản lương cùng người và kỳ, cộng trùng thưởng và cộng khác tiền tệ. Chưa xác nhận schema, quyền, chính sách thực tế và số liệu đối soát của HR. Bốn ca kiểm thử cô lập đạt. Cần đóng các vấn đề P0/P1 và hoàn tất nghiệm thu trên bản sao được phép trước khi quyết định phát hành.

| Mức | Số | Điều kiện |
| --- | ---: | --- |
| P0 | 1 | Chặn tổng hợp, xuất và in dữ liệu trùng kỳ. |
| P1 | 4 | Kiểm tra nguồn thưởng, tiền tệ, liên kết lịch sử và cấu hình cộng trùng. |
| P2 | 3 | Đo lại duyệt hàng loạt, xác nhận hiển thị lịch sử và phạm vi tổng hợp. |
| P3 | 1 | Đồng bộ breadcrumb danh mục. |

Phạm vi review gồm [00](phase-00.md), [01](phase-01.md), [02](phase-02.md), [03](phase-03.md), [04](phase-04.md), [05](phase-05.md), [06](phase-06.md), [07](phase-07.md), [08](phase-08.md), [09](phase-09.md), [danh mục](../requirements/payroll-catalogs.md), các SQL và source HRM V2. Khởi đầu Git sạch. Chỉ thêm tài liệu review và cập nhật hồ sơ tiến độ. Fixture, script đo và HTML thử nghiệm nằm trong tmp. Không sửa code, test hiện có hoặc database ứng dụng.

## 1. Kiến trúc và dữ liệu

| Thành phần | Kết quả đối chiếu |
| --- | --- |
| Controller, routes, middleware | 29 controller, 34 màn hình. CRUD qua PayrollSetupActionsTrait hoặc controller danh mục. PayrollsController, PayrollReportsController và ProductCalculationTrait kiểm tra HTTP method, quyền, input trước khi gọi service. Config API đăng ký lỗi theo action. Routes báo cáo GET tường minh, các action CRUD và workflow dựa vào fallback CakePHP và allowMethod. |
| Table và Entity | PayrollCatalogTable dùng chung validation, kiểm tra tham chiếu, khóa ghi danh mục và transaction. SalaryHistoryTable và PayrollEmployeeRecordTable kiểm tra phạm vi và hiệu lực. Entity như BasicSalary chỉ mở WRITE_FIELDS. PayrollsTable khai báo trạng thái, quan hệ và số slot. Kết quả lương do service ghi theo danh sách field xác định. |
| Provider và resolver | PayrollContextService tập hợp theo lô 50. EmployeeProvider xác định lịch sử, SalaryProvider dùng PayrollSalaryResolver, AllowanceProvider dùng PayrollAllowanceResolver. AttendanceProvider đọc header, chi tiết, snapshot trực. InsuranceProvider cấp mức đóng. PayrollPolicyProvider xử lý chính sách và hồ sơ. ProductPayrollProvider đối chiếu phân tích, quỹ, thưởng có cache theo lô. |
| Công thức | Registry định nghĩa biến, Parser dựng cây, Validator kiểm tra kiểu và phụ thuộc, FormulaService sắp bước, Engine và PayrollDecimal thực thi. PayrollDeductionService kiểm tra đồ thị thu nhập và khấu trừ, gọi dịch vụ bảo hiểm và thuế. Chạy thử dùng mẫu tách với dữ liệu thật. |
| Ghi lương | PayrollCalculationService xem trước, kiểm tra token và tính lại trước lưu. Mỗi người có transaction, khóa nhân viên và kiểm tra lại trạng thái. PayrollResultService ghi header, chi tiết và snapshot. PayrollActionHistory ghi sự kiện cùng transaction. PayrollWorkflowService kiểm tra lại từng người dưới khóa. Phân bổ nhóm và thưởng dùng transaction độc lập. |
| Báo cáo và Excel | PayrollReportService đọc theo tháng và lịch sử được phép, kiểm tra dấu kết quả khi có. PayrollExcelExporter dùng cùng projection, ExcelResponseService trả trực tiếp, kiểu chuỗi rõ ràng. PayslipService kiểm tra mẫu và phần tử hiện hành. Phần tổng hợp trùng dữ liệu cần xử lý P10-01. |
| Frontend | Menu, jqxGrid, FormCommon, JqxCommon, GridCommon, ReportGrid, CrudCommon, Axios và Bootstrap modal. Phân trang 50, lọc, trạng thái, thông báo lỗi, thao tác theo quyền. Các trang có xử lý hàng loạt cần đối chiếu số dòng thành công, lỗi và bỏ qua. |

Chưa xác định đoạn mã thừa đủ căn cứ để xóa. Hai nơi đọc kết quả có mục đích khác nhau. Màn hình bảng lương đối chiếu nguồn cho bản chưa khóa, báo cáo đọc dữ liệu lịch sử. Kiểm tra lại token và transaction theo nhân viên phục vụ cô lập lỗi. Chi phí truy vấn khi duyệt cần đo thêm theo P10-06. Khoảng thời gian giữa đọc nguồn và khóa nhân viên khi lưu cần thử trên MariaDB với writer thay đổi công, phụ cấp hoặc chính sách đồng thời. Chưa có bằng chứng sai lệch đồng thời trên hệ thống đích.

## 2. Database và SQL

Cấu hình hiện trỏ tới máy chủ ngoài local, database `hrm_test`, cổng 3306. Kiểm tra metadata local Phase 00 trước đây thuộc `hrm`, không dùng thay cho schema đích. Phiên này kiểm tra MariaDB 10.4.27 trên bản sao fixture Phase 08 trong tmp, named pipe riêng, tắt mạng, xác minh datadir trước khi tạo schema mới. Dừng instance sau khi đo. Bảng permissions, work_histories và payroll_groups là cấu trúc tối thiểu phục vụ thử SQL. Không có dữ liệu nghiệp vụ thật.

| SQL | Kết quả trên schema cô lập | Cần xác minh trên đích |
| --- | --- | --- |
| [17 bảng nghiệp vụ](HRM_V2_Payroll_Business.sql) | 426 cột gốc, 66 index. Đủ 19/19 cột tiền chuẩn hóa DECIMAL(20,4) nullable. Tổng 26 cột DECIMAL(20,4) nullable trong 17 bảng, gồm 7 cột tiền có sẵn. | So sánh từng cột, default, signedness, độ dài, nullability, thứ tự index, engine, collation. |
| [9 danh mục](../../data/reference/payroll/HRM_V2_Payroll_Catalogs.sql) | 116 cột, 34 index. payroll_groups là bảng hiện hữu riêng. | Đối chiếu bảng có sẵn và kiểu audit. IF NOT EXISTS không nâng cấp bảng cũ. |
| [Index lịch sử](../../data/payroll_phase00.sql) | Thêm đủ hai index theo nhóm/mẫu, ngày hiệu lực và cờ xóa. Lần hai NO CHANGE. | Kiểm tra cột đầu BTREE, tên và thứ tự. Phase 00 đã xác nhận local. |
| [Snapshot](../../data/payroll_detail_snapshot_optional.sql) | 5 cột nullable trên payroll_detail_items. Tên VARCHAR(500), kiểu VARCHAR(32), biểu thức VARCHAR(1000), thứ tự INT, đầu vào TEXT. | Đủ 5 cột để dùng chính sách, duyệt và khóa. Dữ liệu cũ có thể thiếu metadata. |
| [Phase 06](../../data/payroll_phase06_proposal.sql) | payroll_policies, payroll_employee_profiles, payroll_dependents, payroll_period_confirmations. 61 cột, 10 index, 12 CHECK. | Đối chiếu [preflight 06](../../data/payroll_phase06_preflight.sql), hiệu lực, xác nhận, JSON, ngày trả, mã người phụ thuộc. |
| [Phase 08](../../data/payroll_phase08_proposal.sql) | payroll_action_logs có 10 cột, 2 index, ID BIGINT UNSIGNED, dấu nguồn và dấu kết quả CHAR(64). | Đối chiếu [preflight 08](../../data/payroll_phase08_preflight.sql), trạng thái, trùng kỳ, lịch sử thiếu hoặc lệch. |
| Quyền 00–09 | 10 file đăng ký, chạy hai lượt đều có 154 mã phân biệt, không gán vai trò. | So khớp từng mã và vai trò, kiểm tra quyền người dùng riêng và quyền ADMIN. |

Tổng 31 bảng từ DDL, 618 cột sau snapshot, 112 index gồm khóa chính. Cả 31 bảng InnoDB, không có FK vật lý. Hai UNIQUE nghiệp vụ là `uq_payroll_detail_items_slot` và `uq_payroll_period_employee_month`, cùng bao phủ bản xóa mềm. Lịch sử audit ghi nối tiếp. Kiểm tra số kỳ trùng và liên kết mồ côi trên schema mới trả 0 vì bảng mới rỗng. Kết quả đó chưa chứng minh dữ liệu đích sạch.

Giữ 30 cặp element/value trên payrolls và payroll_bonuses, value VARCHAR(100) nullable. Thành phần theo kiểu công thức, không ép toàn bộ sang số. Hệ số, KPI và các slot trung gian dùng scale riêng. Dữ liệu cũ cần kiểm tra mã, kiểu và giá trị, đặt riêng trường hợp không nhận diện được. Kiểm tra is_deleted 0/NULL theo từng bảng, tránh khôi phục nhầm dòng đã xóa.

**SQL còn thiếu.** Chưa xác định file DDL bắt buộc nào thiếu trong repo. Chưa thể kết luận file nào chưa được áp dụng trên đích. Bản kiểm tra SQL đích cần lấy metadata và đối chiếu với danh sách bên dưới. Chưa đề xuất ALTER hoặc index mới khi chưa có EXPLAIN và quy tắc xử lý bản trùng. Chỉ cấp quyền sau khi duyệt.

- Danh mục và thiết lập. [Catalog](../../data/payroll_catalog_permissions.sql), [Setup](../../data/payroll_employee_setup_permissions.sql), [Allowance](../../data/payroll_employee_allowance_permissions.sql).
- Tính lương. [Formula](../../data/payroll_formula_permissions.sql), [Context](../../data/payroll_context_permissions.sql), [Monthly](../../data/payroll_monthly_permissions.sql).
- Nghiệp vụ tiếp theo. [06](../../data/payroll_phase06_permissions.sql), [07](../../data/payroll_phase07_permissions.sql), [08](../../data/payroll_phase08_permissions.sql), [09](../../data/payroll_phase09_permissions.sql).

### Đối soát chỉ đọc cho DBA

Trên bản sao được phép, so sánh metadata của 31 bảng và bảng nguồn với DDL. Kiểm tra tên bảng thiếu bằng cách so danh sách với toàn bộ CREATE TABLE, kể cả khi truy vấn metadata không trả dòng. Chỉ xuất số đếm và metadata, không xuất nội dung lương. Các câu dưới đây là mẫu để DBA kiểm tra thủ công. Chạy phần kiểm tra liên kết khi đã xác minh bảng và field.

```sql
SELECT DATABASE(), VERSION();
SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE();
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME, ORDINAL_POSITION;
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, INDEX_TYPE
FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
SELECT TABLE_NAME, CONSTRAINT_TYPE, COUNT(*)
FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
GROUP BY TABLE_NAME, CONSTRAINT_TYPE;
SELECT COUNT(*) AS unlinked_payrolls
FROM payrolls p LEFT JOIN work_histories w
  ON w.id = p.work_history_id AND w.employee_id = p.employee_id AND COALESCE(w.is_deleted, 0) = 0
WHERE p.is_deleted = 0 AND w.id IS NULL;
SELECT COUNT(*) AS orphan_details
FROM payroll_details d LEFT JOIN payrolls p ON p.id = d.payroll_id AND p.is_deleted = 0
WHERE d.is_deleted = 0 AND p.id IS NULL;
SELECT COUNT(*) AS orphan_items
FROM payroll_detail_items i LEFT JOIN payroll_details d ON d.id = i.payroll_detail_id AND d.is_deleted = 0
WHERE i.is_deleted = 0 AND d.id IS NULL;
SELECT COUNT(*) AS duplicate_bonus_periods
FROM (SELECT employee_id, year, month FROM payroll_bonuses
      WHERE is_deleted = 0 GROUP BY employee_id, year, month HAVING COUNT(*) > 1) x;
SELECT COUNT(*) AS duplicate_members
FROM (SELECT product_group_id, employee_id FROM product_group_details
      WHERE is_deleted = 0 GROUP BY product_group_id, employee_id HAVING COUNT(*) > 1) x;
SELECT COUNT(*) AS duplicate_settings
FROM (SELECT payroll_table_id, formula_id FROM payslip_visibilities
      WHERE is_deleted = 0 GROUP BY payroll_table_id, formula_id HAVING COUNT(*) > 1) x;
```

Kiểm tra thêm bản lương trùng theo preflight 08, lịch sử chồng lấn, mã công thức trùng khi bỏ qua hoa thường, policy giao hiệu lực, đăng ký người phụ thuộc trùng, phụ cấp cùng kỳ và tiền tệ thiếu. So sánh liên kết employee_id, work_history_id, nhóm, mẫu và đơn vị trong từng khoảng. Kiểm tra đủ audit mới nhất cho bản V2 có dấu A8. Dừng và lập danh sách đối soát nếu có sai lệch.

## 3. Nghiệp vụ và hướng dẫn cấu hình

Thực hiện trên kỳ thử đã được phê duyệt. Mỗi bước cần xác nhận dữ liệu trước khi đi tiếp. Các bước đầu được kiểm tra qua regression riêng. Bốn ca UAT bắt đầu từ bảng công đã lưu. Chi tiết thao tác tại [hướng dẫn vận hành](operations.md).

| Bước | Thao tác và kiểm tra |
| --- | --- |
| 1. Hồ sơ nhân viên | Kiểm tra mã, đơn vị, ngày vào/nghỉ, tài khoản liên kết. Nhân viên mới hoặc nghỉ giữa kỳ cần kiểm tra thời gian thực tế. |
| 2. Hợp đồng | Đối chiếu lịch sử, loại, ngày hiệu lực, phụ lục và cờ tham gia bảo hiểm. Xác nhận khi có nhiều hợp đồng giao kỳ. |
| 3. Lịch sử làm việc | Chọn đúng đơn vị, chức vụ, nhóm và mẫu. Kiểm tra khoảng trống, chồng lấn, chuyển giữa kỳ. Chặn nhiều lịch sử khi chưa có quy tắc phân bổ. |
| 4. Phương thức công | Kiểm tra ca, yêu cầu IN/OUT, lịch, phương thức tính và ngày hiệu lực. Đối chiếu miễn chấm công và ca qua đêm. |
| 5. Phân tích ngày công | Kiểm tra log thiếu, đi trễ, về sớm, tăng ca, nghỉ, trực và ra trực. Xử lý bất thường trước khi chốt công. |
| 6. Bảng công tháng | Lưu header và chi tiết. Đối chiếu công chuẩn, thực tế, hưởng lương, giờ theo loại. Payroll đọc PaidWorkDay từ attendances, giữ điều chỉnh đã có. |
| 7. Phép năm | Đối chiếu ngân sách, phát sinh, đã dùng và còn lại. Kiểm tra số công phép đã vào bảng công. Chỉ dùng các biến phép đã có nguồn xác nhận. |
| 8. Phương thức lương | Thiết lập sal_grade_types và sal_grades theo hiệu lực. Chọn đúng phương thức cuối kỳ và nhóm áp dụng. |
| 9. Lương cơ bản | Ghi mức, ngày hiệu lực, tiền tệ, hệ số. Khi thay đổi giữa kỳ, dùng mốc BasicSalary_n có quy tắc được duyệt. Chặn dùng New/Old thay toàn kỳ. |
| 10. Lương bảo hiểm | Xác nhận mức đóng, tiền tệ, mốc hiệu lực và căn cứ. Tỷ lệ lưu cũ chưa đủ để tự suy ra chính sách. |
| 11. Phụ cấp | Tách thường xuyên, bất thường và vị trí trên mức lương. Xác nhận khoản phát sinh, kỳ, loại tiền, khoản tạm ứng và cờ thuế. |
| 12. Nhóm lương | Kiểm tra danh mục, mẫu và ID trên lịch sử. Chọn đúng nhóm cho mỗi công thức, rà soát dùng chung và riêng. |
| 13. Công thức | Trong Công thức lương, kiểm tra mã, thứ tự, kiểu, đơn vị, phụ thuộc, cờ lưu, thống kê, thưởng và hiển thị phiếu. Chạy thử trước khi lưu. |
| 14. Bảo hiểm và thuế | Phê duyệt policy, hồ sơ, người phụ thuộc, ngày chi trả, căn cứ và khoản khấu trừ. Kiểm tra kỳ thuế và kỳ lương độc lập. |
| 15. Lương theo kết quả | Khi áp dụng, xác nhận định mức, đơn giá, khối lượng, hiệu suất, quỹ và thành viên. Lưu phân tích, kiểm tra tổng phân bổ trên toàn nhóm. |
| 16. Thưởng | Xác nhận KPI, tổng thưởng, kỳ gốc và kỳ nhận. Chọn Monthly, Transfer hoặc Separate. Thưởng riêng tách khỏi lương tháng. |
| 17. Kiểm tra đầu vào | Mở Kiểm tra dữ liệu lương. Kiểm tra thiếu, không áp dụng, xung đột, nguồn chưa hỗ trợ. Sửa ở nguồn và tải lại. |
| 18. Tính lương | Xem trước theo lô 50. Kiểm tra chi tiết, xác nhận token rồi lưu Draft. Tính lại chỉ cho bản nháp hợp lệ. |
| 19. Duyệt | Đối soát tổng thu nhập, BH, thuế, khấu trừ và thực lĩnh. Kiểm tra phạm vi, preview, xác nhận và audit từng người. |
| 20. Khóa | Chỉ khóa bản Approved đồng bộ. Đối chiếu nhân viên chưa tính. Mở khóa và hủy duyệt cần quyền, lý do và token mới. |
| 21. Báo cáo | Mặc định Locked. Đối chiếu số người distinct, số bảng lương, tiền tệ và các phần tử có đủ căn cứ tổng hợp. |
| 22. Excel | Áp dụng bộ lọc, xuất toàn bộ trang, kiểm tra số dòng, định dạng, tổng và dữ liệu ẩn theo quyền. |
| 23. Phiếu | Bật cờ, cấu hình tab, thứ tự, in đậm và mẫu. Xem trước, in A4 và tải HTML theo quyền. Kiểm tra phần tử ẩn và trạng thái. |

### Công thức và tiền

Với fixture đầy đủ danh mục thử, 152 biến Registry có đủ mã, nhãn, mô tả, đơn vị, nguồn và ví dụ. Đây là kiểm tra sự hiện diện của metadata. Cần HR xác nhận ý nghĩa và đơn vị theo dữ liệu thực tế. Mã danh mục trùng hoặc sai định dạng sinh cảnh báo. Biến indexed có mô tả mẫu, cần đối chiếu khả năng cấp dữ liệu thật với provider. Mã kỳ trước có nguồn giả lập, thiếu ví dụ và đơn vị trong metadata do Validator tạo. Chưa có nguồn kỳ trước được duyệt cho tính tháng.

Parser giới hạn 1.000 ký tự, 512 token, độ sâu 32. Engine chỉ thực thi cây định kiểu, không thấy eval hay thực thi PHP động trong đường tính. IF, AND, OR ngắn mạch. Kiểm tra vòng lặp, thứ tự, mã trùng, chia 0, tràn và kiểu. BCMath dùng scale trung gian 24, tối đa 16 chữ số nguyên, làm tròn từng bước đến 4 chữ số lẻ theo quy tắc nửa ra xa 0. Chính sách có precision riêng. NULL thiếu nguồn bị chặn, 0 hợp lệ. Quy tắc làm tròn cuối cùng cần duyệt theo nghiệp vụ.

Tổng thu nhập, khấu trừ và thực lĩnh theo đồ thị xác nhận Phase 06. BH doanh nghiệp không trừ vào thực lĩnh. Thử thêm BH doanh nghiệp vào D và cộng trùng EX vào G đều bị chặn. Thuế và tạm ứng tính một lần trong ca NV04. Cần kiểm tra độc lập nguồn trùng trong cùng biểu thức và khác loại tiền theo P10-02, P10-03 và P10-05.

Chỉ dùng policy Approved đúng hiệu lực. Bảo hiểm căn cứ kỳ lương, thuế căn cứ ngày trả đã xác nhận. Nhóm không có policy hiệu lực tiếp tục luồng Phase 05. Không có tài liệu phê duyệt riêng của đơn vị trong fixture để xác nhận tỷ lệ đang dùng. Đối chiếu hồ sơ [Phase 06](phase-06.md) với văn bản, quyết định và bảng tham số được HR phê duyệt cho từng ngày áp dụng. Không kích hoạt tỷ lệ mẫu.

## 4. Quyền, bảo mật và giao diện

Đối chiếu `config/api.php`, routes, menu, Policy, PermissionService và thao tác trực tiếp. 257 yêu cầu với tài khoản đang hoạt động không có quyền, gồm 34 trang và 223 lượt API, đều 403. Ma trận thử bao gồm mỗi action đã đăng ký từ Efficiencies đến Procedures, mở rộng báo cáo theo từng loại, cả in và xem phiếu. Dùng đúng HTTP method, CSRF thử, ID mẫu, workflow-preview với action approve. Kiểm tra quyền từng hành động và phạm vi qua integration test hiện có. Môi trường thử không phản ánh vai trò thực tế.

| Nhóm | Kiểm tra |
| --- | --- |
| Danh mục, lương và phụ cấp | Quyền xem, thêm, sửa, xóa, xuất theo module. Màn hình lịch sử lương dùng cây đơn vị hiện tại của nhân viên. Xác nhận riêng quyền toàn công ty. |
| Kiểm tra đầu vào | payroll_contexts.view cho danh sách có lương cơ bản và bảo hiểm. detail, export, scope_all tách riêng. |
| Bảng lương | payrolls.view đã cho xem các giá trị lưu tổng hợp. detail cho phép xem chi tiết. preview, calculate, recalculate, approve, revoke_approval, lock, unlock và audit_view kiểm tra ở server. |
| Bảo hiểm, thuế và kết quả | Quyền theo từng màn hình. Xác nhận hồ sơ và chính sách có quyền riêng. Lọc nhân viên, đơn vị, lịch sử và nhóm. Tổng quỹ cần toàn bộ thành viên hợp lệ. |
| Báo cáo | Từng quyền xem, thêm export và unlocked_view khi cần. Lọc theo nhân viên trong tổng hợp và drill-down cần detail_view. Thử ngoài đơn vị trả tập rỗng. |
| Phiếu | payslips.view, preview và print. Bản chưa khóa chỉ xem trước. ID ngoài phạm vi hoặc sai kỳ trả 404. Đổi trạng thái trong URL không cho in bản nháp. |

PermissionService kiểm tra tài khoản hoạt động, ADMIN, quyền riêng Allow/Deny rồi quyền role. ADMIN có quyền toàn bộ trước khi xét Deny. Scope_all mở rộng cây đơn vị. Nhóm lương là bộ lọc, chưa có phân quyền riêng theo nhóm. Cần xác nhận với HR nếu có yêu cầu tách nhóm trong cùng đơn vị. Dữ liệu theo lịch sử có thể khác phạm vi màn hình thiết lập theo đơn vị hiện tại.

Kiểm tra đổi employee_id, payroll_id, bộ lọc, quyền export, thao tác lặp, audit và phiếu chương trình. Thử token cũ tính lại sau khóa, 0 bản ghi thành công. Không thấy ghi tiền lương trực tiếp vào log trong service đã rà soát. Kiểm tra cấu hình debug, log truy vấn, cache và proxy trên đích. XLSX dùng text rõ ràng cho chuỗi, mã và số dài, stream private no-store. Kiểm tra thêm header cache ở các endpoint CRUD nhạy cảm và nơi lưu file tải về.

Chrome headless 1366×950 với API mô phỏng đạt 34/34 màn hình. Kiểm tra 9 danh mục, 4 thiết lập, 2 phụ cấp, 1 công thức, 1 kiểm tra đầu vào, 4 màn hình Phase 06, 6 kết quả, 1 bảng lương và 6 báo cáo/phiếu. Các ca mô phỏng kiểm tra jqxGrid, lọc, phân trang, modal, thông báo, thao tác và trạng thái theo từng màn hình. Màn hình kết quả sử dụng thuật ngữ Lương theo kết quả, Khối lượng công việc, Hiệu suất và Phân bổ lương thưởng nhóm. Danh mục còn breadcrumb cũ theo P10-09. Chưa xác minh bằng trình duyệt trên môi trường thật, thiết bị di động, máy in hoặc tải lớn qua HTTP.

## 5. Regression và điều kiện phát hành

| Kiểm tra | Kết quả |
| --- | --- |
| PHP lint trên src, config, templates và tests được Git theo dõi | 885 file, 0 lỗi |
| PHPUnit với --filter Payroll | 157 test, 1.799 assertion |
| PHPUnit toàn dự án | 643 test, 7.835 assertion |
| Git | git diff --check đạt. Kiểm tra riêng whitespace tài liệu mới. |

Chạy `php vendor/bin/phpunit --do-not-cache-result` và thêm `--filter Payroll` cho regression. Suite toàn dự án bao gồm nhân sự, hợp đồng, công, phép, tăng ca, trực, ra trực và báo cáo công. Các test cũ giữ nguyên. Xem [kết quả UAT và benchmark](phase-10-uat.md) để đối chiếu phép tính, thời gian, memory và query.

### Checklist production

- [ ] Chủ nghiệp vụ duyệt [danh sách vấn đề](phase-10-findings.md), xử lý P0/P1 và chạy lại test tái hiện. Xác nhận mức chấp nhận P2/P3.
- [ ] DBA xác nhận môi trường, schema, quyền đọc, backup và thử phục hồi. Đối chiếu 31 bảng, bảng nguồn, snapshot, index và 154 quyền. Kiểm tra dữ liệu trùng, thiếu lịch sử, kỳ chưa xác minh và audit.
- [ ] Nếu thiếu cấu trúc, lập danh sách chênh lệch, phê duyệt SQL tương ứng trên bản sao trước. Không chạy lại DDL đã có. Với snapshot thiếu một phần, xử lý riêng. Kiểm tra khóa DDL, thời gian gián đoạn và kế hoạch phục hồi.
- [ ] HR ký xác nhận nguồn công, phân kỳ, các khoản trùng nguồn, tiền tệ, làm tròn, chính sách theo ngày, kỳ chi trả, mẫu phiếu và quyền xem tổng hợp. Xác nhận xử lý dữ liệu legacy.
- [ ] Quản trị viên kiểm tra tài khoản, quyền kế thừa, ADMIN, Deny, scope_all và trường nhạy cảm. Thử lại ma trận quyền với người dùng thật trên bản sao, kể cả thay đổi đơn vị và nhóm.
- [ ] Xác nhận phiên bản PHP web, BCMath, timezone, memory, timeout, quyền thư mục cache, session, CSRF, HTTPS, cấu hình log, tắt debug và bảo vệ dữ liệu xuất.
- [ ] HR và kế toán chạy đủ 23 bước trên bản sao, thêm trường hợp chuyển đơn vị, nghỉ việc, khác loại tiền, trùng kỳ, thuế khác tháng và thu hồi quyền. Ký đối chiếu từng khoản. Kiểm tra in và xuất thực tế.
- [ ] Đo 1, 100, 500 người trên MariaDB đích tương đương. Đo duyệt, khóa, tải nhiều tháng, xuất Excel, nhóm lớn và cạnh tranh ghi. Xác nhận thời gian đáp ứng, batch, timeout và EXPLAIN.
- [ ] Duyệt kế hoạch phát hành, cửa sổ triển khai, phiên bản, quyền, rollback và người chịu trách nhiệm. Kiểm tra lại phiên bản schema và quyền sau triển khai. Theo dõi lỗi, số bản ghi và audit. Dừng nếu phát hiện chênh lệch tiền, dữ liệu hoặc quyền.

### Giới hạn

Chưa hỗ trợ tự phân bổ nhiều lịch sử trong kỳ, tự quy đổi tiền tệ, lấy kết quả kỳ trước khi tính thật, tự phân bổ phụ cấp một phần kỳ hoặc công đoạn bắt buộc thiếu mapping. Khóa theo bảng lương nhân viên. Không có khóa toàn kỳ, thanh toán, chuyển khoản ngân hàng, kê khai chính thức, quyết toán năm, gửi mail, công bố hoặc tự xem phiếu. Thưởng Separate độc lập với bảng lương khóa. Chính sách và mẫu cần xác nhận trước khi nghiệm thu.

**Điểm dừng Phase 10** · Chờ người dùng duyệt danh sách vấn đề. Chưa triển khai sửa lỗi, phân quyền, chính sách hoặc SQL trên ứng dụng.
