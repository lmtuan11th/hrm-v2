# Phase 4.3 — Master Data Management Batch 2

Ngày 02/12/2026 (Asia/Bangkok). **READY_FOR_MANUAL_ACCEPTANCE**. Tám màn hình độc lập đã qua test nguồn và Chrome với API mô phỏng. Nghiệm thu database, quyền hữu hiệu và UI trên app thật đang chờ môi trường đã xác nhận.

| Module | Bảng | Controller | URL | Quyền nguồn | Schema compatibility | Implementation status | Test status ngoại tuyến | Còn mở |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| JobTitles | `job_titles` | [JobTitlesController](../../src/Controller/JobTitlesController.php) | `/job-titles` | 4 mã khớp V1 | Snapshot, unsigned/NULL | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome PASS | Quyền/DB live |
| Positions | `positions` | [PositionsController](../../src/Controller/PositionsController.php) | `/positions` | 4 mã khớp V1 | Snapshot, unsigned/NULL | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome PASS | Quyền/DB live |
| Regions | `regions` | [RegionsController](../../src/Controller/RegionsController.php) | `/regions` | 4 mã khớp V1 | Snapshot, unsigned/NULL | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome PASS | Quyền/DB live |
| RewardTypes | `reward_types` | [RewardTypesController](../../src/Controller/RewardTypesController.php) | `/reward-types` | 4 mã khớp V1 | Snapshot, signed/unique | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome PASS | Quyền/DB live |
| DisciplineTypes | `discipline_types` | [DisciplineTypesController](../../src/Controller/DisciplineTypesController.php) | `/discipline-types` | 4 mã khớp V1 | Snapshot, signed/unique | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome PASS | Quyền/DB live |
| FaultTypes | `fault_types` | [FaultTypesController](../../src/Controller/FaultTypesController.php) | `/fault-types` | 4 mã khớp V1 | Snapshot, signed/unique | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome PASS | Quyền/DB live |
| ContractTypes | `contract_types` | [ContractTypesController](../../src/Controller/ContractTypesController.php) | `/contract-types` | 4 mã đề xuất | Snapshot, unsigned/NULL | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome PASS | Quyền/DB live, cấu hình biểu mẫu |
| AppContractTypes | `app_contract_types` | [AppContractTypesController](../../src/Controller/AppContractTypesController.php) | `/app-contract-types` | 4 mã đề xuất | Snapshot, unsigned/NULL | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome PASS | Quyền/DB live, cấu hình biểu mẫu |

## Tiến độ và phạm vi kiểm thử

| Mốc | Kiểm thử |
| --- | --- |
| Baseline | 122 test, 923 assertion. Ethnics đã được người dùng nghiệm thu giao diện, Batch 1 chờ nghiệm thu runtime. |
| Checkpoint 1 | 131 test, 1.085 assertion. JobTitles, Positions, Regions. |
| Checkpoint 2 | 138 test, 1.220 assertion. Thêm RewardTypes, DisciplineTypes, FaultTypes. |
| Checkpoint 3 | 143 test, 1.315 assertion. Thêm ContractTypes, AppContractTypes. |
| Cuối phase | **143 test, 1.354 assertion**. Bổ sung 403 cho lookup/edit/delete và 1062 mô phỏng. Hồi quy System Core, Ethnics và Batch 1. |
| Cú pháp và patch | PASS, PHP lint 64 file, parse 8 JS module và `git diff --check`. |
| Chrome headless | PASS trên 8 trang render từ Controller, Bootstrap/jqxWidgets thật và API mô phỏng. Grid/escape, tìm `0`, reset, cùng popup, focus, chặn submit lặp, lỗi giữ dữ liệu, PUT partial, tải lại grid, dropdown và ngạch → bậc. |
| Catalog quyền, schema live, quyền hữu hiệu | BLOCKED. Datasource hiệu lực dùng driver MySQL, cổng 3306 và database `hrm`, hostname chưa được xác minh local. Chưa mở kết nối SQL. |
| Ghi CRUD và concurrency MySQL/MariaDB | NOT_TESTED. Cấu hình test thiếu database độc lập. Test HTTP dùng mock và test truy vấn giới hạn trong SQLite `:memory:`. |
| Patch quyền | NEEDS_APPROVAL, chỉ áp dụng nếu có mã thiếu sau đối chiếu schema và backup. |

