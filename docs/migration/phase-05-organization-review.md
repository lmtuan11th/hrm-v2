# Phase 5 — Organization Management

Ngày 02/12/2026 (Asia/Bangkok). **READY_FOR_MANUAL_ACCEPTANCE**. Baseline `80e5a45` sạch, PHPUnit 158 test, 1.411 assertion. File tạm Phase 4.4 đã được dọn trước khi bắt đầu. Phase 5 giữ schema tham chiếu và dùng `hrm` cho runtime.

| Hạng mục | Kết quả |
| --- | --- |
| 5.1 Companies | Lookup-only, CRUD **NOT_APPLICABLE**. V1 dùng Options/association và snapshot có bảng. |
| 5.2 Locations | Lookup-only, CRUD **NOT_APPLICABLE**. V1 có Table/Entity và consumer, chưa có yêu cầu màn hình riêng. |
| 5.3 OrgStructures | **READY_FOR_MANUAL_ACCEPTANCE**. Trang `/org-structures`, jqxTreeGrid và Modal thêm/sửa/xem. |
| 5.4 Hierarchy | **PASS ngoại tuyến**. Dựng cây, lookup và descendant expansion theo phạm vi caller. |
| 5.5 Tree Dropdown | **PASS ngoại tuyến**. Common single/multi, bind theo data-field, search, reset và lịch sử. |
| 5.6 Acceptance | **PASS ngoại tuyến**, runtime còn mở như bên dưới. |

## Nghiệp vụ và quy tắc cây

