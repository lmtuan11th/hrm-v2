# Sổ phản hồi UAT

Sổ đang chờ phản hồi từ người nghiệm thu. [Findings kỹ thuật hiện có](uat-findings.md) là căn cứ kiểm chứng và vẫn giữ trạng thái riêng.

| Feedback ID | Module | UAT ID | Mô tả | Người dùng kỳ vọng | Quan sát thực tế | Bằng chứng đã bỏ PII | Loại | Ưu tiên | Ảnh hưởng nghiệp vụ | Hướng xử lý đề xuất | Trạng thái | Cần phê duyệt |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| | | | | | | | | | | | | |

Loại phản hồi gồm `DEFECT`, `BUSINESS_RULE_MISMATCH`, `UI_USABILITY_ISSUE`, `DATA_ISSUE`, `SECURITY_ISSUE`, `PERFORMANCE_ISSUE`, `DOCUMENTATION_GAP`, `CHANGE_REQUEST`, `FUTURE_ENHANCEMENT`, `NEEDS_BUSINESS_CONFIRMATION`.

1. Ghi bước đã chạy, người thử, thời gian, phiên bản và môi trường cách ly. Dùng ảnh minh họa hoặc dữ liệu tổng hợp đã bỏ định danh.
2. So hành vi với tiêu chí đã thống nhất. Chọn ưu tiên theo ảnh hưởng, khả năng tái hiện và workaround an toàn. Quy tắc chưa chốt thì đưa vào [sổ quyết định](../business/uat-pending-business-decisions.md).
3. Với lỗi xác minh, ghi root cause, nguồn, targeted regression và kết quả kiểm lại. Với thay đổi yêu cầu hoặc cải tiến, chủ nghiệp vụ phê duyệt phạm vi trước khi triển khai. [Tiêu chí và severity](uat-acceptance-criteria.md)
