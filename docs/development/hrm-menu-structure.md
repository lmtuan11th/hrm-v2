# Cấu trúc menu HRM V2

## 22/12/2026 · Quản lý phép năm

**Chấm công → Nghiệp vụ chấm công → Phân tích phép năm** nằm sau Ngày nghỉ. Route `/leave-budgets`, quyền `leave_budgets.view`. Phân tích, sửa phép tồn và xuất có quyền riêng. [Đặc tả và quyền](../requirements/leave-budgets.md).

## 22/12/2026 · Báo cáo chấm công

Sau Báo cáo thiếu chấm công lần lượt là Báo cáo tăng ca, Báo cáo nghỉ phép và Báo cáo trực và ra trực. Các action Reports::attendanceOvertime, Reports::attendanceLeaves, Reports::attendanceDuties tương ứng với tiền tố `reports.attendance_overtime`, `reports.attendance_leaves`, `reports.attendance_duties`. Menu cần .view, tải tệp cần thêm .export. [Phạm vi và cách cấp quyền](../reports/attendance-reports.md).

## 18/12/2026 · Danh mục ký hiệu công

**Chấm công → Cấu hình chấm công → Ký hiệu công** mở AttendanceSymbols::index với quyền `attendance_symbols.view`. Thêm, sửa, xóa dùng các quyền tương ứng của danh mục. Tạo phiên bản kế tiếp yêu cầu cả quyền thêm và sửa. Xem [hướng dẫn quản lý phiên bản](../testing/attendance-symbols.md). Quyền xem và xuất báo cáo độc lập với quyền quản lý danh mục.

## 17/12/2026 · RP.1–RP.7 · IMPLEMENTED / UAT_PENDING

BÁO CÁO → Báo cáo chấm công → Bảng chấm công nằm trước Quản trị hệ thống. Reports::attendanceTimesheet dùng reports.attendance_timesheet.view, tải XLSX cần thêm reports.attendance_timesheet.export. [Quyền và hướng mở rộng](hrm-reporting-architecture.md). Chưa bật nhóm báo cáo nhân sự và tiền lương.

Cùng nhóm có [Báo cáo giờ vào/ra](../business/attendance-in-out-report.md). Reports::attendanceInOut dùng `reports.attendance_in_out.view`, xuất cần thêm `reports.attendance_in_out.export`. Hai mã này chờ duyệt bổ sung vào danh mục từng môi trường.

[Báo cáo đi trễ, về sớm](../business/attendance-late-early-report.md) đứng sau báo cáo giờ vào/ra. Reports::attendanceLateEarly dùng `reports.attendance_late_early.view`, xuất cần thêm `reports.attendance_late_early.export`. Hai mã áp dụng toàn tổ chức và chờ duyệt theo môi trường.

[Báo cáo thiếu chấm công](../business/attendance-missing-logs-report.md) đứng sau báo cáo đi trễ, về sớm. Reports::attendanceMissingLogs dùng `reports.attendance_missing_logs.view`, xuất cần thêm `reports.attendance_missing_logs.export`. Quyền áp dụng toàn tổ chức, gồm chi tiết log máy. Chưa cấp mặc định.

## Chấm công · AE · 16/12/2026

Thứ tự hiện hành gồm Phân tích ngày công, Bảng công nhân viên, Lịch và phân ca, Nghiệp vụ chấm công, Cấu hình chấm công. Nhóm Nghiệp vụ chấm công giữ Nghỉ phép và Tăng ca ở đầu. Nhóm Cấu hình chấm công giữ Ca làm việc, Loại phương thức tính công, Phân công phương thức tính công và Loại nghỉ phép trước mục ngày lễ.

| Nhóm | Mục mới | Route GET | Quyền |
| --- | --- | --- | --- |
| Nghiệp vụ chấm công | Quản lý thai kỳ | /pregnancies | pregnancies.view |
| Nghiệp vụ chấm công | Quản lý thai sản | /maternities | maternities.view |
| Nghiệp vụ chấm công | Quản lý công tác | /business-trips | business_trips.view |
| Cấu hình chấm công | Ngày lễ, ngày nghỉ | /holidays | holidays.view |

[Danh mục quyền chờ duyệt](../../data/attendance_inputs_permissions.sql) · [Nghiệm thu AE](../migration/attendance-inputs-review.md)

Sidebar đọc config/menu.php, sinh URL qua Router và lọc từng mục bằng PermissionService. Nhóm hoặc mục cha trống sau khi lọc sẽ không xuất hiện. Mỗi trang quản lý độc lập có mục riêng khi nghiệp vụ cần. Quyền trên menu và nút đi cùng kiểm quyền ở Controller/Policy. [Menu hiện hành](../../config/menu.php) · [Sidebar Starter](../../templates/element/admin/sidebar.php) · [Menu V1](../../../hrm/config/menu.php)

## Đã có trong ứng dụng

Phase 5 mở **Cơ cấu tổ chức → Cơ cấu tổ chức** tại `/org-structures` theo `org_structures.view`. Companies và Locations đi qua lookup. [Màn hình Phase 5](../requirements/org-structures.md)

