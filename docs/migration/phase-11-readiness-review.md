# Phase 11 — Readiness cho lịch làm việc

Trạng thái Phase 11 `NOT_STARTED`. Phase 10 bàn giao cấu hình đã có code và kiểm ngoại tuyến. Việc kiểm môi trường, quyền runtime, và kiểm hợp đồng liên kết của lệnh ghi lịch cần nghiệm thu riêng.

| Dependency | Bàn giao và bước xác minh |
| --- | --- |
| Shifts và Options | Table, CRUD, dữ liệu giờ giữ phần ngày lịch sử và giây. `OptionService::getReferenceList('shifts')` hỗ trợ ID/mã/tên. Luồng lịch chỉ đăng ký options khi có quyền consumer. Khi sửa lịch phải hiển thị ID cũ nếu ca đã xóa và kiểm lại ca được chọn mới. |
| Employees, OrgStructures | Giữ Employee Lookup và Tree Dropdown. Dùng cây hiện tại cho scope màn hình lọc khi có nghiệp vụ xác nhận. Bộ chọn OrgRoster của V1 vẫn dùng đơn vị WorkHistory tại 00:00. |
| WorkHistories | Có dữ liệu tham chiếu chỉ đọc trong V2. Writer và tie theo ngày hiệu lực cần xác nhận trước khi dùng dữ liệu runtime cho fallback tính công. Chuẩn bị fixture nhân viên đổi đơn vị lúc 13:30 và có lịch cá nhân, OrgRoster hoạt động ở hai tuần. |
| Rosters và OrgRosters | Source V1 có CRUD, đặt lịch cá nhân theo `Daily/Switch/Off`, bảy cột ca, có date_start/end. OrgRoster theo đơn vị và date_effective, 14 cột cho hai tuần. Đọc rule trùng đúng tập khóa V1 trước khi thiết kế. |
| Phân quyền và runtime | Snapshot có quyền `rosters.*` và `org_rosters.*`. Kiểm mã và schema thật theo môi trường được duyệt. Lệnh ghi thử dùng datasource độc lập, giữ snapshot và điều kiện ngăn xóa tham chiếu giữa Shifts và lịch. |

Ca đối soát tối thiểu gồm Off ưu tiên và không fallback, Switch trước Daily, lịch có hiệu lực nhưng thiếu ca, vắng lịch cá nhân dùng OrgRoster theo WorkHistory, tuần giao năm, edit giữ ID lịch sử, xóa mềm và sai quyền. Attendance engine, Workday và importer có phase riêng. [Inventory](attendance-module-inventory.md) · [Bộ ca Phase 9](../testing/attendance-regression-plan.md) · [Nguồn lựa chọn ca](../../../hrm/src/Service/AttendanceLegacyRoster.php#L22)
