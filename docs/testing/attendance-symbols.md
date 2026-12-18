# Danh mục ký hiệu công theo hiệu lực

18/12/2026 · Nền 8f15013 · IMPLEMENTED / UAT_PENDING

## Thao tác

1. Mở **Chấm công → Cấu hình chấm công → Ký hiệu công**. Tra theo ngày hiệu lực, trạng thái hoặc mã. Tài khoản cần quyền xem danh mục.
2. Khi đổi diễn giải, mã hiển thị hoặc trọng số của một quy tắc đã có hiệu lực, chọn **Tạo phiên bản mới** từ dòng chưa hết hạn và chưa có ngày kết thúc. Cần cả quyền tạo và sửa. Nhập ngày bắt đầu trong tương lai sau ngày bắt đầu phiên bản gốc. Kiểm tra bốn số ngày tham chiếu và xác nhận.
3. Tải lại danh mục, đối chiếu ngày trước và đúng ngày chuyển phiên bản. Phiên bản cũ kết thúc vào ngày liền trước. Thao tác đóng và thêm nằm trong một transaction. Chỉ phiên bản tương lai được sửa hoặc xóa mềm. Khi có thông báo dữ liệu đã thay đổi, tải lại trước khi thao tác tiếp.

## Cách đọc báo cáo

Quy tắc giữ nguyên `rule_key` qua các phiên bản. ID nhận diện từng phiên bản. Ngày kết thúc tính cả ngày đó, NULL là chưa kết thúc. Cùng mã hiển thị hoặc cùng quy tắc không được trùng hiệu lực. Khai báo quy tắc mới chỉ thêm thông tin tra cứu cho đến khi có logic nhận diện được duyệt.

API GET `/reports/get-attendance-timesheet-legend` mặc định lấy ngày hiện tại. Tham số `period=YYYY-MM-DD_YYYY-MM-DD` trả mọi phiên bản giao kỳ. Báo cáo nạp danh mục một lần, chọn ID theo ngày và giữ tối đa sáu chữ số thập phân khi đối soát. Mã loại nghỉ riêng được bổ sung từ kết quả tìm kiếm. Xem [cách đọc bảng và XLSX](../business/attendance-timesheet-report.md).

## Bằng chứng

- MySQL local chỉ đọc tháng 12/2026 có 48 phiên bản, 48 quy tắc và 48 mã phân biệt. Đủ bốn mã quyền danh mục. Không suy ra quyền của từng tài khoản từ sự tồn tại của mã quyền.
- [Kiểm thử danh mục](../../tests/TestCase/Controller/AttendanceSymbolsTest.php) dùng SQLite độc lập cho phân quyền, chồng lấn, sửa đồng thời từ dữ liệu cũ, bảo vệ lịch sử và rollback khi tách phiên bản thất bại. [Đối chiếu 48 mã](../../tests/TestCase/Service/Report/AttendanceSymbolTest.php) kiểm tra giá trị khởi tạo.
- [Kiểm thử báo cáo](../../tests/TestCase/Controller/AttendanceTimesheetTest.php) kiểm tra chú giải, thay đổi phiên bản trong kỳ, độ chính xác sáu số lẻ, XLSX, từ chối xuất cũ và quyền truy cập. Chrome headless đã kiểm tra luồng tra cứu, chi tiết và chú giải với PHP server local và dữ liệu giả lập. Không thấy server tự dừng trong luồng này.
- Cần nghiệm thu HR và kiểm thử tranh chấp ghi thực sự bằng hai kết nối MySQL độc lập trước khi kết luận về tải đồng thời. Không áp dụng SQL lên môi trường khác trong đợt sửa báo cáo.
