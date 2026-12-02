# Phase 3 — Index và toàn vẹn dữ liệu

Dump V1 xác nhận 78 PK (3 ghép), 17 unique index ngoài PK và 251 index thường. Giữ index theo DDL của từng bảng nghiệp vụ. Reuse giữ 3 PK ghép, 4 FK cascade Core V1 và index hiện có. Sáu FK Starter chỉ áp dụng Fresh Installation. [DDL từng bảng](database-schema-evidence.md) · [Mapping Core](database-comparison.md#system-core-đối-chiếu-theo-ddl)

| Cụm | Index xác minh trong dump | Mục cần review nếu tải hoặc nghiệp vụ yêu cầu |
| --- | --- | --- |
| Ethnics | Unique uq_ethnics_code trên toàn bảng và index idx_ethnics_name. | Index (is_deleted, order_no, id) là ứng viên cho list nếu EXPLAIN chứng minh. Kiểm mã trùng với dòng đã xóa. |
| Employees, OrgStructures, địa giới | Employees chỉ có PK. OrgStructures có parent_id, company_id và khóa địa giới. Provinces/Districts/Wards có index cột cha. | Chốt có cần index Employees.code/org_structure_id theo list thực. Không áp unique cho mã khi chưa đối soát collation, 0/null và dòng đã xóa. |
| WorkHistories, AttGrades | Cả hai có (employee_id, date_effective). WorkHistories có thêm (org_structure_id, date_effective). | Kiểm tie mốc, version lịch sử và tần suất theo nhánh trước thay đổi. |
| Contracts, AppendixContracts, ngạch/bậc | contract_no là index thường. Contracts có (employee_id, date_start). AppendixContracts có (contract_id, date_effect), SalaryRankDetails có (salary_rank_id, is_deleted). | Đo scope query và race tạo/xóa, chốt uniqueness thực trước thêm constraint. |
| Rosters, OrgRosters | (employee_id, date_start, date_end) và (org_structure_id, date_effective). | Kiểm overlap, hiệu lực và bố trí ca. |
| LeaveDays, Overtimes | LeaveDays có (employee_id, is_deleted, date_start, date_end). Overtimes có (employee_id, work_date). | Kiểm Approved, timestamp, khoảng gối kỳ và quyền theo hồ sơ. |
| AttendanceLogs | (employee_id, time_log), (card_code, time_log), (machine_no, time_log). | Nguồn writer, dedup/replay vẫn chờ. Không cố định khóa unique trên máy/thẻ/thời gian. |
| Workdays, Attendances, AttendanceItems | Workdays (employee_id, work_date) và (work_date, status, is_deleted). Attendances (employee_id, attendance_month), AttendanceItems (attendance_id, attendance_date). | Kiểm Manual, 0/null, nhiều dòng cùng ca/ngày, tính lại và snapshot. Không tự thêm unique header/tháng. |
| Duty | EmployeeDuties/DutyRests có index thường theo employee/ngày/status/is_deleted. DutyRests có index employee_duty_id. DutyCreditRules unique (duty_policy_id, rest_type, worked_mask). DutyDailyAdjustments unique duty_rest_id và index attendance_id. | Kiểm race và rollback dựa trên khóa Employees, bản ghi đã xóa hoặc đã hạch toán ở kỳ khác. |

Các ứng viên thêm index hoặc đổi phạm vi unique là NEEDS_APPROVAL. Dùng query và EXPLAIN trên dữ liệu đại diện trong môi trường đã duyệt, xét cả chi phí ghi, khả năng dùng prefix và tình trạng index trùng. File CREATE nghiệp vụ giữ đúng index nguồn. [Schema nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [Checklist](database-validation-checklist.md)

## Truy vấn đối soát

Kiểm `hrm` bằng metadata và số đếm trong checklist reuse. Kiểm riêng ID dương, NULL và 0 theo từng quan hệ. Bộ verify `hrm_v2_dev_*.sql` chỉ dành cho Fresh Installation. [Checklist reuse](database-reuse-checklist.md) · [Hồ sơ Fresh](phase-03-04-installation-review.md)

Kết quả DB, EXPLAIN và lock thật **NOT_TESTED**.
