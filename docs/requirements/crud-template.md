# Đặc tả module CRUD

Sao chép mẫu này cho từng module. Điền các quy tắc nghiệp vụ trước khi thiết kế API và schema. [Ví dụ DemoCategories](demo-categories.md).

## Mục tiêu và phạm vi dữ liệu

- Tên module, Table, Entity, bảng và prefix quyền.
- Đối tượng sử dụng, thao tác và phạm vi bản ghi theo người dùng, đơn vị hoặc tenant nếu có.
- Trường nhạy cảm, người được đọc và cách giới hạn dữ liệu ở server.

## Schema và vòng đời

| Trường | Kiểu, độ dài | Bắt buộc/nullable | Mặc định | Validation, unique và index | Nguồn nhập |
| --- | --- | --- | --- | --- | --- |
| | | | | | |

Ghi cách chuẩn hóa text, ý nghĩa 0 và null, audit, timestamp, quan hệ và điều kiện xóa. Mô tả xử lý trùng mã sau xóa mềm, concurrency và hành vi khi tham chiếu còn tồn tại. Liệt kê script schema và seed quyền. Ghi điều kiện sử dụng database test.

## API và quyền

| Tác vụ | Method và route | Policy action | Mã quyền | Input/output và lỗi |
| --- | --- | --- | --- | --- |
| Trang | GET | index | module.view | |
| Danh sách/chi tiết | GET | view | module.view | |
| Tạo | POST | add | module.create | |
| Sửa | PUT | edit | module.edit | |
| Xóa | DELETE | delete | module.delete | |

Liệt kê action opt-in JSON, cấu trúc response, phép PUT partial và điều kiện trả 400/401/403/404/405/409/422/500 phù hợp. Chỉ định cách menu và nút kiểm tra quyền.

## Giao diện và kiểm thử

Mô tả search/reset, mặc định lọc, sort, phân trang, cột grid, modal, hành vi loading/rỗng/lỗi. Ghi quy mô dữ liệu dự kiến. Liệt kê ca kiểm thử và kết quả theo tầng. [Checklist nghiệm thu](../development/starter-acceptance.md).
