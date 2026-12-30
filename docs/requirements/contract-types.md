# ContractTypes — Loại hợp đồng

## Chức năng và phạm vi

Trang riêng `/contract-types` trong **Danh mục nhân sự**, tìm mã/tên, làm mới, jqxGrid phân trang và cùng một popup cho thêm/sửa/xem. Dữ liệu danh mục dùng chung theo quyền module. Các nút và menu theo Policy. Danh sách mặc định ID giảm dần. Khi lưu lỗi, popup giữ dữ liệu và đánh dấu field. Khi lưu thành công, đóng popup và tải lại bộ lọc/trang đang dùng. [Mẫu CRUD](../development/hrm-crud-reference.md)

Contracts dùng `contract_type_id` để chọn loại. ContractInputService và form hợp đồng lưu ngày, lương, ngạch/bậc và trạng thái theo hồ sơ hợp đồng. `contract_type` lưu mã chuỗi theo [Enum ContractType](../../src/Enum/ContractType.php). Dropdown hiển thị nhãn tiếng Việt. Mã lịch sử chưa hỗ trợ vẫn hiển thị và được giữ khi sửa trường khác. Thời hạn lưu chuỗi DECIMAL, ba cờ bảo hiểm giữ NULL/0/1, số ngày cảnh báo là số nguyên có dấu. Loại kế tiếp tham chiếu `contract_types.id`, danh mục khác còn hiệu lực tham chiếu loại này sẽ chặn xóa. `export_id` chỉ đọc vì chưa xác minh được bảng cấu hình biểu mẫu.

## Schema và vòng đời

Bảng `contract_types`, `id INT UNSIGNED AUTO_INCREMENT` là PK. Các field bên dưới nullable và mặc định NULL trong schema. Khi tạo, ứng dụng yêu cầu mã và tên. PUT chỉ thay đổi field gửi lên. [DDL tham chiếu](../migration/database-schema-evidence.md#contract_types)

| Field | Kiểu | Quy tắc |
| --- | --- | --- |
| `code` | VARCHAR(32) | Cắt khoảng trắng đầu/cuối, giữ số 0 đầu |
| `contract_type_name` | VARCHAR(100) | Tên hiển thị |
| `description` | VARCHAR(100) | Ghi chú, rỗng lưu NULL |
| `contract_type` | VARCHAR(32) | NULL hoặc `Probation`, `FixedTerm`, `Indefinite` |
| `duration_month` | DECIMAL(10,2) | Nhập và xuất dạng chuỗi |
| `is_social_ins` | TINYINT(1) | Ba trạng thái NULL/0/1 |
| `is_health_ins` | TINYINT(1) | Ba trạng thái NULL/0/1 |
| `is_un_employ_ins` | TINYINT(1) | Ba trạng thái NULL/0/1 |
| `next_contract_id` | INT UNSIGNED | Lookup ContractTypes |
| `day_expire_warning` | INT signed | Giữ dải hoặc giới hạn cột |
| `export_id` | INT UNSIGNED | Đọc giá trị hiện có |

Audit `created_by/modified_by VARCHAR(32)` lấy ID tài khoản ở server và bind theo kiểu chuỗi. Timestamp quản lý `created/modified DATETIME`. `is_deleted` mặc định 0, nullable, 0 và NULL còn hiệu lực. Snapshot chỉ có index thường cho mã. V1 dùng danh mục qua lookup, với các mã đang tồn tại được giữ theo ID. Có index `idx_contract_types_next`. Các quan hệ là khóa logic trong DDL tham chiếu.

Xóa mềm giữ ID/mã, cập nhật audit và trả 422 nếu còn bản ghi hiệu lực tham chiếu qua `contracts.contract_type_id`, `contract_types.next_contract_id`. Các tham chiếu đã xóa vẫn giữ trong lịch sử.

## API và quyền

| Method và route | Quyền |
| --- | --- |
| GET `/contract-types`, `/contract-types/get-contract-types`, `/contract-types/view/{id}` | `contract_types.view` |
| GET `/contract-types/get-options` | `contract_types.view` |
| GET `/contract-types/preview/{contractType}` | `contract_types.view` |
| POST `/contract-types/add` | `contract_types.create` |
| PUT `/contract-types/edit/{id}` | `contract_types.edit` |
| DELETE `/contract-types/delete/{id}` | `contract_types.delete` |

JSON dùng `success` và `data`/ `message`, lỗi bổ sung `error_code` và `errors` theo hợp đồng. ID sai hoặc PUT không có field nghiệp vụ trả 400. Bản ghi không hiện hữu trả 404, thiếu quyền trả 403, lỗi dữ liệu/tham chiếu trả 422. [Quyền và patch](../migration/permission-mapping.md#phase-43--master-data-batch-2)

## Ca nghiệm thu

Kiểm menu/nút và API trực tiếp bằng tài khoản có hoặc thiếu quyền, keyword `0`, reset, popup và gửi lặp, audit giả mạo, bản ghi đã xóa và phép cập nhật partial. Thử thời hạn 0, 2 chữ số thập phân và vượt scale, cờ bảo hiểm 0/NULL, mã phân loại legacy, giá trị cảnh báo 0, loại kế tiếp và tham chiếu từ Contracts. Kiểm payload giả `export_id`. Các kết quả theo môi trường và điều kiện nghiệm thu ở báo cáo Phase 4.3. [Báo cáo](../migration/phase-04-03-master-data-review.md)

[Table V1](../../../hrm/src/Model/Table/ContractTypesTable.php) · [Entity V1](../../../hrm/src/Model/Entity/ContractType.php) · [OptionService V1](../../../hrm/src/Service/OptionService.php) · [Controller V2](../../src/Controller/ContractTypesController.php)
