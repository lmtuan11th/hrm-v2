# HRM V2 — Quy chuẩn hiệu năng

- Đo trước khi sửa với dữ liệu tổng hợp và target cô lập đã xác minh. Ghi PHP, driver, kích thước dữ liệu, kỳ, chế độ preview/ghi, số mẫu và trạng thái cache. So bằng cùng procedure và xen kẽ hai phiên bản khi có biến động máy.
- Phân biệt thời gian trả kết quả, statement execute, phần PHP/ORM còn lại và memory. Số đo SQL không bao gồm toàn bộ fetch. Tách JSON bytes khỏi HTTP transfer. Ghi min, median, max và công bố p95 khi số mẫu phù hợp.
- Đọc theo lô hoặc scope, dùng projection theo hợp đồng và giới hạn trang server cho dữ liệu lớn. Xem cả kế hoạch COUNT, join, sort và độ chọn lọc thực. Khi cần index, lập đề xuất và xác minh trên bản sao MySQL.
- Giữ ngày hiệu lực, thứ tự trong nhóm, giá trị NULL/0, ca chồng và dữ liệu đã archive theo từng consumer. Giữ nguyên write guards, audit, stale checks, Manual và rollback từng người. Đối chiếu parity theo field và business key trước khi giữ tối ưu.
- Scope cache theo request và actor. Thay đổi permission precedence, persistent cache, lock strategy, batch size nghiệp vụ hoặc background jobs cần bằng chứng và quyết định riêng. Không đưa payload nhân sự vào log đo.

[Baseline](../testing/performance-baseline-report.md) · [Benchmark](../testing/performance-benchmark-report.md).
