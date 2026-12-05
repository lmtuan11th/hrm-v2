# HRM V2 — Tiêu chuẩn bảo mật ứng dụng

- Dùng AuthenticationService, ActiveSessionAuthenticator và AuthorizationService hiện hành. Với action nghiệp vụ, kiểm allowMethod và authorize resource trước truy cập/lưu. Chỉ dùng guest exception cho login theo cấu hình. Preserve existing role và override precedence. [Kiến trúc](../migration/security-architecture-inventory.md).
- UI dùng policy capabilities để hiện nút/menu. API kiểm permission riêng với UI. Record theo parent context phải lookup cả parent và child key. Scope theo đơn vị/nhân viên cần nghiệp vụ được duyệt. [Ma trận](../migration/permission-coverage-matrix.md).
- Bind values trong ORM; whitelist các table, field và sort. Kiểm scalar/ID và giá trị 0 trước query. Allowlist field ghi và projection read. Giữ audit fields và lifecycle controls từ server.
- PHP/JS output escape theo context. Notification dùng text, grid dùng textCell, SweetAlert2 dùng text. FormHelper/Cake CSRF và AJAX token giữ nguyên. Không nhận file path từ payload như quyền download.
- Chỉ lưu tài liệu upload ngoài mọi docroot. Xác minh extension, MIME, size và path containment. Download qua guard, withFile attachment, nosniff và no-store cho dữ liệu nhạy cảm.
- Giữ API JSON errors, không dùng raw exception details ở response, terminal hoặc log chứa secrets. Chỉ dùng synthetic data trong fixtures. Log truy cập production cần người duyệt và phạm vi retention.
- CLI và scheduler thuộc OS privilege boundary. Cờ ghi và replace Attendance mặc định false, actor/scoping theo command hiện có. Không gán profile quyền web cho CLI. [Checklist triển khai](../setup/production-security-checklist.md).
