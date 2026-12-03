# Hồ sơ giấy tờ và chuyên môn nhân viên

V1 có bốn điểm quản lý riêng. V2 dùng modal để quản lý các bản ghi chi tiết trong từng màn hình có quyền độc lập. Employees vẫn là thông tin hồ sơ hiện hành.

| Nghiệp vụ | Bằng chứng và cách thể hiện |
| --- | --- |
| Trình độ chuyên môn | Theo nhân viên, chỉ định trình độ tốt nghiệp tùy chọn, chuyên ngành, cơ sở đào tạo, xếp loại và năm. Sửa hồ sơ chuyên môn giữ các field học vấn trong Employees. [V1 validateReferences](../../../hrm/src/Service/EmployeeQualificationService.php#L126) |
| Chứng chỉ | Mã, chuyên môn, nơi cấp, ngày cấp và hết hạn, cờ hành nghề, ghi chú. Cấp và hết hạn có giờ và nullable. Khi cả hai ngày tồn tại, hết hạn bằng hoặc sau ngày cấp. [V1 validateReferences](../../../hrm/src/Service/EmployeeCertificateService.php#L128) |
| Tài khoản | Hai nhóm tài khoản trong một hồ sơ, có cờ chuyển khoản và tiền mặt độc lập. Các khóa ngân hàng trỏ Banks, còn chi nhánh và số tài khoản là văn bản. V2 giữ hai nhóm và mask số trên grid. Quy tắc chọn tài khoản trả lương chờ đặc tả Payroll. [V1 validateReferences](../../../hrm/src/Service/EmployeeBankAccountService.php#L154) · [V1 maskAccountNumber](../../../hrm/src/Controller/EmployeeBankAccountsController.php#L414) |
| Yêu cầu giấy tờ | Theo dõi tình trạng nộp của một loại giấy tờ gắn với Employee. `is_submit` là cờ, mặc định 0 khi tạo và nhận 0/1 khi đổi. Lọc chưa nộp bao gồm NULL. Loại giấy tờ xác minh qua DocumentRequests. [V1 validateReferences](../../../hrm/src/Service/EmployeeDocumentRequestService.php#L49) · [V1 saveRecord](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php#L308) |

Các bản ghi hiệu lực có `is_deleted=0/NULL`. Đọc cho phép join nhãn lịch sử từ liên kết đã lưu. Khi ghi, nguồn V1 kiểm Employee và danh mục hiện hữu còn hiệu lực, kể cả khi giá trị liên kết đến từ hồ sơ trước khi patch. Ngày nghỉ việc trên Employee không thay thế cờ xóa trong kiểm tra này. V2 ghi riêng hàng hồ sơ và audit actor dạng chuỗi.

Các Controller/Table/Service và DDL Phase 7 xác minh được dữ liệu metadata. Chưa thấy nơi lưu tệp, quy trình upload hoặc quyền download của bốn module. Các field tệp trong Employees thuộc phạm vi hồ sơ khác và cần quyết định riêng. [Báo cáo Phase 7](../migration/phase-07-employee-documents-review.md)
