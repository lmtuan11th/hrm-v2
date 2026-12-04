# Kiểm thử concurrency Attendance

| Kiểm chứng | Phạm vi |
| --- | --- |
| Đích runtime | BLOCKED. Probe cấu hình offline xác nhận MySQL alias default chọn `hrm`, host không loopback. Alias test có driver MySQL/loopback nhưng DB hiệu lực không khớp `hrm_v2_test`. Không mở kết nối. |
| Rollback và cùng dữ liệu chạy lặp | Fixture SQLite cô lập. Bằng chứng và số ca chốt trong báo cáo Phase 15. |
| Ghi cạnh tranh thực | NOT_TESTED: MySQL FOR UPDATE phía nhiều processes/host, lock timeout với giao phạm vi, deadlock và stale write retry. SQLite không chứng minh MySQL row locks. |
| Cutover | NEEDS_APPROVAL: verify backup, authority, one writer và chính sách kỳ/Manual/Payroll trước khi bật gate. Quy tắc V1 có thể thay ID. |

Khi có DB MySQL test đã xác nhận, tạo fixture độc lập và chạy hai tiến trình qua web/CLI với cùng Employee hoặc giao nhiều Employee. Giữ transaction A ở điểm sau khóa, khởi động B và đo wait; thử commit, rollback, lỗi insert + snapshot, kiểm B đọc lại, đếm một header active và không orphan. Lặp kịch bản Manual modify/delete với runner, Duty flag đổi và nguồn Approved bị sửa. Kiểm timeout/deadlock không ghi dở, lần retry không nhân đôi. Khi thay đổi input trong lúc chạy, so Workdays trước/sau và đánh giá kết quả từ batch snapshot. [Thiết kế](../business/attendance-concurrency.md)
