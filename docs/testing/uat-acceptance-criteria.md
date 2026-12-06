# Tiêu chí nghiệm thu Phase 16.8

| Trạng thái | Điều kiện | Hiện trạng |
| --- | --- | --- |
| TECHNICAL_UAT_COMPLETE | Các ca thực hiện được an toàn có kết quả truy vết, regression không lỗi, các ca chưa thực hiện có lý do và chủ sở hữu | Đạt phạm vi fixture, static và browser cục bộ |
| READY_FOR_MANUAL_UAT | Có phiên bản, danh sách persona/quyền, bộ ca, dữ liệu đề xuất, checklist, register và mẫu ký | Bộ tài liệu sẵn sàng. Thực thi ca có ghi chờ môi trường độc lập được duyệt |
| PENDING_USER_ACCEPTANCE | Chưa có xác nhận người dùng theo phạm vi xác định | 38 mục checklist chưa có kết quả người dùng |
| USER_ACCEPTED | Người có thẩm quyền ký theo phiên bản, môi trường, phạm vi, vai trò và ngoại lệ đã ghi | Chưa có ký xác nhận |
| BLOCKED | Thiếu điều kiện khiến ca không thể thử an toàn hoặc có lỗi trọng yếu chưa có xử lý phù hợp | MySQL, ingress SQL Server, ghi công thật và triển khai production |
| READY_FOR_PHASE_16_9 | Phạm vi kỹ thuật an toàn hoàn tất, bộ nghiệm thu và blockers sẵn cho bước lập Release Candidate | Đạt để chuẩn bị sau khi người dùng chỉ định |

## Quyết định theo ca

- **PASS** khi thao tác đã chạy và kết quả đúng kỳ vọng trong phạm vi evidence đã ghi. **FAIL** khi thực thi và quan sát sai so với quy tắc đã được thống nhất.
- **PARTIALLY_VERIFIED** khi có bằng chứng cho một phần hành trình. **NOT_TESTED** khi ca chưa chạy. **NOT_APPLICABLE** khi không có chức năng trong phạm vi.
- **NEEDS_APPROVAL** khi cần duyệt môi trường, thay đổi kỹ thuật hoặc schema. **NEEDS_BUSINESS_CONFIRMATION** khi chủ nghiệp vụ chưa chốt rule.
- Người dùng điền checklist và gắn bằng chứng theo con người, môi trường, phạm vi. Người có thẩm quyền quyết định ngoại lệ. PHPUnit, parity và browser fixture là bằng chứng kỹ thuật.

## Mức ảnh hưởng

| Mức | Điều kiện |
| --- | --- |
| P0 | Mất dữ liệu, ghi ngoài phạm vi, bypass nghiêm trọng, sai công diện rộng hoặc không vận hành được. Dừng luồng bị ảnh hưởng. |
| P1 | Luồng trọng yếu bị chặn, sai bối cảnh lịch sử/kết quả nghiệp vụ hoặc không lưu được dữ liệu hợp lệ. Cần xử lý hoặc quyết định trước release phạm vi liên quan. |
| P2 | Validation/notification/UX ảnh hưởng thao tác, có workaround hoặc còn thiếu kiểm thử quan trọng. |
| P3 | Lỗ hổng tài liệu, khó dùng nhỏ hoặc cải tiến tùy chọn. |

[Checklist](manual-uat-checklist.md) · [Ma trận](uat-business-workflow-matrix.md) · [Mẫu ký](uat-sign-off-template.md)
