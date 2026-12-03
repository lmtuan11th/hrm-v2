# Phase 7 — Readiness cho Employee Documents

Employees đã có hồ sơ đọc/sửa, ID ổn định, quyền theo action, lookup và xóa mềm theo V1. Phase 7 có thể đặc tả và lập trình ngoại tuyến sau khi được duyệt. Runtime cần đối chiếu schema, quyền hữu hiệu và xác nhận datasource test truy cập độc lập. [Báo cáo Phase 6](phase-06-employee-review.md)

Kết quả Phase 6.10 cập nhật danh sách và profile để nghiệm thu. WorkHistories còn `NEEDS_BUSINESS_CONFIRMATION` với quy trình ghi, quyền và thời điểm. Vòng đời hồ sơ/tệp ở Phase 7 vẫn chờ duyệt riêng. [Báo cáo Phase 6.10](phase-06-10-employee-refinement-review.md) · [Quá trình công tác](../business/work-history-management.md)

| Hạng mục | Dependency cần chốt |
| --- | --- |
| EmployeeDocumentRequests | Dùng employee_id và document_request_id từ bảng nguồn, quyền theo hồ sơ. Chốt vòng đời nộp/duyệt và nội dung được trả qua API. |
| EmployeeQualifications | Dùng Employees và Graduations, giữ subject/academy/grade của hồ sơ. |
| EmployeeCertificates | Dùng Employees. Giữ chuyên môn, mã, nơi cấp, ngày hiệu lực và hành nghề theo V1. |
| EmployeeBankAccounts | Dùng hai khóa ngân hàng có lookup chỉ đọc. Chốt quyền field số tài khoản và audit. |
| Tệp và liên kết lịch sử | Xác minh vị trí lưu, MIME/kích thước, authorize từng tệp, vòng đời và ý nghĩa file_attached/file_attached1. Chốt xử lý với hồ sơ đã xóa mềm. |
| Phân quyền | So catalog và các vai trò hồ sơ. Xác định scope Employee, quyền đọc/tải tệp và quyền thay đổi metadata. |

Đây là mốc chuẩn bị từ Phase 6. Kết quả triển khai Phase 7 và các mục chờ nghiệm thu nằm ở báo cáo riêng. [Báo cáo Phase 7](phase-07-employee-documents-review.md) · [Ma trận phụ thuộc](module-dependencies.md#dependencies-phase-7-và-8)
