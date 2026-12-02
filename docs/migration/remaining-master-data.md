# Danh mục và dependencies sau Phase 4.4

Khảo sát V1, snapshot `data/reference/hrm.sql` và cutover của V2 ngày 02/12/2026. Trạng thái triển khai của 18 danh mục nằm trong báo cáo Phase 4. Phần này ghi dependency trước Phase 5 và 6, với phân loại theo công việc cần làm. [Tổng kết](phase-04-master-data-summary.md) · [Kiểm kê schema](database-table-inventory.md)

| Danh mục | Phân loại | Bằng chứng và việc cần chốt |
| --- | --- | --- |
| Countries | HIERARCHICAL_MASTER_DATA | `provinces.country_id`, địa chỉ thường trú/tạm trú Employees có ID quốc gia riêng. Giữ mã thuế/bảo hiểm, ưu tiên lookup cho hồ sơ. |
| Provinces | HIERARCHICAL_MASTER_DATA | Theo Country và có `region_id` riêng. Dùng cho Employees, OrgStructures, Locations, Candidates và BusinessTrips. |
| Districts | HIERARCHICAL_MASTER_DATA | Theo Province, hiện vẫn được validator và các form V1 sử dụng cho dữ liệu ba cấp lịch sử. |
| Wards | HIERARCHICAL_MASTER_DATA | `wards.district_id` là cha đã xác minh. Có `full_address`, chưa có khóa tỉnh trực tiếp hoặc cột phiên bản trong snapshot. |
| Nguồn địa giới hai cấp | IMPORT_ONLY | Phân loại đề xuất cho việc nạp danh mục từ nguồn được duyệt sau khi đã chốt phiên bản, crosswalk và cách giữ lịch sử. V1 chưa cho thấy nguồn/crosswalk đã tích hợp trong các luồng đã đọc. |
| Nationalities | READ_ONLY_REFERENCE | Lookup cho `employees.nationality_id` đã kiểm ngoại tuyến. Bảng có unique mã, ID unsigned, audit chuỗi và cờ xóa NOT NULL. |
| Banks | READ_ONLY_REFERENCE | Lookup đã kiểm ngoại tuyến cho `bank_id_1/bank_id_2`. Bank có ID unsigned, audit chuỗi, cờ xóa nullable và index mã thường. Quyền số tài khoản và chi nhánh theo hồ sơ. |
| Companies | BUSINESS_CONFIGURATION | Snapshot có `companies`, OrgStructures có `company_id`. Chỉ lấy ID/tên cho form được phép. Chốt quyền cho tài khoản ngân hàng, thông tin giấy phép và dữ liệu bảo hiểm. |
| Locations | NEEDS_REVIEW | Bảng `locations` có quan hệ địa chỉ và được Employees/OrgStructures tham chiếu. Cần lookup khi chuyển form. Chốt chủ quản và quy trình cập nhật địa điểm trước CRUD. |
| DocumentRequests | READ_ONLY_REFERENCE | Lookup `paper_type_name` cho EmployeeDocumentRequests đã kiểm ngoại tuyến. ID unsigned, audit chuỗi, cờ xóa nullable và index mã thường. |
| Documents | HIERARCHICAL_MASTER_DATA | `documents.parent_id` mô tả cây tài liệu. Quan hệ với loại yêu cầu giấy tờ cần xác nhận theo luồng. |
| Trình độ chuyên môn | NEEDS_REVIEW | Qualifications chọn Graduations qua `graduation_id`. `subject/academy/grade` là text trong hồ sơ. Nghiệp vụ danh mục riêng chưa có bằng chứng. |
| Chứng chỉ | FUTURE_MODULE | EmployeeCertificates lưu `speciality`, nơi cấp, ngày và cờ hành nghề theo nhân viên. Chưa có khóa đến danh mục loại chứng chỉ. Chuyển tính năng ở Phase 7. |
| AttGradeTypes | STANDARD_CRUD | V1 có màn hình, Policy và schema. Batch 2 lấy tên/mã cho JobTitles và Positions. Phần cấu hình chuyển Phase 10. |
| SalaryRanks → SalaryRankDetails | HIERARCHICAL_MASTER_DATA | Lookup chỉ đọc đã kiểm ngoại tuyến với `salary_rank_id`. Phase 8 cần nối scope nhãn và quyền giá trị lương. |
| CostCenters, PayrollGroups, PayrollTables | BUSINESS_CONFIGURATION | JobTitles/Positions đã có projection lookup. Rà thay đổi có hiệu lực theo thời gian, quyền lương và consumer trước khi mở ghi. |
| Currencies, Departments | NEEDS_REVIEW | Có alias V1. Snapshot hiện tại chưa xác nhận bảng tương ứng. Kiểm source lựa chọn và tác động trước khi gọi. |
| WorkHistories, OrgStructures, Employees, Contracts, AppendixContracts | FUTURE_MODULE | Luồng hồ sơ, cây, ghi lịch sử, ghi hợp đồng và quyền dữ liệu. Dùng danh mục theo consumer, kiểm transaction cha/con. |
| Shifts, AttGrades, Rosters, OrgRosters, LeaveTypes, OvertimeTypes, DutyTypes, DutyPolicies, DutyCreditRules | BUSINESS_CONFIGURATION | Cấu hình chấm công thuộc Phase 10, trực thuộc Phase 13. Nghiệm thu với fixture Workday → Attendance và bản ghi có hiệu lực. |

