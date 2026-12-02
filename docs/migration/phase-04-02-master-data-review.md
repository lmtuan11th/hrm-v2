# Phase 4.2 — Master Data Management Batch 1

Cập nhật 02/12/2026 (Asia/Bangkok). Phạm vi gồm chín danh mục độc lập trên `hrm`. **READY_FOR_MANUAL_ACCEPTANCE**. Người dùng đã nghiệm thu giao diện và việc tổ chức màn hình Ethnics. Phase 4.2 dùng Ethnics làm mẫu chính thức. [Reference CRUD](../development/hrm-crud-reference.md)

## Trạng thái từng module

| Module | Database table | Controller | URL | Permission status | Schema compatibility | Implementation status | Test status | Blockers nghiệm thu |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Religions | `religions` | [ReligionsController](../../src/Controller/ReligionsController.php) | `/religions` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live |
| Educations | `educations` | [EducationsController](../../src/Controller/EducationsController.php) | `/educations` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live, gồm lookup `graduations` |
| Graduations | `graduations` | [GraduationsController](../../src/Controller/GraduationsController.php) | `/graduations` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live |
| LaborTypes | `labor_types` | [LaborTypesController](../../src/Controller/LaborTypesController.php) | `/labor-types` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live |
| LaborForms | `labor_forms` | [LaborFormsController](../../src/Controller/LaborFormsController.php) | `/labor-forms` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live, gồm lookup `job_titles` |
| ReasonResigns | `reason_resigns` | [ReasonResignsController](../../src/Controller/ReasonResignsController.php) | `/reason-resigns` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live |
| EmployeeLevels | `employee_levels` | [EmployeeLevelsController](../../src/Controller/EmployeeLevelsController.php) | `/employee-levels` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live |
| EmployeeGroups | `employee_groups` | [EmployeeGroupsController](../../src/Controller/EmployeeGroupsController.php) | `/employee-groups` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live |
| EmployeeTypes | `employee_types` | [EmployeeTypesController](../../src/Controller/EmployeeTypesController.php) | `/employee-types` | Code đối chiếu V1, catalog NOT_TESTED | Khớp snapshot | READY_FOR_MANUAL_ACCEPTANCE | PHPUnit và Chrome mock PASS, DB NOT_TESTED | Kiểm catalog, schema và CRUD live |

## Khôi phục và hoàn thiện

- Mốc trước ngắt lần đầu thông báo nhóm 1 đạt 109 test, 600 assertion. Working tree khi khôi phục thực tế đã có cả các nhóm 2 và 3, tổng 75 file mới và 2 file cấu hình sửa. Đã kiểm đủ Controller, Table/Entity/Policy, view, form/search, JS, route, opt-in API, menu và test. Hồi quy lưu ở các mốc 109/600, 115/755 và 122/923.
- Đợt khôi phục giữ nguyên phần triển khai đúng. Chạy lại suite, lint PHP và parse JavaScript, đọc lại contract của lookup và tham chiếu xóa. Kiểm chín màn hình bằng Chrome với dữ liệu mô phỏng. Cập nhật đặc tả, inventory, mapping quyền, tiến độ và tài liệu mẫu. Thêm patch đăng ký mã còn thiếu có điều kiện.
- **77 file mới** gồm 74 file module, 1 file test, 1 patch quyền và tài liệu này. **17 file sửa** gồm `config/api.php`, `config/menu.php`, `AGENTS.md`, chín đặc tả bên dưới, [mẫu CRUD](../development/hrm-crud-reference.md), [inventory module](module-inventory.md), [inventory màn hình](screen-inventory.md), [mapping quyền](permission-mapping.md) và [tiến độ](migration-progress.md).

## Nghiệp vụ, schema và dependencies

Tất cả bảng dùng `id INT UNSIGNED` tự tăng, `code VARCHAR(32)`, tên thực tế `VARCHAR(50)`, mô tả tối đa 100 ký tự, audit actor `VARCHAR(32)`, ngày audit nullable và `is_deleted` nullable mặc định 0. Ứng dụng yêu cầu mã và tên khi thêm. Controller giữ whitelist. ORM bind ID tài khoản vào cột audit dạng chuỗi như V1. Bản ghi 0 hoặc NULL còn hiệu lực. Thứ tự mặc định trên danh sách là ID giảm dần, theo V1.

