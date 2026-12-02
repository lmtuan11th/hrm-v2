# Phase 4.1 — Nghiệm thu Ethnics Reference CRUD

Cập nhật ngày 02/12/2026 (Asia/Bangkok). **READY_FOR_MANUAL_ACCEPTANCE**. Ethnics đã có module trong baseline `01eca0e`. Lượt này hoàn thiện những điểm còn thiếu và giữ menu người dùng đang sửa. Người dùng xác nhận đăng nhập HRM V2 thành công với database `hrm`. Bằng chứng này xác nhận luồng đăng nhập do người dùng thử, chưa xác nhận các kiểm tra toàn vẹn và ghi của Phase 3. [Tổng kết Phase 3](phase-03-acceptance-summary.md)

## Đối chiếu nghiệp vụ và dữ liệu

- Từ V1 xác nhận bảng dùng chung theo quyền module, lọc mã/tên/ngày tạo, sắp theo `order_no` rồi ID, bốn trường form, nullable thứ tự, unique mã và xóa mềm. Popup thêm/sửa dùng chung, không có đường khôi phục tại module. V2 giữ tìm nhanh keyword theo Starter, hỗ trợ xem qua cùng Modal và PUT partial. [Đặc tả](../requirements/ethnics.md)
- `ethnics` dùng `id INT AUTO_INCREMENT` có dấu, `code VARCHAR(32)`, `name VARCHAR(50)` bắt buộc, `description VARCHAR(100)` nullable. `order_no`, `created_by`, `modified_by` là INT signed nullable. `created/modified` DATETIME nullable. `is_deleted NOT NULL DEFAULT 0`, `uq_ethnics_code` bao phủ toàn bảng và `idx_ethnics_name`. Collation `utf8mb4_unicode_ci`. Snapshot và metadata cache CakePHP của workspace khớp ở các cột, PK, unique và collation đã kiểm. [DDL tham chiếu](database-schema-evidence.md#ethnics)
- Không phát hiện blocker bảo mật cản việc hoàn thiện code. Host datasource chưa được xác nhận local, nên lượt này không kết nối MySQL/MariaDB. Việc đối chiếu live schema, catalog quyền và ghi CRUD thật vẫn **NOT_TESTED**. Employees/Candidates tham chiếu `ethnic_id`. Xóa mềm giữ bản ghi và không tác động hồ sơ liên kết. V1 không có rule chặn xóa vì những liên kết này. V2 chưa có OptionService cho người dùng bảng, có thể dùng lại finder `visible` khi port lookup. [Hợp đồng lookup](../development/hrm-crud-reference.md#hợp-đồng-riêng-của-ethnics)

## Thay đổi

- Giới hạn khóa bản ghi, thứ tự và actor theo signed INT. ID vượt dải trả 400. Thứ tự hoặc actor vượt dải trả 422 trước khi ghi. Giữ hành vi PUT partial và đối chiếu duplicate sau rollback khi gặp lỗi 1062.
- Popup có focus trường đầu tiên và trạng thái đang lưu. Chống gửi lặp, báo lỗi theo field, giữ nội dung khi lỗi. Sau lưu/xóa, tải theo bộ lọc đã áp dụng, giữ trang hoặc lùi về trang cuối hợp lệ. Nút Làm mới dùng reset tìm kiếm của Starter.
- Common tái sử dụng gồm Page Header, CRUD Toolbar, Search Panel, Grid Container, Modal Form, FormCommon, FormSearch, GridCommon/GridLayout, JqxCommon, CrudCommon, CrudUI, Axios, Notification và Common CSS. Xác nhận xóa dùng cách DemoCategories hiện có.
- **File sửa** [EthnicsController](../../src/Controller/EthnicsController.php), [EthnicsTable](../../src/Model/Table/EthnicsTable.php), [ethnics.js](../../webroot/js/modules/ethnics.js), [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php), [EthnicsValidationTest](../../tests/TestCase/Model/Table/EthnicsValidationTest.php), [đặc tả Ethnics](../requirements/ethnics.md), [tiến độ](migration-progress.md) và [tổng kết Phase 3](phase-03-acceptance-summary.md).
- **File mới** review này và [Reference CRUD](../development/hrm-crud-reference.md). Công nhận chính thức trong AGENTS/skill sau nghiệm thu.

## API, quyền và SQL

Menu **Danh mục nhân sự → Dân tộc**, URL `/ethnics`. Hợp đồng API và Policy giữ routes đã có.

| HTTP | Route | Permission |
| --- | --- | --- |
| GET | `/ethnics` | `ethnics.view` |
| GET | `/ethnics/get-ethnics` | `ethnics.view` |
| GET | `/ethnics/view/{id}` | `ethnics.view` |
| POST | `/ethnics/add` | `ethnics.create` |
| PUT | `/ethnics/edit/{id}` | `ethnics.edit` |
| DELETE | `/ethnics/delete/{id}` | `ethnics.delete` |

Tên mã được xác minh từ Policy/SQL nguồn. Trạng thái tồn tại/thiếu mã trong catalog `hrm` chưa xác minh. Khi thao tác trên endpoint đã xác nhận, chạy kiểm chỉ đọc bên dưới hoặc dùng checklist reuse. Nếu có đủ mã thì dùng lại ID và grant hiện có. Chỉ khi có mã thiếu và được duyệt, dùng [ethnics_permissions.sql](../../data/ethnics_permissions.sql) để đăng ký. Script không gán role/user. Chưa chạy script. [Checklist reuse](database-reuse-checklist.md#quyền-thực-tế)

```sql
SELECT DATABASE() AS database_name;
SHOW CREATE TABLE hrm.ethnics;
SHOW INDEX FROM ethnics FROM hrm;
SELECT code FROM hrm.permissions
WHERE code IN ('ethnics.view', 'ethnics.create', 'ethnics.edit', 'ethnics.delete')
ORDER BY code;
```

## Kiểm thử

| Ca | Kết quả Phase 4.1 |
| --- | --- |
| 1–3. Danh sách, lọc mã và tên | PASS ở route/ORM mô phỏng và finder compile SQL. Chrome headless kiểm mã `0`, keyword, reset, jqxGrid và escape text bằng fixture. |
| 4–6. Tạo hợp lệ, thiếu field và quá dài | PASS ở fixture HTTP/validator. Kiểm default, số nguyên, cột quá dải, chuỗi mã giữ số 0 và Unicode. |
| 7–8. Mã trùng, kể cả dòng đã xóa mềm | PASS ở rule toàn bảng và lỗi 1062 mô phỏng. Trùng sau xóa mềm theo collation và ghi đồng thời thật **NOT_TESTED**. |
| 9–12. Sửa giữ mã, sửa sang mã trùng, ID sai và không tồn tại | PASS ở HTTP mô phỏng. PUT partial giữ mô tả NULL, mã và audit người tạo. Lỗi duplicate khi edit loại ID hiện tại. |
| 13–14. Xóa mềm và ẩn bản ghi đã xóa | PASS ở finder và HTTP mock. Ghi giữ ID/mã, đặt cờ và actor sửa. Kiểm thêm lỗi 404 khi đọc/sửa/xóa lại. |
| 15–18. Thiếu quyền xem, thêm, sửa hoặc xóa | PASS ở HTTP mô phỏng, gồm 403 trực tiếp và ẩn nút thêm trong chế độ chỉ xem. |
| 19. Payload giả audit | PASS ở HTTP mô phỏng trên thao tác thêm/sửa. ID actor ngoài dải bị từ chối trước khi ghi. |
| 20–22. Double submit, giữ popup khi lỗi và tải grid sau lưu | PASS Chrome headless với Bootstrap/jqxWidgets thật, API giả lập. Kiểm focus, trạng thái lưu, PUT chỉ đổi field, giữ bộ lọc và trang, lùi trang nếu sau xóa trang đó không còn. |
| Hồi quy | PASS. PHPUnit toàn bộ 103 test, 447 assertion. Ethnics 31 test, 152 assertion. PHP lint, JS parse và diff check đạt. |
| Database và UI thật | **NOT_TESTED**. Chưa có datasource test độc lập đã xác minh và chưa có nghiệm thu tay trên app của người dùng. |

## Nghiệm thu thủ công

1. Dùng tài khoản hiện có trong môi trường đã xác nhận. Nếu có quyền xem, mở **Danh mục nhân sự → Dân tộc** và kiểm tìm mã `0`, tên, ngày, Làm mới, phân trang, thứ tự và xem chi tiết.
2. Trên datasource test độc lập đã duyệt, tạo/sửa/xóa mềm mẫu giả lập qua cùng popup. Kiểm thiếu mã/tên, mã quá dài, trùng với bản ghi đang dùng/đã xóa, khác hoa/thường theo collation, hai request cùng mã, số thứ tự `0`/NULL và audit. Kiểm bản ghi liên kết còn dùng được trong lịch sử và dropdown bỏ dòng đã xóa khi consumer được chuyển.
3. Kiểm bằng tài khoản chỉ xem và tài khoản thiếu quyền. Đối chiếu menu/nút với 403 API, popup giữ dữ liệu khi lỗi, không gửi lặp và grid làm mới đúng bộ lọc/trang. Ghi kết quả. Chỉ chuyển Phase 4.1 sang COMPLETED và công nhận mẫu sau khi người dùng nghiệm thu. [Hướng dẫn chạy](../setup/installation.md#chạy-development-trên-cổng-8081)

Phase 4.2 chờ nghiệm thu Phase 4.1.
