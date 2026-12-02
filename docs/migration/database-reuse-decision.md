# Phase 3 — Quyết định sử dụng lại database HRM

**Quyết định chính thức ngày 02/12/2026.** HRM V2 dùng database `hrm` hiện có của HRM V1 theo `EXISTING_DATABASE_REUSE`. Giữ nguyên sáu bảng Core, 72 bảng nghiệp vụ và dữ liệu tại chỗ. CakePHP Application Starter vẫn là chuẩn kiến trúc, bảo mật và giao diện. Phạm vi Phase 3.4 là **Existing Database Integration**. [Tiến độ](migration-progress.md)

| Trạng thái | Áp dụng |
| --- | --- |
| KEEP_EXISTING | 78 bảng đã nhận diện từ snapshot. Bảo toàn tên, ID, kiểu và signedness, PK/unique/index, timestamp/audit, enum, 0/NULL, quan hệ và dữ liệu. Số bảng trên instance thực tế cần đối chiếu. |
| CODE_ADAPTATION_REQUIRED | Chặn DemoCategories khi thiếu bảng/mã quyền, kiểm nghiệp vụ quyền ghi trên test DB, bảo toàn `users.employee_id` khi lưu Core. Điều chỉnh code chỉ theo sai khác đã chứng minh trên datasource độc lập. |
| SCHEMA_CHANGE_PROPOSED | Chưa có DDL bắt buộc từ bằng chứng hiện tại. Xem lại các đề xuất FK, index, kiểu hoặc audit nếu kết quả runtime nêu được vấn đề và tác động lên cả hai app. |
| NEEDS_APPROVAL | Mọi SQL patch/DDL, bổ sung mã hoặc phân phối quyền, quy trình gán/gỡ liên kết nhân viên, quyền ghi và cutover. |
| NEEDS_RUNTIME_VERIFICATION | Host/port local, schema và dữ liệu Core thực tế, account/hash, quyền hữu hiệu, concurrency, Audit/soft delete và round-trip trên test DB. |

## Dữ liệu và vận hành

1. Giữ V1 và Starter làm nguồn đối chiếu chỉ đọc. `data/reference/hrm.sql` là schema-only và chứa DROP TABLE. Bộ CREATE/seed/verify `hrm_v2_dev` thuộc phương án Fresh Installation tương lai. [Hồ sơ bộ cài cũ](phase-03-04-installation-review.md)
2. Kiểm app V2 qua datasource chỉ có quyền đọc trên server local đã xác nhận. Giữ instance `hrm_v2_dev`, `HRM_V2_SESSION`, CSRF, cache `hrm_v2_`, `SECURITY_SALT`, tmp và logs tách khỏi V1. [Cấu hình và kết nối](../setup/installation.md)
3. Trước phương án ghi được duyệt, backup nhất quán và diễn tập restore trên test DB độc lập. Đối chiếu ID/quan hệ, quyền, audit, trạng thái và hai kết quả Workday → Attendance. Dữ liệu thật ở ngoài Git. [Backup và test](../setup/database-setup.md)
4. Chốt ứng dụng ghi cho từng luồng. Kiểm chung hợp đồng validate/null/0, soft delete, timezone, audit actor, transaction, lock, chạy lặp, quyền và lịch tác vụ. Giữ V2 Scheduler và đồng bộ máy chấm công tắt. Hai cờ `HRM.dutyAnalysisEnabled` và `HRM.dutyCreditEnabled` giữ false.
5. Phase 3.5 được đề xuất sau review Phase 3.4. Chốt kết quả metadata và quyền, sửa từng điểm tương thích Core đã được duyệt, chạy regression trên `hrm_v2_test`, xác minh login hiện có bằng quyền đọc, rồi trình duyệt mở ghi và patch nếu cần. [Review Core](system-core-compatibility-review.md) · [Checklist tích hợp](database-reuse-checklist.md)

## Bàn giao Phase 3.4

Không phát hiện DDL bắt buộc từ snapshot. Review ngoại tuyến đạt 94 test, 398 assertion. Chưa xác minh lệnh đăng nhập, mã quyền thực tế hoặc kết nối SQL vì hostname hiệu lực chưa được xác nhận local. Bộ SQL Fresh và code Core được giữ cho review. Bước tiếp theo là xác nhận endpoint XAMPP local và chạy đối chiếu chỉ đọc, rồi duyệt kế hoạch Phase 3.5.

- **Quy định và cấu hình** [AGENTS](../../AGENTS.md), [README](../../README.md), [yêu cầu](../requirements/hrm-v2.md), [cài ứng dụng](../setup/installation.md), [tích hợp database](../setup/database-setup.md).
- **Phân tích** [kiểm kê](database-table-inventory.md), [từ điển](../database/data-dictionary.md), [so sánh](database-comparison.md), [mapping schema](database-schema-mapping.md), [mapping dữ liệu](database-data-mapping.md), [index](database-index-review.md), [seed](database-seed-plan.md).
- **Vận hành và tiến độ** [hướng dẫn](database-migration-guide.md), [checklist xác minh](database-validation-checklist.md), [review Phase 3.1–3.3](phase-03-database-review.md), [hồ sơ Fresh](phase-03-04-installation-review.md), [kế hoạch](migration-plan.md), [tiến độ](migration-progress.md).
- **Tài liệu mới** quyết định này, [review tương thích Core](system-core-compatibility-review.md) và [checklist reuse có truy vấn chỉ đọc](database-reuse-checklist.md).
