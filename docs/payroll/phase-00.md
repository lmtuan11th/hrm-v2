# Payroll Phase 00 — Chuẩn hóa dữ liệu và thiết kế kiến trúc

Ngày 26/12/2026 · Nền `c328212` · **COMPLETED**. Người dùng xác nhận đã tạo lại 17 bảng và bổ sung hai index trên `work_histories` bằng Navicat. Kiểm tra metadata chỉ đọc trên MariaDB 10.4.27 local `hrm` xác nhận 426 cột, 66 index, 19 cột tiền DECIMAL(20,4) nullable và cả hai index lịch sử. Tiền lương lưu dạng số. [Phase 01](phase-01.md) sử dụng schema đã chuẩn hóa. Các bước Navicat bên dưới là hồ sơ thực hiện, không chạy lại.

## 1. Hiện trạng đã kiểm tra

Đợt kiểm tra ban đầu đối chiếu DDL gốc với metadata của datasource hiệu lực `hrm` trên localhost:3306, MariaDB 10.4.27, driver CakePHP MySQL, PHP 8.2.0 và CakePHP 5.4.3. Chỉ đọc `information_schema` và đếm bản ghi trong transaction chỉ đọc. File SQL gốc đã được áp dụng trước đợt này. Bản [DDL 17 bảng](HRM_V2_Payroll_Business.sql) hiện tại là bản đã chuẩn hóa. Thông tin bên dưới ghi lại trạng thái trước chuẩn hóa. [Quyết định dùng chung database](../migration/database-reuse-decision.md)

**Trước chuẩn hóa, 17/17 bảng đã tồn tại, 426 cột, 64 index kể cả khóa chính.** Tên, kiểu, nullable, thứ tự cột index và tính duy nhất khớp DDL gốc sau khi bỏ độ rộng hiển thị của số nguyên MariaDB. Mỗi bảng có `id INT UNSIGNED AUTO_INCREMENT` làm PK, `created_by` và `modified_by` là INT UNSIGNED nullable, `created` và `modified` là DATETIME nullable, `is_deleted TINYINT(1) NOT NULL DEFAULT 0`. Tất cả dùng InnoDB, utf8mb4 và quan hệ logic. Chưa có bản ghi trong cả 17 bảng. Số liệu này chỉ mô tả môi trường local tại thời điểm kiểm tra.

| Bảng | Cột | Index trước → sau | Vai trò |
| --- | ---: | ---: | --- |
| `sal_grades` | 11 | 4 | Phương thức theo hiệu lực |
| `basic_salaries` | 31 | 3 | Lương cơ bản, 9 vị trí phụ cấp, tiền tệ và hệ số |
| `insurance_salaries` | 13 | 3 | Mức đóng và tỷ lệ bảo hiểm |
| `employee_usual_allowances` | 14 | 4 | Phụ cấp thường xuyên theo khoảng ngày |
| `employee_unusual_allowances` | 14 | 4 | Phụ cấp bất thường theo khoảng ngày |
| `payroll_formulas` | 23 | 3 | Thành phần, nhóm, thứ tự và kiểu kết quả |
| `payslip_visibilities` | 11 | 4 | Hiển thị thành phần trên mẫu |
| `efficiencies` | 24 | 3 | Hệ số theo năm, khoảng ngày và 12 tháng |
| `product_bonus_rates` | 19 | 4 | Đơn giá, định mức và các khoản thưởng theo sản phẩm |
| `product_personals` | 25 | 5 | Nguồn sản phẩm cá nhân theo ngày, phiên bản và công đoạn |
| `product_analyses` | 34 | 4 | Phân tích theo nhân viên, lịch sử, đơn vị và tháng |
| `product_groups` | 19 | 4 | Quỹ nhóm, kỳ, loại nhóm và tiền tệ |
| `product_group_details` | 21 | 4 | Phân bổ theo nhóm và nhân viên |
| `payrolls` | 72 | 4 → 5 | Đầu bảng lương theo tháng và lịch sử công tác |
| `payroll_details` | 10 | 3 | Nhóm chi tiết thuộc bảng lương |
| `payroll_detail_items` | 10 | 3 → 4 | Một thành phần trên mỗi dòng, giữ vị trí legacy |
| `payroll_bonuses` | 75 | 5 | Đầu bảng thưởng theo kỳ và lịch sử công tác |

### Danh mục và lịch sử đã có

