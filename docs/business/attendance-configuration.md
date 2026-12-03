# Cấu hình chấm công

| Module | Vai trò trong Phase 10 | Giao diện V2 |
| --- | --- | --- |
| AttGradeTypes | Kiểu và các thông số công, kỳ, công thức, phép, ca mặc định và ngoại lệ. | Danh sách riêng, popup chia theo nhóm trường. |
| Shifts | Các mốc giờ và cấu hình giờ công/giờ hưởng của một ca. | Danh sách riêng, popup nhập giờ đến giây. |
| AttGrades | Phân công một loại phương thức cho một nhân viên theo DATETIME hiệu lực. | Danh sách riêng, popup dùng Employee Lookup và dropdown loại phương thức. |
| LeaveTypes | Danh mục loại nghỉ và cấu hình phục vụ tính giờ phép. | Danh sách riêng, popup CRUD được yêu cầu cho V2. |
| Holidays | Ngày lễ là dữ liệu tham chiếu cho engine. Workspace V1 có Table/Entity và consumer đọc. | Luồng quản trị độc lập `NOT_APPLICABLE` theo source hiện có. |

## Validation, quyền và quan hệ

- V1 dùng `AttendanceCatalogService::validate` cho code trên tập active 0/NULL, kiểm kiểu, tồn tại của tham chiếu và enum. Cặp `employee_id/date_effective` của AttGrades chống trùng tới từng giây. Bảng không có unique constraint ngoài PK. V2 áp rule ứng dụng trên bản ghi mới hoặc khi đổi khóa liên quan để giữ dữ liệu cũ trong PUT một phần. Trùng code trả 409 `DUPLICATE_CODE`. Trùng thời điểm phân công trả 422 tại field ngày hiệu lực. [Validate V1](../../../hrm/src/Service/AttendanceCatalogService.php) · [Rules V2](../../src/Service/AttendanceConfigurationRules.php)
- AttGradeTypes bắt buộc mã và tên. Các mốc kỳ công, phép và OT khi nhập có giá trị 1–31. Cách tính giữ `Addition/Subtraction`, theo dõi giữ `InOut/NoInOut`. Công thức, cờ nullable và tham chiếu bảy ca/bốn loại nghỉ được lưu nguyên ý nghĩa. Kiểm ID chỉ áp dụng khi gán mới hoặc đổi tham chiếu. [Config nguồn](../../../hrm/src/Service/AttendanceCatalogConfig.php#L16) · [Enum nguồn](../../../hrm/webroot/js/modules/attendance-catalog.js#L8)
- AttGrades bắt buộc Employee, loại và ngày giờ hiệu lực. Code và ghi chú tùy chọn. Employee và WorkHistories lưu `att_grade_type_id` kiểu tham chiếu **loại**; chúng không tham chiếu ID bản ghi phân công `att_grades.id`. V1 không đặt chặn xóa trực tiếp cho AttGrades. [AttGrades config](../../../hrm/src/Service/AttendanceCatalogConfig.php#L403) · [Model WorkHistories nguồn](../../../hrm/src/Model/Table/WorkHistoriesTable.php)
- AttGradeTypes chặn xóa khi được AttGrades còn hiệu lực dùng. Shifts chặn xóa khi được AttGradeTypes, Rosters, OrgRosters hoặc Workdays còn hiệu lực dùng, gồm cả tuần hai của OrgRosters. Nghĩa vụ bảo vệ thêm liên kết lịch sử (Employees/WorkHistories trỏ vào type, AttendanceItems và các nguồn khác trỏ vào shift) cần quyết định trước khi mở chặn mới. [canSoftDelete V1](../../../hrm/src/Service/AttendanceCatalogService.php#L273)
- LeaveTypes dùng schema V1 và CRUD được giao ở Phase 10. Code/tên bắt buộc, hai cờ mặc định 0 theo DDL, audit là ID số. Code không có ràng buộc duy nhất trong DDL hoặc validator V1. Giữ hành vi cho phép trùng trên danh mục này. Chặn xóa khi `leave_days`, cấu hình AttGradeTypes, Workdays hoặc các slot phép của Attendances/AttendanceItems còn hiệu lực tham chiếu. Giữ `leave_type` và `ins_doc_type` dưới dạng mã văn bản. Engine phép phân biệt paid/unpaid bằng `company_rate > 0`, còn `remove_holiday` áp dụng cho ngoại lệ ngày lễ. [LeaveTypes V1](../../../hrm/src/Model/Table/LeaveTypesTable.php) · [Attendance engine](../../../hrm/src/Service/AttendanceLegacyEngine.php#L156) · [LeaveTypes V2](../../src/Model/Table/LeaveTypesTable.php)
- Tất cả module xóa mềm. Ba danh mục nguồn dùng audit chuỗi và 0/NULL còn hiệu lực. LeaveTypes dùng audit `INT UNSIGNED`, `is_deleted = 0`. Đường ghi V2 dùng transaction và khóa chung theo schema để phối hợp chống trùng và xóa/tham chiếu giữa các module Phase 10. Khóa này phối hợp các writer V2 tham gia cùng cơ chế. [DDL và Field mapping](../migration/attendance-configuration-field-mapping.md) · [Quyền](../migration/permission-mapping.md)

## Cấu hình cũ và dữ liệu tính lại

V1 gán grade/loại theo thời điểm hiệu lực nhưng các tham chiếu vào kiểu, ca và loại phép đọc dữ liệu danh mục hiện có khi tính. Source chưa có versioning cho các hàng này. Những lần chạy sau có thể cho kết quả khác nếu cấu hình đã thay. Cần chủ nghiệp vụ xác nhận khi nào cho sửa, có cần khóa kỳ đã chốt và cách đối soát trước khi mở quyền vận hành. Phase 10 chỉ ghi hàng cấu hình được thao tác. [Bộ chọn grade](../../../hrm/src/Service/AttendanceLegacyGrade.php#L14) · [Nạp dữ liệu workday](../../../hrm/src/Service/WorkdayAnalysisService.php#L53) · [Nạp dữ liệu tính công](../../../hrm/src/Service/AttendanceCalculationService.php#L97)

## Cấu hình bổ sung

| Thành phần | Trạng thái | Bàn giao |
| --- | --- | --- |
| Employee Lookup, OptionService, các Common | EXISTING | Bổ sung context `att-grades` kiểm quyền view của consumer, dùng lại projection tối thiểu. |
| Shifts/AttGradeTypes/AttGrades/LeaveTypes | STANDARD_CRUD_REQUIRED | Bốn màn hình riêng Phase 10. |
| Holidays | LOOKUP_ONLY | Dữ liệu đọc theo ngày cho Phases 14–15. Chưa có CRUD độc lập trong nguồn. |
| Mã thống kê ca, WorkdayType, DataType và trạng thái tổng hợp | BUSINESS_CONFIGURATION | Giữ cột `statistic_code` và mã enum của từng consumer. Chưa thấy bảng quản trị ký hiệu hoặc loại ngày riêng dùng cho engine. |
| OvertimeTypes, Rosters, OrgRosters, Duty | FUTURE_MODULE | OvertimeTypes là lookup của Phase 12, lịch Phase 11, trực Phase 13. |
| ShiftOvertimes, cách lưu mốc cấu hình theo kỳ, enum bổ sung | NEEDS_BUSINESS_CONFIRMATION | Có ORM của ShiftOvertimes, chưa thấy dùng trong hai runner. Các thay đổi semantics của kỳ cũ cần phê duyệt riêng. |

[Kiểm kê V1](../migration/attendance-module-inventory.md) · [Phong cách giờ ca](shift-time-handling.md) · [Phụ thuộc phương thức tính công](att-grade-algorithm-dependencies.md)
