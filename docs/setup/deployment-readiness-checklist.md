# HRM V2 — Checklist sẵn sàng triển khai

Kế hoạch Phase 16.9. Mỗi chủ sở hữu ghi phiên bản, môi trường, ngày, kết quả, liên kết bằng chứng và người duyệt. Production hiện BLOCKED. [Release gates](../migration/release-readiness-matrix.md)

| Hạng mục | Kiểm tra trước cửa sổ thay đổi | Người xác nhận | Trạng thái |
| --- | --- | --- | --- |
| Đích | Chốt OS, web server, topology, proxy/TLS, DocumentRoot, đường dẫn artifact và separation V1/V2. | Vận hành | NEEDS_ENVIRONMENT_CONFIRMATION |
| Phiên bản | Dùng revision sạch đã duyệt, build từ lock, manifest/hash, kiểm đủ ba bộ icon và 12 font references. Kiểm package sạch từ Git. | Release owner | BLOCKED |
| PHP | Lock hiện cần PHP 8.2+ 64-bit, CakePHP 5.4.3. So CLI và web SAPI, extension lock và PDO MySQL; SQLite cho suite test, SQL Server driver/ODBC chỉ khi integration đã duyệt. | Vận hành | CLI VERIFIED, web NOT_VERIFIED |
| App config | Inject secrets/URL, salt thật từ kho được duyệt, debug=false, cấu hình cache, logs, session, CSRF cookie, locale và timezone theo host. Kiểm web/CLI/scheduler ở biên ngày. | Vận hành và bảo mật | NEEDS_APPROVAL |
| Vhost và storage | Chỉ public webroot, rewrite, TLS, không list thư mục, thư mục cache/log/session writable theo ACL, lưu tệp hồ sơ ngoài webroot. Kiểm deny trên đường dẫn nội bộ tại đích đã duyệt. | Vận hành và bảo mật | BLOCKED |
| Data | Xác minh default/test driver, host/port, DSN và database trước kết nối. Snapshot metadata, sql_mode, timezone, engine, collation và grants. Tách rõ test và hrm. | DBA | BLOCKED |
| SQL proposals | Chạy audit đã khoanh phạm vi theo DBA. Remediation, patch quyền và IDX-01 cần ticket, backup, mức ảnh hưởng và phương án đảo ngược riêng. | DBA và nghiệp vụ | NEEDS_APPROVAL |
| Ownership | Xác nhận chủ từng tác vụ V1/V2, scheduler task, checkpoint, quy tắc một writer. Giữ V2 job disabled trong phạm vi đề xuất ban đầu. | Vận hành tích hợp và DBA | BLOCKED |
| Phân quyền | Ký matrix role/record/field, test 401/403 và trực tiếp API, PII/storage, cookie, timeout. Đối chiếu advisory theo lock và asset. | HR, bảo mật | BLOCKED |
| Nghiệm thu | Test theo persona trên môi trường độc lập, ghi kết quả manual UAT và sign-off cho phạm vi được phép. | Chủ nghiệp vụ | PENDING_USER_ACCEPTANCE |
| Năng lực vận hành | Ký SLO, error/lock budget, log rotation, health check, alert, on-call và escalation. | Vận hành | NOT_VERIFIED |
| Phục hồi | Kiểm checksum, thử restore backup vào môi trường độc lập, đối soát manifest/schema/cursor. Ký go/no-go và tiêu chí rollback. | DBA và release owner | NEEDS_APPROVAL |

[Tài liệu cài đặt](installation.md) · [DB setup](database-setup.md) · [Security](production-security-checklist.md) · [Performance](production-performance-checklist.md) · [Deployment plan](production-deployment-plan.md) · [Backup/rollback](backup-rollback-plan.md)
