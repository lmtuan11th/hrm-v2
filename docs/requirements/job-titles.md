# JobTitles — Chức danh công việc

## Chức năng và phạm vi

Trang riêng `/job-titles` trong **Danh mục nhân sự**, tìm mã/tên, làm mới, jqxGrid phân trang và cùng một popup cho thêm/sửa/xem. Dữ liệu danh mục dùng chung theo quyền module. Các nút và menu theo Policy. Bộ lọc bổ sung `position_id`, `employee_type_id`, `employee_group_id`. Danh sách mặc định ID giảm dần. Khi lưu lỗi, popup giữ dữ liệu và đánh dấu field. Khi lưu thành công, đóng popup và tải lại bộ lọc/trang đang dùng. [Mẫu CRUD](../development/hrm-crud-reference.md)

Chức danh gắn với một vị trí qua `position_id` và thiết lập phân loại nhân sự, lương, chấm công, phép, thử việc, biên chế và đồng phục riêng cho chức danh. Positions quản lý vị trí và ngạch/bậc. Employees và WorkHistories lưu cả hai ID. Contracts đọc lịch sử theo nhân viên. Snapshot của OrgStructures và Contracts không có `job_title_id` hoặc `position_id` trực tiếp. LaborForms tiếp tục lấy ID/tên qua `/labor-forms/get-options`. Khi port Employees, truyền `position_id` đã xác thực vào lookup JobTitles để lọc danh sách con.

## Schema và vòng đời

Bảng `job_titles`, `id INT UNSIGNED AUTO_INCREMENT` là PK. Các field bên dưới nullable và mặc định NULL trong schema. Khi tạo, ứng dụng yêu cầu mã và tên. PUT chỉ thay đổi field gửi lên. [DDL tham chiếu](../migration/database-schema-evidence.md#job_titles)

| Field | Kiểu | Quy tắc |
| --- | --- | --- |
| `code` | VARCHAR(32) | Cắt khoảng trắng đầu/cuối, giữ số 0 đầu |
| `job_title_name` | VARCHAR(100) | Tên hiển thị |
| `description` | VARCHAR(100) | Ghi chú, rỗng lưu NULL |
| `job_title_name_en` | VARCHAR(100) | Giữ dải hoặc giới hạn cột |
| `job_title_name_ins` | VARCHAR(100) | Giữ dải hoặc giới hạn cột |
| `position_id` | INT UNSIGNED | Lookup Positions |
| `employee_type_id` | INT UNSIGNED | Lookup EmployeeTypes |
| `employee_group_id` | INT UNSIGNED | Lookup EmployeeGroups |
| `employee_level_id` | INT UNSIGNED | Lookup EmployeeLevels |
| `labor_form_id` | INT UNSIGNED | Lookup LaborForms |
| `labor_type_id` | INT UNSIGNED | Lookup LaborTypes |
| `payroll_table_id` | INT UNSIGNED | Lookup PayrollTables |
| `payroll_group_id` | INT UNSIGNED | Lookup PayrollGroups |
| `cost_center_id` | INT UNSIGNED | Lookup CostCenters |
| `att_grade_type_id` | INT UNSIGNED | Lookup AttGradeTypes |
| `annual_leave_days` | DECIMAL(12,2) | Nhập và xuất dạng chuỗi |
| `bonus_rate` | DECIMAL(12,4) | Nhập và xuất dạng chuỗi |
| `max_ins_accident` | DECIMAL(12,2) | Nhập và xuất dạng chuỗi |
| `color_type` | VARCHAR(32) | Giữ dải hoặc giới hạn cột |
| `style` | VARCHAR(32) | Giữ dải hoặc giới hạn cột |
| `is_assign_uniform` | TINYINT(1) | Ba trạng thái NULL/0/1 |
| `probation_days` | INT signed | Giữ dải hoặc giới hạn cột |
| `headcount` | INT signed | Giữ dải hoặc giới hạn cột |

Audit `created_by/modified_by VARCHAR(32)` lấy ID tài khoản ở server và bind theo kiểu chuỗi. Timestamp quản lý `created/modified DATETIME`. `is_deleted` mặc định 0, nullable, 0 và NULL còn hiệu lực. Index mã là index thường. V1 kiểm trùng trên bản ghi còn hiệu lực, lỗi trùng trả 409 `DUPLICATE_CODE`. Ràng buộc đồng thời giữa các writer cần nghiệm thu. Các quan hệ là khóa logic trong DDL tham chiếu.

Xóa mềm giữ ID/mã, cập nhật audit và trả 422 nếu còn bản ghi hiệu lực tham chiếu qua `employees.job_title_id`, `work_histories.job_title_id`, `labor_forms.job_title_id`. Các tham chiếu đã xóa vẫn giữ trong lịch sử.

## API và quyền

| Method và route | Quyền |
| --- | --- |
| GET `/job-titles`, `/job-titles/get-job-titles`, `/job-titles/view/{id}` | `job_titles.view` |
| GET `/job-titles/get-options` | `job_titles.view` |
| POST `/job-titles/add` | `job_titles.create` |
| PUT `/job-titles/edit/{id}` | `job_titles.edit` |
| DELETE `/job-titles/delete/{id}` | `job_titles.delete` |

JSON dùng `success` và `data`/ `message`, lỗi bổ sung `error_code` và `errors` theo hợp đồng. ID sai hoặc PUT không có field nghiệp vụ trả 400. Bản ghi không hiện hữu trả 404, thiếu quyền trả 403, lỗi dữ liệu/tham chiếu trả 422. [Quyền và patch](../migration/permission-mapping.md#phase-43--master-data-batch-2)

## Ca nghiệm thu

Kiểm menu/nút và API trực tiếp bằng tài khoản có hoặc thiếu quyền, keyword `0`, reset, popup và gửi lặp, audit giả mạo, bản ghi đã xóa và phép cập nhật partial. Thử các bộ lọc vị trí/loại/nhóm nhân viên, tỷ lệ thưởng đến 4 số thập phân, phép/bảo hiểm đến 2 số thập phân, cờ đồng phục NULL/0/1 và tham chiếu vòng logic với LaborForms. Các kết quả theo môi trường và điều kiện nghiệm thu ở báo cáo Phase 4.3. [Báo cáo](../migration/phase-04-03-master-data-review.md)

[Table V1](../../../hrm/src/Model/Table/JobTitlesTable.php) · [Entity V1](../../../hrm/src/Model/Entity/JobTitle.php) · [Controller V1](../../../hrm/src/Controller/JobTitlesController.php) · [Controller V2](../../src/Controller/JobTitlesController.php)
