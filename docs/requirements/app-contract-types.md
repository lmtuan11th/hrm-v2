# AppContractTypes — Loại phụ lục hợp đồng

## Chức năng và phạm vi

Trang riêng `/app-contract-types` trong **Danh mục nhân sự**, tìm mã/tên, làm mới, jqxGrid phân trang và cùng một popup cho thêm/sửa/xem. Dữ liệu danh mục dùng chung theo quyền module. Các nút và menu theo Policy. Danh sách mặc định ID giảm dần. Khi lưu lỗi, popup giữ dữ liệu và đánh dấu field. Khi lưu thành công, đóng popup và tải lại bộ lọc/trang đang dùng. [Mẫu CRUD](../development/hrm-crud-reference.md)

AppendixContracts chọn loại qua `appendix_contract_type_id`. Ngày hiệu lực, lương, bảo hiểm và các giá trị bổ sung thuộc dữ liệu phụ lục theo form/ContractInputService. Bản ghi danh mục giữ `export_id` chỉ đọc tới khi xác minh được bảng cấu hình biểu mẫu.

## Schema và vòng đời

Bảng `app_contract_types`, `id INT UNSIGNED AUTO_INCREMENT` là PK. Các field bên dưới nullable và mặc định NULL trong schema. Khi tạo, ứng dụng yêu cầu mã và tên. PUT chỉ thay đổi field gửi lên. [DDL tham chiếu](../migration/database-schema-evidence.md#app_contract_types)

| Field | Kiểu | Quy tắc |
| --- | --- | --- |
| `code` | VARCHAR(32) | Cắt khoảng trắng đầu/cuối, giữ số 0 đầu |
| `app_contract_type_name` | VARCHAR(100) | Tên hiển thị |
| `app_contract_type` | VARCHAR(32) | NULL hoặc mã enum `Extend`, `SalPromotion`, `Transfer` sau khi bổ sung cột |
| `description` | VARCHAR(100) | Ghi chú, rỗng lưu NULL |
| `export_id` | INT UNSIGNED | Đọc giá trị hiện có |

Audit `created_by/modified_by VARCHAR(32)` lấy ID tài khoản ở server và bind theo kiểu chuỗi. Timestamp quản lý `created/modified DATETIME`. `is_deleted` mặc định 0, nullable, 0 và NULL còn hiệu lực. Snapshot chỉ có index thường cho mã. V1 dùng danh mục qua lookup, với các mã đang tồn tại được giữ theo ID. Các quan hệ là khóa logic trong DDL tham chiếu.

Xóa mềm giữ ID/mã, cập nhật audit và trả 422 nếu còn bản ghi hiệu lực tham chiếu qua `appendix_contracts.appendix_contract_type_id`. Các tham chiếu đã xóa vẫn giữ trong lịch sử.

## API và quyền

| Method và route | Quyền |
| --- | --- |
| GET `/app-contract-types`, `/app-contract-types/get-app-contract-types`, `/app-contract-types/view/{id}` | `app_contract_types.view` |
| GET `/app-contract-types/preview/{appContractType}` | `app_contract_types.view` |
| POST `/app-contract-types/add` | `app_contract_types.create` |
| PUT `/app-contract-types/edit/{id}` | `app_contract_types.edit` |
| DELETE `/app-contract-types/delete/{id}` | `app_contract_types.delete` |

JSON dùng `success` và `data`/ `message`, lỗi bổ sung `error_code` và `errors` theo hợp đồng. ID sai hoặc PUT không có field nghiệp vụ trả 400. Bản ghi không hiện hữu trả 404, thiếu quyền trả 403, lỗi dữ liệu/tham chiếu trả 422. [Quyền và patch](../migration/permission-mapping.md#phase-43--master-data-batch-2)

## Ca nghiệm thu

Kiểm menu/nút và API trực tiếp bằng tài khoản có hoặc thiếu quyền, keyword `0`, reset, popup và gửi lặp, audit giả mạo, bản ghi đã xóa và phép cập nhật partial. Thử tham chiếu bằng chính `appendix_contract_type_id`, hiển thị `export_id` lịch sử và từ chối ghi field chỉ đọc. Các kết quả theo môi trường và điều kiện nghiệm thu ở báo cáo Phase 4.3. [Báo cáo](../migration/phase-04-03-master-data-review.md)

[Table V1](../../../hrm/src/Model/Table/AppContractTypesTable.php) · [Entity V1](../../../hrm/src/Model/Entity/AppContractType.php) · [OptionService V1](../../../hrm/src/Service/OptionService.php) · [Controller V2](../../src/Controller/AppContractTypesController.php)
