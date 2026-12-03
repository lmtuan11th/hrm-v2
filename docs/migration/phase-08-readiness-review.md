# Readiness Phase 8 — Contract Management

Tài liệu ghi các điều kiện trước khi triển khai Phase 8. Kết quả triển khai và các mục chờ nghiệm thu được cập nhật trong báo cáo Phase 8. [Báo cáo Phase 8](phase-08-contract-management-review.md) · [Báo cáo Phase 7.7](phase-07-07-rewards-disciplines-review.md)

| Hạng mục | Điều kiện khi bắt đầu |
| --- | --- |
| Employees và lookup | Đối chiếu scope Employee của thủ tục hợp đồng, quyền xem danh mục và record lịch sử. Lookup authorize sáu module Phase 7/7.7 theo ngữ cảnh. |
| Contracts/AppendixContracts | Đọc DDL/source V1, xác nhận vòng đời, thông tin hiệu lực, điều kiện xóa, quyền và quan hệ tới hợp đồng gốc. |
| WorkHistories | Đối chiếu quan hệ `employee_id/work_history_id` và trạng thái hiệu lực. Vòng đời ghi và điều chuyển còn `NEEDS_BUSINESS_CONFIRMATION`. V1 có điểm lookup phụ thuộc Employee cần kiểm lại. [Nghiệp vụ](../business/work-history-management.md) |
| Danh mục và dữ liệu | Chốt các lookup loại hợp đồng, phụ lục, lương, tiền tệ, văn bản và bảo mật field. Runtime `hrm`, quyền catalog và ghi MariaDB chờ môi trường đã duyệt. |
| Tệp | Phase 7.7 có mẫu kho tệp riêng tư cho quyết định. Xác nhận storage, quyền và vòng đời của tài liệu hợp đồng theo source V1 trước khi dùng mẫu đó. |

[Báo cáo Phase 7](phase-07-employee-documents-review.md) · [Dependencies Phase 7 và 8](module-dependencies.md#dependencies-phase-7-và-8)