- `sal_grade_types` là phương thức lương. `sal_grades` liên kết nhân viên với phương thức theo `date_effective`. `payroll_groups` xác định nhóm áp dụng công thức. `payroll_tables` là mẫu bảng lương. `payroll_formulas` chứa thành phần, kiểu kết quả, thứ tự và phạm vi nhóm.
- `payroll_groups` có `code VARCHAR(32)`, `payroll_group_name VARCHAR(100)`, `description VARCHAR(100)`, audit người dùng VARCHAR(32), ngày DATETIME, `is_deleted` nullable và index riêng cho code, cờ xóa. Giữ bảng và độ dài hiện hữu. Mức 255 chỉ là đề xuất khi thiếu bảng. Chưa có DDL gốc C07_PayrollGroup để kết luận tương đương đầy đủ.
- Không có nhóm đang hoạt động, mã thiếu hay mã trùng. Khi mở writer, dùng `PayrollCatalogTable`, `Rules::uniqueActive` theo code đã trim trên cờ xóa 0/NULL, khóa catalog theo database và transaction. Mã trùng trả 409. Giữ audit theo schema và bảo vệ tham chiếu lịch sử. CRUD nhóm lương đã triển khai trong Phase 01.
- `work_histories.payroll_group_id` và `payroll_table_id` đã là INT UNSIGNED nullable. Cả 4 lịch sử hoạt động đều NULL ở cả hai trường. Không có tham chiếu khác NULL bị mồ côi. Hai cột được dùng trong `WorkHistoriesTable::REFERENCES`, `WorkHistory` và `WorkHistoryService`. Hồ sơ nhân viên cũng có hai ID dạng INT signed. Giữ signedness hiện hữu, kiểm tra ID dương và cùng nhân viên khi nối.
- Chọn lịch sử có hiệu lực theo `date_effective`, `date_expiry` và phạm vi kỳ. Kiểm tra `attendances.work_history_id` cùng nhân viên, lịch sử bị xóa, thay đổi giữa kỳ và lần tính lại. Nếu thiếu hoặc mâu thuẫn, đưa vào danh sách cần xác nhận. Không tự gán nhóm từ hồ sơ hiện tại, vị trí, chức danh hay `sal_grades`.
- `WorkHistoryService::delete` đã kiểm tra hợp đồng, phụ lục và bảng công. Trước khi có dữ liệu Payroll, cần duyệt bổ sung bảo vệ lịch sử đã được `payrolls`, `payroll_bonuses`, `product_personals` và `product_analyses` tham chiếu. Cần bảo vệ mẫu bảng lương được `payslip_visibilities` sử dụng và danh mục được hồ sơ lương tham chiếu. Phase này giữ nguyên các writer đang hoạt động.

## 2. DDL tạo mới và index lịch sử

[DDL tạo mới 17 bảng](HRM_V2_Payroll_Business.sql) tích hợp 19 cột tiền và hai index nghiệp vụ ngay trong CREATE TABLE. [SQL riêng cho work_histories](../../data/payroll_phase00.sql) kiểm tra và thêm hai index lịch sử nếu thiếu. Phương án này thay thế script chuyển đổi cấu trúc trước đây. **Chưa chạy hai file trên `hrm`.**

| Bảng | Cột đổi sang DECIMAL(20,4) NULL DEFAULT NULL | Kiểu trước chuẩn hóa | Số cột |
| --- | --- | --- | ---: |
| `basic_salaries` | `basic_salary`, `allowance_value1` đến `allowance_value9` | VARCHAR(100) | 10 |
| `insurance_salaries` | `insurance_salary` | VARCHAR(100) | 1 |
| `employee_usual_allowances` | `amount` | VARCHAR(50) | 1 |
| `employee_unusual_allowances` | `amount` | VARCHAR(100) | 1 |
| `product_groups` | `salary_budget`, `salary_budget2`, `salary_productivity`, `salary_productivity_other` | VARCHAR(100) | 4 |
| `product_group_details` | `amount_salary`, `amount_salary2` | VARCHAR(100) | 2 |

Tiền dùng DECIMAL(20,4) và truyền dưới dạng chuỗi thập phân để bảo toàn độ chính xác. Không dùng FLOAT/DOUBLE cho tiền, không mã hóa từng trường theo .NET. Giữ DECIMAL(20,6) cho hệ số, số lượng, giờ, KPI và đại lượng chính xác cao. `product_personals.amount1…8` và `product_analyses.amount1…8` đang là DECIMAL(20,6). Mã cũ có sử dụng đơn giá và kết quả trung gian trong các vị trí này. Cần xác nhận đơn vị từng vị trí trước khi xem xét thu hẹp scale. Các DOUBLE trên danh mục ngạch có sẵn nằm ngoài 17 bảng.

