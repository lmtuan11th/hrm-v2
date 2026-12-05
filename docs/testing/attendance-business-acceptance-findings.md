# Phase 16.6 — Attendance business acceptance findings

0 P0 trong phạm vi kiểm thử. Không tìm ra MIGRATION_BUG mới đã chứng minh trên hai checkout. Hai sai lệch DATE/TIME locale có root cause đã ghi Phase 15.11. Các mục P1 dưới đây chặn production writes hoặc ingress test, không làm thay đổi kết luận 32/32 ca ISO đã chạy.

| ID | Mức | Phân loại/trạng thái | Bằng chứng và tác động | Quyết định |
| --- | --- | --- | --- | --- |
| P16-02 | P1 | NOT_TESTED · BLOCKED | Ingress thật, keys/cursor, thiết bị/scheduler chưa xác minh. Rerun log muộn trong AT-20 synthetic giữ nguyên kết quả trước phân tích lại. | Nguồn an toàn và replay test có kiểm soát, AB-07 |
| P16-03 | P1 | NEEDS_BUSINESS_CONFIRMATION | AT-20 archive id cũ và sinh id mới, AT-11 Duty snapshot giữ key nguồn và remap link. V2 guards default block. Không có provenance chắc chắn cho Manual/kỳ chốt. | AB-01 |
| P16-04 / P16-05 | P1 | BLOCKED · NEEDS_APPROVAL | SQLite và service test thấy rollback từng người/ngoài scope. MariaDB/MySQL, double writers và schema target chưa phê duyệt. | AB-07 |
| P16-08 | P2 | DATATYPE_DIFFERENCE · PARTIALLY_VERIFIED | Date locale AT-11 và Time locale AT-12 giữ sai lệch baseline V1. E2E ISO khớp. Rounding/DECIMAL MySQL chưa thử. | AB-06 |
| P16-26 | P2 | CONFIGURATION_DIFFERENCE · NEEDS_APPROVAL | Probe app CLI UTC, fixture Asia/Ho_Chi_Minh. Không dùng fixture để kết luận web/scheduler runtime ở biên kỳ. | AB-06 |
| P16-07 | P2 | LEGACY_BEHAVIOR · NEEDS_BUSINESS_CONFIRMATION | Slot OT âm vẫn giữ hành vi thấy trong Phase 15.11/unit test. AT-27 các slot dương và Pending khớp. | AB-04 |
| P16-09 / P16-11 | P2 | HISTORICAL_CONTEXT_DIFFERENCE risk | AT-26 và AT-29 cho thấy context lifecycle chọn đúng fixture. C# resolver ngoài phạm vi, effective tie và backfill chưa chốt. | AB-02 |
| P16-14 / P16-39 | P2 | LEGACY_BEHAVIOR · NEEDS_BUSINESS_CONFIRMATION | AT-29 có log và phép Full qua tháng, hai kỳ 0 công hưởng. AT-30 ngày lễ 0 công hưởng và OT 0,50 giờ. Hai PHP khớp, cần xác nhận chính sách ngày nghỉ/đơn giao nhau. | AB-05 |
| P16-38 | P2 | LEGACY_BEHAVIOR · NEEDS_BUSINESS_CONFIRMATION | AT-32 status Inactive và is_deleted=0, còn thời gian làm việc, cả hai tính 1 công. AT-31 archived bị loại dù có log. | AB-03 |
| P16-19 / P16-12 | P2 | BLOCKED_FOR_PRODUCTION_USE | Khớp chấm công synthetic không xác minh nguồn lương, currency, thời gian hiệu lực hợp đồng hoặc chính sách payroll. | AB-08 |

TEST_FIXTURE_ERROR đã xử lý trong quá trình thêm trace. Snapshot query cần select rõ. Cờ is_deleted trong seed tổng hợp SQLite phải dùng số 0/1 để cả hai V1/V2 thấy cùng scope. Không đổi source nghiệp vụ hoặc expected baseline · rerun xác nhận JSON gốc giữ nguyên. [Parity](attendance-end-to-end-parity-report.md) · [Sổ quyết định](../business/attendance-business-decision-register.md).
