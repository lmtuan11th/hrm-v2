# Tổng quan nghiệp vụ HRM V1

Hồ sơ Employees giữ thông tin cá nhân và tổ chức hiện tại. WorkHistories giữ mốc hiệu lực dùng khi chọn lịch và tổng hợp tháng. Contracts có phụ lục, ngạch/bậc, lương/phụ cấp/bảo hiểm theo dữ liệu đã lưu. Users, Roles và Permissions quản trị truy cập. [Hồ sơ nhân viên](employee-profile.md) · [Cây tổ chức](organization-hierarchy.md) · [Hợp đồng](contract-management.md)

| Luồng | Điểm vào | Nguồn và đầu ra |
| --- | --- | --- |
| Hồ sơ | Employees, giấy tờ, bằng cấp, chứng chỉ, ngân hàng, Rewards, Disciplines | Mỗi module có danh sách/tác vụ riêng, đọc Employees và danh mục tương ứng. |
| Hợp đồng | Contracts, AppendixContracts | Master theo nhân viên, nhóm Detail phụ lục theo hợp đồng. SalaryRanks, SalaryRankDetails và WorkHistories cung cấp lựa chọn theo cha. |
| Lịch | Shifts, AttGradeTypes, AttGrades, Rosters, OrgRosters | Ca, phương thức và lịch hiệu lực theo ngày. |
| Phát sinh | LeaveDays, Overtimes | Đơn Approved là nguồn của engine, workflow duyệt độc lập chưa thấy trong source. |
| Trực | DutyTypes, DutyPolicies, DutyCreditRules, EmployeeDuties, DutyRests, DutyDailyAdjustments | Lịch tháng, workflow và snapshot theo ngày nghỉ. Hai cờ tích hợp mặc định false. |
| Phân tích ngày | Web và AnalyseWorkdaysCommand | AttendanceLogs và cấu hình → Workdays. Giữ Workday Manual. |
| Tổng hợp kỳ | Web và CalculateAttendancesCommand | Workdays, cấu hình và phát sinh → Attendances + AttendanceItems, có thể ghi snapshot trực. |
| Tích hợp và payroll | Writer thiết bị, payroll | Chưa thấy writer thiết bị. Payroll có bảng/lookup nhưng chưa có nghiệp vụ tính lương được chứng minh. |

[Quản lý nghỉ](leave-management.md) · [Tăng ca](overtime-management.md) · [Lịch và ca](roster-management.md) · [Trực](duty-management.md) · [Workday](workday-analysis.md) · [Attendance](attendance-calculation.md)

Phase 1 kiểm chứng theo source. Kiểu/default/FK vật lý chờ DDL thật. Dùng các bộ case Workday và Attendance để chốt kết quả thuật toán trước khi port. [Bằng chứng schema](../migration/database-schema-evidence.md) · [Danh mục module](../migration/module-inventory.md) · [Lộ trình](../migration/migration-plan.md)
