# Phase 1 — Phụ thuộc module

Mũi tên trong sơ đồ đi từ nguồn dữ liệu đến nơi sử dụng. Cột bằng chứng phân biệt quan hệ ORM, phụ thuộc runtime và phụ thuộc triển khai. Các FK xác minh theo DDL nằm trong [database-comparison.md](database-comparison.md).

## Luồng dữ liệu chấm công

```mermaid
flowchart LR
    ID[Employees và lịch sử công tác]
    CAL[Shifts và Rosters / OrgRosters]
    G[AttGrades / AttGradeTypes và LeaveTypes]
    RAW[AttendanceLogs]
    ABS[Đơn nghỉ, công tác, thai kỳ, thai sản và ngày lễ]
    OT[Overtimes đã duyệt]
    WA[WorkdayAnalysisService]
    WD[Workdays Machine và Manual]
    AC[AttendanceCalculationService]
    DUTY[Trực, nghỉ bù và quy tắc quy đổi]
    OUT[Attendances và AttendanceItems]
    SNAP[DutyDailyAdjustments]
    ID --> WA
    CAL --> WA
    G --> WA
    RAW --> WA
    ABS --> WA
    WA --> WD
    WD --> AC
    ID --> AC
    CAL --> AC
    G --> AC
    ABS --> AC
    OT --> AC
    DUTY -.->|opt-in| WA
    DUTY -.->|opt-in| AC
    AC --> OUT
    AC -.->|cùng transaction khi bật| SNAP
```

## Phụ thuộc theo nghiệp vụ

| Consumer | Điều kiện đầu vào và kiểu phụ thuộc | Hệ quả khi triển khai |
| --- | --- | --- |
| Users–Employees | Quan hệ ORM từ Employees hasOne Users, `users.employee_id` nullable unique theo DDL cũ, truyền trong JS/Controller cũ. | Core chạy trước. Chốt map identity và hồ sơ trước khi bật liên kết. Xác minh ID người dùng, nhân viên và scope chuyên trách riêng. |
| OptionService và API lookup | ORM/TableLocator cộng schema metadata. HRM có caller cho roles, địa giới, hồ sơ, hợp đồng, các danh mục và employee lookup. Một phần bảng có Table riêng, phần khác chỉ là alias. | Đặc tả allowlist theo consumer, có kiểm parent, quyền và giới hạn. Catalog thiếu phải được phát hiện trong nghiệm thu trước khi bật form cần catalog. |
| Employees | Form dùng Ethnics, OrgStructures, Locations, Positions → JobTitles, Graduations → Educations, danh mục lao động/nhóm/cấp/loại/tôn giáo/quốc tịch/nghỉ việc, CostCenters, PayrollGroups/PayrollTables và AttGradeTypes. ORM nguồn có hai chuỗi địa chỉ, self-reference quản lý và liên kết ứng viên. | Nạp danh mục theo quan hệ đã xác minh. Phân biệt current profile với lịch sử. Chốt lookup AttGradeTypes sớm nếu bắt buộc cho form Employees. Self-reference dùng thứ tự nạp phù hợp hoặc hai lượt theo DDL được duyệt. |
| WorkHistories | Nhân viên và tham chiếu OrgStructures theo `date_effective` ở runtime. ORM còn gồm AttGradeTypes và các association ngược. | Cần nguồn và lịch sử thực trước khi bật lựa chọn theo nhân viên hoặc fallback lịch đơn vị. |
| Contracts | Employees (chủ thể/người ký), WorkHistories cùng nhân viên, ContractTypes, SalaryRanks → SalaryRankDetails, Currencies theo option/field. | Phải có lookup bậc và lịch sử theo cha, policy lương và data lịch sử trước hợp đồng. |
| AppendixContracts | Contracts → AppendixContracts qua `contract_id`. Khi tạo phụ lục lấy nhân viên và mặc định lịch sử từ cha. Các tham chiếu khác gồm AppContractTypes, người ký và ngạch/bậc. | Chuyển cùng use case Contracts, nhập cha trước con, khóa/transaction cho tạo–xóa cạnh tranh. |
| EmployeeDocumentRequests | Employees + DocumentRequests (loại yêu cầu) theo ORM/service. | Chốt quyền hồ sơ và danh mục loại yêu cầu trước khi bật API. |
| EmployeeQualifications, EmployeeCertificates, EmployeeBankAccounts | Employees. Qualifications dùng Graduations, BankAccounts dùng Banks qua hai khóa, Certificates kiểm thời hạn. | Nạp danh mục và map employee trước hồ sơ. Kiểm quyền field chứng chỉ và tài khoản. |
| Rewards, Disciplines | Employees chủ thể/người ký, RewardTypes hoặc DisciplineTypes/FaultTypes và tệp đính kèm. | Nạp danh mục trước hồ sơ, đối chiếu quản lý tệp và quyền tải. |
| LeaveDays / Overtimes | Employees và các lookup liên quan theo ORM/runtime, gồm người duyệt kiểu Employee. LeaveDays dùng LeaveTypes. OT dùng shift và OvertimeTypes (4 vị trí). | Giữ payload/trạng thái, xử lý danh mục đã xóa ở dữ liệu lịch sử và chốt scope duyệt. |
| AttGradeTypes / AttGrades | Bốn tham chiếu LeaveTypes từ kiểu phương thức. AttGrades gắn Employees, AttGradeTypes tại ngày hiệu lực. | Có thể chuẩn bị kiểu trước Employees. Nhập AttGrades sau Employees. Kiểm thiếu, trùng/ngày hiệu lực và tất cả các mốc kỳ. |
| Rosters / OrgRosters | Rosters dùng Employees và Shifts qua 7 ô. OrgRosters dùng OrgStructures và Shifts qua 14 ô. Engine dùng WorkHistories để tìm OrgRoster theo đơn vị. | Chuyển Shifts trước lịch. Chốt rule tuần, lịch cá nhân chồng ngày và lịch sử tổ chức. |
| WorkdayAnalysisService | Truy vấn runtime Employees, Logs, Shifts, AttGrades/Types, Rosters/OrgRosters, WorkHistories, LeaveDays/Types, Holidays, Pregnancies, Maternities, BusinessTrips. Khi bật cờ đọc trực/nghỉ đã duyệt để thống kê. Ghi Workdays Machine theo tháng, đọc để bảo toàn Manual. | Chốt nguồn nhập log và ý nghĩa thời gian. Có thể chạy hồi quy với log giả lập trên DB test tách biệt khi được duyệt. |
| AttendanceCalculationService | Đọc Workdays và nguồn kỳ/leave/OT theo grade, có fallback roster cho NoInOut. Đọc lịch sử, ca, holiday, maternity, trip. Ghi header/items, thêm snapshot nếu opt-in. | Baseline Workdays trước tổng hợp. Test kỳ vắt tháng với dữ liệu nhiều tháng. Không tính lại lịch sử để thay dữ liệu trong lúc đối soát. |
| EmployeeDuties, DutyRests, DutyDailyAdjustments | DutyTypes, DutyPolicies theo scope OrgStructures/AttGradeTypes và ngày hiệu lực, DutyCreditRules, nhân viên và trực gốc. Snapshot dùng cả nguồn trực/nghỉ và Attendance. | Chuyển workflow và lookup sau cấu hình. Bật tính chênh lệch sau kiểm độc lập cả luồng công thường và luồng có trực/nghỉ. |
| Đồng bộ log | Writer thiết bị/scheduler chưa thấy trong repo. Reader hiện dùng `employee_id,time_log`. | Định danh và phạm vi hệ thống ngoài repo là điều kiện để lên kế hoạch chuyển đồng bộ. Fixture log đủ cho vòng phát triển thuật toán đầu tiên. |
| Payroll | PayrollGroups/PayrollTables và SalaryRanks/Details hiện hỗ trợ dữ liệu hồ sơ/hợp đồng. | Giữ dữ liệu danh mục cần trước. Đặc tả payroll riêng sau nghiệm thu đối soát Attendance. |

