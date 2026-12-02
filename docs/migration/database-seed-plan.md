# Phase 3 — Danh mục, cấu hình và quyền

Database `hrm` dùng lại dữ liệu hiện có. Snapshot schema-only, nên mã quyền, vai trò và giá trị danh mục thật cần đối chiếu chỉ đọc. [Quyết định reuse](database-reuse-decision.md) · [Kiểm quyền](database-reuse-checklist.md#quyền-thực-tế)

| Nhóm | Phương án |
| --- | --- |
| Core | Giữ user, ADMIN, role, permission, grant và override theo ID/code hiện có. Không nạp seed Starter vào hrm. |
| Danh mục và cấu hình | Giữ ID, mã và dữ liệu hiện có. So sánh enum, hiệu lực và phụ thuộc của từng module. Test từ fixture tổng hợp/khử định danh được duyệt. |
| Ethnics | Dùng dữ liệu bảng hiện có. Xác minh bốn code trước mở module; seed cũ giữ làm nguồn tham chiếu. |
| Demo | Dùng source làm mẫu. DDL/seed Demo chỉ dùng trên fresh hoặc test DB độc lập. |

Nếu kết quả runtime xác nhận thiếu mã thực sự cần cho module đã triển khai, lập patch riêng chỉ thêm mã còn thiếu theo unique code, chạy lặp không tạo trùng và không thay đổi quyền hoặc ID hiện có. Review tác động, backup và duyệt trước khi chạy. Chưa có gap đã xác minh, nên chưa soạn patch. [Review quyền](system-core-compatibility-review.md#permission-mapping)

Bộ seed [Core](../../data/starter_system_seed.sql), [Demo](../../data/demo_categories_permissions.sql) và [Ethnics](../../data/ethnics_permissions.sql) của kế hoạch trước giữ cho Fresh Installation tùy chọn hoặc test đã duyệt. [Hồ sơ Fresh](phase-03-04-installation-review.md)
