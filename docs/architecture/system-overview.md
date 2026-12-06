# HRM V2 — Tổng quan hệ thống

Rà soát 2026-12-06 tại `2ffa674`. HRM V2 là ứng dụng web nhân sự nội bộ phát triển từ CakePHP Application Starter v1.0.0. Mục tiêu là chuyển chức năng V1 sang ứng dụng riêng, giữ dữ liệu và hành vi nghiệp vụ đã xác nhận. Người dùng dự kiến gồm quản trị hệ thống, chuyên viên nhân sự/hợp đồng, người phụ trách công và người vận hành được cấp quyền. Quyền thực tế theo môi trường còn cần nghiệm thu.

| Phân hệ | Phạm vi đã có trong source | Phần còn mở |
| --- | --- | --- |
| System Core | Dashboard, đăng nhập, quản trị Users, Roles, Permissions, session và quyền API. DemoCategories làm mẫu Starter theo điều kiện bật. | Grant thật, cách ly vhost/session và scope dữ liệu. |
| Nhân sự | Danh mục, cây tổ chức, Employees, các hồ sơ chuyên môn, ngân hàng, quyết định khen thưởng/kỷ luật. | WorkHistories là nguồn đọc/lookup. Quy trình tạo lịch sử, địa chỉ hai cấp và một số quy tắc vòng đời chờ xác nhận. |
| Hợp đồng | Contracts, phụ lục theo hợp đồng cha, Currencies và lookup ngạch/bậc. | Crosswalk tiền tệ lịch sử, trùng hiệu lực và ghi cạnh tranh. |
| Chấm công | Grade, ca, lịch, phép/OT, trực và nghỉ sau trực. Workday Analysis và CalculateAttendance ở hai bước riêng, có xem trước và fixture persistence. | Ingress SQL Server, scheduler, MySQL production, tính lại và một writer chờ xác minh/phê duyệt. |

[Kiến trúc](system-architecture.md) · [Phạm vi module và mức kiểm chứng](../migration/release-feature-matrix.md) · [Nghiệp vụ V2](../business/hrm-v2-business-map.md)

PHP CLI đã kiểm là 8.2.12, CakePHP lock 5.4.3, MySQL driver cho database dùng chung. UI dùng Pcoded, Bootstrap, jQuery, jqxWidgets, Axios, SweetAlert2 và PNotify. Phase 16.10 bàn giao tri thức sau technical UAT và review RC. RC/production còn BLOCKED. Phase 17 Payroll chờ yêu cầu của người dùng. Phase 18 nằm trong kế hoạch. [Trạng thái](../handover/project-status.md) · [Roadmap](../handover/development-roadmap.md)
