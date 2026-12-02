# Regions — Vùng

## Chức năng và phạm vi

Trang riêng `/regions` trong **Danh mục nhân sự**, tìm mã/tên, làm mới, jqxGrid phân trang và cùng một popup cho thêm/sửa/xem. Dữ liệu danh mục dùng chung theo quyền module. Các nút và menu theo Policy. Danh sách mặc định ID giảm dần. Khi lưu lỗi, popup giữ dữ liệu và đánh dấu field. Khi lưu thành công, đóng popup và tải lại bộ lọc/trang đang dùng. [Mẫu CRUD](../development/hrm-crud-reference.md)

Vùng lưu số thứ tự có dấu và quan hệ logic đến OrgStructures và Provinces. Snapshot không có `region_id` trực tiếp ở Employees, Companies hoặc Locations. Giữ ID/mã vùng hiện hữu và hành vi sắp danh sách ID giảm dần. Phân vùng theo bản ghi liên kết hiện có.

## Schema và vòng đời

Bảng `regions`, `id INT UNSIGNED AUTO_INCREMENT` là PK. Các field bên dưới nullable và mặc định NULL trong schema. Khi tạo, ứng dụng yêu cầu mã và tên. PUT chỉ thay đổi field gửi lên. [DDL tham chiếu](../migration/database-schema-evidence.md#regions)

| Field | Kiểu | Quy tắc |
| --- | --- | --- |
| `code` | VARCHAR(32) | Cắt khoảng trắng đầu/cuối, giữ số 0 đầu |
| `region_name` | VARCHAR(50) | Tên hiển thị |
| `description` | VARCHAR(100) | Ghi chú, rỗng lưu NULL |
| `order_number` | INT signed | Giữ dải hoặc giới hạn cột |

Audit `created_by/modified_by VARCHAR(32)` lấy ID tài khoản ở server và bind theo kiểu chuỗi. Timestamp quản lý `created/modified DATETIME`. `is_deleted` mặc định 0, nullable, 0 và NULL còn hiệu lực. Index mã là index thường. V1 kiểm trùng trên bản ghi còn hiệu lực, lỗi trùng trả 409 `DUPLICATE_CODE`. Ràng buộc đồng thời giữa các writer cần nghiệm thu. Các quan hệ là khóa logic trong DDL tham chiếu.

Xóa mềm giữ ID/mã, cập nhật audit và trả 422 nếu còn bản ghi hiệu lực tham chiếu qua `org_structures.region_id`, `provinces.region_id`. Các tham chiếu đã xóa vẫn giữ trong lịch sử.

## API và quyền

| Method và route | Quyền |
| --- | --- |
| GET `/regions`, `/regions/get-regions`, `/regions/view/{id}` | `regions.view` |
| POST `/regions/add` | `regions.create` |
| PUT `/regions/edit/{id}` | `regions.edit` |
| DELETE `/regions/delete/{id}` | `regions.delete` |

JSON dùng `success` và `data`/ `message`, lỗi bổ sung `error_code` và `errors` theo hợp đồng. ID sai hoặc PUT không có field nghiệp vụ trả 400. Bản ghi không hiện hữu trả 404, thiếu quyền trả 403, lỗi dữ liệu/tham chiếu trả 422. [Quyền và patch](../migration/permission-mapping.md#phase-43--master-data-batch-2)

## Ca nghiệm thu

Kiểm menu/nút và API trực tiếp bằng tài khoản có hoặc thiếu quyền, keyword `0`, reset, popup và gửi lặp, audit giả mạo, bản ghi đã xóa và phép cập nhật partial. Thử thứ tự 0, NULL và giới hạn signed INT. Thử OrgStructures và Provinces đang tham chiếu riêng rẽ. Các kết quả theo môi trường và điều kiện nghiệm thu ở báo cáo Phase 4.3. [Báo cáo](../migration/phase-04-03-master-data-review.md)

[Table V1](../../../hrm/src/Model/Table/RegionsTable.php) · [Entity V1](../../../hrm/src/Model/Entity/Region.php) · [Controller V1](../../../hrm/src/Controller/RegionsController.php) · [Controller V2](../../src/Controller/RegionsController.php)
