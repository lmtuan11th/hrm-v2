# Phase 8 — Báo cáo Contract Management

Ngày 03/12/2026 · **READY_FOR_MANUAL_ACCEPTANCE**

Các chi tiết form và tiền tệ ở đây ghi theo mốc Phase 8. Phase 8.9 cập nhật ba tab và bổ sung module Currencies cùng luồng giữ giá trị lịch sử. [Báo cáo refinement](phase-08-09-contract-refinement-review.md)

| Hạng mục | Bàn giao |
| --- | --- |
| Contracts | Danh sách có phân trang phía server, bộ lọc ngang, hành động ghim đầu. Add, Edit và Details dùng chung form toàn trang. |
| AppendixContracts | Grid và Modal theo hợp đồng. CRUD, quyền và giao dịch riêng. Cha và nhân viên lấy từ ngữ cảnh hợp đồng. |
| SalaryRanks | Nguồn lookup chỉ đọc, giữ ID, mã và tên. |
| SalaryRankDetails | Nguồn lookup chỉ đọc theo ngạch, giữ bậc lịch sử khi sửa. Tiền danh mục DECIMAL(20,4) vẫn theo DDL. |
| WorkHistories | Tham chiếu chỉ đọc theo nhân viên. Trình tự tạo và sửa lịch sử là nghiệp vụ riêng cần xác nhận. |

## Quy tắc kiểm từ V1 và snapshot

