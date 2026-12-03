# Phase 6 — Employee Management

Phase 6.10 cập nhật UI danh sách, profile, cây đơn vị và kết quả kiểm thử. Tra cứu WorkHistories đã xác minh tới schema và các consumer. Writer lịch sử chờ chốt nghiệp vụ. [Báo cáo Phase 6.10](phase-06-10-employee-refinement-review.md) · [Vòng đời công tác](../business/work-history-management.md)

Ngày 03/12/2026 (Asia/Bangkok). **READY_FOR_MANUAL_ACCEPTANCE**. Baseline sạch ở `9f28ebe` với 163 test, 1.498 assertion. Phase 6 bàn giao Employees trên schema hiện có của `hrm`.

## Phạm vi triển khai

- Danh sách `/employees` có jqxGrid, phân trang server 20/50/100, tìm mã/tên/điện thoại, mã trạng thái, danh mục, mốc ngày và lọc nhiều nhánh. Mỗi trang chỉ trả projection cần cho grid. Lọc theo ID nhánh không hiệu lực trả rỗng. V1 từng fallback sang org_structure_id=0. V2 chọn kết quả rỗng để giữ đúng phạm vi nhánh đã chọn.
- Trang thêm, trang sửa và trang xem Full-page dùng chung một form. DDL xác nhận **116 cột**, form có **109 field** trong các nhóm Tổng quan, Công việc & tổ chức, Liên hệ & địa chỉ, Giấy tờ & học vấn, Chấm công & lương, Bảo hiểm & sức khỏe, Quá trình công tác và Gia đình & hồ sơ khác. Sáu field nằm dưới quyền server gồm ID, hai actor, hai timestamp, cờ xóa. Password cũ là field thứ bảy ngoài form, được bảo vệ. [Field mapping](employee-field-mapping.md) · [Mapping màn hình](employee-screen-mapping.md)
- `status` giữ kiểu chuỗi với mã nguồn, bao gồm chuỗi 0. Chưa xác minh enum vòng đời, `job_rotation_type`, `termination_type`, `status_book_social` và các mã hồ sơ hộ gia đình. Giữ giá trị nguồn và bố trí tab theo V1. Giới tính mới theo Male/Female/Other. Avatar preview giới hạn ảnh nội bộ phù hợp đường dẫn. Các đường dẫn cũ vẫn là dữ liệu hồ sơ. [Nghiệp vụ hồ sơ](../business/employee-profile.md)
- V1 không có scope dòng theo công ty/đơn vị hoặc quyền trường trong luồng Employees đã kiểm. V2 giữ quyền theo action, list tránh định danh và dữ liệu lương. Chi tiết dùng allowlist hồ sơ và trường option địa chỉ từ ID đã lưu. Scope hồ sơ nhạy cảm bổ sung cần xác nhận nghiệp vụ và ma trận quyền.
- Mã kiểm trùng ở application trên dòng `is_deleted = 0` đúng điều kiện V1. DDL không có unique code. 0/NULL của các field nghiệp vụ phân biệt theo type. Actor `user_create/user_update` nhận ID tài khoản dạng chuỗi từ phiên. V1 Employees hiện chỉ đặt timestamp, vì vậy cách ghi ID là quyết định V2 theo audit VARCHAR đã xác minh. Kiểm lại nếu các consumer dữ liệu cũ yêu cầu username. [DDL](database-schema-evidence.md#employees) · [Controller V1](../../../hrm/src/Controller/EmployeesController.php)

## API và phụ thuộc

| HTTP và URL | Quyền |
| --- | --- |
| GET `/employees`, `/employees/get-list`, `/employees/profile/{id}`, `/employees/view/{id}` và `/employees/get-options` | `employees.view` |
| GET `/employees/add` | `employees.create` và `employees.view` |
| POST `/employees/add` | `employees.create` |
| GET `/employees/edit/{id}` | `employees.edit` và `employees.view` |
| PUT `/employees/edit/{id}` | `employees.edit` |
| DELETE `/employees/delete/{id}` | `employees.delete` |

- EmployeeInputService giữ allowlist theo Entity và schema, phân biệt field vắng với rỗng/NULL, xác thực trong Table và bảo toàn audit tạo. PUT partial khóa dòng khi MySQL và giữ dữ liệu ngoài request. Khi validator hoặc save thất bại, transaction rollback.
- EmployeeAddressValidator kiểm chuỗi quốc gia → tỉnh → huyện → xã riêng cho thường trú/tạm trú khi ID chuỗi đổi. Các nhãn lịch sử đọc theo ID đã lưu. Dùng `OptionService::getReferenceList()`, `findReferenceOption()` và `getList()` cho danh mục được phép. Cascades async bỏ response cũ, không thay đổi ID 0/NULL lịch sử khi sửa field ngoài địa chỉ. [Nghiệp vụ địa chỉ](../business/address-management.md)
- Organization Tree Dropdown giữ đúng ID chọn ở filter nhiều và field đơn trên hồ sơ. `OrgStructureHierarchyService::getTreeOptions()` cung cấp picker. `getSelfAndDescendantIdsForMany()` mở rộng tối đa 200 nhánh nhập V1. Options hỗ trợ batch type và truy vấn cấp con địa chỉ theo parent.
- Employees khai báo hasOne Users qua `employee_id`. Giữ giá trị hiện hữu, tài khoản, password, role và permission ngay cả khi xóa mềm hồ sơ. Chưa có nghiệp vụ gán/gỡ đã duyệt. V1 xóa mềm và giữ các tham chiếu. Đề xuất xác nhận thêm nếu cần chặn theo Users, Contracts, WorkHistories, Attendance, LeaveDays hoặc Overtimes. Các module riêng giữ vòng đời hiện có. [Core compatibility](system-core-compatibility-review.md#tài-khoản-và-liên-kết-nhân-viên)

## Quyền và SQL

Bốn mã khớp Policy V1. Đối chiếu chỉ đọc trên endpoint đã xác minh để xác định mã thực sự thiếu.

```sql
SELECT DATABASE() AS schema_name;
SELECT id, code
FROM hrm.permissions
WHERE code IN ('employees.view', 'employees.create', 'employees.edit', 'employees.delete')
ORDER BY code;
```

Patch đăng ký mã thiếu sau duyệt và backup, giữ ID và grant hiện có. Chưa chạy patch. Gán quyền thuộc một bước duyệt riêng. [Patch](../../data/employees_permissions.sql) · [Mapping quyền](permission-mapping.md#phase-6--employee-management)

## Kết quả kiểm thử

| Ca | Kết quả |
| --- | --- |
| PHPUnit ngoại tuyến | **PASS, 167 test, 1.579 assertion**, gồm System Core, Ethnics, danh mục Phase 4, OptionService, OrgStructures và Employees. |
| API/ORM Employees | **PASS** trên SQLite in-memory, gồm quyền, paging, lọc cây, projection, 0/NULL, mã trùng, validation, giữ ID lịch sử, audit, rollback và soft delete. User chưa liên kết, hồ sơ không có User và User đã liên kết đều được giữ. |
| Chrome headless | **PASS** cho danh sách, thêm, sửa và xem với assets thật/API fixture. Kiểm paging, submit/reset, filter tổ chức, 109 control, tám tab, hành vi chỉ đọc, bind ngày/cờ, ID xã lịch sử, bỏ response cũ, mở tab lỗi và PUT partial. |
| PHP / JS / diff | **PASS**, PHP lint 17 file, parse 3 JS, git diff --check. Repo không có tests/common.test.cjs. |
| Địa chỉ hai cấp | **BLOCKED**, thiếu quan hệ và nguồn mapping được xác minh. |
| Catalog quyền và schema live | **BLOCKED**, cấu hình MySQL cổng 3306 chọn `hrm`, hostname chưa xác minh local. Chưa mở kết nối. |
| CRUD MySQL/MariaDB, collation, khóa và ghi đồng thời | **NOT_TESTED**, datasource test chưa có tên database. Cần thử clone được duyệt và kiểm race mã giữa hai app do thiếu unique index. |
| Thay đổi lifecycle, gán/gỡ User, duyệt patch và thay đổi schema nếu phát sinh | **NEEDS_APPROVAL** hoặc cần xác nhận nghiệp vụ tương ứng. |

## File bàn giao

**23 file mới**

- `src/Controller/EmployeesController.php`, `src/Model/Table/EmployeesTable.php`, `src/Model/Entity/Employee.php`, `src/Policy/EmployeesTablePolicy.php`, `src/Service/EmployeeInputService.php`, `src/Service/EmployeeAddressValidator.php`.
- Hai template trong `templates/Employees`, năm element trong `templates/element/Employees`, `webroot/js/modules/employees.js`, `webroot/js/modules/employees-profile.js` và `webroot/css/employees-profile.css`.
- `tests/TestCase/Controller/EmployeesTest.php`, `data/employees_permissions.sql`, `docs/development/employee-profile-standard.md`, `docs/migration/employee-field-mapping.md`, `docs/migration/employee-screen-mapping.md`, báo cáo này và `docs/migration/phase-07-readiness-review.md`.

**13 file sửa**

- `config/api.php`, `config/menu.php`, `config/routes.php`, `webroot/js/common/grid-common.js`.
- `docs/requirements/employees.md`, `docs/business/employee-profile.md`, `docs/business/address-management.md`.
- Sáu file migration gồm module-inventory, module-dependencies, screen-inventory, screen-mapping, permission-mapping và migration-progress.

## Nghiệm thu và Phase 7

1. Xác minh endpoint và quyền hiện hữu. Kiểm menu, danh sách/paging, nhánh cha/con và API trực tiếp bằng tài khoản có/thiếu từng quyền.
2. Trên datasource test độc lập, kiểm lưu đầy đủ các nhóm, lỗi chuyển tab, SQL collation, ngày giờ, đổi cha địa chỉ, audit, soft delete và round-trip của User đã liên kết. Đối chiếu các hồ sơ có cờ NULL và địa chỉ lịch sử. Kiểm đồng thời hai writer.
3. Trước Phase 7, chốt scope hồ sơ và tệp, quyền ngân hàng/định danh, vòng đời giấy tờ và cách xử lý Employee đã xóa. Duyệt môi trường kiểm thử và nguồn dữ liệu trước khi test ghi. [Readiness Phase 7](phase-07-readiness-review.md)