Giữ nguyên `payroll_formulas.formula`, `payroll_detail_items.element/value` và 30 cặp `elementN/valueN` trên mỗi bảng `payrolls`, `payroll_bonuses`. Trường động có thể biểu diễn số, chuỗi, ngày hoặc NULL. Phase sau cần định kiểu theo `formula_type`, quy tắc ngày tháng, giá trị 0 và giá trị vắng. Không tự giải mã hoặc nhập chuỗi mã hóa cũ vào trường tiền.

### Index và định danh

| Phạm vi | Index đã có | Bổ sung trong SQL |
| --- | --- | --- |
| `payrolls` | `(employee_id, payroll_month, is_deleted)`, `(payroll_month, is_deleted)` | `idx_payrolls_history_month (work_history_id, payroll_month, is_deleted)` |
| `payroll_details` | `(payroll_id, is_deleted)` | Giữ nguyên |
| `payroll_detail_items` | `(payroll_detail_id, is_deleted)`, UNIQUE `(payroll_detail_id, slot_no)` | `idx_payroll_detail_items_element (element, is_deleted)` |
| `work_histories` | `(employee_id, date_effective)`, `(org_structure_id, date_effective)` | `idx_work_histories_payroll_group (payroll_group_id, date_effective, is_deleted)` và `idx_work_histories_payroll_table (payroll_table_id, date_effective, is_deleted)` |

Khóa nghiệp vụ đề xuất cho `payrolls` là `(employee_id, payroll_month, work_history_id)`. Cần xác nhận định dạng tháng DATETIME, nhiều lịch sử, nhiều phiên tính, bản điều chỉnh, NULL và xóa mềm trước khi đặt UNIQUE. Giữ `slot_no SMALLINT UNSIGNED` để ánh xạ 200 vị trí legacy theo dòng. Unique hiện có bao gồm cả dòng đã xóa mềm. Khi nhập lại một vị trí cần chốt cách khôi phục hoặc cập nhật dòng cũ.

## 3. Quan hệ dữ liệu

Mũi tên đi từ bản ghi phụ thuộc đến bản ghi được tham chiếu. Các liên kết dưới đây là logic, không bổ sung FK vật lý.

```mermaid
flowchart LR
    H[work_histories] --> E[employees]
    H --> G[payroll_groups]
    H --> T[payroll_tables]
    H --> O[org_structures]
    A[attendances] --> H
    A --> E
    S[sal_grades] --> E
    S --> ST[sal_grade_types]
    F[payroll_formulas] --> G
    V[payslip_visibilities] --> F
    V --> T
    P[payrolls] --> E
    P --> H
    D[payroll_details] --> P
    I[payroll_detail_items] --> D
    B[payroll_bonuses] --> H
    B --> E
```

- `basic_salaries`, `insurance_salaries` và hai bảng phụ cấp nhân viên dùng `employee_id`. Các ID tiền tệ liên kết `currencies` theo từng khoản. `usual_allowance_id` và `unusual_allowance_id` trỏ tới hai danh mục độc lập.
- `product_bonus_rates` dùng sản phẩm, đơn vị và hiệu lực. `product_personals` dùng nhân viên, lịch sử, sản phẩm, đơn vị và `operation_id`. `product_analyses` sử dụng nhân viên, lịch sử, đơn vị và tháng. `efficiencies` cung cấp hệ số theo khoảng hiệu lực và thâm niên.
- `product_groups` tham chiếu đơn vị, tiền tệ và `product_group_types`. `product_group_details.product_group_id` trỏ về nhóm và mỗi dòng có nhân viên, tiền tệ riêng. `payroll_detail_items.element` là mã thành phần đã lưu, chưa có FK tới công thức. Không suy diễn tên, kiểu hay giá trị lịch sử từ catalog hiện tại.
- Luồng đọc kết quả là `payrolls → payroll_details → payroll_detail_items`. `payroll_bonuses` có kỳ và lịch sử riêng. Audit của 17 bảng dùng ID số. Nhập dữ liệu cũ cần mapping GUID và người tạo/sửa, đối chiếu orphan trước khi chấp nhận.

## 4. Kiến trúc dự kiến

