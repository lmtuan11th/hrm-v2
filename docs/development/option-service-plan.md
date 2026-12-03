# Kế hoạch lookup và OptionService

## Hiện trạng

Starter v1.0.0 dùng lookup theo Controller. HRM V2 Phase 4.3 có OptionService đọc projection ID, tên, mã và ID cha trên Table đã xác minh, theo tên/ID và cờ xóa. JobTitles, Positions và ContractTypes dùng cho form theo quyền xem của consumer. LaborForms dùng chung truy vấn JobTitles và giữ hợp đồng HTTP chỉ ID/tên. UsersController::getRoles giữ lookup Core cho role active. [OptionService V2](../../src/Service/OptionService.php) · [API Batch 2](../migration/phase-04-03-master-data-review.md)

V1 OptionService dùng allowlist type → Table/tên hiển thị, đọc schema hiện có, sắp tên/id, kiểm active và ẩn deleted nếu bảng có các cột tương ứng. Payload gồm id, name, code và parent_id. getLists gom nhiều type sau bỏ trùng. Bảng thiếu hoặc thiếu field có thể về danh sách rỗng/fallback name/code. OptionsController::index bỏ qua Authorization, trong khi các module có endpoint options riêng. Ghi nhận để đối chiếu consumer và quyền trước khi đưa lookup sang V2. [OptionService V1](../../../hrm/src/Service/OptionService.php#L172) · [OptionsController V1](../../../hrm/src/Controller/OptionsController.php) · [Phân tích Phase 1](../migration/source-analysis.md#optionservice-và-api-danh-mục)

## Thứ tự và nguồn lookup

| Nhóm | Nguồn đã thấy | Phương án V2 |
| --- | --- | --- |
| Thông thường, dùng chung | Roles, Ethnics, Religions, LaborTypes, LaborForms, EmployeeTypes/Groups/Levels, Regions, Banks theo consumer | Tiếp tục dùng lookup riêng thực tế ở Core. Khi có người dùng thứ hai cùng contract, dùng allowlist theo module với id/nhãn đã duyệt. Ethnics bổ sung lookup khi Employees/Candidates có use case. |
| Phụ thuộc cha | JobTitles theo Position, Educations theo Graduation | Giữ ID, validate parent và scope. Đổi cha xóa con cũ, nạp options trước bind và xử lý phản hồi đến muộn. |
| Địa chỉ nhiều cấp | Countries → Provinces → Districts → Wards, thường trú/tạm trú | Xác minh schema, quan hệ địa giới và dữ liệu lịch sử. Endpoint chỉ cho type/parent được xác nhận. Kiểm địa chỉ ghép giá trị đang lưu ở PUT. |
| Cây tổ chức | OrgStructures.parent_id, picker một nhánh trên hồ sơ và nhiều nhánh khi lọc Employees | Kiểm lại tree-dropdown.js sẵn có, shape id/name/parent_id/order_number, escape label và quản lý node thiếu cha/chu trình. Mở rộng cấp con phía server. |
| Nhân sự có điều kiện | Employees, người ký, người duyệt, người quản lý, tổ chức/địa điểm/ứng viên | Tách scope và field theo consumer. Trả định danh/nhãn cần thiết và kiểm cơ chế danh mục đã ngừng dùng khi sửa hồ sơ cũ. |
| Hợp đồng | ContractTypes, AppContractTypes, SalaryRanks, SalaryRankDetails, WorkHistories, Currencies | Chốt nguồn lương/tiền tệ và quyền field. V1 thiếu hai khóa parent cho salary_rank_details và work_histories trong OptionService dù JS gửi parent_id. Duyệt salary_rank_id và employee_id rồi kiểm lookup theo cha. |
| Chấm công | Shifts, AttGradeTypes, LeaveTypes, OvertimeTypes, lịch cá nhân/đơn vị, duty Type/Policy | Phân biệt options từ bảng, enum cục bộ và dữ liệu theo ngày hiệu lực. Chốt DDL, quyền/scope, giới hạn list và cờ trực. |
| Alias chưa có Table tùy biến V1 | Departments, Companies, Currencies | Xác nhận bảng và tên field thực, consumer và scope trước khi thêm vào allowlist đích. |

[Hồ sơ Employees](../business/employee-profile.md) · [Hợp đồng](../business/contract-management.md) · [Cây tổ chức](../business/organization-hierarchy.md) · [Lịch/ca](../business/roster-management.md)

## Điều kiện triển khai

1. Kiểm schema, Table, scope và tên field với module đầu tiên dùng thực tế. Chốt hợp đồng projection, thứ tự, 0/null, danh mục inactive trong dữ liệu lịch sử và lỗi khi thiếu nguồn bắt buộc. Khi thêm nhiều consumer, chia sẻ logic theo cùng hợp đồng.
2. Sử dụng action đã authorize, URL từ Router, phương thức GET, payload giới hạn và lỗi theo quy chuẩn. Chỉ thêm type đã có Table đích. Quyền đọc trước mốc ngữ cảnh, cả cho request theo cha.
3. Quy định cách nạp lần lượt theo quan hệ cha/con, lưu lỗi theo field, giữ dữ liệu nhập và xử lý race. Thử ID sai, cha ngoài scope, danh mục rỗng/đã xóa, ID lịch sử và tập dữ liệu lớn trước khi chọn cache hoặc tìm theo server.

Phase 2 hoàn tất khảo sát và thiết kế này. Lookup mới sẽ đi cùng module đã nghiệm thu nguồn dữ liệu. [Phụ thuộc](../migration/module-dependencies.md) · [Chuẩn UI](hrm-ui-standard.md)

## Hợp đồng đã bổ sung ở Phase 4.4

Phase 5 bổ sung `companies` và `locations` vào `getReferenceList`. OrgStructures gọi theo quyền xem của module và chỉ trả ID, tên, mã. Tree projection và descendant scope dùng OrgStructureHierarchyService. Khi port consumer, ưu tiên action riêng của module và kiểm scope trước khi truy vấn. [Tree Standard](organization-tree-standard.md)

- `getReferenceList($connection, $type, $parentId, $code, $name)` đọc các type cố định `countries`, `provinces`, `districts`, `wards`, `nationalities`, `banks`, `document_requests`, `salary_ranks` và `salary_rank_details`. ID cha, mã và tên là tham số tùy chọn. Mã và tên lọc bằng so sánh chính xác theo collation nguồn, có thể trả nhiều bản ghi. Tỉnh hỗ trợ danh sách độc lập cho nơi sinh/nơi cấp/nguyên quán. Huyện, xã và bậc lương cần cha. Khi thiếu cha kết quả rỗng. Dải ID theo signed INT địa chỉ hoặc unsigned INT của nhóm còn lại.
- `findReferenceOption($connection, $type, $id, $includeDeleted)` trả đúng một option theo ID hoặc NULL. Mặc định chỉ lấy bản ghi còn hiệu lực. Consumer chỉ bật đọc đã xóa cho ID đang lưu trên hồ sơ đã authorize. Dùng projection để hiển thị lịch sử và xác thực lựa chọn mới theo nghiệp vụ consumer.
- Hai phương thức sử dụng connection của caller và cùng projection `id/name/code/parent_id`; `getReferenceList` sắp theo tên rồi ID, lọc cờ 0 và nhận NULL ở bảng nullable. Tên/mã gốc giữ nguyên; consumer tạo nhãn hiển thị và escape bằng Common. Các API LaborForms, Educations, JobTitles, Positions và ContractTypes giữ contract hiện có.
- `getList(Table,...)` giữ vai trò truy vấn projection cho Table đã xác minh và use case được phép. Tree consumer lấy `parent_id` sau khi áp scope nhánh ở action/query riêng. Companies, Locations, OrgStructures, Employees, Candidates và WorkHistories chờ quyền record/field theo phase.
- Lượt này bổ sung PHP nội bộ. API lookup đi cùng consumer, theo HTTP GET, authorize và validate trước khi truy vấn. UI dùng JqxCommon/FormCommon với dữ liệu theo cha và kiểm request đến muộn. [Service](../../src/Service/OptionService.php) · [Địa chỉ](../business/address-management.md) · [Báo cáo 4.4](../migration/phase-04-04-master-data-review.md)

## Employee Lookup Phase 7

`EmployeesController::lookup` kiểm `.view` theo ngữ cảnh xác minh của bốn module hồ sơ. `OptionService::searchEmployees` tìm mã/tên, giữ cờ 0/NULL ở nguồn V1 và giới hạn 30 kết quả theo tên/ID. UI dùng `EmployeeLookup`, JqxCommon và `data-field="employee_id"`. State bind lịch sử dựa trên projection của bản ghi đã authorize, với nhãn hiện hữu hoặc ID lưu. Các module tải Graduations, Banks và DocumentRequests theo quyền của consumer. [Hợp đồng UI](hrm-business-crud-reference.md)
