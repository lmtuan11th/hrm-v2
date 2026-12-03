# Phase 8.9 — Contract Management Refinement & Currency Integration

Ngày 03/12/2026 · **READY_FOR_MANUAL_ACCEPTANCE** cho code và giao diện. Đối chiếu ID lịch sử, quyền runtime và chính sách mặc định là các mục nghiệm thu mở.

## DDL và dữ liệu lịch sử

C03_Currency là DDL SQL Server với khóa chính GUID và không có bản ghi. HRM V2 dùng khóa `INT UNSIGNED AUTO_INCREMENT` để tương thích 22 tham chiếu trong hợp đồng/phụ lục và năm tham chiếu ở các bảng đi công tác, tuyển dụng. DDL dùng InnoDB, utf8mb4, khóa chính và index thường trên mã. Quan hệ giữ ở mức ứng dụng. Chọn tên audit `created_by/modified_by/created/modified` theo snapshot của loại hợp đồng, loại phụ lục và các danh mục tương ứng. [DDL C03](../../data/reference/C03_Currency.sql) · [DDL MySQL](../../data/currencies.sql) · [Snapshot danh mục](../../data/reference/hrm.sql#L24)

| C03_Currency | Currencies trên MySQL/MariaDB |
| --- | --- |
| `ID UNIQUEIDENTIFIER NOT NULL` | `id INT UNSIGNED NOT NULL AUTO_INCREMENT`. Cần bảng nối nếu khôi phục ID lịch sử từ GUID nguồn. |
| `Code VARCHAR(32)` | `code VARCHAR(32) NULL` |
| `CurrencyName NVARCHAR(50)` | `currency_name VARCHAR(50) NULL` dùng utf8mb4 |
| `IsDefault BIT` | `is_default TINYINT(1) NULL` |
| `Description NVARCHAR(100)` | `description VARCHAR(100) NULL` dùng utf8mb4 |
| `UserCreate/UserUpdate VARCHAR(32)` | `created_by/modified_by VARCHAR(32) NULL` |
| `DateCreate/DateUpdate DATETIME` | `created/modified DATETIME NULL` |
| `IsDelete BIT` | `is_deleted TINYINT(1) NULL` |

Kết quả preflight phía ứng dụng xác nhận driver MySQL và database `hrm`. Host hiệu lực nằm ngoài loopback nên việc kiểm tra đã dừng trước khi kết nối. Snapshot cũng chỉ chứa schema cho hai bảng hợp đồng/phụ lục, nên chưa có số liệu thực tế về ID đang dùng. Preflight SQL đã chuẩn bị để đếm số dòng tham chiếu theo bảng, cột và ID, gồm lịch sử đã xóa mềm. C03 thiếu dữ liệu nên ánh xạ GUID sang ID số cũ vẫn là **NEEDS_APPROVAL**. [Preflight chỉ đọc](../../data/currencies_preflight.sql)

Seed chuẩn bị VND, USD, EUR, THB, JPY, KRW, CNY, SGD, AUD và GBP, bỏ qua mã đã tồn tại kể cả bản ghi xóa mềm. ID mới được cấp trên ngưỡng cao nhất của danh mục và cả 27 cột tham chiếu. Seed dùng cùng khóa tuần tự hóa với CRUD V2, thêm cờ mặc định 0. Các tệp SQL Phase 8.9 hiện mới được chuẩn bị. Khi có bảng nối, nhập các dòng lịch sử theo ID đã đối chiếu trước khi nạp các mã mới. [Seed](../../data/currencies_seed.sql)

## Danh mục, quyền và lookup

- Màn hình **Danh mục nhân sự → Tiền tệ** có tìm theo mã hoặc tên, cột Thao tác ghim đầu jqxGrid và popup thêm, sửa, xem. Audit gán ở server, xóa mềm. Mã mới hoặc mã được sửa phải duy nhất theo collation, kể cả mã đã xóa. Đây là rule ứng dụng V2 giúp mã tra cứu có một định danh. Đổi mã hoặc xóa bị chặn khi tiền tệ còn tham chiếu, kể cả tham chiếu lịch sử. [Controller](../../src/Controller/CurrenciesController.php) · [Table](../../src/Model/Table/CurrenciesTable.php) · [Đặc tả/API](../requirements/currencies.md)
- Snapshot hiện thiếu `currencies.view`, `currencies.create`, `currencies.edit`, `currencies.delete`. Trạng thái của các mã trên runtime chưa được kiểm tra. Patch chỉ thêm mã còn thiếu và giữ các grant hiện có. [Ma trận quyền](permission-mapping.md) · [Patch quyền](../../data/phase_08_09_permissions.sql)
- Options API của Contracts/AppendixContracts dùng quyền consumer và chỉ trả ID, code, tên và cờ mặc định. Chi tiết record trả nhãn từ các ID đã lưu trên chính record, gồm tiền tệ đã xóa. Khi thiếu bảng, API options báo danh mục chưa sẵn sàng, form khóa các dropdown tiền tệ và giữ dữ liệu còn lại. API quản trị trả 503 có thông báo phụ thuộc. [OptionService](../../src/Service/OptionService.php)
- Chính sách một mặc định là đề xuất mới vì C03 chỉ có BIT nullable và source V1 chỉ đăng ký lookup. Code đã chuẩn bị cập nhật cờ trong giao dịch, khóa ghi V2, chặn xóa mặc định và lấy ID mặc định khi có đúng một ứng viên. Cờ `HRM_SINGLE_DEFAULT_CURRENCY` mặc định tắt cho đến khi quy tắc này được duyệt. Khi tắt, form Add để trống và quyền quản trị tên, mã, ghi chú vẫn hoạt động. [CRUD](../../src/Controller/CurrenciesController.php) · [Cấu hình](../../config/app.php)

## Hợp đồng và phụ lục

- Mỗi form có 11 dropdown riêng cho lương cơ bản, lương bảo hiểm và phụ cấp 1–9. API lưu ID số nguyên nullable trong cột tương ứng, chỉ xác thực các ID thay đổi và giữ các ID lịch sử hiện có. Mã hoặc tên hiển thị nếu có mapping, các ID chưa đối chiếu có cảnh báo tại khoản tương ứng. Amount tiếp tục gửi chuỗi, giữ chữ số thập phân. Phụ lục giữ hợp đồng cha và dữ liệu điều khoản của nó riêng. [Ánh xạ 85 trường](contract-field-mapping.md)
- Nguyên nhân sát mép là card Common có viền/nền và overflow hidden nhưng không cấp padding. Action header và tab content Phase 8 đặt sát các Bootstrap row có lề ngang âm. Phase 8.9 thêm padding ở action header, tab và vùng nội dung 16–24 px. Chrome đo input 36 px và jqx ban đầu 32 px. Các widget trong form được đặt để có chiều cao hiển thị 36 px như input. [Template](../../templates/Contracts/profile.php) · [Quy chuẩn form](../development/contract-form-standard.md)
- Ba tab dùng chung ở mọi mode. Add hiển thị lời nhắc lưu trước khi thêm phụ lục. Edit tải grid khi mở tab và dùng popup theo quyền. View chỉ hiển thị thao tác xem phụ lục. Lương và phụ cấp chia thành ngạch/bậc, thông tin tiền lương và phụ cấp. Mỗi cặp tiền và tiền tệ cùng một hàng. [Các tab](../../templates/element/Contracts/form.php) · [Nhóm lương](../../templates/element/Contracts/salary.php)

## Kết quả kiểm thử

| Kiểm thử | Kết quả |
| --- | --- |
| Toàn bộ PHPUnit ngoại tuyến | **PASS 187 test, 2.009 assertion**. Kiểm hồi quy System Core, Ethnics, Employees, Contract, Appendix và OptionService. |
| Chrome với API mô phỏng | **PASS tám ca**. Danh sách hợp đồng desktop/hẹp, Add, Edit desktop/hẹp, Details, danh mục thiếu bảng và CRUD Currencies. Đã kiểm padding, chiều cao, chuyển tab giữ dữ liệu, phần thập phân, chọn mặc định với fixture bật cấu hình, binding ID cũ, permission View và popup phụ lục. Common Tree Dropdown **PASS**. |
| PHP lint, JavaScript parse, diff check | **PASS**. |
| Runtime `hrm`, seed/DDL trên MySQL, quyền thật và khóa cạnh tranh | **NOT_TESTED**. Ghi thử chỉ dùng datasource độc lập đã duyệt. Dữ liệu fixture là dữ liệu giả. |

## Nghiệm thu trên môi trường được duyệt

1. Chạy [preflight chỉ đọc](../../data/currencies_preflight.sql). Xác nhận schema, các ID đang dùng, nguồn C03 có dữ liệu và bảng nối cho các ID cần khôi phục. Đối chiếu mã đã có trước khi nạp các mã mới.
2. Áp dụng [DDL](../../data/currencies.sql) cho bảng Currencies khi sẵn sàng. Chỉ áp dụng [seed](../../data/currencies_seed.sql) sau khi đã duyệt đối chiếu lịch sử. Kiểm bốn mã quyền và áp dụng [patch](../../data/phase_08_09_permissions.sql) nếu còn thiếu. Kiểm tài khoản nghiệm thu có quyền theo từng thao tác.
3. Trên database thử, mở Tiền tệ, tìm mã/tên, thêm một tiền tệ, thử trùng mã, sửa tên/ghi chú, rồi kiểm xóa bản ghi có tham chiếu. Nếu duyệt quy tắc mặc định, bật cờ cấu hình và thử chuyển mặc định giữa hai phiên ghi. Kiểm xóa tiền tệ mặc định trả lỗi.
4. Mở **Hợp đồng → Thêm mới**, đổi qua ba tab khi đang nhập dữ liệu. Kiểm dropdown cùng hàng với amount. Chọn các mã khác nhau cho lương, bảo hiểm và từng phụ cấp, nhập số với nhiều chữ số thập phân. Lưu trên database thử rồi mở Edit và View để kiểm mã, lịch sử và giá trị ngày rỗng.
5. Kiểm hợp đồng có ID tiền tệ cũ chưa mapping, sau đó chỉ sửa ghi chú và xác nhận ID cũ còn nguyên. Thêm/sửa phụ lục với mã tiền tệ khác hợp đồng gốc, thử role chỉ xem và đối chiếu tiền của hợp đồng gốc. Thử lại tại độ rộng nhỏ và trong trường hợp bảng tiền tệ chưa có.

## File Phase 8.9

| Nhóm | File |
| --- | --- |
| SQL mới | [currencies.sql](../../data/currencies.sql) · [currencies_preflight.sql](../../data/currencies_preflight.sql) · [currencies_seed.sql](../../data/currencies_seed.sql) · [phase_08_09_permissions.sql](../../data/phase_08_09_permissions.sql) |
| Module mới | [Controller](../../src/Controller/CurrenciesController.php) · [Table](../../src/Model/Table/CurrenciesTable.php) · [Entity](../../src/Model/Entity/Currency.php) · [Policy](../../src/Policy/CurrenciesTablePolicy.php) · [Index](../../templates/Currencies/index.php) · [Form](../../templates/element/Currencies/form.php) · [JavaScript](../../webroot/js/modules/currencies.js) |
| Backend sửa | [ContractsController](../../src/Controller/ContractsController.php) · [AppendixContractsController](../../src/Controller/AppendixContractsController.php) · [Contract](../../src/Model/Entity/Contract.php) · [AppendixContract](../../src/Model/Entity/AppendixContract.php) · [ContractInputService](../../src/Service/ContractInputService.php) · [OptionService](../../src/Service/OptionService.php) |
| Giao diện sửa và CSS mới | [Profile](../../templates/Contracts/profile.php) · [Form](../../templates/element/Contracts/form.php) · [Field](../../templates/element/Contracts/field.php) · [Salary](../../templates/element/Contracts/salary.php) · [Appendix Form](../../templates/element/Contracts/appendix_form.php) · [JavaScript](../../webroot/js/modules/contracts.js) · [CSS](../../webroot/css/contracts-profile.css) |
| Cấu hình và test sửa | [API](../../config/api.php) · [Menu](../../config/menu.php) · [Config](../../config/app.php) · [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) |
| Tài liệu mới và cập nhật | [Báo cáo 8.9](phase-08-09-contract-refinement-review.md) · [Currencies](../requirements/currencies.md) · [Contracts](../requirements/contracts.md) · [AppendixContracts](../requirements/appendix-contracts.md) · [Nghiệp vụ hợp đồng](../business/contract-management.md) · [Nguồn Payroll](../business/payroll-source-data.md) · [Chuẩn form](../development/contract-form-standard.md) · [Field mapping](contract-field-mapping.md) · [Review Phase 8](phase-08-contract-management-review.md) · [Quyền](permission-mapping.md) · [Inventory](module-inventory.md) · [Backlog](technical-backlog.md) · [Tiến độ](migration-progress.md) |

Phase 9 và Phase 10 vẫn ở trạng thái `NOT_STARTED`.
