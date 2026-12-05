# Phase 16.3 — Readiness review

**READY_FOR_PHASE_16_3** với backend offline 238/238 tests và 2.874 assertions. Golden PHP V1/V2 Workday 25/25 và Attendance 25/25 ISO. Browser regression trạng thái **NOT_TESTED**. [Backend regression](phase-16-02-backend-regression-review.md)

## Phạm vi được bàn giao

- Chạy browser test app với HTTP profile tách biệt, seed tổng hợp, session/port riêng và actor test. Xác minh route, middleware và datasource hiệu lực ngay trước ca có ghi. Nếu chưa có profile browser cô lập, bắt đầu các ca UI mock/read-only thuộc phạm vi được duyệt và ghi rõ giới hạn.
- Kiểm theo [màn hình và UI checklist](../testing/ui-regression-checklist.md). Ưu tiên role filter "0", date/time 00:00, tree modal, preserve historical options, stable grid và nút Attendance khi có hoặc không có quyền.
- Khi key HRM.attendanceWriteEnabled vắng hoặc false, chỉ nghiệm thu preview và phản hồi chặn thao tác ghi. Kiểm explicit true trên fixture khi scope UI test cho phép. Không dùng profile ứng dụng runtime để lưu.
- Hiệu lực code và dữ liệu runtime chưa nghiệm thu. MySQL/MariaDB độc lập, SQL Server, Scheduler, quyền thật, trên 1 writer và mở ghi production vẫn BLOCKED. Phase 16.4–16.9 theo các gate riêng. Phase 17 Payroll chờ yêu cầu nghiệp vụ.

## Chuẩn bị datasource test riêng khi được phê duyệt

1. Dùng môi trường được tách khỏi host/credentials của hrm. Chủ môi trường xác nhận MySQL/MariaDB, host, port, database hrm_v2_test hoặc tên riêng đã duyệt, timezone, collation, schema và quyền tối thiểu.
2. Cấu hình alias riêng trong bootstrap integration hoặc profile browser test, kiểm alias và DB hiệu lực ngay trước test. Bắt buộc fail khi target thiếu, sai tên, trỏ sang hrm hoặc trùng endpoint runtime. Bootstrap PHPUnit offline hiện không đọc .env hay app_local.
3. Người vận hành phê duyệt schema và nạp dữ liệu synthetic qua quy trình riêng. Phase 16.2 không tạo database, import, migration hay áp dụng patch. Tài khoản test chỉ có quyền trên database test. Kết quả phiên chỉ lưu dạng đã bỏ bí mật.

[Release gates](../testing/system-acceptance-criteria.md) · [Findings](../testing/backend-regression-findings.md)
