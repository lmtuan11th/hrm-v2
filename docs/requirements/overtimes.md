# Overtimes — Tăng ca nhân viên

Màn hình `/overtimes` dưới nhóm Chấm công. Grid có cột Thao tác ghim đầu, phân trang, trạng thái tải/trống và biểu mẫu Modal dùng chung cho thêm, sửa, xem. [Mẫu Business CRUD](../development/hrm-business-crud-reference.md) · [Mapping schema](../migration/leave-overtime-field-mapping.md)

| Hạng mục | Hợp đồng |
| --- | --- |
| Lọc | Mã, trạng thái dạng chứa chuỗi, Employee Lookup, ca, loại OT khớp bất kỳ trong bốn ô và khoảng ngày trên `work_date`. Biên ngày từ 00:00:00 đến 23:59:59. |
| Lưới | Mã đơn, mã/tên nhân viên, ca, ngày giờ ghi nhận, mốc bắt đầu/kết thúc, giờ đăng ký theo tên loại, giờ duyệt, trạng thái, hình thức, hai người duyệt, lý do và ngày tạo. |
| Bắt buộc | Nhân viên và ngày giờ ghi nhận. Giờ vào/ra cùng có hoặc cùng NULL. Mỗi nhóm giờ và loại cùng có hoặc cùng NULL. |
| Lịch sử | Hiển thị tên từ liên kết đã lưu. Giữ field vắng trong PUT, gồm mã trạng thái cũ, tham chiếu lưu trữ và DATETIME tới giây. |
| Trạng thái | Form V1 lưu text. Hai người duyệt là Employees, độc lập với audit actor. Các quyền CRUD kiểm mỗi hành động. |
| Xóa | Cờ mềm và audit. Grid và API chi tiết chỉ đọc hàng có `is_deleted=0`. |

V1 không có filter đơn vị hoặc trường chọn OrgStructure cho module này. Employee Lookup tìm ID, mã và tên theo quyền xem module. Tên/mã người duyệt được join từ Employees. [Nghiệp vụ](../business/overtime-management.md) · [Source V1](../../../hrm/src/Controller/OvertimesController.php)

## API và quyền

| Method | Route | Quyền |
| --- | --- | --- |
| GET | `/overtimes`, `/overtimes/get-list`, `/overtimes/get-options`, `/overtimes/view/{id}` | `overtimes.view` |
| POST | `/overtimes/add` | `overtimes.create` |
| PUT hoặc PATCH | `/overtimes/edit/{id}` | `overtimes.edit` |
| DELETE | `/overtimes/delete/{id}` | `overtimes.delete` |

Lookup nhân viên dùng `/employees/lookup?context=overtimes`. API opt-in hợp đồng lỗi Core, trả 422 cho validation của đơn. Check field, ID, CSRF, quyền và dữ liệu lịch sử bằng fixture SQLite trong bộ nhớ. [Controller V2](../../src/Controller/OvertimesController.php) · [Kiểm thử](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php)
