# Phase 6 — Checklist dependencies cho Employee Management

Các field và dữ liệu nguồn dưới đây đối chiếu form, Table, Entity và JavaScript của HRM V1. Controller đích cần authorize action và quyền theo record/field trước khi gọi lookup. Endpoint dự kiến của Employees đi cùng Phase 6. [Form V1](../../../hrm/templates/element/Employees/form.php) · [EmployeesTable V1](../../../hrm/src/Model/Table/EmployeesTable.php) · [Employee Entity V1](../../../hrm/src/Model/Entity/Employee.php) · [Employees JavaScript V1](../../../hrm/webroot/js/modules/employees.js)

| Field trong Employees | Nguồn và cột nhãn | Điều kiện và quan hệ cha | Cách dùng V2 và trạng thái |
| --- | --- | --- | --- |
| `org_structure_id` và bộ lọc `org_structure_ids` | `org_structures.org_structure_name` | Hiệu lực 0/NULL, theo scope nhánh và parent_id. Tên/ID cho projection, cây chọn đơn hoặc nhiều theo ngữ cảnh. | Cần contract tree và scope Phase 5. |
| `org_structure_id` và bộ lọc `org_structure_ids` | `org_structures.org_structure_name` | Hiệu lực 0/NULL, theo scope nhánh và parent_id. Cây chọn đơn/nhiều theo ngữ cảnh. | Tree Standard và service đã bàn giao. Phase 6 cấp scope hồ sơ, giữ ID chọn và mở rộng descendant phía server. |
| `location_id` | `locations.location_name` | 0/NULL, theo scope địa điểm, tên/ID | OptionService đã có lookup. Action và scope của Employees chờ Phase 6. |
| `position_id`, `job_title_id` | `positions.position_name`, `job_titles.job_title_name` | 0/NULL, tên/ID, JobTitle thuộc `position_id` | Table và OptionService có từ Batch 2. Action cho form Employees chờ Phase 6. |
| `employee_type_id`, `employee_group_id`, `employee_level_id` | `employee_types.employee_type_name`, `employee_groups.employee_group_name`, `employee_levels.employee_level_name` | 0/NULL, tên/ID | Dùng projection hiện có từ Table Batch 1. |
| `labor_form_id`, `labor_type_id`, `reason_resign_id` | `labor_forms.labor_form_name`, `labor_types.labor_type_name`, `reason_resigns.reason_resign_name` | 0/NULL, tên/ID | Table Batch 1 đã có. Kiểm hiệu lực mới và quan hệ với WorkHistories. |
| `graduation_id`, `education_id` | `graduations.graduation_name`, `educations.education_name` | 0/NULL, tên/ID, Education thuộc `graduation_id` | Nguồn Batch 1 đã có vì form Educations dùng Graduations. Lookup Employees giữ đúng chiều cha → con. |
| `nationality_id`, `ethnic_id`, `religion_id` | `nationalities.nationality_name`, `ethnics.name`, `religions.religion_name` | Nationalities/Ethnics 0, Religions 0/NULL, tên/ID | Lookup quốc tịch đã kiểm. Hai danh mục còn lại có Table từ Phase 4.1/4.2. |
| `permanent_*`, `temporary_*` | `countries/provinces/districts/wards.name` | 0, quốc gia → tỉnh → huyện → xã, tên/ID | Backend ba cấp sẵn sàng. Cần bind, reset, race, kiểm lịch sử và lưu NULL. Hai cấp BLOCKED do thiếu nguồn. |
| `place_of_birth_id`, `place_id_number_id`, `origin_id` | `provinces.name` | 0, tỉnh độc lập và tên/ID | Lookup không lọc cha đã kiểm. |
| `direct_supervisor_id`, `senior_manager_id`, `original_employee_id` | `employees.employee_name` | Hiệu lực và scope theo tổ chức/chức năng, tên/ID, xác định tự tham chiếu hợp lệ | NEEDS_REVIEW trước khi cho truy vấn nhân viên. |
| `cost_center_id`, `payroll_group_id`, `payroll_table_id`, `att_grade_type_id` | `cost_centers.cost_center_name`, `payroll_groups.payroll_group_name`, `payroll_tables.payroll_table_name`, `att_grade_types.att_grade_name` | CostCenters 0, ba bảng còn lại 0/NULL, tên/ID, kiểm quyền field cấu hình | Phase 4.3 có projection dùng ở JobTitles/Positions. Chốt phạm vi tại Phase 6. Writer chấm công thuộc Phase 10. |
| `candidate_id` | `candidates.candidate_name` | Kiểm hiệu lực và scope tuyển dụng, tên/ID | NEEDS_REVIEW để xác định hồ sơ đầu vào và quyền. |
| `gender` | Enum cục bộ V1 `Male/Female/Other` | Giữ nguyên mã và nhãn theo form | Dùng options cục bộ khi port. |

## Các ca cần hoàn tất trước khi mở ghi

- Xác minh danh mục và quyền hữu hiệu, bao gồm unit và field hồ sơ. Chốt rõ scope nhân viên quản lý, hồ sơ gốc và ứng viên. Điều kiện kết nối và Phase 5 ở [Readiness Review](phase-05-readiness-review.md).
- Kiểm tra các cặp vị trí/chức danh, tốt nghiệp/học vấn, hai địa chỉ, đổi cha, reset, kết quả đến muộn và ID lịch sử. Gộp field của PUT partial với bản ghi khi kiểm quan hệ. Test PUT field khác giữ ID cũ. Chốt dữ liệu hai cấp nếu có trong phạm vi. [Nghiệp vụ địa chỉ](../business/address-management.md)
- Đối chiếu vòng đời WorkHistories và khóa liên quan trước Contracts. Chuẩn bị quyền các trường lương/ngân hàng, tệp và thông tin cá nhân trước khi triển khai Phase 7/8. [Dependencies Phase 7/8](module-dependencies.md#dependencies-phase-7-và-8)
