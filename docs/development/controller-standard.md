# Chuẩn controller và ORM

DemoCategories là mẫu CRUD một bảng. Đọc schema và quan hệ thực tế trước khi áp dụng cho module khác. Xác định scope bản ghi, field được phép xem, unique, trạng thái, quy tắc xóa và yêu cầu ghi đồng thời.

| Tác vụ | HTTP | Authorization action | Mã quyền |
| --- | --- | --- | --- |
| Trang quản lý | GET | `index` | `module.view` |
| Danh sách và chi tiết | GET | `view` | `module.view` |
| Tạo | POST | `add` | `module.create` |
| Cập nhật một phần | PUT | `edit` | `module.edit` |
| Xóa | DELETE | `delete` | `module.delete` |

- Dùng `allowMethod`, lấy Table, authorize trước khi truy vấn/ghi. Policy CRUD kế thừa `CrudTablePolicy` và khai báo prefix. `getCrudPermissions()` hỗ trợ menu/nút theo quyền. Scope bản ghi phải được áp dụng vào các truy vấn theo yêu cầu nghiệp vụ.
- Controller giữ allowlist input và projection output. Entity mặc định chặn mass assignment, chỉ mở trường ghi. Không nhận ID, audit, timestamp hoặc cờ xóa từ client. PUT giữ các trường bỏ qua và trả 400 nếu không còn trường hợp lệ.
- Table quản lý marshalling, Validator, finder, RulesChecker và Timestamp. Giữ đúng 0, chuỗi rỗng và null. Chỉ dùng `normalizeTextFields()` với text không nullable theo hợp đồng helper. Mật khẩu được xử lý qua luồng Users.
- Tái sử dụng `setJsonResponse()`, `getStringQueryFilters()`, `isValidIntegerId()`, `applyAuditFields()`, `setEntityErrorResponse()` và `findMysqlDuplicateKey()` khi phù hợp. Giới hạn actor và ID theo schema. Validation lỗi trả 422 có `errors` theo field.
- Mã trùng qua rule `uniqueCode` và unique index đã xác nhận cùng trả `409 DUPLICATE_CODE`. Xung đột unique khác giữ mã lỗi phù hợp. Lỗi hệ thống được xử lý bởi middleware.
- Giữ save atomic của ORM cho thao tác một bảng. Khi cần kiểm tra rồi ghi cùng bản ghi hoặc nhiều bảng, dùng cùng connection và transaction. DemoCategories khóa bản ghi còn hiển thị trên connection ghi khi edit/xóa mềm. Các module có tham chiếu cần đặc tả điều kiện xóa trước khi áp dụng mẫu.

Success dùng `success` và `data` hoặc `message` theo action. Lỗi dùng `success: false`, `message`, `error_code` và `errors` khi có validation. [Hợp đồng lỗi API](api-error-integration.md).
