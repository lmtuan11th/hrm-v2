# Phase 16.4 — Readiness review

**READY_FOR_PHASE_16_4** cho bắt đầu rà soát database integrity theo schema tham chiếu khi được chỉ định. Các ca tích hợp MySQL/MariaDB có ghi, SQL Server và nghiệm thu dữ liệu runtime vẫn **BLOCKED** do thiếu datasource test đã duyệt và source upstream đã xác minh.

## Đầu vào

- Phase 16.2 đã ghi nhận 238/238 PHPUnit và 2.874 assertions offline, Workday và Attendance PHP V1/V2 25/25 mỗi bộ ca. Phase 16.3 chỉ sửa asset và JavaScript giao diện. [Backend regression](phase-16-02-backend-regression-review.md)
- Phase 16.3 xác minh màn hình fixture, browser quyền hiển thị, dữ liệu form, lỗi và write gate. Các route GET được render qua SQLite :memory: và HTTP browser chạy qua mock loopback. Kết quả không thay thế kiểm grant và persistence thực. [Frontend regression](phase-16-03-frontend-ui-regression-review.md)
- Nguồn DDL `data/reference/hrm.sql` và mapping hiện hành có thể dùng để rà kiểu dữ liệu, nullable, index, FK logic, history, precision và consistency. [Database inventory](database-table-inventory.md)

## Điều kiện cho từng ca tích hợp

Cần owner xác nhận host, port, DSN và database test tách biệt với hrm, account tối thiểu, chuẩn bị schema/dữ liệu synthetic theo quy trình đã duyệt và kế hoạch rollback. Kiểm alias trước thực thi. Không bật key ghi chung hoặc chạy Scheduler trong quá trình chuẩn bị. Các ca role/grants và data scope theo hồ sơ ở Phase 16.5. Manual, closed period, provenance và ID thay thế phải được chốt trước khi mở ghi Attendance runtime.

## Nghiệm thu giao diện còn lại

Thực hiện trên phiên đăng nhập hợp lệ của môi trường test. Chạy các role được duyệt, menu, dữ liệu có phân trang, lookup lịch sử, modal ở độ rộng hẹp, export/tệp nơi nghiệp vụ hỗ trợ, validation server và workflow thực trên dữ liệu test. Giữ trạng thái Browser runtime NOT_TESTED đến khi có kết quả. [Checklist](../testing/ui-regression-checklist.md) · [Backlog](technical-backlog.md)
