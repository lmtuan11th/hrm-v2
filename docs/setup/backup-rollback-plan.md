# HRM V2 — Kế hoạch backup và rollback

Trạng thái NOT_EXECUTED. Vận hành và DBA ký phạm vi backup, RPO/RTO, thời hạn lưu, nơi lưu mã hóa, quyền giải mã, quy trình kiểm và người thực hiện trong change riêng.

## Backup và thử phục hồi

- Application. Ghi revision/hash của bản chạy và RC, lockfile, dependencies, asset local, deployment path, quyền file, config/rewrites, trạng thái PHP/web và instance. Lưu secret trong kho được cấp quyền theo quy trình duyệt.
- Database chung. Sao lưu nhất quán theo engine của hrm và cửa sổ tải đã duyệt. Định danh mốc giao dịch, timezone, schema, các bảng liên quan, bảng quyền theo phạm vi, file ngoài DB và checkpoint tích hợp. Chốt binlog/PITR nếu môi trường hỗ trợ. Bảo vệ dữ liệu và ACL backup như nguồn.
- Verification. Kiểm kết quả job, checksum và tính đầy đủ của manifest. Diễn tập restore vào đích độc lập được phê duyệt, đo thời gian, kiểm metadata/count và khóa logic, lấy mẫu không lộ PII, kiểm header/items/Duty snapshot, cursor và quyền đọc. Ghi owner và điều kiện chấp nhận.

## Điều kiện kích hoạt

Vận hành ghi mốc và dừng mở rộng triển khai khi app lỗi startup/DB, login hoặc API trọng yếu hỏng, lỗi/tải vượt budget đã duyệt, integrity/parity lệch, phát hiện security issue hoặc xung đột writer. Release owner, DBA và chủ nghiệp vụ xác nhận mức ảnh hưởng. Khóa đường ghi V2 theo phạm vi và giữ log/cursor sau sự cố để đối soát.

| Phạm vi | Xử lý có phê duyệt | Xác minh |
| --- | --- | --- |
| Application | Đưa traffic về artifact/hash và đường dẫn đã kiểm, hoàn nguyên config tương thích theo revision. | Startup, login, menu, read-only smoke và lỗi/latency về budget. |
| Configuration | Khôi phục vhost, secret references, session/cache, timezone, quyền storage và guard theo bản hiệu lực trước. | TLS, cookie, quyền, ACL, logs và V1/V2 cách ly. |
| Integration | Cô lập writer V2 trong change được duyệt. So checkpoint nguồn/đích, batch đã commit, log đến muộn và idempotency trước khi giao lại writer. | Không mất hoặc replay trùng raw log. Chỉ phục hồi job đã được owner duyệt. |
| Database | Xác định các giao dịch đã commit bởi V1/V2, record ID/refs và tác động theo kỳ. Dùng bản restore độc lập để phân tích reconciliation theo record. | DBA và nghiệp vụ ký kết quả đối soát, nguồn, giá trị giữ lại và phục hồi liên kết. |

Restore toàn bộ hrm có thể làm mất giao dịch V1 hợp lệ sau mốc backup và chỉ được xét qua quy trình DBA với kế hoạch bảo toàn giao dịch sau mốc. Tính lại cần giữ provenance Manual, kỳ khóa, ID và liên kết snapshot theo quyết định nghiệp vụ. [Deployment plan](production-deployment-plan.md) · [Shared database](../business/shared-database-compatibility.md) · [An toàn tính lại](../business/attendance-recalculation-safety.md)
