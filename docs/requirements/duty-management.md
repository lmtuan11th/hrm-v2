# Duty Management — Phân công trực

Hai màn hình ghi nghiệp vụ gồm Phân công trực và Đăng ký ra trực. Có ba màn hình cấu hình độc lập và một màn hình đối soát chỉ đọc. Lịch tháng của EmployeeDuties phục vụ xem và mở chi tiết từ ô đã có lịch. [Phạm vi và nguồn](../business/duty-management.md)

| Màn hình | Trách nhiệm |
| --- | --- |
| /employee-duties | Thêm/sửa trong Modal, tìm theo mã, Employee Lookup, trạng thái và khoảng DATE ngày trực. Xem từng phân công và thao tác workflow theo quyền. |
| /employee-duties/calendar | Xem ma trận tháng, mặc định tháng hiện tại, có thể lọc một nhân viên. Ô có lịch mở chi tiết. |
| /duty-types | Cấu hình bảy tổ hợp, lưu legacy_value và mask do server suy. |
| /duty-policies | Cấu hình phiên bản ngày hiệu lực, đơn vị chọn đơn, grade, cặp giờ và đề xuất ra trực. Bộ lọc đơn vị khớp đúng ID. |
| /duty-credit-rules | Cấu hình quy tắc công mục tiêu theo policy và hai enum. |
| /duty-daily-adjustments | Đọc snapshot công, lọc ngày/nhân viên. |

Lịch chỉ hợp lệ với nhân viên, loại, policy và ngày phù hợp. Ca đêm tùy chọn và chỉ hợp lệ khi loại có bit 4. Khi policy có scope, đọc WorkHistory và AttGrades theo ngày trực. Modal ghi field đã gửi, không cập nhật actor, trạng thái hoặc field hệ thống từ client. [Mapping](../migration/duty-field-mapping.md) · [Policy V1](../../../hrm/src/Policy/EmployeeDutiesTablePolicy.php)

Mỗi module dùng .view/.create/.edit/.delete theo tính năng V1. Phân công và ra trực có thêm bốn action POST submit/approve/reject/cancel đã kiểm quyền riêng. Đối soát chỉ dùng .view. [Quyền](../migration/permission-mapping.md)
