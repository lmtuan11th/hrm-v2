# Chuẩn Full-page Profile Form

Dùng Full-page cho hồ sơ nhiều nhóm nghiệp vụ. Pattern tham chiếu cho các module có vòng đời riêng khi được duyệt. [Chuẩn UI](hrm-ui-standard.md) · [Employees profile](../../templates/Employees/profile.php)

- Page Header dùng breadcrumb. Khối nhận diện gom mã, họ tên, nhãn công việc và điều hướng/lưu, tự xuống hàng trên màn hình hẹp. Trạng thái dùng giá trị nguồn. Chỉ preview ảnh nội bộ phù hợp đường dẫn, hiện biểu tượng dự phòng khi chưa có ảnh dùng được.
- Một template dùng chung cho add, edit và view. Tổ chức tab theo field của cùng hồ sơ. Dùng label/required/error liên kết control. Lỗi từ server mở đúng tab và đưa focus tới field lỗi. Giữ dữ liệu khi request thất bại.
- Action JSON whitelist dữ liệu riêng cho list và profile. Không lấy toàn bộ bảng cho grid. Form gửi field đã đổi trên PUT. Giá trị rỗng, NULL, 0 và field vắng có ý nghĩa riêng. Xác nhận quyền action và nguồn quan hệ trong transaction trước ghi.
- Tái sử dụng FormCommon, JqxCommon, TreeDropdown và CrudCommon. Nạp options rồi bind. Dropdown động đặt lại cấp con khi đổi cha, loại kết quả request cũ và giữ ID lịch sử khi form không đổi. Dùng data-field trực tiếp cho jqx.
- Trường nhập ngày dùng `JqxCommon.initDate` và `data-control="jqx-date"`, liên kết label/lỗi với input của widget. Khi UI chỉ sửa ngày cho một cột DATETIME hiện hữu, giữ phần giờ đã lưu. Xóa ngày gửi giá trị rỗng để server đổi thành NULL. Khoá date widget ở chế độ xem.
- Dashboard nghiệp vụ, hồ sơ tệp, điều chuyển, hợp đồng và bảng công giữ module riêng. Nếu nhiều bảng cần ghi cùng luồng, đặc tả transaction, scope và cách rollback trước khi triển khai.

[Đặc tả Employees](../requirements/employees.md) · [Tiêu chuẩn cây](organization-tree-standard.md) · [Nghiệp vụ địa chỉ](../business/address-management.md)