Namespace `App\Service\Payroll` tại `src/Service/Payroll/`. Thiết kế dưới đây đã có PayrollSalaryResolver trong Phase 01. Engine và các provider còn lại chờ đặc tả. Kế thừa cấu trúc CakePHP 5 và quy chuẩn [backend](../development/controller-standard.md), [API](../development/api-error-integration.md), [UI](../development/crud-ui-pattern.md).

```mermaid
flowchart TD
    API[Controller và Policy] --> Scope[Phạm vi nhân viên và đơn vị]
    Scope --> Calc[PayrollCalculationService]
    Calc --> Ctx[PayrollContextService]
    Ctx --> EMP[EmployeeProvider]
    Ctx --> ATT[AttendanceProvider]
    Ctx --> ALW[AllowanceProvider]
    Ctx --> INS[InsuranceProvider]
    Ctx --> PRD[ProductProvider]
    Ctx --> KPI[KpiProvider]
    Ctx --> Resolver[PayrollSalaryResolver]
    Calc --> Engine[PayrollFormulaEngine]
    Engine --> Registry[PayrollFormulaRegistry]
    Calc --> History[PayrollHistoryService]
    History --> Store[Header, chi tiết và dòng thành phần]
```

| Thành phần | Trách nhiệm dự kiến |
| --- | --- |
| PayrollSalaryResolver | Chọn phương thức, lịch sử, nguồn lương và tiền tệ có hiệu lực. Báo xung đột, thiếu nguồn hoặc nhiều mốc chưa có quy tắc ưu tiên. |
| PayrollContextService | Tập hợp dữ liệu đã kiểm tra phạm vi theo nhân viên, kỳ và lịch sử. Mang theo nguồn, đơn vị, ngày hiệu lực và trạng thái thiếu dữ liệu. |
| PayrollFormulaRegistry | Quản lý kiểu thành phần, tên, đơn vị, biến được phép, nhóm, thứ tự và phụ thuộc. Tách quy tắc lương khỏi parser chấm công. |
| PayrollFormulaEngine | Sau khi có đặc tả, kiểm tra biểu thức, phụ thuộc, kiểu kết quả và lỗi. Dùng số thập phân chính xác, không thực thi mã người dùng. |
| PayrollCalculationService | Điều phối kiểm quyền, chọn kỳ, preview và ghi sau duyệt. Quy định transaction, khóa, kiểm tra nguồn đã đổi và tính lại theo phiên. |
| PayrollHistoryService | Đọc kết quả đã lưu, phiên, lịch sử và dữ liệu đối soát. Bảo toàn nguồn của kỳ chốt và kiểm tra quyền khi truy hồi. |

| Provider | Dữ liệu đầu vào cần xác nhận |
| --- | --- |
| EmployeeProvider | Nhân viên, lịch sử, đơn vị, chức danh, trạng thái, hợp đồng và phụ lục được phép đọc. |
| AttendanceProvider | Header, chi tiết và điều chỉnh trực đã lưu. Phân biệt công, giờ, nghỉ có lương, tăng ca, nguồn manual và trạng thái kỳ. |
| AllowanceProvider | Phụ cấp nhân viên theo kỳ, từng vị trí trên lương cơ bản, loại, kỳ hiệu lực, tiền tệ và quy tắc tránh cộng trùng. |
| InsuranceProvider | Mức đóng, tỷ lệ, tiền tệ và hiệu lực. Chính sách bảo hiểm chờ đặc tả. |
| ProductProvider | Dữ liệu sản phẩm, đơn giá, nhóm, phân tích, phiên bản và phạm vi đơn vị. Chặn dữ liệu cần C07_Operation chưa xác minh. |
| KpiProvider | Hệ số hiệu suất, KPI và ngày hiệu lực. Cần chốt nguồn chính thức, đơn vị và thời điểm khóa. |

### Đối chiếu nghiệp vụ cũ

