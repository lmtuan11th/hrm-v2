# Điều kiện bàn giao Phase 16 — Full Regression Testing

Phase 16 và Phase 17 chờ chỉ định riêng. Điều kiện dưới đây áp dụng trước nghiệm thu trọn luồng. Test tổng hợp và triển khai code được theo dõi riêng với vận hành.

| Đầu vào | Trạng thái và điều kiện |
| --- | --- |
| Nhân sự, tổ chức, hợp đồng và cấu hình chấm công | Dùng các module đã có; hồi quy ngoại tuyến từ PHPUnit và browser. Kiểm dữ liệu lịch sử, enum, quyền và lịch ở môi trường xác nhận. |
| Workday và raw logs | 25 ca Workday PHP V1/V2 tổng hợp khớp trước khi chuyển Attendance, 23 ca resolver. Ingress SQL Server và scheduler vẫn BLOCKED vì thiếu implementation identifier/cursor và task. |
| Attendance runner và CLI | READY_FOR_MANUAL_ACCEPTANCE. Đối chiếu 25 ca ISO trên PHP V1/V2, gồm rows trước/sau lưu và nhánh Duty. CLI preview, scope, exit code và gate đã kiểm ngoại tuyến. |
| Kết quả tháng, detail, lịch sử và số tiền lương | Bảng công là dữ liệu đầu vào tiềm năng, chưa tìm thấy consumer Payroll viết hoặc chốt theo ID. Chưa có provenance Manual, đánh giá trước replace. |
| MySQL | Kiểm writable isolated `hrm_v2_test` hoặc DB được xác nhận, đối chứng precision/DDL, quyền, concurrency và rollback. Config hiện hành chưa xác nhận đích đó. |
| Chuyển writer | Chốt ai ghi Workday, ai ghi Attendance và snapshot. Đối soát lại actor/role, chế độ replace các kỳ đã có dữ liệu và phương án backup/rollback. |
| Cấu hình khó | Cần fixture đã ẩn danh theo grade/ca thật, tie cùng ngày và các biểu thức nằm ngoài parser PHP V1. Week/RedExpress C# vẫn chưa có nguồn đầy đủ. |

Chỉ đánh dấu READY_FOR_PHASE_16 sau khi các rủi ro ảnh hưởng đến tính đúng đắn và bảo toàn kết quả đã được giải quyết hoặc có phê duyệt phạm vi hồi quy phù hợp. [Checkpoint 15](phase-15-checkpoints.md) · [Review Phase 15](phase-15-attendance-calculation-review.md) · [Kiểm concurrency](../testing/attendance-calculation-concurrency-report.md)

## Sau Phase 15.11

READY_FOR_MANUAL_ACCEPTANCE với audit ngoại tuyến. Chưa READY_FOR_PHASE_16 cho phạm vi đầy đủ gồm SQL Server upstream, MySQL/scale/khóa và regression kết hợp các writer. Guard Employee archive đã sửa và qua hai ca hồi quy. Cần quyết định chính sách Manual/replace và chốt cách xử lý bản OT Approved có slot âm nếu phát hiện trong dữ liệu lịch sử. Ghi production BLOCKED riêng do data integrity và chưa có môi trường kiểm. [Review audit](phase-15-11-deep-algorithm-review.md) · [Findings](phase-15-11-findings.md)

## Phase 16.1 — Kiểm kê theo source ngày 2026-12-05

READY_FOR_PHASE_16_2 với backend regression offline, khi được chỉ định. Ghi runtime và nghiệm thu toàn tuyến vẫn BLOCKED. Commit b8b8d43 đổi fallback attendanceWriteEnabled khi thiếu cấu hình thành true, trong khi gate replace vẫn false. Đây là P16-01 và thay nhận định fallback mặc định trước đó. Probe chỉ nạp config, mặc định hrm non-loopback, test alias chưa trỏ hrm_v2_test. SQL Server ingress, provenance Manual và closed period, input staleness, InnoDB/precision và role runtime tiếp tục mở. [Inventory](phase-16-01-system-inventory-review.md) · [Readiness offline](phase-16-02-readiness-review.md) · [Backlog](technical-backlog.md)