Lệnh hồi quy `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result`. Ca mới kiểm nullable 0/NULL và NOT NULL, mã trùng trên dòng đã xóa, signed/unsigned ID, audit giả mạo, scale thập phân, policy và từng tham chiếu. MySQL round-trip và collation thử trên datasource test được xác minh khi nghiệm thu. [Tiến độ](migration-progress.md)

## Nghiệp vụ đã chuyển

- JobTitles giữ quan hệ Position và các danh mục nhân sự, lương, chấm công. Giữ `bonus_rate DECIMAL(12,4)`, phép và mức bảo hiểm tai nạn `DECIMAL(12,2)`. Positions giữ NDA nullable, phép và quan hệ ngạch → bậc. Hai bảng có mã trùng chỉ xét dòng đang hiệu lực theo V1. Chặn xóa khi Employees, WorkHistories hoặc danh mục liên quan còn tham chiếu. Contracts dùng WorkHistories, dữ liệu chức danh/vị trí được nối gián tiếp.
- Regions giữ ID/mã và thứ tự có dấu, chặn xóa theo OrgStructures và Provinces. Employees, Companies và Locations không có `region_id` trực tiếp trong snapshot.
- RewardTypes, DisciplineTypes và FaultTypes dùng PK signed, cờ xóa NOT NULL, unique code toàn bảng. Mã dòng đã xóa vẫn được giữ. Chặn xóa khi Rewards hoặc Disciplines còn dùng. Tiền thưởng và tác động kỷ luật nằm trong hồ sơ nghiệp vụ của V1.
- ContractTypes giữ mã phân loại dạng chuỗi, `duration_month DECIMAL(10,2)`, cờ bảo hiểm NULL/0/1, ngày cảnh báo signed và loại kế tiếp. AppContractTypes giữ liên kết qua `appendix_contract_type_id`. Các mã đã lưu được nhận diện theo ID. V1 có lookup và snapshot có index thường, chưa thấy rule unique code riêng. Hai trang hiển thị `export_id` chỉ đọc trong lúc chờ xác minh bảng cấu hình. Ngày hiệu lực, lương và công thức vẫn ở consumer V1. Giữ tham chiếu hợp đồng/phụ lục còn hiệu lực, gồm NULL theo cờ xóa nullable. Validator lưu hợp đồng/phụ lục V1 dùng điều kiện 0 cho loại, còn lookup V1 nhận cả NULL. Cần kiểm khác biệt này khi port consumer.
- Tám bảng dùng actor `VARCHAR(32)` với ID tài khoản từ server. Controller có allowlist, PUT partial và dùng Timestamp trong Table. Các liên kết mới hoặc sửa kiểm danh mục hiệu lực. Liên kết lịch sử được giữ khi PUT thay đổi field khác. Điều kiện `FOR UPDATE` đã kiểm mô phỏng, cần thử đồng thời giữa các writer trước khi mở ghi.

Nguồn đối chiếu [DDL](database-schema-evidence.md) · [Quy tắc danh mục V1](../../../hrm/src/Service/EmployeeMasterCatalogService.php) · [Contracts V1](../../../hrm/src/Controller/ContractsController.php) · [AppendixContracts V1](../../../hrm/src/Controller/AppendixContractsController.php) · [ContractInputService V1](../../../hrm/src/Service/ContractInputService.php).

## Routes, lookup và Common

Menu **Danh mục nhân sự**, quyền `.view`. DashedRoute hiện có sinh URL từ Router. API của từng module gồm GET list/view, POST add, PUT edit, DELETE delete và opt-in lỗi JSON. JobTitles, Positions và ContractTypes có GET `get-options` theo quyền xem của consumer. OptionService đọc ID/tên/mã/ID cha, sắp theo tên và ID, giữ mã có số 0 đầu và loại dòng đã xóa. LaborForms dùng lại truy vấn JobTitles qua URL và payload ID/tên hiện có. Consumers Employees, OrgStructures, Contracts, AppendixContracts, Rewards và Disciplines sẽ nối lookup theo scope khi triển khai luồng của họ.

Common dùng lại gồm AppController, CrudTablePolicy, Page Header, CRUD Toolbar, Search Panel, Grid Container, Modal Form, CrudUI/CSS, JqxCommon, FormCommon, FormSearch, GridCommon, GridLayout, CrudCommon, Axios/CSRF và Notification. [API](../../config/api.php) · [Menu](../../config/menu.php) · [OptionService](../../src/Service/OptionService.php)

## Quyền và SQL

