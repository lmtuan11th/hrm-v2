# LeaveDays — Nghỉ phép nhân viên

Màn hình `/leave-days` dưới nhóm Chấm công. Grid có cột Thao tác ghim đầu, phân trang, trạng thái tải/trống và biểu mẫu Modal dùng chung cho thêm, sửa, xem. [Mẫu Business CRUD](../development/hrm-business-crud-reference.md) · [Mapping schema](../migration/leave-overtime-field-mapping.md)

| Hạng mục | Hợp đồng |
| --- | --- |
| Lọc | Mã, trạng thái dạng chứa chuỗi, Employee Lookup, loại nghỉ và khoảng ngày trên `date_start`. Biên ngày từ 00:00:00 đến 23:59:59. |
| Lưới | Mã đơn, mã/tên nhân viên, loại nghỉ, khoảng nghỉ, thời lượng, trạng thái, người duyệt hiện tại/tiếp, cờ phản hồi/email, thời điểm thông báo, ghi chú và ngày tạo. |
| Bắt buộc | Nhân viên, loại nghỉ, ngày giờ bắt đầu và kết thúc. Hai mốc có thể bằng nhau. |
| Hình thức nghỉ | Dropdown tùy chọn, mặc định trống. [LeaveDurationType](../../src/Enum/LeaveDurationType.php) cung cấp mã và nhãn tiếng Việt cho danh sách, chi tiết và đơn nghỉ trong báo cáo. |
| Lịch sử | Hiển thị tên từ liên kết đã lưu. Giữ field vắng trong PUT, gồm mã trạng thái cũ, tham chiếu lưu trữ và DATETIME tới giây. |
| Trạng thái | Form V1 lưu text. Hai người duyệt là Employees, độc lập với audit actor. Các quyền CRUD kiểm mỗi hành động. |
| Xóa | Cờ mềm và audit. Grid và API chi tiết chỉ đọc hàng có `is_deleted=0`. |

V1 không có filter đơn vị hoặc trường chọn OrgStructure cho module này. Employee Lookup tìm ID, mã và tên theo quyền xem module. Tên/mã người duyệt được join từ Employees. [Nghiệp vụ](../business/leave-management.md) · [Source V1](../../../hrm/src/Controller/LeaveDaysController.php)

## Hình thức nghỉ

| Mã lưu trong duration_type | Nhãn |
| --- | --- |
| Full | Nghỉ cả ngày |
| FirstHalfShift | Nghỉ nửa ca đầu |
| LastHalfShift | Nghỉ nửa ca cuối |
| MiddleShift | Nghỉ theo khoảng thời gian trong ca |

Khi thêm hoặc sửa, chọn **Chọn hình thức nghỉ** để bỏ chọn và lưu NULL. Giá trị khác bốn mã trên bị từ chối với HTTP 422 khi gửi lên. Mã ngoài danh mục đã có từ trước được hiển thị kèm nhãn **Mã cũ**. Sửa trường khác sẽ giữ nguyên mã này. Chỉ đổi hình thức khi người dùng đã xác minh đơn.

## API và quyền

| Method | Route | Quyền |
| --- | --- | --- |
| GET | `/leave-days`, `/leave-days/get-list`, `/leave-days/get-options`, `/leave-days/view/{id}` | `leave_days.view` |
| POST | `/leave-days/add` | `leave_days.create` |
| PUT hoặc PATCH | `/leave-days/edit/{id}` | `leave_days.edit` |
| DELETE | `/leave-days/delete/{id}` | `leave_days.delete` |

Lookup nhân viên dùng `/employees/lookup?context=leave-days`. API opt-in hợp đồng lỗi Core, trả 422 cho validation của đơn. Check field, ID, CSRF, quyền và dữ liệu lịch sử bằng fixture SQLite trong bộ nhớ. [Controller V2](../../src/Controller/LeaveDaysController.php) · [Kiểm thử](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php)
