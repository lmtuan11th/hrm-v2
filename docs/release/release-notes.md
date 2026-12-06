# HRM V2 — Release Notes dự thảo

Phiên bản đề xuất **v1.0.0-rc.1**. Baseline code 53665ae trên main. Trạng thái **RELEASE_CANDIDATE_BLOCKED**. Version chờ duyệt, artifact phát hành chưa được tạo.

## Phạm vi ứng dụng

- Core CakePHP 5.4.3 gồm login và session, quyền theo role/user, Users, Roles, Permissions và JSON API dùng chung.
- Danh mục nhân sự, cây tổ chức, Employees, hồ sơ ngân hàng/giấy tờ/học vấn/chứng chỉ, khen thưởng và kỷ luật, tệp quyết định theo quyền.
- Hợp đồng và phụ lục theo parent ID, lookup WorkHistories/ngạch/bậc, danh mục tiền tệ và ID lịch sử theo khoản.
- Cấu hình loại công, nhóm công, ca và roster, phép/OT, quản lý trực và sau trực, xem Duty snapshots, Workdays và Attendances.
- Workday Analysis và CalculateAttendance có preview và persistence kiểm trên fixture, cùng guard ghi/replace mặc định tắt. Ingress SQL Server và ownership Scheduler còn BLOCKED.

## Thay đổi có bằng chứng

- Giữ kiến trúc reuse schema hrm với instance V2 riêng. SQLite in-memory dùng cho test. MySQL target, data quality, precision và cạnh tranh ghi vẫn cần xác minh.
- UI Pcoded, jqxWidgets và Common form, grid, cây đơn vị, Employee Lookup. SweetAlert2 chuẩn hóa 47 vị trí xác nhận, PNotify giữ thông báo. Các lỗi nhãn, XSS renderer và grid order đã có fixture.
- Permission precedence, CSRF, whitelist, JSON error và quản lý lỗi có regression. PHP 8.2.12 CLI qua platform checks. Advisory, webroot và scope PII cần kiểm ở đích.
- OPT-01 giảm median preview 15,81% ở 500 × 31 và 18,54% ở 1.000 × 31 trên SQLite fixture với field parity giữ nguyên. [Benchmark](../testing/performance-benchmark-report.md)
- Phase 16.9 qua 249/249 PHPUnit, 2.945 assertions, 13/13 HTTP render và 4/4 fixture Chrome. Golden Workday và Attendance 25/25 mỗi nhóm, pipeline 32/32 ISO. [Final regression](../testing/final-regression-report.md)

## Điều kiện còn lại

Chốt revision chứa các bộ icon local và chạy smoke từ checkout sạch. DBA duyệt test MySQL độc lập. Vận hành xác minh TLS, vhost, private storage và ownership từng job. Chủ nghiệp vụ xác nhận Manual và kỳ khóa, quy tắc xử lý history/currency và ký 38 mục manual hoặc ngoại lệ theo scope. Production write chưa được duyệt. Payroll Management **NOT_IMPLEMENTED — WAITING_FOR_BUSINESS_REQUIREMENTS**. Báo cáo/xuất chuyên biệt, rollout production và remediation chưa duyệt ở ngoài scope hiện tại. [Gate matrix](../migration/release-readiness-matrix.md) · [Release blockers](../migration/release-blocker-register.md)
