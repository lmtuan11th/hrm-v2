# DisciplineTypes — Loại kỷ luật

## Chức năng và phạm vi

Trang riêng `/discipline-types` trong **Danh mục nhân sự**, tìm mã/tên, làm mới, jqxGrid phân trang và cùng một popup cho thêm/sửa/xem. Dữ liệu danh mục dùng chung theo quyền module. Các nút và menu theo Policy. Danh sách mặc định ID giảm dần. Khi lưu lỗi, popup giữ dữ liệu và đánh dấu field. Khi lưu thành công, đóng popup và tải lại bộ lọc/trang đang dùng. [Mẫu CRUD](../development/hrm-crud-reference.md)

Loại kỷ luật được Disciplines chọn theo `discipline_type_id`. Tác động của quyết định kỷ luật và dữ liệu nhân viên thuộc hồ sơ Disciplines. Bảng danh mục có mã, tên, mô tả và cờ xóa mềm. Dòng xóa mềm tiếp tục giữ mã đã cấp.

## Schema và vòng đời

Bảng `discipline_types`, `id INT signed AUTO_INCREMENT` là PK. Các field bên dưới nullable và mặc định NULL trong schema. Khi tạo, ứng dụng yêu cầu mã và tên. PUT chỉ thay đổi field gửi lên. [DDL tham chiếu](../migration/database-schema-evidence.md#discipline_types)

| Field | Kiểu | Quy tắc |
| --- | --- | --- |
| `code` | VARCHAR(32) | Cắt khoảng trắng đầu/cuối, giữ số 0 đầu |
| `discipline_type_name` | VARCHAR(50) | Tên hiển thị |
| `description` | VARCHAR(100) | Ghi chú, rỗng lưu NULL |

Audit `created_by/modified_by VARCHAR(32)` lấy ID tài khoản ở server và bind theo kiểu chuỗi. Timestamp quản lý `created/modified DATETIME`. `is_deleted` mặc định 0, NOT NULL, 0 còn hiệu lực. Unique vật lý `uq_discipline_types_code` giữ mã của dòng đã xóa, lỗi trùng trả 409 `DUPLICATE_CODE`. Các quan hệ là khóa logic trong DDL tham chiếu.

Xóa mềm giữ ID/mã, cập nhật audit và trả 422 nếu còn bản ghi hiệu lực tham chiếu qua `disciplines.discipline_type_id`. Các tham chiếu đã xóa vẫn giữ trong lịch sử.

## API và quyền

| Method và route | Quyền |
| --- | --- |
| GET `/discipline-types`, `/discipline-types/get-discipline-types`, `/discipline-types/view/{id}` | `discipline_types.view` |
| POST `/discipline-types/add` | `discipline_types.create` |
| PUT `/discipline-types/edit/{id}` | `discipline_types.edit` |
| DELETE `/discipline-types/delete/{id}` | `discipline_types.delete` |

JSON dùng `success` và `data`/ `message`, lỗi bổ sung `error_code` và `errors` theo hợp đồng. ID sai hoặc PUT không có field nghiệp vụ trả 400. Bản ghi không hiện hữu trả 404, thiếu quyền trả 403, lỗi dữ liệu/tham chiếu trả 422. [Quyền và patch](../migration/permission-mapping.md#phase-43--master-data-batch-2)

## Ca nghiệm thu

Kiểm menu/nút và API trực tiếp bằng tài khoản có hoặc thiếu quyền, keyword `0`, reset, popup và gửi lặp, audit giả mạo, bản ghi đã xóa và phép cập nhật partial. Thử xóa khi hồ sơ Disciplines còn `discipline_type_id`, mã trùng và giới hạn ID signed INT. Các kết quả theo môi trường và điều kiện nghiệm thu ở báo cáo Phase 4.3. [Báo cáo](../migration/phase-04-03-master-data-review.md)

[Table V1](../../../hrm/src/Model/Table/DisciplineTypesTable.php) · [Entity V1](../../../hrm/src/Model/Entity/DisciplineType.php) · [Controller V1](../../../hrm/src/Controller/DisciplineTypesController.php) · [Controller V2](../../src/Controller/DisciplineTypesController.php)
