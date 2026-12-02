# RewardTypes — Loại khen thưởng

## Chức năng và phạm vi

Trang riêng `/reward-types` trong **Danh mục nhân sự**, tìm mã/tên, làm mới, jqxGrid phân trang và cùng một popup cho thêm/sửa/xem. Dữ liệu danh mục dùng chung theo quyền module. Các nút và menu theo Policy. Danh sách mặc định ID giảm dần. Khi lưu lỗi, popup giữ dữ liệu và đánh dấu field. Khi lưu thành công, đóng popup và tải lại bộ lọc/trang đang dùng. [Mẫu CRUD](../development/hrm-crud-reference.md)

Loại khen thưởng được Rewards chọn theo `reward_type_id`. Tiền thưởng và nhân viên nằm ở hồ sơ Rewards. Bảng danh mục có mã, tên, mô tả và cờ xóa mềm. Dòng xóa mềm tiếp tục giữ mã đã cấp.

## Schema và vòng đời

Bảng `reward_types`, `id INT signed AUTO_INCREMENT` là PK. Các field bên dưới nullable và mặc định NULL trong schema. Khi tạo, ứng dụng yêu cầu mã và tên. PUT chỉ thay đổi field gửi lên. [DDL tham chiếu](../migration/database-schema-evidence.md#reward_types)

| Field | Kiểu | Quy tắc |
| --- | --- | --- |
| `code` | VARCHAR(32) | Cắt khoảng trắng đầu/cuối, giữ số 0 đầu |
| `reward_type_name` | VARCHAR(50) | Tên hiển thị |
| `description` | VARCHAR(100) | Ghi chú, rỗng lưu NULL |

Audit `created_by/modified_by VARCHAR(32)` lấy ID tài khoản ở server và bind theo kiểu chuỗi. Timestamp quản lý `created/modified DATETIME`. `is_deleted` mặc định 0, NOT NULL, 0 còn hiệu lực. Unique vật lý `uq_reward_types_code` giữ mã của dòng đã xóa, lỗi trùng trả 409 `DUPLICATE_CODE`. Các quan hệ là khóa logic trong DDL tham chiếu.

Xóa mềm giữ ID/mã, cập nhật audit và trả 422 nếu còn bản ghi hiệu lực tham chiếu qua `rewards.reward_type_id`. Các tham chiếu đã xóa vẫn giữ trong lịch sử.

## API và quyền

| Method và route | Quyền |
| --- | --- |
| GET `/reward-types`, `/reward-types/get-reward-types`, `/reward-types/view/{id}` | `reward_types.view` |
| POST `/reward-types/add` | `reward_types.create` |
| PUT `/reward-types/edit/{id}` | `reward_types.edit` |
| DELETE `/reward-types/delete/{id}` | `reward_types.delete` |

JSON dùng `success` và `data`/ `message`, lỗi bổ sung `error_code` và `errors` theo hợp đồng. ID sai hoặc PUT không có field nghiệp vụ trả 400. Bản ghi không hiện hữu trả 404, thiếu quyền trả 403, lỗi dữ liệu/tham chiếu trả 422. [Quyền và patch](../migration/permission-mapping.md#phase-43--master-data-batch-2)

## Ca nghiệm thu

Kiểm menu/nút và API trực tiếp bằng tài khoản có hoặc thiếu quyền, keyword `0`, reset, popup và gửi lặp, audit giả mạo, bản ghi đã xóa và phép cập nhật partial. Thử `reward_type_id` ở hồ sơ Rewards còn hiệu lực và mã trùng với dòng đã xóa. Các kết quả theo môi trường và điều kiện nghiệm thu ở báo cáo Phase 4.3. [Báo cáo](../migration/phase-04-03-master-data-review.md)

[Table V1](../../../hrm/src/Model/Table/RewardTypesTable.php) · [Entity V1](../../../hrm/src/Model/Entity/RewardType.php) · [Controller V1](../../../hrm/src/Controller/RewardTypesController.php) · [Controller V2](../../src/Controller/RewardTypesController.php)