24 mã có đối chiếu V1 cho sáu danh mục đầu. 8 mã của ContractTypes và AppContractTypes được đề xuất theo convention V2 vì V1 quản lý quyền ở consumer. Số mã thiếu thật chưa xác minh. Sau khi xác nhận endpoint, đối chiếu từng mã với catalog hiện hữu.

```sql
SELECT DATABASE() AS schema_name;
SELECT id, code
FROM hrm.permissions
WHERE code IN (
    'job_titles.view', 'job_titles.create', 'job_titles.edit', 'job_titles.delete',
    'positions.view', 'positions.create', 'positions.edit', 'positions.delete',
    'regions.view', 'regions.create', 'regions.edit', 'regions.delete',
    'reward_types.view', 'reward_types.create', 'reward_types.edit', 'reward_types.delete',
    'discipline_types.view', 'discipline_types.create', 'discipline_types.edit', 'discipline_types.delete',
    'fault_types.view', 'fault_types.create', 'fault_types.edit', 'fault_types.delete',
    'contract_types.view', 'contract_types.create', 'contract_types.edit', 'contract_types.delete',
    'app_contract_types.view', 'app_contract_types.create', 'app_contract_types.edit', 'app_contract_types.delete'
)
ORDER BY code;
```

Nếu danh sách thiếu mã và đã duyệt môi trường/backup, chạy [patch đăng ký quyền Batch 2](../../data/master_data_batch_2_permissions.sql), rồi truy vấn lại. Patch chỉ chèn qua `NOT EXISTS`, dựa trên unique code có sẵn, giữ ID và grant. Việc gán quyền nằm ở bước được duyệt riêng. [Mapping quyền](permission-mapping.md#phase-43--master-data-batch-2)

## Danh sách file theo nhóm

**72 file mới.** Có 66 file của tám module, gồm `src/Controller/*Controller.php`, `src/Model/Table/*Table.php`, `src/Model/Entity/*.php`, `src/Policy/*TablePolicy.php`, `templates/<Module>/index.php`, `templates/element/<Module>/{form,search}.php`, `webroot/js/modules/<slug>.js` và hai `filters.php` của JobTitles/Positions. Sáu file còn lại gồm OptionService, test Table, patch quyền và ba báo cáo Phase 4. [OptionService](../../src/Service/OptionService.php) · [Test](../../tests/TestCase/Model/Table/PhaseFourCatalogTest.php) · [Patch](../../data/master_data_batch_2_permissions.sql) · [Tổng kết](phase-04-master-data-summary.md) · [Danh mục còn lại](remaining-master-data.md)

**20 file sửa của phase.** `config/api.php`, `config/menu.php`, `src/Model/Table/LaborFormsTable.php`, `tests/TestCase/Controller/MasterDataBatchOneTest.php`, tám đặc tả trong `docs/requirements`, sáu tài liệu tiến độ/kiểm kê/mapping trong `docs/migration` và hai tài liệu menu/lookup trong `docs/development`. Working tree vẫn có thay đổi `webroot/js/modules/users.js` từ trước phase.

## Nghiệm thu thủ công

1. Trên môi trường đã xác minh, kiểm schema, index và quyền hữu hiệu bằng tài khoản có quyền xem và tài khoản thiếu quyền. Mở từng mục trong **Danh mục nhân sự**, kiểm grid, tìm mã `0`, bộ lọc JobTitles/Positions, Làm mới và xem popup. Kiểm API trực tiếp từ chối ngoài quyền. [Cài ứng dụng](../setup/installation.md#chạy-development-trên-cổng-8081)
2. Trên datasource test độc lập đã được xác minh, thử thêm/sửa/xóa cùng popup, audit, lỗi trùng, độ chính xác, NULL/0, bộ lọc và phân trang. Thử chọn sai bậc hoặc ID đã xóa, kiểm PUT field khác giữ dữ liệu lịch sử. Xác nhận mã đã xóa tái sử dụng theo đúng rule của từng bảng và chặn xóa cho mỗi tham chiếu ở bảng test.
3. Đối chiếu concurrency, giao dịch, collation và khóa giữa hai writer trên test DB. Ghi kết quả và duyệt riêng trước khi thay đổi trạng thái runtime. Xem quyết định Phase 4.4 và điều kiện bắt đầu Phase 5 ở tổng kết. [Tổng kết 18 danh mục](phase-04-master-data-summary.md) · [Danh mục còn lại](remaining-master-data.md)
