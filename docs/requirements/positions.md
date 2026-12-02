# Positions — Vị trí công việc

## Chức năng và phạm vi

Trang riêng `/positions` trong **Danh mục nhân sự**, tìm mã/tên, làm mới, jqxGrid phân trang và cùng một popup cho thêm/sửa/xem. Dữ liệu danh mục dùng chung theo quyền module. Các nút và menu theo Policy. Bộ lọc bổ sung `att_grade_type_id`. Danh sách mặc định ID giảm dần. Khi lưu lỗi, popup giữ dữ liệu và đánh dấu field. Khi lưu thành công, đóng popup và tải lại bộ lọc/trang đang dùng. [Mẫu CRUD](../development/hrm-crud-reference.md)

Vị trí chứa cấu hình NDA, phép năm, ngạch/bậc lương, nhóm tính lương và phương thức tính công. Khi đổi ngạch, form xóa bậc cũ và chỉ hiện bậc thuộc ngạch mới. Server xác minh quan hệ khi một trong hai ID thay đổi. PUT trường khác giữ liên kết lịch sử, kể cả ID bị ẩn trong dropdown. Employees, WorkHistories và JobTitles giữ khóa vị trí riêng. Contracts có thể đọc vị trí qua WorkHistories.

## Schema và vòng đời

Bảng `positions`, `id INT UNSIGNED AUTO_INCREMENT` là PK. Các field bên dưới nullable và mặc định NULL trong schema. Khi tạo, ứng dụng yêu cầu mã và tên. PUT chỉ thay đổi field gửi lên. [DDL tham chiếu](../migration/database-schema-evidence.md#positions)

| Field | Kiểu | Quy tắc |
| --- | --- | --- |
| `code` | VARCHAR(32) | Cắt khoảng trắng đầu/cuối, giữ số 0 đầu |
| `position_name` | VARCHAR(100) | Tên hiển thị |
| `description` | VARCHAR(100) | Ghi chú, rỗng lưu NULL |
| `position_name_en` | VARCHAR(100) | Giữ dải hoặc giới hạn cột |
| `position_name_ins` | VARCHAR(100) | Giữ dải hoặc giới hạn cột |
| `annual_leave_days` | DECIMAL(12,2) | Nhập và xuất dạng chuỗi |
| `is_sign_nda` | TINYINT(1) | Ba trạng thái NULL/0/1 |
| `att_grade_type_id` | INT UNSIGNED | Lookup AttGradeTypes |
| `payroll_group_id` | INT UNSIGNED | Lookup PayrollGroups |
| `salary_rank_id` | INT UNSIGNED | Lookup SalaryRanks |
| `salary_rank_detail_id` | INT UNSIGNED | Lookup SalaryRankDetails, lọc theo `salary_rank_id` |

Audit `created_by/modified_by VARCHAR(32)` lấy ID tài khoản ở server và bind theo kiểu chuỗi. Timestamp quản lý `created/modified DATETIME`. `is_deleted` mặc định 0, nullable, 0 và NULL còn hiệu lực. Index mã là index thường. V1 kiểm trùng trên bản ghi còn hiệu lực, lỗi trùng trả 409 `DUPLICATE_CODE`. Ràng buộc đồng thời giữa các writer cần nghiệm thu. Các quan hệ là khóa logic trong DDL tham chiếu.

Xóa mềm giữ ID/mã, cập nhật audit và trả 422 nếu còn bản ghi hiệu lực tham chiếu qua `employees.position_id`, `work_histories.position_id`, `job_titles.position_id`. Các tham chiếu đã xóa vẫn giữ trong lịch sử.

## API và quyền

| Method và route | Quyền |
| --- | --- |
| GET `/positions`, `/positions/get-positions`, `/positions/view/{id}` | `positions.view` |
| GET `/positions/get-options` | `positions.view` |
| POST `/positions/add` | `positions.create` |
| PUT `/positions/edit/{id}` | `positions.edit` |
| DELETE `/positions/delete/{id}` | `positions.delete` |

JSON dùng `success` và `data`/ `message`, lỗi bổ sung `error_code` và `errors` theo hợp đồng. ID sai hoặc PUT không có field nghiệp vụ trả 400. Bản ghi không hiện hữu trả 404, thiếu quyền trả 403, lỗi dữ liệu/tham chiếu trả 422. [Quyền và patch](../migration/permission-mapping.md#phase-43--master-data-batch-2)

## Ca nghiệm thu

Kiểm menu/nút và API trực tiếp bằng tài khoản có hoặc thiếu quyền, keyword `0`, reset, popup và gửi lặp, audit giả mạo, bản ghi đã xóa và phép cập nhật partial. Thử 0/NULL của NDA và phép năm, ngạch rỗng, bậc sai ngạch, đổi ngạch với bậc mới hoặc xóa bậc, và PUT trường khác giữ ID lịch sử. Các kết quả theo môi trường và điều kiện nghiệm thu ở báo cáo Phase 4.3. [Báo cáo](../migration/phase-04-03-master-data-review.md)

[Table V1](../../../hrm/src/Model/Table/PositionsTable.php) · [Entity V1](../../../hrm/src/Model/Entity/Position.php) · [Controller V1](../../../hrm/src/Controller/PositionsController.php) · [Controller V2](../../src/Controller/PositionsController.php)
