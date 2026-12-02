# Phase 3 — Tổng kết nghiệm thu database và System Core

**Phase 3 còn chờ xác minh runtime.** Phase 3.5 kiểm ngoại tuyến xong. Khi giao Phase 4.1, người dùng xác nhận đăng nhập HRM V2 thành công với `hrm`. Kiểm metadata/quyền do Codex thực hiện vẫn BLOCKED vì host chưa xác nhận local, và các ca ghi trên DB test chưa chạy. Phase 3 chưa COMPLETED. [Review Phase 3.5](phase-03-05-compatibility-review.md)

| Nhóm | Trạng thái | Điều kiện để qua |
| --- | --- | --- |
| Quyết định kiến trúc, inventory và DDL tham chiếu | PASS | Reuse `hrm`, giữ schema/dữ liệu. Snapshot 78 bảng. Bộ Fresh giữ riêng. |
| Core | PASS tĩnh | Sáu bảng đọc tương thích theo snapshot. Test fixture tài khoản và quyền, giữ employee_id ở tầng ORM. |
| Kết nối, integrity, permission catalog | BLOCKED | Xác nhận endpoint XAMPP local, dùng tài khoản SELECT và kiểm metadata, các bất thường, dải ID cùng grant trước sử dụng. |
| Integration có ghi | NOT_TESTED | Xác minh datasource test độc lập và phê duyệt trước khi dùng. Kiểm Users/roles/grants, audit, rollback, giữ quan hệ lịch sử và vấn đề `user_permissions`. |
| Manual UI và đăng nhập | Đăng nhập đã được người dùng xác nhận | Logout, Dashboard/Users/Roles/Permissions, asset, sidebar, AJAX/console và phiên độc lập vẫn NOT_TESTED trong môi trường thật. |
| Mọi patch schema, dữ liệu hoặc thay quyền | NEEDS_APPROVAL | Lập báo cáo ảnh hưởng và duyệt nếu kết quả runtime cho thấy cần. Bảo toàn ID, enum, grant và dữ liệu gốc, kiểm backup/restore trước khi thay đổi. |

## Điều kiện bắt đầu Phase 4.1 — Ethnics

1. Hoàn tất các ca bắt buộc Phase 3, ghi bằng chứng kết nối local, Core và tài khoản/quyền thật được kiểm chỉ đọc. Có test DB riêng đã xác nhận cho ca ghi.
2. Xác nhận bảng `ethnics`, unique code, audit INT nullable, soft delete và 4 mã `ethnics.view/create/edit/delete` trên cùng môi trường. Chỉ đề xuất đăng ký mã thực sự thiếu sau khi đối chiếu.
3. Duyệt phạm vi và chạy CRUD độc lập với fixture Ethnics, gồm xóa mềm, mã trùng, collation, đồng thời, 0/NULL, audit và nút theo quyền. Lập cơ chế sử dụng ghi đã duyệt trước khi mở module trên dữ liệu đang dùng. [Đặc tả Ethnics](../requirements/ethnics.md) · [Checklist Starter](../development/starter-acceptance.md)

Phase 4.1 triển khai theo yêu cầu và giữ các điều kiện kiểm database chưa đạt trong phần nghiệm thu thủ công. [Review Ethnics](phase-04-01-ethnics-review.md) · [Tiến độ](migration-progress.md)
