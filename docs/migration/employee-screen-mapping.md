# Mapping màn hình Employees V1 sang V2

| Điểm vào V1 | Điểm vào V2 | Quy tắc |
| --- | --- | --- |
| Employees index | GET `/employees` | jqxGrid, lọc mã/tên/điện thoại/trạng thái, danh mục ID, khoảng ngày và cây nhiều đơn vị. |
| Form add | GET `/employees/add` | Full-page dùng form chung. POST cùng URL. |
| Form edit | GET `/employees/edit/{id}` | Full-page dùng form chung. PUT partial cùng URL. |
| API lấy chi tiết | GET `/employees/view/{id}` | Projection hồ sơ. Màn hình chỉ đọc tại `/employees/profile/{id}`. |
| Lookup và xóa | GET `/employees/get-options`, DELETE `/employees/delete/{id}` | Lookup theo quyền xem hồ sơ và soft delete theo quyền xóa. |

## Tám tab

| Thứ tự | V1 | V2 | Trường |
| --- | --- | --- | --- |
| 1 | Tổng quan | Tổng quan | 11 |
| 2 | Công việc & tổ chức | Công việc & tổ chức | 14 |
| 3 | Liên hệ & địa chỉ | Liên hệ & địa chỉ | 15 |
| 4 | Giấy tờ & học vấn | Giấy tờ & học vấn | 15 |
| 5 | Chấm công & lương | Chấm công & lương | 9 |
| 6 | Bảo hiểm & sức khỏe | Bảo hiểm & sức khỏe | 16 |
| 7 | Quá trình công tác | Quá trình công tác | 10 |
| 8 | Gia đình & hồ sơ khác | Gia đình & hồ sơ khác | 19 |

Lỗi validation mở đúng tab có field lỗi. Chấm công & lương trong hồ sơ chứa các field phân loại nguồn. Quá trình công tác chứa các mốc thử việc, nghỉ việc và bàn giao đang lưu trên Employees. WorkHistories, Contracts, Rewards, Disciplines và hồ sơ giấy tờ/tệp đi theo màn hình riêng ở phase được duyệt. [Chi tiết 116 cột](employee-field-mapping.md) · [Form V1](../../../hrm/templates/element/Employees/form.php) · [Form V2](../../templates/element/Employees/form.php)