| Đặc tả | Field giữ riêng | Chặn xóa khi còn tham chiếu hiệu lực |
| --- | --- | --- |
| [Tôn giáo](../requirements/religions.md) | `order_number INT signed` | `employees` |
| [Trình độ học vấn](../requirements/educations.md) | `order_no INT signed`, `graduation_id INT UNSIGNED` | `employees` |
| [Trình độ tốt nghiệp](../requirements/graduations.md) | `order_number INT signed` | `employees`, `educations` |
| [Loại lao động](../requirements/labor-types.md) | Mã, tên riêng và mô tả | `employees`, `work_histories`, `job_titles` |
| [Hình thức lao động](../requirements/labor-forms.md) | `job_title_id INT UNSIGNED`, `bonus_rate DECIMAL(12,4)` | `employees`, `work_histories`, `job_titles` |
| [Lý do nghỉ việc](../requirements/reason-resigns.md) | Mã, tên riêng và mô tả | `employees`, `work_histories` |
| [Cấp bậc nhân viên](../requirements/employee-levels.md) | `salary_range_from DECIMAL(18,2)`, `salary_range_to DECIMAL(18,2)`, `bonus_rate DECIMAL(18,6)` | `employees`, `work_histories`, `job_titles` |
| [Nhóm nhân viên](../requirements/employee-groups.md) | Mã, tên riêng và mô tả | `employees`, `work_histories`, `job_titles` |
| [Loại nhân viên](../requirements/employee-types.md) | `bonus_rate DECIMAL(18,6)` | `employees`, `work_histories`, `job_titles` |

- Mã trùng trên dòng còn hiệu lực trả 409 `DUPLICATE_CODE`. Mã của dòng đã xóa được dùng lại. DDL chỉ có index thường. Application rule kiểm mã trước ghi và edit/delete khóa dòng. Hai app ghi cùng lúc hoặc tạo đồng thời cùng mã vẫn cần kiểm ở môi trường duyệt, vì thiếu unique constraint vật lý.
- Educations tra `graduations` và LaborForms tra `job_titles`. Hai lookup là GET theo quyền xem của module sử dụng, trả trường ID và tên của dòng còn hiệu lực, sắp tên/ID. API kiểm liên kết mới và giữ ID lịch sử khi PUT chỉ đổi field khác. V2 chưa có OptionService chung. Dùng association và finder ở Table cho hai consumer hiện tại. Các dropdown Employees chờ phase của consumer.
- LaborForms giữ `DECIMAL(12,4)`. EmployeeLevels giữ `DECIMAL(18,2)` cho khoảng lương và `DECIMAL(18,6)` cho thưởng. EmployeeTypes giữ `DECIMAL(18,6)`. Giữ giá trị thập phân bằng chuỗi, kiểm mốc lương theo thứ tự chính xác. Grid hiển thị chuỗi DECIMAL theo precision cột. [Nguồn luật V1](../../../hrm/src/Service/EmployeeMasterCatalogService.php) · [DDL tham chiếu](database-schema-evidence.md)

## Routes, Common và quyền

Mỗi module có `GET /{slug}`, `GET /{slug}/get-{slug}`, `GET /{slug}/view/{id}`, `POST /{slug}/add`, `PUT /{slug}/edit/{id}`, `DELETE /{slug}/delete/{id}`. Educations và LaborForms có thêm `GET /{slug}/get-options`. DashedRoute sinh URL, `config/api.php` opt-in JSON đúng action và menu dùng `.view`. Prefix giống tên bảng. Từng action kiểm qua CrudTablePolicy. [API](../../config/api.php) · [Menu](../../config/menu.php)

Common dùng lại gồm page header, toolbar, search panel cho hai màn hình có lookup, grid, modal form, CrudUI/CSS, FormCommon, FormSearch, GridCommon, GridLayout, CrudCommon, Axios/CSRF và Notification. Các select gốc dùng FormCommon. Popup giữ dữ liệu khi lỗi, hiển thị trạng thái lưu và chặn gửi lặp. Sau thành công, tải lại theo bộ lọc đã áp dụng và giữ trang hợp lệ.

