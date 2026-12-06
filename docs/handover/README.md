# HRM V2 — Knowledge Base và hướng dẫn bàn giao

Rà soát 2026-12-06 tại `2ffa674`. Bắt đầu từ [AI Project Context](ai-project-context.md) và [Project Status](project-status.md). Phase 16.10 hoàn tất bàn giao hồ sơ. Tình trạng môi trường, release và phê duyệt theo Project Status.

## Tra cứu theo công việc

| Nhóm | Nguồn |
| --- | --- |
| Architecture và ADR | [Overview](../architecture/system-overview.md) · [System](../architecture/system-architecture.md) · [Database](../architecture/database-architecture.md) · [Module](../architecture/module-architecture.md) · [ADR](architecture-decisions.md) |
| Development standards | [AGENTS](../../AGENTS.md) · [Skill cakephp-crud](../../.agents/skills/cakephp-crud/SKILL.md) · [Controller](../development/controller-standard.md) · [Module](../development/module-pattern.md) · [API errors](../development/api-error-integration.md) · [Starter acceptance](../development/starter-acceptance.md) |
| Development references | [Standard CRUD](../development/hrm-crud-reference.md) · [Business CRUD](../development/hrm-business-crud-reference.md) · [UI](../development/hrm-ui-standard.md) · [Security](../development/security-standard.md) · [Performance](../development/performance-standard.md) |
| Common & permission | [Backend](../development/common-backend-components.md) · [Frontend](../development/common-frontend-components.md) · [Auth](../development/authentication-authorization.md) |
| Nghiệp vụ / yêu cầu | [Bản đồ nghiệp vụ](../business/hrm-v2-business-map.md) · [Attendance KB](../business/attendance-knowledge-base.md) · [Project requirements](../requirements/hrm-v2.md) |
| Migration | [Project roadmap](development-roadmap.md) · [Inventory](../migration/module-inventory.md) · [Dependencies](../migration/module-dependencies.md) · [Checkpoints](../migration/phase-16-checkpoints.md) |
| Test, release và setup | [Final regression](../testing/final-regression-report.md) · [Gates](../migration/release-readiness-matrix.md) · [Deployment](../setup/deployment-readiness-checklist.md) · [Release Notes](../release/release-notes.md) |
| Prompt và hồ sơ | [Prompt index](../prompts/README.md) · [Kiểm kê tài liệu](documentation-inventory.md) · [Final Phase 16](../migration/phase-16-final-summary.md) |

## Kịch bản làm việc

1. **ChatGPT conversation mới.** Cung cấp đúng hai file tối thiểu `docs/handover/ai-project-context.md` và `docs/handover/project-status.md`. Kèm yêu cầu mới nhất. Với module phức tạp, cung cấp AGENTS, business requirements, model/schema mapping đã lọc thông tin nhạy cảm, ADR, roadmap, Common và regression report liên quan. Prompt archive dùng khi cần truy lịch sử.
2. **Codex session mới.** Mở workspace HRM V2. Yêu cầu đọc AGENTS, hai file bàn giao, skill phù hợp, yêu cầu module, checkpoint gần nhất và source liên quan. Kiểm tra git status/diff và revision trước thay đổi, tiếp tục theo audit trail.
3. **Module mới.** Nhận đặc tả, kiểm dependency và schema, chọn reference module, đọc Common, lập phạm vi implementation và test. Xin owner xác nhận khi cần thay nghiệp vụ/schema/quyền môi trường. Thực hiện theo phạm vi, ghi evidence và documentation.
4. **Sửa module hiện có.** Xác định source/action và consumer, đọc business docs, đánh giá ảnh hưởng producer/consumer, sửa phần cần thiết và kiểm tra regression của các đường vào bị ảnh hưởng. Bảo toàn history và release gates.
5. **Tiếp tục sau usage limit.** Đọc checkpoint hoàn tất gần nhất, status và git diff. Xác minh artifact còn có tại revision đó và tiếp tục mục chưa hoàn tất. Giữ evidence của các mục trước.

## Duy trì Knowledge Base

| Thay đổi | Cập nhật tài liệu canonical và evidence |
| --- | --- |
| Module mới hoặc đổi nghiệp vụ | Requirements/business trước, cập nhật inventory, dependencies, permission/screen mapping nếu liên quan, coverage, backlog, status và roadmap. |
| Kiến trúc hoặc Common | Cập nhật architecture/ADR, service contract và nguồn, inventory Common và consumers. Cập nhật skill khi quy chuẩn chuyên biệt thay đổi. |
| Sửa lỗi nhỏ | Cập nhật docs bị ảnh hưởng, test evidence và ID finding. |
| Hết phase | Ghi checkpoint, source revision, môi trường, dataset, kết quả và chủ sở hữu blocker. Đồng bộ Project Status/Roadmap. Thêm nguyên prompt người dùng cung cấp nếu cần truy lịch sử. |

Báo cáo kiểm thử giữ revision và môi trường. Quyết định đã duyệt nằm trong ADR/quyết định nguồn, trạng thái hiện tại trong Project Status. Giữ source reference relative trong repo, dùng dữ liệu synthetic hoặc placeholders, rà liên kết và secrets trước chia sẻ. Bản backup, tài liệu chứa dữ liệu thật và credentials lưu theo quy trình của hệ thống. Phase 17 cần yêu cầu Payroll do người dùng hoàn thành. [Payroll readiness](../migration/phase-17-readiness-review.md)
