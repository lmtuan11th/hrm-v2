# Backlog kỹ thuật HRM V2

| Nguồn | Mức ảnh hưởng | Hạng mục | Mốc xem lại | Trạng thái |
| --- | --- | --- | --- | --- |
| Phase 6.10 | Nghiệm thu | Đi lại Employees trên browser/role thật, thiết bị và độ rộng màn hình tuần hoàn. So sánh lookup, null ngày và thao tác hồ sơ trên datasource test độc lập. | Phase 16, hoặc sớm hơn nếu phát sinh feedback chặn sử dụng | NOT_TESTED trên runtime |
| Phase 6.10 | Giao diện | Review chữ hiển thị khi chọn các danh mục Employees. jqxDropDownList dùng chữ ký `selectionRenderer(element, index, label, value)`. Các module Phase 7 đã dùng chữ ký này. | Phase 16 | OPEN |
| Phase 6.10 | Tích hợp | Địa chỉ hai cấp cần schema và mapping đã xác nhận. | Phase 16, hoặc sớm hơn nếu có schema và môi trường | BLOCKED |
| Phase 6.10 | Toàn vẹn dữ liệu | Nguồn ghi WorkHistories, thời điểm hiệu lực, quyền và quy tắc kỳ đã chốt. | Trước khi có writer liên quan, đánh giá lại trong Phase 8 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 7 | Nghiệm thu | Kiểm bốn màn hình trên runtime, các role thực, dữ liệu nhiều trang và cơ chế khóa đồng thời MySQL/MariaDB trên DB test độc lập. | Phase 16 và đợt nghiệm thu Phase 7 | NOT_TESTED trên runtime |
| Phase 7 | Bảo mật | Xác minh vai trò được cấp quyền xem chi tiết ngân hàng và review scope theo Employee nếu chính sách triển khai yêu cầu. | Trước khi cấp quyền trên môi trường dùng chung | OPEN |
| Phase 7 | Bảo mật và nghiệp vụ | Xác minh storage và quyền tài liệu, luồng upload/file V1, xử lý xóa file và dữ liệu lịch sử trước khi mở attachment. | Khi đặc tả nghiệp vụ file được duyệt | NEEDS_BUSINESS_CONFIRMATION |
| Phase 7 | Nghiệp vụ | Cảnh báo hết hạn chứng chỉ và quy tắc tài khoản nhận lương. | Khi có yêu cầu nghiệp vụ, Payroll theo kế hoạch | FUTURE_MODULE |
