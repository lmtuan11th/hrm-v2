# An toàn tính lại bảng công

Khoá nghiệp vụ là Employee + tháng lịch ghi trong `attendance_month`; nhánh grade xây kỳ công/nghỉ/OT riêng. Khóa vật lý là `attendances.id`. V1 lưu bằng thay header, archive items cũ và tạo bộ mới. DutyDailyAdjustments lấy unique duty_rest_id và gắn attendance_id hiện hành. DDL PayrollTables chỉ cho thấy danh mục bảng lương, chưa chứng minh consumer dùng ID Attendance hoặc quy trình chốt công. [Mapping](../migration/attendance-result-field-mapping.md)

V2 dùng một transaction cho mỗi người ở cùng write connection. Kiểm Employee active sau khóa, đối chiếu Workdays trước khi ghi result, thay kết quả cũ chỉ khi gate cho phép và bộ bản ghi thỏa guard. Lỗi lưu giữa chừng giữ nguyên kỳ cũ của người đó. Các nhân viên đã commit không bị rollback lan rộng. Bản ghi đã lưu trữ nằm ngoài đợt archive active. Kiểm snapshot đang active trên đúng người và không di chuyển snapshot đang thuộc kỳ khác. [Thiết kế gốc](attendance-result-persistence.md) · [Writer](../../src/Service/AttendanceCalculationService.php#L343)

`created/modified`, actor, lại mã hoặc ghi chú chỉ là tín hiệu bảo vệ. Header chỉnh số công không nhất thiết thay các trường đó một cách phân biệt được. Không dùng timestamp hoặc username để kết luận bảng công chắc chắn được tính tự động. Hai gate default false vẫn bảo vệ ký duyệt môi trường và policy replace.

## Quyết định cần có trước khi bật

1. Chốt chủ dữ liệu và quy trình nhận diện kỳ đã sửa/chốt hoặc đã đưa vào Payroll. Đánh giá cờ provenance, lịch sử riêng, snapshot/version hoặc xác nhận ghi đè theo kỳ bên nghiệp vụ. Đây là đề xuất, không có schema hoặc workflow mới trong audit.
2. Thử trên MySQL test độc lập với kết quả V1/V2 thật đã ẩn danh, đường đọc/ghi và backup. Chốt ai được vận hành CLI, cấp quyền server, cơ chế đúng một writer, lock nhiều tiến trình và kiểm lỗi giữa ghi snapshot.
3. Chuẩn bị cách phục hồi từng người/kỳ và tham chiếu khi ID thay đổi. Kiểm Workday, Attendance và nguồn Payroll ở cutover. Giữ ghi production BLOCKED khi các điều kiện này còn mở. [Findings](../migration/phase-15-11-findings.md) · [Concurrency](attendance-concurrency.md)