Nguồn đối chiếu [OptionService V1](../../../hrm/src/Service/OptionService.php) · [EmployeesTable](../../../hrm/src/Model/Table/EmployeesTable.php) · [OrgStructuresTable](../../../hrm/src/Model/Table/OrgStructuresTable.php) · [Nhóm hồ sơ](module-dependencies.md#phụ-thuộc-theo-nghiệp-vụ).

## Dữ liệu địa chỉ ba cấp và hai cấp

V1 OptionService lọc `provinces.country_id`, `districts.province_id` và `wards.district_id`. EmployeeAddressValidator xác thực chuỗi này cho hai địa chỉ. Snapshot còn chứa các ID tỉnh/huyện/xã ở OrgStructures, Locations và Candidates. `provinces.map_code` và `wards.full_address` là cột hiện hữu, chưa có bằng chứng đủ để dùng làm bảng quy đổi. Dữ liệu runtime, vùng phủ của các bản ghi hai cấp và mapping do nghiệp vụ quản lý cần đối chiếu trên môi trường đã xác nhận. [Validator V1](../../../hrm/src/Service/EmployeeAddressValidator.php) · [DDL tham chiếu](database-schema-evidence.md)

Lookup ba cấp đã kiểm ngoại tuyến cho danh sách cha/con và ID lịch sử. Tạo/sửa địa chỉ hai cấp ở Phase 5/6 cần nguồn danh mục được duyệt, ID ổn định, phiên bản và bằng chứng mapping. Các ca nghiệm thu địa chỉ nằm ở [đặc tả nghiệp vụ](../business/address-management.md).

## Bàn giao Phase 4.4

Kết quả khảo sát dẫn đến 0 màn hình CRUD bổ sung. Companies, Locations và OrgStructures đi cùng Phase 5. Employees đi cùng Phase 6, hồ sơ giấy tờ đi cùng Phase 7 và hợp đồng đi cùng Phase 8. Các consumer sẽ dùng lookup theo quyền và phạm vi dữ liệu đã duyệt. Các dependency còn mở gồm cây tổ chức, quyền manager/employee/candidate, nguồn tiền tệ, giấy tờ/tệp và địa chỉ hai cấp. [Review 4.4](phase-04-04-master-data-review.md) · [Readiness 5](phase-05-readiness-review.md) · [Checklist 6](phase-06-dependency-checklist.md)