- [D07_PayrollService.cs](legacy/D07_PayrollService.cs#L121) lọc theo nhóm, mẫu và lịch sử từ attendance. Dòng 166–182 và 885–892 chọn công thức nhóm/toàn nhóm theo thứ tự, gắn attendance với WorkHistory. Dòng 519–605 đọc lương, bảo hiểm và phụ cấp. Dòng 1263–1322 và 1535–1571 cho thấy các giá trị tiền dạng chữ đã được giải mã. Dòng 2989 trở đi phân biệt kiểu công thức và vị trí lưu kết quả.
- [D07_ProductAnalysisService.cs](legacy/D07_ProductAnalysisService.cs#L222) sử dụng công, chi tiết, sản phẩm cá nhân, đơn giá và hiệu suất. Dòng 410–509 thể hiện vị trí trung gian, đơn giá và hệ số. Cần chốt đơn vị, không lấy tên `amountN` làm định nghĩa nghiệp vụ.
- [D07_ProductGroupService.cs](legacy/D07_ProductGroupService.cs#L537) đọc ngân sách và tiền cá nhân. Dòng 439, 595–620 và 2226 liên hệ chi tiết lương, kết quả phân tích và tiền phân bổ. Ba file C# chỉ là nguồn tham khảo. [Nguồn hợp đồng](../business/payroll-source-data.md) · [Dữ liệu chấm công](../business/attendance-payroll-data-readiness.md)

## 5. Phân quyền và bảo mật

36/36 mã quyền của chín danh mục đã có trong bảng permissions local. Đây là kiểm tra tồn tại mã, chưa kiểm tra cấp quyền cho người dùng. Menu Lương chỉ mở danh mục đã có action. [Menu](../../config/menu.php) · [Policy](../../src/Policy/CrudTablePolicy.php) · [PermissionService](../../src/Service/PermissionService.php)

- Backend authorize từng action qua Policy, dùng PermissionService. Tách `.view`, `.create`, `.edit`, `.delete`, `.import`, `.export`, `.calculate` theo phạm vi tài nguyên. Quyền tính, duyệt, chốt, thay thế và đọc phiếu lương cần đặc tả riêng. Chưa đăng ký các quyền đề xuất.
- PermissionService hiện kiểm tra tài khoản hoạt động, quyền quản trị, quyền trực tiếp và quyền vai trò. Phạm vi hồ sơ lương cần kiểm tra bổ sung trên nhân viên, đơn vị theo lịch sử, kỳ và trường dữ liệu. Chặn truy vấn ngoài phạm vi ngay tại backend, kể cả tìm kiếm, export, xem từng ID và thao tác hàng loạt.
- API hồ sơ nhân viên dùng allowlist. Không đưa tiền, phụ cấp, kết quả lương hay giá trị công thức vào payload nhân sự, lookup công khai hoặc log. Chỉ ghi actor, hành động, ID nội bộ, trạng thái, số lượng và lỗi đã lọc. Hạn chế quyền database, backup, log truy vấn và truy cập tệp xuất. Yêu cầu TLS và bảo vệ lưu trữ theo môi trường triển khai.
- Dùng danh mục có sẵn và khóa ghi chung của PayrollCatalogTable cho nhóm lương khi được duyệt. Dữ liệu cá nhân cần permission và scope độc lập. Không cấp quyền mặc định cho người có quyền xem hồ sơ nhân sự.

## 6. Hồ sơ thao tác Navicat đã hoàn tất

1. Xác minh kết nối, tên database và quyền. Tạm dừng các tiến trình ghi, sao lưu và kiểm tra khả năng khôi phục. Thử trên schema test độc lập trước. DDL tự commit theo từng lệnh.
2. Kiểm tra lại cả 17 bảng ở mục 1 ngay trước khi thao tác, bao gồm các dòng đã xóa mềm. Dùng `SELECT COUNT(*)` trên từng bảng, không dựa vào số dòng ước tính của InnoDB. Kiểm tra tham chiếu và xác nhận đúng phạm vi. Nếu có dữ liệu, dừng và đánh giá lại phương án.
3. Người quản trị tự xóa đúng 17 bảng rỗng trong Navicat. Giữ `work_histories`, `payroll_groups`, `payroll_tables`, `sal_grade_types` và các danh mục đang dùng. Hai file SQL không chứa lệnh xóa bảng.
4. Mở [DDL tạo mới](HRM_V2_Payroll_Business.sql) bằng UTF-8 trong Navicat. Chọn đúng database. Chạy riêng `SELECT DATABASE()` và truy vấn kiểm tra 17 tên bảng ở đầu file. Chỉ tiếp tục khi database đúng và truy vấn trả về 0 dòng. `CREATE TABLE IF NOT EXISTS` bỏ qua bảng đã có nên không thể dùng để nâng cấp bảng còn sót.
5. Chạy toàn bộ DDL trong cùng kết nối. Kiểm tra kết quả cuối file gồm 17 bảng, 426 cột, 19 cột tiền DECIMAL(20,4) nullable và thứ tự hai index mới. Tổng index của 17 bảng là 66 kể cả PK. Giữ 30 cặp động trên mỗi header, `slot_no` và unique theo chi tiết/vị trí.
6. Mở riêng [SQL index lịch sử](../../data/payroll_phase00.sql). Chạy phần SELECT đầu để xem index hiện tại trên `work_histories`. Nếu thiếu, chạy cả file trong cùng phiên Navicat. Script dùng metadata để chỉ thêm các index còn thiếu bằng một lệnh ALTER. Index BTREE có cùng cột đầu đầy đủ được giữ lại kể cả khi tên khác.
7. `NO CHANGE` nghĩa là cả hai cột đã có index phù hợp. `CHECK SCHEMA` hoặc `CHECK INDEX NAME` yêu cầu kiểm tra thủ công trước khi tiếp tục. Kết quả cuối phải có đường tra cứu bắt đầu bằng từng cột `payroll_group_id` và `payroll_table_id`. Kiểm tra lại số dòng lịch sử và các giá trị ID cũ.
8. Sau khi kiểm tra thành công, làm mới metadata ORM trên môi trường test và kiểm tra lookup nhóm/mẫu, hồ sơ, lịch sử và chấm công. Nếu có lỗi giữa các câu DDL, đối chiếu các bảng đã tạo và bản sao lưu trước khi tiếp tục.

## 7. Kiểm chứng và điều kiện mở Phase 01

| Kiểm tra | Kết quả |
| --- | --- |
| Metadata local | 17 bảng, 426 cột, 64 index. 19 cột tiền còn VARCHAR, 4 đường index thiếu. 0 dòng nghiệp vụ. 36/36 mã quyền catalog. |
| Test SQL | MariaDB 10.4.27 cô lập qua named pipe, TCP tắt. Chạy trực tiếp file DDL trên schema trống. Kết quả 17 bảng, 426 cột, 66 index, không có FK vật lý. So với metadata gốc, chỉ 19 cột thay kiểu, tất cả giữ NULL. Giữ 120 cột động trên hai header và các trường động chi tiết. |
| Index lịch sử | Trên schema test đã dựng từ DDL lịch sử, thêm cả hai index khi thiếu. Khi có sẵn index nhóm tên khác, chỉ thêm index mẫu. Chạy lại trả NO CHANGE. Thiếu bảng trả CHECK SCHEMA. Hai dòng lịch sử và một nhóm giả lập được giữ nguyên. |
| Hồi quy | Bộ PHPUnit ở lần kiểm tra Phase 00 trước đạt 497 test, 6.490 assertion. Lần cập nhật này chỉ thay DDL và tài liệu, kiểm tra SQL cô lập và diff. |
| Phạm vi chưa kiểm chứng | MySQL khác phiên bản, dữ liệu lương thật, chạy DDL trên database dùng chung, quyền theo từng người và hiệu năng ở quy mô thực tế. |

**Việc cần xác nhận trước nghiệp vụ tiếp theo**

1. Người dùng đã xác nhận hoàn tất DDL và index. HR xác nhận dữ liệu nhóm, mẫu và lịch sử hiệu lực khi nghiệm thu Phase 01. Bốn lịch sử local ban đầu thiếu cả hai ID.
2. HR/Payroll chốt kỳ, mốc cắt, nhiều lịch sử trong một tháng, phiên tính lại, khóa kỳ, xử lý điều chỉnh và nguồn lương ưu tiên. Chốt vai trò của hợp đồng, phụ lục, ngạch, phụ cấp, tiền tệ, tỷ giá và làm tròn.
3. Chủ nghiệp vụ xác nhận kiểu công thức, phạm vi toàn nhóm, trùng mã, vị trí, thứ tự và kết quả kỳ mẫu đã ẩn danh. Chốt nguồn công nghỉ có lương, giờ trực, làm thêm, KPI và dữ liệu sản phẩm. Chưa có C07_Operation hoặc D02_Export được xác nhận.
4. Chủ hệ thống và bảo mật duyệt phân quyền theo record, field, import, export, tính, duyệt, chốt, lưu lịch sử và giám sát truy cập. Chốt ánh xạ GUID, mã audit, orphan và quy trình xử lý dữ liệu tiền cũ không tương thích.

[Trạng thái dự án](../handover/project-status.md) · [Tiến độ migration](../migration/migration-progress.md) · [Roadmap](../handover/development-roadmap.md)
