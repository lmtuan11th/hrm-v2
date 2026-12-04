# Kiểm thử audit thuật toán Attendance

**PASS 227 PHPUnit tests / 2.810 assertions**. Baseline Phase 15 là 222/2.790. Bootstrap test tự cấu hình, không nạp .env/app_local. Fixtures nối trực tiếp SQLite :memory:, tạo schema thu gọn từ DDL và dữ liệu tổng hợp. Probe cấu hình offline cho thấy MySQL default là `hrm` non-loopback, alias test chưa trỏ `hrm_v2_test`. Không mở kết nối MySQL hoặc SQL Server. [Bootstrap](../../tests/bootstrap.php) · [Fixture](../../tests/Support/AttendanceFixture.php)

| Bằng chứng | Cách xác minh và giới hạn |
| --- | --- |
| Hai test F01 | Dùng query event Workday và callback pre-write Attendance để tái hiện thay đổi Employee sau khi đọc. Trước fix đều FAIL do calculated=1. Sau fix calculated=0, skipped=1, rows cũ vẫn active. Đây là thứ tự thao tác mô phỏng trên DB riêng, chưa mô phỏng 2 tiến trình InnoDB. |
| Precision | Assert từng item với divisor 8 và các mức 0, 0,25, 0,5, 0,75. Có trường hợp trễ 0,5 phút và kiểm cả tổng bằng công thức V1 với tolerance 1e−12 trước SQL. Không suy ra kết quả MySQL DECIMAL. |
| CSRF | POST trực tiếp với quyền calculate nhưng không có token trả 403, không có kết quả được lưu. Các test cũ còn kiểm GET 405, permission view-only, scope all tường minh, ID ngoài phạm vi/không tồn tại và gate write. |
| OT legacy | Chạy PHP V1 với approved 1, slots −1/2 cho item/header ghi 2 giờ loại 102. Characterization V2 kiểm đúng record được ghi. Trường hợp này là dữ liệu lỗi legacy cần quyết định, không đặt expected từ V2. |
| Persistence | Tests có rollback lỗi insert giữa transaction, preview kiểm kho không đổi, re-entry kiểm số header active và tháng khác, snapshot protection, Workday stale và manual zero. Golden so trước và sau persist. |
| Browser | 40 kiểm tra Chrome Phase 15 là HTML render trên fixture và API mô phỏng. Phase 15.11 không sửa giao diện và không chạy lại browser. Các ca đó không thay thế integration middleware/DB. |
| MySQL, SQL Server và concurrency | NOT_TESTED live. Chưa có chứng cứ scale thực tế, khóa chéo web/CLI/host, deadlock/retry, lịch tác vụ hay replay dữ liệu máy. |

Các tests HTTP quan trọng assert cả trạng thái, payload, scope rows hoặc trạng thái DB; test transaction không mock engine. Test CLI mock ConsoleIo, command và service thật. Chứng cứ đối soát PHP V1/V2 ở [parity review](attendance-parity-review.md). Nên bổ sung sau khi có input được duyệt: tie hiệu lực chạy trên InnoDB, phút/giờ sát giới hạn scale, đối soát snapshot dưới nhiều writers và cấu hình C# ngoài parser. [Findings](../migration/phase-15-11-findings.md)