## Phụ thuộc ứng dụng và thứ tự đơn giản hóa

1. **Core ngữ cảnh và quyền.** Routes/AppController/Auth/Authorization có trước màn hình. Menu, permission seed và quyền từng action được đối chiếu cùng lúc. Thay đổi Users–Employees cần duyệt riêng vì ảnh hưởng đăng nhập/quản trị.
2. **Danh mục có cha.** Countries → Provinces → Districts → Wards, Graduations → Educations, Positions → JobTitles, cây OrgStructures theo cha. Dựng Ethnics trước làm mẫu CRUD. Những danh mục chỉ có ORM có thể được nạp bằng nguồn đã duyệt ở phase schema và gắn lookup trước khi có yêu cầu xây CRUD.
3. **Lõi hồ sơ và dữ liệu hiệu lực.** Danh mục/OrgStructures → Employees → WorkHistories/AttGrades. Ghép tài khoản sau khi map, rồi Contracts → AppendixContracts và hồ sơ mở rộng.
4. **Chấm công và trực.** Shifts → Rosters/OrgRosters, LeaveTypes → AttGradeTypes/LeaveDays, OvertimeTypes → Overtimes. Cấu hình + log + dữ liệu nghiệp vụ → Workdays → Attendances/Items. Kiểm snapshot trực sau khi hai bước baseline ổn. Calendars, preview và jobs có quyền riêng theo yêu cầu được duyệt.
5. **Hợp đồng frontend.** Trang CRUD thường dùng Starter Common. Phụ thuộc đặc thù gồm widget phân cấp, tab hồ sơ, upload/download và server paging. Chốt payload JSON, record scope và URL trước khi tích hợp JS.

Mỗi module quản lý mở trang riêng, dù có liên kết lookup hoặc dùng chung Common. Phụ lục và items giữ context bản ghi cha, Workday Analysis có đề xuất điểm vào riêng và lịch trực tháng giữ route của EmployeeDuties. Đặc tả từng phụ thuộc có trong registry, với nhánh chỉ có bảng/alias giữ phạm vi consumer. [Module](module-inventory.md#kiểm-kê-chi-tiết-và-số-lượng) · [Mapping](screen-mapping.md) · [Quy chuẩn UI](../development/hrm-ui-standard.md)

Nguồn [menu](../../../hrm/config/menu.php) · [routes](../../../hrm/config/routes.php) · [OptionService](../../../hrm/src/Service/OptionService.php) · [WorkdayAnalysisService](../../../hrm/src/Service/WorkdayAnalysisService.php) · [AttendanceCalculationService](../../../hrm/src/Service/AttendanceCalculationService.php) · [DutyCatalogService](../../../hrm/src/Service/DutyCatalogService.php) · [DutyAdjustmentService](../../../hrm/src/Service/DutyAdjustmentService.php).
