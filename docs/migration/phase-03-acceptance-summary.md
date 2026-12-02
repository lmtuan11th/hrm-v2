# Phase 3 — Tổng kết nghiệm thu database và System Core

**Trạng thái Phase 3 là BLOCKED ở xác minh runtime.** Đã hoàn tất các phần được xác minh ngoại tuyến trong Phase 3.5. Datasource chọn `hrm` nhưng host chưa xác nhận là local, nên chưa đủ điều kiện READY_FOR_MANUAL_ACCEPTANCE hoặc COMPLETED. [Review Phase 3.5](phase-03-05-compatibility-review.md)

| Nhóm | Trạng thái | Điều kiện để qua |
| --- | --- | --- |
| Quyết định kiến trúc, inventory và DDL tham chiếu | PASS | Reuse `hrm`, giữ schema/dữ liệu. Snapshot 78 bảng. Bộ Fresh giữ riêng. |
| Core | PASS tĩnh | Sáu bảng đọc tương thích theo snapshot. Test fixture tài khoản và quyền, giữ employee_id ở tầng ORM. |
| Kết nối, integrity, permission catalog | BLOCKED | Xác nhận endpoint XAMPP local, dùng tài khoản SELECT và kiểm metadata, các bất thường, dải ID cùng grant trước sử dụng. |
| Integration có ghi | NOT_TESTED | Xác minh datasource test độc lập và phê duyệt trước khi dùng. Kiểm Users/roles/grants, audit, rollback, giữ quan hệ lịch sử và vấn đề `user_permissions`. |
| Manual UI và đăng nhập | NOT_TESTED | Người dùng xác minh login/logout bằng tài khoản hợp lệ, Dashboard/Users/Roles/Permissions, asset, sidebar, AJAX/console và phiên độc lập. |
| Mọi patch schema, dữ liệu hoặc thay quyền | NEEDS_APPROVAL | Lập báo cáo ảnh hưởng và duyệt nếu kết quả runtime cho thấy cần. Bảo toàn ID, enum, grant và dữ liệu gốc, kiểm backup/restore trước khi thay đổi. |

## Điều kiện bắt đầu Phase 4.1 — Ethnics

1. Hoàn tất các ca bắt buộc Phase 3, ghi bằng chứng kết nối local, Core và tài khoản/quyền thật được kiểm chỉ đọc. Có test DB riêng đã xác nhận cho ca ghi.
2. Xác nhận bảng `ethnics`, unique code, audit INT nullable, soft delete và 4 mã `ethnics.view/create/edit/delete` trên cùng môi trường. Chỉ đề xuất đăng ký mã thực sự thiếu sau khi đối chiếu.
3. Duyệt phạm vi và chạy CRUD độc lập với fixture Ethnics, gồm xóa mềm, mã trùng, collation, đồng thời, 0/NULL, audit và nút theo quyền. Lập cơ chế sử dụng ghi đã duyệt trước khi mở module trên dữ liệu đang dùng. [Đặc tả Ethnics](../requirements/ethnics.md) · [Checklist Starter](../development/starter-acceptance.md)

Các công việc Phase 4.1 chờ người dùng review. [Tiến độ](migration-progress.md)
