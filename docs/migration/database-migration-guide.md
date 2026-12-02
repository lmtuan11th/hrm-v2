# Phase 3 — Hướng dẫn tích hợp database HRM V2

Phương án mặc định EXISTING_DATABASE_REUSE dùng `hrm` hiện có. Phase 3.4 xác minh tương thích và lập kế hoạch. Các tài liệu schema/seed giai đoạn trước phục vụ đối chiếu hoặc Fresh Installation tùy chọn. [Quyết định](database-reuse-decision.md) · [Review Core](system-core-compatibility-review.md)

## Nguồn và phạm vi đã xác minh

| Nguồn | Bằng chứng dùng cho Phase 3 |
| --- | --- |
| Starter v1.0.0, commit `92db10f` | DDL của sáu bảng Core, seed Core, DDL và seed quyền tùy chọn của DemoCategories. |
| HRM cũ, commit `a762abf` | `data/update.sql` có DDL của `users`, `roles`, `permissions`, `user_roles` và `role_permissions`. Phần cuối là ví dụ seed LeaveDays từng dùng role ID cố định. |
| ORM và test cũ | Registry 77 Table, Entity và fixtures giúp xác định consumer và quan hệ dự kiến. `tests/schema.sql` chỉ có comment. DDL session/i18n là ví dụ nền tảng. |
| `data/reference/hrm.sql` | Snapshot schema-only gồm 78 bảng, bao phủ 77 bảng ORM và xác minh `companies`. File gốc chứa `DROP TABLE` và nằm ngoài Git. DDL đích trích 72 bảng nghiệp vụ. [Bằng chứng vật lý](database-schema-evidence.md) |

DDL/seed Starter dùng cho đối chiếu Fresh. Quan hệ từ ORM và truy vấn sẽ được đối chiếu với metadata và dữ liệu thực đã xác nhận.

Nguồn [đối chiếu schema](database-comparison.md) · [kế hoạch](migration-plan.md) · [DDL cũ](../../../hrm/data/update.sql) · [DDL Starter](../../data/starter_system.sql) · [seed Starter](../../data/starter_system_seed.sql).

## Tích hợp database hiện có

