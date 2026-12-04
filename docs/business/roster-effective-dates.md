# Hiệu lực lịch và bảo toàn kỳ đã qua

| Trường hợp | Hành vi V1 đã xác minh | Xử lý quản trị V2 |
| --- | --- | --- |
| Cá nhân bắt đầu/kết thúc đúng 00:00:00 | Cả hai biên inclusive, so với 00:00:00 của D | Giữ tới giây và chấp nhận hai mốc bằng nhau |
| Cá nhân bắt đầu sau đầu ngày | Lịch chưa áp dụng tại D, có thể áp dụng ở lần xét D+1 | Giữ giờ đã nhập |
| Cá nhân hết hiệu lực hoặc tương lai | Xét ứng viên khác hoặc lịch đơn vị nếu hoàn toàn vắng lịch cá nhân | Cho phép cấu hình thời điểm quá khứ hoặc tương lai |
| Cá nhân kết thúc NULL lịch sử | Có thể áp dụng vô hạn sau bắt đầu | Lịch mới cần ngày kết thúc, sửa một phần giữ NULL khi bỏ qua |
| Cá nhân chồng lấn | Off ưu tiên, rồi Switch có ca, rồi Daily có ca. Trong cùng loại theo thứ tự dữ liệu đầu vào | Chặn trùng tổ hợp nhân viên, loại và chính xác hai mốc. Khoảng khác có thể chồng |
| Lịch đơn vị bắt đầu sau 00:00:00 | Lịch cũ vẫn được chọn ở đầu ngày đó | Giữ DATETIME hiệu lực, cho phép nhiều mốc trong một ngày nếu khác giây |
| Hai lịch đơn vị cùng một mốc | PHP sort theo ngày và dùng hàng đầu theo thứ tự dữ liệu đầu vào khi bằng nhau | Chặn cặp đơn vị/thời điểm trùng khi thêm hoặc đổi khóa |
| Chuyển đơn vị | Chọn theo WorkHistory tại đầu ngày, chưa dùng ngày hết hiệu lực của WorkHistory | Giữ từng mốc độc lập. Việc ghi lịch không tạo tác vụ cập nhật WorkHistory |
| Status và slot rỗng | Trạng thái 0/NULL không đổi thứ tự chọn. Shifts 0/NULL là thiếu ô ca | Giữ giá trị lịch sử khi sửa field khác |

Nguồn gồm `AttendanceLegacyRoster::getShifts()`, `latestOnOrBefore()`, `AttendanceCatalogService::validateDateRanges()`, `checkSameRoster()`, `checkDuplicateDate()`. [Resolver](../../../hrm/src/Service/AttendanceLegacyRoster.php) · [Catalog V1](../../../hrm/src/Service/AttendanceCatalogService.php)

Tính lại kỳ cũ đọc cấu hình lịch hiện hành và các ca đang dùng tại lần chạy. Sửa hoặc xóa lịch có thể thay đổi ca, số ngày có lịch, công chuẩn và nhánh xử lý nghỉ/tăng ca của kỳ được tính lại. Chính sách chốt kỳ, quyền sửa hồi tố, dữ liệu trùng giờ và quy ước tuần từ C# là `NEEDS_BUSINESS_CONFIRMATION`. Fixture PHP chạy tuần ISO theo mặc định nguồn. [Phụ thuộc](../migration/attendance-dependencies.md) · [Checklist hồi quy](../testing/attendance-regression-plan.md)
