# HRM V2 — Production security checklist

Kiểm trên vhost/môi trường đã phê duyệt. Không thay cấu hình production trong audit.

| Hạng mục | Điều kiện kiểm | Trạng thái 16.5 |
| --- | --- | --- |
| Webroot | DocumentRoot hoặc Alias chính xác tới V2/webroot. config/.env, config, data, logs, tmp, tests, docs, backups và .git ở ngoài cây public. Xác nhận Apache rewrite và directory listing trên bản cấu hình thực triển khai | NEEDS_APPROVAL / NOT_TESTED |
| HTTPS/cookie/session | Secure khi TLS, HttpOnly, SameSite, path/domain và session key riêng V1/V2. Timeout, renew login/logout và session sau reset password được kiểm theo policy đã duyệt | NEEDS_APPROVAL |
| Debug | debug=false, DebugKit không load, PHP display_errors tắt. Không ghi params chứa password, SQL nhạy cảm hoặc cookies | NOT_TESTED web runtime |
| Secrets | Config cục bộ không tracked, giữ salt và DB credential ở môi trường được kiểm soát. Kiểm shell provisioning không hiển thị password và chính sách CLI thống nhất | PARTIALLY_VERIFIED |
| Grants và datasource | Alias test độc lập đã xác nhận, quyền tối thiểu cho application DB và read-only audit role. Kiểm role matrix và row/field scope. Không cấp quyền bằng patch chưa duyệt | BLOCKED |
| Root storage | Storage hồ sơ ngoài docroot với ACL file/quyền download phù hợp. Không dùng bản dump hoặc tệp employee thật để kiểm | NOT_TESTED runtime |
| Dependency | Advisory report đầy đủ theo lockfile và asset versions, phê duyệt remediation trước release. Không tự update packages | NEEDS_APPROVAL |
| Scheduler và commands | Phân quyền OS, secret runtime, trạng thái một writer và cửa sổ đã duyệt. Giữ cờ ghi/replace off cho tới nghiệm thu. Source identity/cursor và grants SQL Server cần xác minh | BLOCKED |
| Login abuse | Chốt rate limiting, monitoring và escalation theo thực tế deployment. Không log mật khẩu, token hoặc toàn bộ request body | NEEDS_APPROVAL |

[Security review](../migration/phase-16-05-permission-security-review.md) · [Findings](../testing/security-audit-findings.md).
