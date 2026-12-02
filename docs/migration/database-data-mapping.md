# Phase 3 — Mapping dữ liệu và audit

`EXISTING_DATABASE_REUSE` giữ dữ liệu tại chỗ. Các nguyên tắc mapping dưới đây dùng để đối soát hoặc chuẩn bị dữ liệu thử trên datasource độc lập. [Quyết định](database-reuse-decision.md)

Mỗi lô lưu ngoài Git tên bảng nguồn/đích, mốc DDL, field tương ứng, PK/natural key, quan hệ, signedness, nullable/default, collation/timezone, conversion đã duyệt và số dòng vào/ghi/từ chối. Ưu tiên giữ ID/code nghiệp vụ. Nếu va chạm, map tường minh mọi tham chiếu trước khi nạp con và đối chiếu auto-increment kế tiếp. [Mapping schema](database-schema-mapping.md) · [Phụ thuộc](module-dependencies.md)

| Nhóm | Mapping và điều kiện | Đối soát |
| --- | --- | --- |
| Users, Role và Permission | Giữ account/hash, role/permission, ID/code và liên kết tại chỗ. `user_permissions` dùng INT signed, default Allow và không có modified. Giữ Allow=1, Deny=0, vắng dòng là kế thừa. | Kiểm quyền hữu hiệu, 3 PK ghép, 4 FK snapshot, orphan, dải INT và độc lập session. Kiểm ghi bằng fixture trên test DB. |
| Users–Employees | Giữ nguyên cột nullable unique, giá trị liên kết và hai namespace ID. users.employee_id BIGINT UNSIGNED liên kết logic đến employees.id INT có dấu. Duyệt gán/gỡ và xử lý khi hồ sơ nghỉ việc/xóa mềm hoặc tài khoản bị khóa. | Hợp lệ/null/trùng/orphan, nhân viên đã nghỉ, gán cạnh tranh, scope và bảo toàn quyền tài khoản. [Quyết định schema](database-schema-mapping.md) |
| Danh mục | Giữ ID/code, field sắp xếp/cờ thật, cha trước con. Chốt trùng mã theo collation, để riêng dữ liệu mẫu. | Tìm kiếm, lookup, unique, 0/null, lịch sử dùng catalog đã xóa. |
| Địa giới/tổ chức | Bảo toàn chuỗi country/province/district/ward ở cả hai địa chỉ, root/parent_id/thứ tự và lịch sử hiệu lực. Tham chiếu vòng như quản lý–đơn vị cần phương án theo DDL. | Kiểm quan hệ cha–con của địa chỉ, chu trình/orphan, phạm vi nhiều nhánh và hồ sơ lịch sử. |
| Employees/WorkHistories và hồ sơ | Giữ field tám tab, hồ sơ chuyên môn, tài khoản ngân hàng, người ký/quản lý, tệp và thời điểm hiệu lực. Writer WorkHistories và scope dữ liệu còn chờ xác nhận. Data dev giả lập. | So field, ngày vào/nghỉ/hiệu lực, lịch sử tại ngày công, quyền nhìn hồ sơ. [8 tab](../business/employee-profile.md#tám-tab-hồ-sơ) |
| Hợp đồng/phụ lục | Contracts trước AppendixContracts. Cặp nhân viên/người ký/history, loại hợp đồng, bậc/ngạch, currency và lịch sử giữ theo source. Tiền/phụ cấp VARCHAR(100), personal_rate DECIMAL(12,4). | Bậc đúng ngạch, phụ lục cùng cha,mốc ngày đúng, quyền đọc lương và chặn xóa cha. Hai lookup thiếu mapping cấp cha. [Hợp đồng](../business/contract-management.md) |
| Ca, lịch, phép, OT | Ca, grade types và loại phép/OT nạp trước lịch/đơn. Giữ 7/14 slot, Off/Switch/Daily, InOut/NoInOut, người duyệt là Employees, bốn cặp OT và timestamp. | Hiệu lực, gối kỳ, Approved, loại/giờ phép, OT theo đúng thứ tự. |
| Trực và snapshot | Giữ loại/mask, hiệu lực, lịch đêm/ngày ra trực, rest_type/worked_mask và actor phê duyệt. Hai cờ giữ false. | Kiểm bảy mask, ngày sau, trùng lịch, xóa mềm, snapshot theo Attendance và phiếu nguồn. |
| Logs → Workdays → Attendances/Items | Bảo toàn thời điểm, Manual/Machine, bản ghi lịch sử, header/item và snapshot. Xác minh nguồn SQL Server/writer, dedup, timezone, khóa kỳ và precision trước conversion. | WD-01…WD-12, AC-01…AC-15, đối chiếu count, khóa, 0/null, giờ/công từng ngày/kỳ. |
| Payroll | Giữ SalaryRanks/Details và PayrollGroups/Tables đang được tham chiếu. Kỳ/công thức lương thuộc đợt sau. Yêu cầu Phase 3 ghi Phase 17, lộ trình hiện có gọi Phase 8, cần thống nhất khi duyệt payroll. | Lookup theo hợp đồng/hồ sơ và kiểu tiền trên DDL trước khi thiết kế tính lương. |

## Audit và soft delete

| Field | Mapping |
| --- | --- |
| created/modified Core | Các bảng cha dùng DATETIME nullable. Hai bảng nối role chỉ có created nullable. `user_permissions` trong `hrm` có created bắt buộc với CURRENT_TIMESTAMP và không có modified. Giữ mốc gốc sau khi xác minh. |
| created_by/modified_by | Luồng công và hợp đồng V1 có chỗ gán actor dạng chuỗi từ ID tài khoản. Ethnics V2 dùng helper Starter gán ID. Ethnics INT nullable, nhiều bảng nghiệp vụ VARCHAR(32). Cần xác minh ngữ nghĩa actor theo module trước khi chuyển ID thành username hoặc chiều ngược lại. |
| date_create/date_update, user_create/user_update | Employees Controller gán date_update và date_create khi tạo. Entity có user_create/user_update; input service chặn audit từ payload. Tên field và data legacy giữ theo source. [Lưu](../../../hrm/src/Controller/EmployeesController.php#L538) |
| current_approve_by/next_approve_by, approved_by/approved_at, calculated_at | Nghỉ/OT dùng actor ID Employees. Duyệt trực dùng ID tài khoản hiện hành. Snapshot có calculated_at. Giữ business audit và map namespace riêng. [Duyệt trực](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371) · [Snapshot](../../../hrm/src/Service/DutyAdjustmentService.php#L155) |
| is_deleted | Giữ 0/1/null theo DDL. Workdays và Employees có DEFAULT NULL, Contracts/Attendances có DEFAULT 0 và vẫn nullable. Nhiều list chỉ đọc 0, luồng công hoặc options có nhánh 0/null. Đối chiếu cả tham chiếu tới bản ghi lịch sử và unique riêng từng module. |
| DATE/DATETIME/TIME, precision | Đối chiếu SQL mode, precision và timezone. V2 App dùng Asia/Ho_Chi_Minh, connection mặc định UTC. Chốt semantics trước khi chuyển kiểu, mốc, đơn vị hoặc dữ liệu ngày/giờ. |

Khi thực hiện trên môi trường đã duyệt, kiểm từng lô, dữ liệu bị giữ để xử lý, đếm và đối chiếu theo khóa nghiệp vụ. Ghi cách restart/rollback, thử với fixture giả lập trước khi nhập. [Checklist](database-validation-checklist.md) · [Hướng dẫn](database-migration-guide.md)

Dump chỉ có cấu trúc. Cần dữ liệu tổng hợp hoặc giả lập đã duyệt để kiểm dải ID, giá trị lương dạng chuỗi, audit, enum và chênh lệch giờ. companies đã xác minh, còn departments/currencies vắng trong dump. [Seed](database-seed-plan.md) · [Chênh lệch](database-comparison.md#các-chênh-lệch-xác-minh-từ-dump)