- DDL dùng adjacency list `parent_id` và PK unsigned. 0/NULL trên cây được hiểu là gốc. Tạo gốc lưu NULL, PUT field khác giữ 0 hoặc các ID cũ. Hiển thị node có cha mất hoặc cycle ở gốc trên projection, giữ nguyên quan hệ lưu và giá trị chi tiết. Sắp theo order_number, NULL cuối, tên và ID. org_structure_level giữ mã chuỗi, hai ngày giữ DATETIME và visibility danh mục theo cờ xóa 0/NULL của V1. [DDL](database-schema-evidence.md#org_structures) · [Hierarchy V1](../../../hrm/src/Service/OrgStructureHierarchyService.php)
- V1 yêu cầu mã/tên, kiểm trùng mã hiệu lực trên index thường, kiểm cha đang dùng, tự trỏ/vòng lặp và cấp địa chỉ đúng cha. V2 kiểm ngày theo YYYY-MM-DD HH:mm:ss và mốc kết thúc ≥ bắt đầu. headcount_plan giữ DECIMAL(12,2). PUT partial giữ dữ liệu lịch sử của field vắng. [Validation V1](../../../hrm/src/Service/EmployeeMasterCatalogService.php#L35)
- Xóa mềm và audit actor chuỗi. Chặn khi còn con, nhân viên, lịch sử công tác hoặc lịch đơn vị hiệu lực. `duty_policies.org_structure_id` là quan hệ logic bổ sung trong snapshot, chưa thuộc rule chặn của V1. AttGrades lấy ngữ cảnh đơn vị theo lịch sử. Mở rộng nghĩa vụ chặn xóa cần quyết định nghiệp vụ. [Chặn xóa V1](../../../hrm/src/Service/EmployeeMasterCatalogService.php#L245) · [Nghiệp vụ tổ chức](../business/organization-hierarchy.md)
- Phạm vi quản trị giữ quyền toàn danh mục như V1. Cần **NEEDS_BUSINESS_CONFIRMATION** nếu áp quyền theo công ty/nhánh, hạn chế chuyển cha liên công ty hoặc quy đổi trực tiếp sang điều chuyển nhân viên/lịch hiệu lực. Dữ liệu hai cấp còn BLOCKED. Sửa cây hiện tại dùng ID tổ chức gốc, không tạo hiệu ứng cập nhật nhân viên hoặc lịch sử. [Policy V1](../../../hrm/src/Policy/OrgStructuresTablePolicy.php) · [Địa chỉ](../business/address-management.md)

## Service và API

| Thành phần | Hành vi |
| --- | --- |
| `getTree` | Tìm theo mã/tên, trả node khớp và đường tổ tiên trong phạm vi. |
| `getTreeOptions` | Projection id/name/code/parent_id/order_number cho picker. |
| `getSelfAndDescendantIds` và `getSelfAndDescendantIdsForMany` | Giữ hợp đồng mở rộng theo V1, lọc hiệu lực, loại ID trùng, xử lý cycle bằng visited. Tham số allowedIds do consumer xác thực trước. |
| `canAssignParent` | Đọc graph, kiểm cha hiệu lực và cycle. Kiểm lại trong transaction ghi với lock cây theo PK trên MySQL. |
| `GET /org-structures/get-tree` | Tìm cây bằng keyword, giữ context. |
| `GET /org-structures/get-options` | Công ty, địa điểm, vùng, nhãn quản lý, tỉnh và tree options theo quyền consumer. |
| `GET /org-structures/get-options?type=org_structures` | Chỉ lấy tree projection. |
| `GET /org-structures/get-options?type=districts&parent_id=ID` và `type=wards` | Huyện theo tỉnh, xã theo huyện. |
| `GET view/{id}`, `POST add`, `PUT edit/{id}`, `DELETE delete/{id}` | JSON whitelist, check HTTP method và CRUD Policy. |

Picker dùng Common TreeDropdown/JqxCommon, bind trực tiếp qua FormCommon, không cần hidden input. Multiple picker giữ ID thực chọn. Descendant expansion diễn ra phía server. Thao tác trong Modal dùng popup nội bộ để tìm kiếm nhận focus theo Bootstrap. [Tree Standard](../development/organization-tree-standard.md)

## Quyền và SQL

Bốn mã ứng viên khớp V1. Catalog thật chưa xác minh danh sách thiếu. Đối soát chỉ đọc trên endpoint đã xác nhận.

```sql
SELECT DATABASE() AS schema_name;
SELECT id, code
FROM hrm.permissions
WHERE code IN (
    'org_structures.view',
    'org_structures.create',
    'org_structures.edit',
    'org_structures.delete'
)
ORDER BY code;
```

Sau phê duyệt và backup, dùng patch nếu đối soát phát hiện mã thiếu. Patch lặp an toàn, giữ ID/grant hiện có. Gán quyền là bước duyệt riêng. [Patch](../../data/org_structures_permissions.sql) · [Permission mapping](permission-mapping.md#phase-5--organization-management)

## Kiểm thử

| Kiểm | Trạng thái |
| --- | --- |
| Hồi quy toàn bộ | **PASS, 163 test, 1.498 assertion**. System Core, Ethnics, Batch 1/2, ReferenceOptionServiceTest và OrgStructures. |
| API và schema fixture | **PASS** trên SQLite in-memory. Kiểm root NULL/0, mồ côi, cycle, node xóa, scope, lookup, 403/400/409/422, tự trỏ, chuyển cha hợp lệ, địa giới, DECIMAL, ngày, audit và chặn xóa. |
| Cú pháp và diff | **PASS** PHP lint 13 file, parse 3 JS và git diff --check. |
| Chrome headless | **PASS** trang render từ Controller, jqxWidgets/Bootstrap thật và API giả lập. Kiểm mở/thu, chọn node, keyword 0/reset, tạo con, focus/search picker, giữ form khi lỗi, chống gửi lặp, cascade và PUT partial, lưu/xóa tải lại cây, multi giữ ID. |
| Schema/quyền runtime | **BLOCKED**. Driver MySQL cổng 3306, cấu hình chọn hrm, hostname chưa xác minh local. Catalog và metadata chưa đọc. |
| MySQL/MariaDB CRUD, FOR UPDATE, collation và cạnh tranh V1/V2 | **NOT_TESTED**. Datasource test chưa có tên database. Nghiệm thu cả insert đồng thời khi cây rỗng và ghi tham chiếu trong lúc xóa. |
| Patch quyền, sửa dữ liệu cây có lỗi, DDL nếu phát sinh | **NEEDS_APPROVAL**. Patch chưa áp dụng. |

## File bàn giao

**14 file mới**

- `src/Controller/OrgStructuresController.php`, `src/Model/Table/OrgStructuresTable.php`, `src/Model/Entity/OrgStructure.php`, `src/Policy/OrgStructuresTablePolicy.php` và `src/Service/OrgStructureHierarchyService.php`.
- `templates/OrgStructures/index.php`, `templates/element/OrgStructures/form.php`, `templates/element/OrgStructures/search.php` và `webroot/js/modules/org-structures.js`.
- `tests/TestCase/Controller/OrgStructuresTest.php`, `data/org_structures_permissions.sql`, `docs/development/organization-tree-standard.md`, `docs/migration/phase-05-organization-review.md` và `docs/migration/phase-06-readiness-review.md`.

**17 file chỉnh sửa**

- `config/api.php`, `config/menu.php`, `src/Service/OptionService.php`, `webroot/js/common/form.js`, `webroot/js/common/tree-dropdown.js` và `tests/TestCase/Service/ReferenceOptionServiceTest.php`.
- `docs/business/organization-hierarchy.md`, `docs/development/hrm-menu-structure.md`, `docs/development/option-service-plan.md` và `docs/requirements/org-structures.md`.
- `docs/migration/phase-06-dependency-checklist.md`, `module-inventory.md`, `module-dependencies.md`, `screen-inventory.md`, `screen-mapping.md`, `permission-mapping.md` và `migration-progress.md` trong thư mục migration.

## Nghiệm thu và readiness Phase 6

1. Xác minh endpoint, schema, quyền thực tế và datasource test. Dùng tài khoản chỉ xem và đủ quyền để kiểm menu **Cơ cấu tổ chức → Cơ cấu tổ chức**, API trực tiếp, tìm mã/tên, mở/thu và chọn node.
2. Trên datasource test độc lập đã xác minh, thêm gốc/con, sửa cha, cascade địa chỉ, giữ ID lịch sử, xóa mềm và kiểm cấm xóa khi còn liên kết. Kiểm mã trùng, rollback, hai writer chuyển cha đồng thời và cờ xóa NULL.
3. Khi nhận Phase 6, xác định scope hồ sơ, nhãn người quản lý/ứng viên, lịch sử công tác và endpoint theo consumer. Lấy tree options theo scope và test danh sách ID chọn khác tập descendant server. Chốt nguồn hai cấp nếu nghiệp vụ cần ghi. [Readiness Phase 6](phase-06-readiness-review.md) · [Checklist Phase 6](phase-06-dependency-checklist.md)
