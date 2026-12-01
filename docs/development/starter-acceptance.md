# Checklist nghiệm thu Starter và CRUD

Dùng database test tách riêng khi có quyền chạy kiểm thử ghi. Chạy suite offline bằng `composer test -- --do-not-cache-result`. `tests/bootstrap.php` dùng ORM mô phỏng và không nạp datasource. Ghi rõ PASS, FAIL hoặc NOT TESTED theo môi trường thực sự chạy.

| Nhóm | Kiểm tra |
| --- | --- |
| Cài đặt | Composer theo lock, schema rỗng, chạy lại seed, tạo quản trị và đăng nhập. Kiểm tra database/session/cache tách giữa hai app. |
| Auth | Trang HTML mất phiên redirect. API opt-in mất phiên trả 401 JSON. Mỗi quyền view/create/edit/delete được thử độc lập. CSRF sai trả 403 và không ghi dữ liệu. |
| Method và input | Kiểm tra 405 và `Allow`, ID sai, request/query sai kiểu, mã/tên trống, giới hạn độ dài, giá trị 0 và nullable. |
| Ghi và audit | Thêm có actor/timestamp, PUT partial giữ field bỏ qua, payload audit giả bị bỏ qua và thiếu field hợp lệ trả 400. |
| Unique | Rule và DB cùng trả 409. Thử mã trùng với dòng đang dùng, đã xóa và hai request đồng thời. Kiểm tra collation trên DB đích. |
| Xóa mềm | Giữ dòng và mã, cập nhật audit và ẩn khỏi finder. Thử đọc, sửa, xóa lại và giao dịch cạnh tranh. |
| API lỗi | Kiểm tra envelope 400/401/403/404/405/409/422/500, lỗi validation theo field và 500 không lộ SQL/stack. |
| UI | URL dưới thư mục con, quyền menu/nút, Enter, reset, lọc 0, modal xem/sửa, lưu lặp, phản hồi search đến muộn, escape và resize. |

DemoCategories là mẫu tham chiếu đã được chấp nhận cho Starter. Mỗi module mới cần nghiệm thu riêng scope, quan hệ và quy tắc xóa. [Đặc tả DemoCategories](../requirements/demo-categories.md).