| Nhóm | Mục | Route tương đối | Điều kiện |
| --- | --- | --- | --- |
| Tổng quan | Tổng quan | / | Đăng nhập. Route tên dashboard. |
| Danh mục nhân sự | Dân tộc | /ethnics | ethnics.view. Module có từ lượt trước, nghiệm thu DB còn mở. |
| Danh mục nhân sự | 9 mục Batch 1 và 8 mục Batch 2 | Từng route độc lập | Quyền `.view` theo mục. [Batch 1](../migration/screen-inventory.md#cập-nhật-màn-hình-batch-1) · [Batch 2](../migration/screen-inventory.md#cập-nhật-màn-hình-batch-2) |
| Mẫu phát triển | Danh mục mẫu (DemoCategories) | /demo-categories | Quyền demo_categories.view có hiệu lực, mã đã đăng ký và bảng demo_categories tồn tại. |
| Quản trị hệ thống | Người dùng | /users | users.view |
| Quản trị hệ thống | Vai trò | /roles | roles.view |
| Quản trị hệ thống | Phân quyền | /permissions | permissions.view |

Quản trị hệ thống gom các lối vào dưới nhãn Tài khoản và phân quyền. UserRoles, RolePermissions và UserPermissions là quan hệ quản trị qua Core. Login/logout dùng route tên riêng, logout qua POST kèm CSRF.

## Kiến trúc dự kiến

Tên module trong bảng là mục hoặc ứng viên đã có bằng chứng ở V1. Quyền và route đích được duyệt khi module có action, Policy, scope và nghiệm thu tương ứng. [Inventory](../migration/module-inventory.md) · [Màn hình V1](../migration/screen-inventory.md) · [Mapping](../migration/screen-mapping.md) · [Quyền](../migration/permission-mapping.md)

| Nhóm | Mục theo từng module | Điều kiện mở |
| --- | --- | --- |
| Tổng quan | Dashboard | Đã có trang đích. Báo cáo nghiệp vụ chờ đặc tả. |
| Quản lý nhân sự | Employees, Contracts, EmployeeDocumentRequests, EmployeeQualifications, EmployeeCertificates, EmployeeBankAccounts, Rewards, Disciplines | Mỗi mục mở trang riêng. AppendixContracts mở theo hợp đồng cha và có quyền riêng. WorkHistories cần xác nhận nguồn ghi trước khi có mục riêng. |
| Cơ cấu tổ chức | OrgStructures | Trang cây riêng. Locations có ORM. Departments và Companies là alias cần schema, use case và quyền trước khi mở. |
| Quản lý chấm công | LeaveDays, Overtimes, AttendanceLogs, Workdays, Attendances | Dữ liệu chấm công → Nhật ký chấm công cần `attendance_logs.view`. Tải máy cần thêm `attendance_logs.sync`. Workdays phân tích riêng. AttendanceItems theo header. |
| Quản lý trực | EmployeeDuties, lịch tháng EmployeeDuties, DutyRests, DutyDailyAdjustments | List và lịch có điểm vào riêng. Đối soát chỉ đọc. Duyệt scope và feature flags trước tích hợp công. |
| Quản lý tiền lương | Chờ đặc tả phân hệ | Các bảng PayrollGroups/PayrollTables hiện chỉ được tham chiếu như nguồn dữ liệu. Mở menu báo cáo/xử lý khi có nghiệp vụ được duyệt sau nghiệm thu công. |
| Danh mục nhân sự | Ethnics, Religions, Graduations, Educations, LaborTypes, LaborForms, ReasonResigns, EmployeeLevels, EmployeeGroups, EmployeeTypes, JobTitles, Positions, Regions, RewardTypes, DisciplineTypes, FaultTypes, ContractTypes, AppContractTypes | Có 18 trang CRUD độc lập, Modal thêm/sửa theo Ethnics. Địa giới và ngân hàng chờ nối lookup theo consumer và duyệt nguồn. |
| Danh mục chấm công | Shifts, AttGradeTypes, AttGrades, Rosters, OrgRosters, DutyTypes, DutyPolicies, DutyCreditRules | Luồng trực giữ nhóm riêng. Holidays, LeaveTypes và [OvertimeTypes](../requirements/overtime-types.md) nằm trong Cấu hình chấm công. |
| Quản trị hệ thống | Users, Roles, Permissions | Đã có. Liên kết Users với Employees chờ DDL và chính sách. |

## Kiểm tra trước khi mở mục

Xác nhận Controller/action GET render được, URL dưới base path, mã quyền trong Policy và seed đã được duyệt, nút thao tác theo quyền, API từ chối truy cập trực tiếp ngoài quyền/scope. Kiểm tài khoản thường, override Deny, role inactive và ADMIN. Giữ tab cho dữ liệu cùng đối tượng. [Chuẩn UI](hrm-ui-standard.md) · [Checklist](starter-acceptance.md)
