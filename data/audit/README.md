# Phase 16.4 — SQL audit chỉ đọc

Thư mục `data/audit` nằm cạnh các SQL Phase 9. Chọn từng câu SQL trên tài khoản chỉ đọc và endpoint được duyệt. Tất cả các câu dữ liệu là **NEEDS_CONTROLLED_EXECUTION**. Trước khi chạy, xác nhận host local, port, database hiệu lực, engine/version, grants, schema và phạm vi bản sao. DI-A01 kiểm cấu hình session. Đối chiếu indexes trước những phép GROUP BY/join trên bảng lớn. Đưa truy vấn giới hạn theo tháng hoặc PK lên snapshot đã duyệt trước.

| File | Audit | Bằng chứng |
| --- | --- | --- |
| [01-schema.sql](01-schema.sql) | DI-A01–A05, 6 SELECT metadata | MySQL metadata, static verified |
| [02-references.sql](02-references.sql) | 52 checks mới cho quan hệ logic | Các cạnh còn lại liên kết tới [Phase 9](../phase_09_integrity.sql) và [currency](../phase_09_currency_integrity.sql) trong [relationship inventory](../../docs/migration/database-relationship-inventory.md) |
| [03-business-keys.sql](03-business-keys.sql) | 58 phép kiểm key và ứng viên trùng | [Định nghĩa scope và cách diễn giải](../../docs/testing/database-duplicate-orphan-report.md) |
| [04-data-quality.sql](04-data-quality.sql) | 90 SELECT tính count về hierarchy, lịch sử, cấu hình, kết quả, flags | Có CTE sâu tối đa 32 hop, và window/id bound cần chỉnh theo phạm vi |

Các khoảng thời gian 2000-01-01 tới 2000-02-01 và dải PK trong file là mẫu. Thay cả hai mốc bằng khoảng đã duyệt, kể cả điều kiện trong subquery liên quan. Không dùng kết quả mẫu để kết luận toàn kỳ. Count chỉ lấy mẫu tổng hợp. Candidate duplicate và parent archive cần đối chiếu business key và lịch sử. Không kết luận vi phạm từ NULL/0. Currencies chỉ chạy sau khi kiểm có DDL tương thích. Actor Duty legacy cần xác minh nguồn nếu có count bất thường.

Kiểm offline 206 câu mới qua tách statement và giới hạn read-only. 200 SELECT dữ liệu mới và 6 statement Phase 9 được thực thi trên SQLite tổng hợp với 11 kiểm tra kết quả · EXTRACT YEAR_MONTH của SQL Phase 9 được mô phỏng trong harness. Sáu SELECT metadata MySQL đã kiểm tĩnh. [Báo cáo kiểm thử](../../docs/testing/database-integrity-audit-report.md).
