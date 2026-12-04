# Tính bảng công

Điểm vào `POST /attendances/calculate` dùng `attendances.calculate`. Mặc định xem trước và điều kiện tháng YYYY-MM. Chọn tập người tường minh, dùng Employee Lookup và cây đơn vị để tìm theo nhánh hiện tại. All là lựa chọn riêng. Các kỳ phép/OT và kỳ công riêng resolve từ grade tại thời điểm theo baseline PHP V1. Người có dữ liệu cấu hình thiếu sẽ được báo skipped. [Call graph](../migration/attendance-calculation-call-graph.md)

Người có quyền xem tra bảng công tháng và modal chi tiết kỳ kể cả trước khi preview. Sau preview, nếu mode lưu được bật theo môi trường, xác nhận lại tháng và phạm vi. Chỉ tính cùng phạm vi đã chọn, chống gửi lặp và không báo thành công khi có người skipped. Ghi theo transaction từng người. CLI dùng engine và điều kiện tương tự, không có hàng đợi hoặc tiến độ ước lượng. [CLI](../setup/attendance-calculation-command.md)

Tác vụ chỉ định kỳ tháng, nhập một ngày hay khoảng ngày tùy ý không thuộc hợp đồng runner V1. Lọc kết quả bảng công và lựa chọn đơn vị phục vụ tác vụ; không thay grade, kỳ hoặc đơn vị lịch sử trong công thức. [Quy tắc](../business/attendance-calculation-rules.md) · [Ghi và tính lại](../business/attendance-recalculation.md)