1. Xác minh cấu hình driver đơn, TCP loopback, port, schema `hrm` và quyền SELECT trên XAMPP local. Dừng khi hostname hoặc database không khớp. [Guard datasource](../setup/installation.md#kiểm-tra-kết-nối-ứng-dụng)
2. Kiểm metadata, mã quyền, ADMIN, override, orphan, dải ID và liên kết hiện có. Kiểm login bằng account hiện tại sau xác minh trên quyền DB chỉ đọc. [Checklist reuse](database-reuse-checklist.md)
3. Ghi kết quả review và thay đổi cần duyệt. Dùng backup được bảo vệ, thử restore trên đích test và chạy regression độc lập trước khi mở ghi. [Hướng dẫn vận hành](../setup/database-setup.md)

### Bổ sung Ethnics sau khi xác minh DDL

DDL và dữ liệu `ethnics` được giữ tại chỗ. Xác minh bảng, quyền và audit runtime. Chỉ bổ sung mã thiếu qua patch đã duyệt. [Đặc tả Ethnics](../requirements/ethnics.md)

### Fresh Database Installation

Giữ bộ file `hrm_v2_dev_*.sql`, DDL/seed Starter, schema nghiệp vụ trích và Demo làm tùy chọn tương lai. Các file verify fresh hardcode tên fresh và đối chiếu seed mặc định. [Hồ sơ bộ cài cũ](phase-03-04-installation-review.md)

## Hợp đồng Core và mapping

Giữ sáu bảng Core, mã, ID và các liên kết tại chỗ. `user_permissions` khác Starter về INT signed, timestamp, default và FK. `users.employee_id` có trong V1 và được giữ. Đổi schema hay cấp quyền mới chỉ sau duyệt tác động. [Ma trận tương thích](system-core-compatibility-review.md)

## DDL nguồn cần bổ sung

Hai alias `departments` và `currencies` chưa có bảng tương ứng trong snapshot. Nếu cần dùng, xác minh tên vật lý hoặc mapping sang danh mục hiện có trước khi viết DDL. Snapshot không cung cấp dữ liệu master, cấu hình theo khách hàng hoặc chứng cứ về tác vụ ghi log máy. Xác minh các nguồn này và SQL mode, timezone, view/trigger/routine/event của môi trường chuyển đổi nếu các phần đó ảnh hưởng nghiệp vụ. [Inventory](database-table-inventory.md) · [Kế hoạch seed](database-seed-plan.md)

## Kiểm thử chuyển mẫu trên datasource độc lập

Các bước dưới đây áp dụng cho dữ liệu thử trên datasource độc lập được duyệt. Database runtime giữ dữ liệu gốc tại chỗ.

1. **Thu thập và lập mapping.** Dùng snapshot đã xác minh và đối chiếu với schema của môi trường nguồn được quyền truy cập nếu môi trường đó dùng phiên bản khác. Lập danh sách bảng/cột nguyên tên và manifest nguồn, đích, khóa, conversion, quy tắc xử lý lỗi. Tách xuất dữ liệu khỏi xuất schema. Dùng dữ liệu giả lập hoặc khử định danh khi thử. Giữ tập dữ liệu thật hoặc credential ở kho được duyệt ngoài Git.
2. **Đối soát nguồn.** Ghi số dòng theo bảng và trạng thái, dải ID, số null/trùng/orphan và loại cột thực. Kiểm độ phân giải số và ngày giờ, collation, index natural key và phạm vi ID khi qua PHP/JSON. Ưu tiên giữ ID nghiệp vụ. Nếu có xung đột, duyệt mapping từng loại ID, cập nhật mọi tham chiếu phát hiện được và kiểm giá trị auto-increment kế tiếp.
3. **Nhập cha trước con.** Trên test DB đã duyệt, chuẩn bị Core và quyền thử rồi nạp catalog, địa giới, tổ chức, Employees, WorkHistories; hoàn tất liên kết tài khoản sau khi cả hai đầu được xác nhận. Nhập Contracts trước AppendixContracts. Chốt thứ tự theo FK Core và quan hệ logic của 72 bảng nghiệp vụ. Cây và vòng tham chiếu dùng staging và cập nhật nhiều lượt theo phương án đã duyệt. Kiểm ràng buộc ở từng lượt nhập.
4. **Giữ nghiệp vụ hiệu lực.** Nạp ca/loại công/loại nghỉ/loại OT trước lịch, phương thức gán và đơn. Giữ người duyệt theo đúng ID nhân viên, trạng thái và khoảng thời gian. Nhập log, Workdays, Attendances, AttendanceItems và snapshot trực theo phụ thuộc thực. Giữ log gốc, thời điểm theo độ chính xác nguồn, Workdays Manual, dòng soft-deleted và lịch sử kỳ công. Chạy tính lại trên bản thử riêng sau khi có bộ số liệu đối chiếu.
5. **Đối chiếu và diễn tập phục hồi.** Từng lô cần manifest và tổng số bản ghi nguồn, đầu vào hợp lệ, đã nạp, bị giữ để xử lý. So checksum trường đã chuẩn hóa ngoài Git và số liệu theo khóa nghiệp vụ. Kiểm quan hệ cha/con, scope, audit, quyền, tiền và số công theo ngày/kỳ. Thử lại cùng lô để xác nhận không sinh dòng trùng. Lưu snapshot trước lần nhập, xác nhận cách phục hồi từ snapshot và đối chiếu lại trước khi chốt.

### Audit và xóa mềm

- Giữ actor/thời điểm nguồn qua mapping đã duyệt. Employees dùng `date_create/date_update` và actor `user_create/user_update VARCHAR(32)`. Nhiều bảng dùng `created/modified` và `created_by/modified_by`. Kiểm actor là ID user, ID nhân viên, mã chuỗi hay giá trị khác trước khi đổi loại hoặc gán FK.
- Kiểm riêng các giá trị `is_deleted=0`, `1` và `NULL` nếu DDL nguồn cho phép. Đối chiếu cả finder chỉ đọc 0 và luồng công đọc 0 hoặc NULL. Duy trì bản ghi lịch sử và các liên kết qua ID. Kiểm unique đối với dòng xóa mềm trước khi chọn xử lý trùng.
- Kiểm độ chính xác ngày vào làm/nghỉ việc, ngày hiệu lực, giờ ca/log qua ngày và trạng thái Approved. Đối chiếu phiếu nghỉ/tăng ca với Workdays, từng item và tổng tháng. Development dùng nhân viên và tài khoản giả lập. Tài khoản thật, hash và quyền nội bộ V1 nằm ngoài phạm vi nhập dev.

Kết quả kiểm và các quyết định còn chờ được ghi tại [migration-progress.md](migration-progress.md).
