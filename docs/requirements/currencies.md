# Currencies — Danh mục tiền tệ

Màn hình độc lập `/currencies` gồm danh sách, tìm mã hoặc tên trên thanh ngang, cột Thao tác đầu grid và popup xem/thêm/sửa. Dữ liệu ghi gồm mã, tên, ghi chú và cờ mặc định khi chính sách được duyệt. Người thao tác và thời điểm lấy ở server. Xóa mềm. Cờ xóa 0 hoặc NULL được đọc là còn hiệu lực, tương thích danh mục HRM. Mã mới duy nhất theo collation cả bản ghi đã xóa để duy trì một định danh cho mỗi mã. Đổi mã hoặc xóa bị chặn nếu còn tham chiếu, gồm cả bản ghi lịch sử. Cấp ID mới trên ID lớn nhất đang có hoặc đang được tham chiếu.

## Quyền và dữ liệu

| Thao tác | API | Quyền |
| --- | --- | --- |
| Danh sách, tìm kiếm | GET `/currencies/get-currencies` | `currencies.view` |
| Chi tiết | GET `/currencies/view/{id}` | `currencies.view` |
| Thêm | POST `/currencies/add` | `currencies.create` |
| Sửa | PUT `/currencies/edit/{id}` | `currencies.edit` |
| Xóa mềm | DELETE `/currencies/delete/{id}` | `currencies.delete` |

Lookup dùng Options API đã có của hợp đồng/phụ lục, trả ID, code, tên, cờ mặc định cho dòng còn hiệu lực. Chi tiết được authorize có thêm nhãn của ID thực tế đã lưu. Quyền danh mục độc lập áp dụng cho quản trị danh mục, quyền consumer áp dụng cho lookup.

Đề xuất một tiền tệ mặc định được bảo vệ bằng giao dịch và khóa ghi MySQL. Cờ `HRM_SINGLE_DEFAULT_CURRENCY` mặc định tắt trong lúc chờ duyệt. Khi duyệt và bật, lưu mặc định mới bỏ cờ trên các dòng còn hiệu lực, chặn xóa dòng mặc định, và form tạo mới lấy ID từ Options chỉ khi có đúng một mặc định.

DDL chuyển từ `C03_Currency.sql`, giữ độ dài mã 32, tên 50, ghi chú 100, audit 32 và các cột nullable. GUID nguồn cần ánh xạ riêng sang ID số nguyên của HRM. [C03](../../data/reference/C03_Currency.sql) · [DDL MySQL](../../data/currencies.sql) · [Báo cáo Phase 8.9](../migration/phase-08-09-contract-refinement-review.md)