Bộ **36 mã ứng viên** gồm bốn action `.view/.create/.edit/.delete` cho mỗi prefix trong bảng. Code được đối chiếu từ Policy V1 và V2. Chưa xác minh mã nào thật sự thiếu trong catalog `hrm`. Sau khi xác nhận endpoint và schema, kiểm chỉ đọc bằng truy vấn sau.

```sql
SELECT DATABASE() AS schema_name;
SELECT code FROM hrm.permissions
WHERE code IN (
    'religions.view', 'religions.create', 'religions.edit', 'religions.delete',
    'educations.view', 'educations.create', 'educations.edit', 'educations.delete',
    'graduations.view', 'graduations.create', 'graduations.edit', 'graduations.delete',
    'labor_types.view', 'labor_types.create', 'labor_types.edit', 'labor_types.delete',
    'labor_forms.view', 'labor_forms.create', 'labor_forms.edit', 'labor_forms.delete',
    'reason_resigns.view', 'reason_resigns.create', 'reason_resigns.edit', 'reason_resigns.delete',
    'employee_levels.view', 'employee_levels.create', 'employee_levels.edit', 'employee_levels.delete',
    'employee_groups.view', 'employee_groups.create', 'employee_groups.edit', 'employee_groups.delete',
    'employee_types.view', 'employee_types.create', 'employee_types.edit', 'employee_types.delete'
)
ORDER BY code;
```

Nếu có mã thiếu và được duyệt, chạy [master_data_batch_1_permissions.sql](../../data/master_data_batch_1_permissions.sql) rồi chạy lại SELECT. Patch chèn theo `NOT EXISTS` và có thể chạy lặp với unique code hiện có. Mã, ID và metadata đã tồn tại được giữ. Patch chỉ đăng ký mã, việc gán quyền cho role/user là bước duyệt riêng. Chưa thực thi patch. Không có DDL hoặc dữ liệu thử để nạp vào `hrm`.

## Kiểm thử và nghiệm thu

| Kiểm | Trạng thái |
| --- | --- |
| PHP và JS | PASS. Lint 68 file PHP và parse 9 file JavaScript. |
| PHPUnit ngoại tuyến | PASS. 122 test, 923 assertion, gồm System Core, Ethnics và 9 module Batch 1. Kiểm route, 403/422/409, ID vượt dải, 0/NULL, entity allowlist, audit, soft delete, chặn xóa theo reference mô phỏng, lookup và DECIMAL. |
| Chrome headless | PASS cho cả 9 màn hình với Bootstrap/jqxWidgets thật và API giả lập. Kiểm grid, escape text, keyword 0/reset, focus và cùng popup, trạng thái lưu, gửi lặp, giữ dữ liệu khi lỗi, PUT partial, làm mới và giữ trang. Hai lookup kiểm nạp option và bảo toàn ID lịch sử. |
| Catalog, schema live, CRUD và concurrency trên DB | NOT_TESTED. Cấu hình chọn `hrm`, nhưng host hiệu lực chưa được xác nhận là local và chưa có datasource test độc lập đã xác minh. Chưa mở kết nối SQL. |

1. Trên môi trường đã xác nhận, đọc schema và đối chiếu các mã bằng SELECT. Kiểm mỗi mục trong **Danh mục nhân sự** theo tài khoản có/thiếu quyền `.view`, grid/filter, modal và API trực tiếp.
2. Trên `hrm_v2_test` hoặc datasource độc lập đã duyệt, thử thêm/sửa/xóa mềm cho từng mục. Bao phủ mã trùng còn hoạt động, mã sau xóa, audit, NULL/0, code có số 0 đầu, tham chiếu còn hiệu lực và hai lượt tạo đồng thời. Kiểm thêm hai lookup và các giá trị DECIMAL ở biên.
3. Review và duyệt riêng patch quyền, bất kỳ khác biệt runtime, cách mở ghi cùng V1 và giới hạn khối lượng client paging. Đánh dấu COMPLETED sau nghiệm thu. Dừng sau Phase 4.2.

[Checklist Starter](../development/starter-acceptance.md) · [Cấu hình chạy](../setup/installation.md#chạy-development-trên-cổng-8081) · [Kiểm datasource](database-reuse-checklist.md)