- Số hợp đồng nhập thủ công, bắt buộc và kiểm trùng trên bản ghi cờ 0. Số có thể sửa. Schema dùng index thường. Danh sách đọc cờ 0 và giữ nhãn nhân viên lịch sử qua phép nối trái. Keyword tìm số và mã. Nhân viên tra qua mã/họ tên để chọn ID. Các lọc còn lại là loại, trạng thái và khoảng ngày hiệu lực; đơn vị/cấp dưới thuộc `NOT_APPLICABLE`. [Contracts::getList và validateReferences V1](../../../hrm/src/Controller/ContractsController.php) · [DDL](../../data/reference/hrm.sql#L743)
- Ngày hiệu lực bắt buộc, ngày ký và kết thúc nullable. Kết thúc cùng ngày hoặc sau ngày hiệu lực. Kiểm theo ngày lịch và giữ giờ đã lưu khi sửa ngày. `status` là mã nhập và lưu trực tiếp. Dữ liệu giữ giá trị `0`. Phân loại theo kỳ và quy tắc ưu tiên ngày cần chủ nghiệp vụ xác nhận. [Ngày hiệu lực](../business/contract-effective-dates.md)
- Ngạch và bậc chọn riêng. Khi đổi ngạch, bậc cũ được clear và chỉ dùng kết quả từ request hiện tại. Lương cơ bản, bảo hiểm và chín khoản phụ cấp giữ nguyên dạng VARCHAR(100), hệ số cá nhân DECIMAL(12,4). Giữ chuỗi và số thập phân khi gửi qua API. Dữ liệu tiền của hợp đồng độc lập với danh mục. 11 ID tiền tệ hiển thị chỉ đọc. `file_attached` là văn bản tham chiếu theo form V1. [Form V1](../../../hrm/templates/element/Contracts/form.php) · [Field mapping 85 cột](contract-field-mapping.md) · [Ngạch](../requirements/salary-ranks.md) · [Bậc](../requirements/salary-rank-details.md)
- Contracts và AppendixContracts giữ ID nhân viên và lịch sử công tác. Employee lưu đơn vị, vị trí và chức danh hiện tại. Công tác theo thời điểm dùng dữ liệu WorkHistories. Khi sửa Employee ID của hợp đồng đang có phụ lục, API trả 409 để giữ nhất quán chủ thể. Các thay đổi hợp đồng hoặc phụ lục ghi vào bảng tương ứng. [Nghiệp vụ hợp đồng](../business/contract-management.md) · [WorkHistories](../business/work-history-management.md) · [Nguồn Payroll Phase 17](../business/payroll-source-data.md)
- V1 dùng `code` làm mã phụ lục, và lưu nhiều phụ lục dưới một cha. Payload Add nhận nội dung, loại, ngày và các trường lương; cha và nhân viên lấy từ URL và bản ghi cha. WorkHistory mặc định theo cha, API kiểm đúng nhân viên với lịch sử được chọn mới. Xóa mềm riêng, việc xóa cha bị chặn khi còn phụ lục cờ 0. Soát snapshot chỉ thấy tham chiếu trực tiếp `contract_id` trong bảng phụ lục. [AppendixContracts::saveAppendix V1](../../../hrm/src/Controller/AppendixContractsController.php#L120) · [DDL phụ lục](../../data/reference/hrm.sql#L48)
- Giao dịch phụ lục khóa cha trước, sau đó khóa detail khi cần trên MySQL/MariaDB. Hợp đồng dùng khóa cùng bản ghi cha cho sửa/xóa và khóa số cấp schema cho các phiên V2 ghi số mới/đổi số. Audit do server gán, actor dạng chuỗi. PUT cập nhật các giá trị đã gửi và hợp lệ. Side effect khi lưu phụ lục chỉ nằm ở phụ lục đang chỉnh. [ContractsController](../../src/Controller/ContractsController.php) · [AppendixContractsController](../../src/Controller/AppendixContractsController.php)
- Tái sử dụng AppController, CrudTablePolicy, ApiErrorMiddleware, EmployeeLookup, OptionService, JqxCommon, GridCommon, GridLayout, FormCommon, FormSearch, CrudUI, CrudCommon và các element giao diện chung. Cây tổ chức được kiểm hồi quy bằng fixture Common. [Quy chuẩn form](../development/contract-form-standard.md)

## API và phân quyền

| Phương thức và URL | Quyền |
| --- | --- |
| GET `/contracts`, `/contracts/get-list`, `/contracts/view/{id}`, `/contracts/details/{id}` | `contracts.view` |
| GET `/contracts/add` và `/contracts/edit/{id}` | `contracts.view` cùng `contracts.create` hoặc `contracts.edit` tương ứng |
| POST `/contracts/add` | `contracts.create` |
| PUT `/contracts/edit/{id}` | `contracts.edit` |
| DELETE `/contracts/delete/{id}` | `contracts.delete` |
| GET `/contracts/get-options` | `contracts.view`. Nhận `type=salary_rank_details&parent_id={rankId}` hoặc `type=work_histories&parent_id={employeeId}`. |
| GET `/contracts/get-options?context=appendix&contract_id={contractId}` | `appendix_contracts.view`. Hỗ trợ thêm type bậc theo ngạch trong cùng ngữ cảnh. |
| GET `/employees/lookup?context=contracts` hoặc `context=appendix-contracts` | Quyền `.view` của consumer |
| GET `/contracts/{contractId}/appendices` và GET cùng đường dẫn kèm `/{id}` | `appendix_contracts.view` |
| POST `/contracts/{contractId}/appendices` | `appendix_contracts.create` |
| PUT/DELETE `/contracts/{contractId}/appendices/{id}` | `appendix_contracts.edit` hoặc `appendix_contracts.delete` |

Snapshot có đủ tám mã. Quyền thiếu trên runtime `hrm` chưa xác định. Patch thêm mã còn thiếu theo code, giữ ID đang tồn tại và các grant của Role/User. Việc chạy patch nếu phát hiện thiếu thuộc `NEEDS_APPROVAL` theo môi trường. Cả bốn mã quyền CRUD của mỗi module có đối chiếu Policy/UI tương ứng. Catalog lương được cấp qua quyền consumer. Hai luồng dùng scope quyền module V1 và quan hệ cha, môi trường có chính sách phân quyền hợp đồng theo đơn vị cần đặc tả bổ sung. [Snapshot quyền](../../data/reference/hrm.sql#L2534) · [Patch chờ duyệt](../../data/phase_08_permissions.sql) · [Ma trận quyền](permission-mapping.md)

## Kết quả kiểm thử

| Kiểm thử | Kết quả |
| --- | --- |
| Toàn bộ PHPUnit ngoại tuyến | **PASS 184 test, 1.938 assertion**, gồm System Core, Master Data, OrgStructures, Employees, Phase 7/7.7, OptionService và Contract Management. |
| ContractManagementTest | **PASS 4 test, 107 assertion** dùng SQLite in-memory, dữ liệu giả. Kiểm quyền, lọc `0`, cờ xóa chính xác, phân trang, lỗi 422/409, audit, DATETIME, tiền, bậc lịch sử, sửa một phần, sai cha, giữ phụ lục khác và dữ liệu công tác. |
| PHP lint, Node parse, diff check | **PASS**. |
| Chrome fixture | **PASS sáu ca** cho danh sách desktop/màn hình hẹp, Add, Edit desktop/màn hình hẹp, Details và thao tác phụ lục. Common Tree Dropdown **PASS**. API trình duyệt mô phỏng, PHP tạo template từ fixture độc lập. |
| Metadata/quyền đang áp dụng, dữ liệu hợp đồng thực tế | **NOT_TESTED**. Đích runtime local cần được xác minh theo quyết định tái sử dụng database. |
| MySQL/MariaDB ghi và cạnh tranh | **NOT_TESTED**. Cần datasource riêng đã duyệt để xác minh named lock, lock cha, phiên đồng thời, collation số trùng và độ chính xác DECIMAL thực. |
| CRUD ngạch/bậc, cây đơn vị trong Contracts | **NOT_APPLICABLE** trong phạm vi đã đối chiếu. |

Nguồn fixture [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) · [Tree Dropdown](../../tests/browser/tree-dropdown.html).

## Nghiệm thu thủ công

1. Xác minh host, port, driver, database và tám mã quyền live bằng truy vấn chỉ đọc trước khi triển khai. Dùng tài khoản được cấp các quyền theo ma trận. Các ca ghi dưới đây dùng datasource thử nghiệm độc lập.
2. Mở **Hợp đồng → Danh sách hợp đồng**. Kiểm cột Thao tác ghim đầu, tìm mã/số, tìm nhân viên qua mã/họ tên, chọn loại và trạng thái, lọc biên ngày hiệu lực, chuyển trang và reset. Kiểm màn hình hẹp và bản ghi nhân viên lịch sử.
3. Thêm hợp đồng, nhập số thủ công, chọn nhân viên, loại và ngày hiệu lực. Thử ngày kết thúc rỗng và ngày trước hiệu lực, tạo lại số đang dùng. Nhập mức lương có phần thập phân và nhiều chữ số, đổi ngạch nhanh, kiểm bậc hợp lệ. Lưu rồi mở lại, kiểm chính xác giá trị.
4. Mở hợp đồng có bậc, nhân viên hoặc người ký lịch sử. Sửa một trường ghi chú và so sánh các ID, trường tiền và giờ DATETIME. Đổi riêng ngày hiệu lực rồi kiểm phần giờ cũ. Kiểm thao tác xem khi role chỉ có quyền view.
5. Tạo hai phụ lục khác nhau trong cùng hợp đồng. Kiểm loại, ngày, số tiền, scope cha và điều khoản gốc. Thử xóa cha khi còn phụ lục và thử cập nhật một phụ lục qua URL của hợp đồng khác. Xóa một phụ lục và kiểm phụ lục còn lại sau khi tải lại.
6. Dùng hai phiên trên MySQL/MariaDB test cho tạo/đổi cùng số hợp đồng và tạo phụ lục đồng thời với xóa cha. Đối chiếu lỗi 409 và các dòng được commit. Kiểm quyền bằng cả menu/nút và request API trực tiếp.

## Các mục còn mở

- **NEEDS_BUSINESS_CONFIRMATION** cho nguồn Currencies, mã trạng thái theo kỳ, cách chọn hợp đồng/phụ lục có hiệu lực, giá trị tiền cũ dạng chữ, quy tắc lưu trữ tệp hợp đồng, writer WorkHistories và các điều kiện mở quản trị danh mục lương. Chi tiết Payroll Phase 17 đã được bàn giao.
- **NEEDS_APPROVAL** nếu cần SQL bổ sung quyền, cấp quyền Role/User, hoặc ghi thử trên một môi trường chia sẻ. Thiết kế hiện hành dùng lại `hrm` và DDL hiện có.
- Phase 9 và Phase 10 còn `NOT_STARTED`. Điều kiện bắt đầu gồm chốt phạm vi Employee Records còn lại và bộ fixture đối chiếu Workday → Attendance. [Readiness Phase 9/10](phase-09-readiness-review.md)

## File thay đổi

| Nhóm | Tạo mới |
| --- | --- |
| Chính sách quyền và SQL | [AppendixContractsTablePolicy.php](../../src/Policy/AppendixContractsTablePolicy.php) · [ContractsTablePolicy.php](../../src/Policy/ContractsTablePolicy.php) · [phase_08_permissions.sql](../../data/phase_08_permissions.sql) |
| Controller, dịch vụ và model | [AppendixContractsController.php](../../src/Controller/AppendixContractsController.php) · [ContractsController.php](../../src/Controller/ContractsController.php) · [ContractInputService.php](../../src/Service/ContractInputService.php) · [Entity/AppendixContract.php](../../src/Model/Entity/AppendixContract.php) · [Entity/Contract.php](../../src/Model/Entity/Contract.php) · [Entity/SalaryRank.php](../../src/Model/Entity/SalaryRank.php) · [Entity/SalaryRankDetail.php](../../src/Model/Entity/SalaryRankDetail.php) · [Table/AppendixContractsTable.php](../../src/Model/Table/AppendixContractsTable.php) · [Table/ContractsTable.php](../../src/Model/Table/ContractsTable.php) · [Table/SalaryRankDetailsTable.php](../../src/Model/Table/SalaryRankDetailsTable.php) · [Table/SalaryRanksTable.php](../../src/Model/Table/SalaryRanksTable.php) · [Table/WorkHistoriesTable.php](../../src/Model/Table/WorkHistoriesTable.php) |
| Template và JavaScript | [Contracts/index.php](../../templates/Contracts/index.php) · [Contracts/profile.php](../../templates/Contracts/profile.php) · [element/Contracts/appendix_form.php](../../templates/element/Contracts/appendix_form.php) · [element/Contracts/field.php](../../templates/element/Contracts/field.php) · [element/Contracts/filters.php](../../templates/element/Contracts/filters.php) · [element/Contracts/form.php](../../templates/element/Contracts/form.php) · [element/Contracts/salary.php](../../templates/element/Contracts/salary.php) · [js/modules/contracts.js](../../webroot/js/modules/contracts.js) |
| Kiểm thử | [TestCase/Controller/ContractManagementTest.php](../../tests/TestCase/Controller/ContractManagementTest.php) |
| Tài liệu | [business/contract-effective-dates.md](../../docs/business/contract-effective-dates.md) · [business/payroll-source-data.md](../../docs/business/payroll-source-data.md) · [development/contract-form-standard.md](../../docs/development/contract-form-standard.md) · [migration/contract-field-mapping.md](../../docs/migration/contract-field-mapping.md) · [migration/phase-08-contract-management-review.md](../../docs/migration/phase-08-contract-management-review.md) · [migration/phase-09-readiness-review.md](../../docs/migration/phase-09-readiness-review.md) |

| Nhóm | Chỉnh sửa |
| --- | --- |
| Cấu hình và tích hợp dùng chung | [api.php](../../config/api.php) · [menu.php](../../config/menu.php) · [routes.php](../../config/routes.php) · [Controller/EmployeesController.php](../../src/Controller/EmployeesController.php) · [Service/OptionService.php](../../src/Service/OptionService.php) |
| Tài liệu | [business/contract-management.md](../../docs/business/contract-management.md) · [business/work-history-management.md](../../docs/business/work-history-management.md) · [migration/migration-progress.md](../../docs/migration/migration-progress.md) · [migration/module-dependencies.md](../../docs/migration/module-dependencies.md) · [migration/module-inventory.md](../../docs/migration/module-inventory.md) · [migration/permission-mapping.md](../../docs/migration/permission-mapping.md) · [migration/phase-08-readiness-review.md](../../docs/migration/phase-08-readiness-review.md) · [migration/screen-inventory.md](../../docs/migration/screen-inventory.md) · [migration/screen-mapping.md](../../docs/migration/screen-mapping.md) · [migration/technical-backlog.md](../../docs/migration/technical-backlog.md) · [requirements/appendix-contracts.md](../../docs/requirements/appendix-contracts.md) · [requirements/contracts.md](../../docs/requirements/contracts.md) · [requirements/salary-rank-details.md](../../docs/requirements/salary-rank-details.md) · [requirements/salary-ranks.md](../../docs/requirements/salary-ranks.md) |
