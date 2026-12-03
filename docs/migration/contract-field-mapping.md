# Ánh xạ dữ liệu hợp đồng và phụ lục

Snapshot MySQL/MariaDB chứa 43 cột `contracts` và 42 cột `appendix_contracts`. Chữ **Có** trong cột bắt buộc là yêu cầu nghiệp vụ khi tạo hoặc khi sửa chính trường đó. Cột Nullable và Default ghi theo DDL. Cả hai bảng dùng InnoDB, khoá chính đơn tự tăng và các quan hệ logic qua ID.

- **A** là mã nguồn form V1 và quy tắc ghi được nêu đầu mỗi bảng.
- **B** là ánh xạ hệ thống theo Table, Controller và DDL đã liên kết.
- **C** là trường lịch sử có trong DDL và lựa chọn tiền tệ trên form V1. Bản V2 hiển thị ID đã lưu trong phần lương vì snapshot thiếu bảng `currencies`.
- Riêng các trường quan hệ đã lưu, Edit hiển thị tên lịch sử hoặc ID kể cả khi option hiện tại vắng mặt. API kiểm liên kết mới theo cờ 0. Hai ID nhân viên được giới hạn theo `employees.id INT` có dấu, dù cột tham chiếu trên hợp đồng là `INT UNSIGNED`.

## `contracts`

Nguồn A [Form V1](../../../hrm/templates/element/Contracts/form.php) · [Controller V1](../../../hrm/src/Controller/ContractsController.php#L285) · [Input V1](../../../hrm/src/Service/ContractInputService.php)

Nguồn B và C [DDL](../../data/reference/hrm.sql#L743) · [Table V1](../../../hrm/src/Model/Table/ContractsTable.php) · [Table V2](../../src/Model/Table/ContractsTable.php)

| Cột | Kiểu | Nullable | Default | Ý nghĩa | Nhãn | Control | Bắt buộc | Validation / quy tắc | Options | Quyền chỉnh sửa | Nguồn |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | Không | — | Khóa chính hợp đồng lao động, tự tăng | Khóa chính | Hệ thống | Tự tăng | ID số nguyên dương | — | Hệ thống | B |
| `code` | `VARCHAR(32)` | Có | `NULL` | Mã bản ghi hợp đồng | Mã hồ sơ | Text | Tùy chọn | Tối đa 32 ký tự | — | Sửa | A |
| `employee_id` | `INT UNSIGNED` | Có | `NULL` | ID nhân viên có hợp đồng, liên kết logic với employees.id | Nhân viên | Employee Lookup | Có | Nhân viên tồn tại và cờ 0 khi chọn mới | Employees | Sửa theo điều kiện | A |
| `work_history_id` | `INT UNSIGNED` | Có | `NULL` | ID lịch sử công tác của nhân viên | Quá trình công tác | Dropdown phụ thuộc | Tùy chọn | Thuộc nhân viên đã chọn và cờ 0 khi chọn mới | WorkHistories theo Employee | Sửa | A |
| `contract_no` | `VARCHAR(100)` | Có | `NULL` | Số hợp đồng lao động | Số hợp đồng | Text | Có | Tối đa 100 ký tự, kiểm trùng trong `is_deleted = 0` | — | Sửa | A |
| `contract_type_id` | `INT UNSIGNED` | Có | `NULL` | ID loại hợp đồng, liên kết logic với contract_types.id | Loại hợp đồng | Dropdown | Có | ID hợp lệ, cờ 0 khi chọn mới | ContractTypes | Sửa | A |
| `date_signed` | `DATETIME` | Có | `NULL` | Ngày giờ ký hợp đồng | Ngày ký | Ngày | Tùy chọn | Ngày lịch hợp lệ, giữ giờ đã lưu khi đổi ngày | — | Sửa | A |
| `date_start` | `DATETIME` | Có | `NULL` | Ngày giờ bắt đầu hiệu lực hợp đồng | Ngày hiệu lực | Ngày | Có | Ngày lịch hợp lệ, giữ giờ đã lưu khi đổi ngày | — | Sửa | A |
| `date_end` | `DATETIME` | Có | `NULL` | Ngày giờ kết thúc hợp đồng | Ngày kết thúc | Ngày | Tùy chọn | Cùng ngày hoặc sau ngày hiệu lực, giữ giờ đã lưu khi đổi ngày | — | Sửa | A |
| `employee_signed_id` | `INT UNSIGNED` | Có | `NULL` | ID nhân viên đại diện ký hợp đồng | Người ký | Employee Lookup | Tùy chọn | ID Employees, cờ 0 khi chọn mới | Employees | Sửa | A |
| `salary_rank_id` | `INT UNSIGNED` | Có | `NULL` | ID bậc lương | Ngạch lương | Dropdown | Tùy chọn | ID hợp lệ, cờ 0 khi chọn mới | SalaryRanks | Sửa | A |
| `salary_rank_detail_id` | `INT UNSIGNED` | Có | `NULL` | ID chi tiết bậc lương | Bậc lương | Dropdown phụ thuộc | Tùy chọn | ID thuộc ngạch, cờ 0 khi chọn mới | SalaryRankDetails theo ngạch | Sửa | A |
| `basic_salary` | `VARCHAR(100)` | Có | `NULL` | Lương cơ bản; giữ VARCHAR(100) theo dữ liệu gốc | Lương cơ bản | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `salary_currency_id` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của lương cơ bản | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `insurance_salary` | `VARCHAR(100)` | Có | `NULL` | Lương đóng bảo hiểm; giữ VARCHAR(100) theo dữ liệu gốc | Lương đóng bảo hiểm | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `ins_sal_currency_id` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của lương đóng bảo hiểm | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `personal_rate` | `DECIMAL(12,4)` | Có | `NULL` | Tỷ lệ hoặc hệ số cá nhân, cần xác nhận đơn vị tính | Hệ số cá nhân | Text decimal | Tùy chọn | Chuỗi số tối đa 8 chữ số nguyên và 4 thập phân | — | Sửa | A |
| `allowance_currency_id1` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 1 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value1` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 1; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 1 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id2` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 2 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value2` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 2; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 2 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id3` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 3 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value3` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 3; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 3 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id4` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 4 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value4` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 4; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 4 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id5` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 5 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value5` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 5; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 5 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id6` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 6 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value6` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 6; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 6 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id7` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 7 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value7` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 7; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 7 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id8` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 8 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value8` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 8; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 8 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id9` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 9 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value9` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 9; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 9 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `status` | `VARCHAR(32)` | Có | `NULL` | Mã trạng thái hợp đồng | Trạng thái | Text | Tùy chọn | Mã trạng thái lưu trực tiếp, tối đa 32 ký tự | Giá trị đã lưu để lọc | Sửa | A |
| `description` | `VARCHAR(100)` | Có | `NULL` | Mô tả, ghi chú | Ghi chú | Textarea | Tùy chọn | Tối đa 100 ký tự | — | Sửa | A |
| `created_by` | `VARCHAR(32)` | Có | `NULL` | Mã người tạo từ UserCreate của hệ thống SQL Server cũ | Người tạo | Ẩn | Hệ thống | ID phiên đăng nhập ghi dưới dạng chuỗi | Users | Hệ thống | B |
| `modified_by` | `VARCHAR(32)` | Có | `NULL` | Mã người cập nhật từ UserUpdate của hệ thống SQL Server cũ | Người sửa | Ẩn | Hệ thống | ID phiên đăng nhập ghi dưới dạng chuỗi | Users | Hệ thống | B |
| `created` | `DATETIME` | Có | `NULL` | Ngày giờ tạo bản ghi | Thời điểm tạo | Ẩn | Hệ thống | Timestamp lúc tạo | — | Hệ thống | B |
| `modified` | `DATETIME` | Có | `NULL` | Ngày giờ cập nhật bản ghi | Thời điểm sửa | Ẩn | Hệ thống | Timestamp lúc lưu hoặc xóa mềm | — | Hệ thống | B |
| `is_deleted` | `TINYINT(1)` | Có | `0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa | Cờ xóa | Ẩn | Hệ thống | Cờ 0 khi tạo, 1 khi xóa, chỉ đọc bản ghi cờ 0 | — | Hệ thống | B |
| `file_attached` | `VARCHAR(500)` | Có | `NULL` | Thông tin hoặc đường dẫn tệp hợp đồng đính kèm | Tệp đính kèm (tham chiếu) | Text | Tùy chọn | Tối đa 500 ký tự, dữ liệu văn bản | — | Sửa | A |

Chỉ mục thường theo mã, số hợp đồng, `(employee_id, date_start)`, `(contract_type_id, status)`, `(date_end, is_deleted)` và `work_history_id`. Kiểm trùng số đang hiệu lực ở ứng dụng.

## `appendix_contracts`

Nguồn A [Form V1](../../../hrm/templates/element/Contracts/appendix_form.php) · [Controller V1](../../../hrm/src/Controller/AppendixContractsController.php#L120) · [Input V1](../../../hrm/src/Service/ContractInputService.php)

Nguồn B và C [DDL](../../data/reference/hrm.sql#L48) · [Table V1](../../../hrm/src/Model/Table/AppendixContractsTable.php) · [Table V2](../../src/Model/Table/AppendixContractsTable.php)

| Cột | Kiểu | Nullable | Default | Ý nghĩa | Nhãn | Control | Bắt buộc | Validation / quy tắc | Options | Quyền chỉnh sửa | Nguồn |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | Không | — | Khóa chính phụ lục hợp đồng, tự tăng | Khóa chính | Hệ thống | Tự tăng | ID số nguyên dương | — | Hệ thống | B |
| `code` | `VARCHAR(32)` | Có | `NULL` | Mã bản ghi phụ lục hợp đồng | Mã hồ sơ | Text | Tùy chọn | Tối đa 32 ký tự | — | Sửa | A |
| `employee_id` | `INT UNSIGNED` | Có | `NULL` | ID nhân viên được lập phụ lục hợp đồng | Nhân viên | Ngữ cảnh cha | Có | Lấy từ hợp đồng cha, kiểm nhất quán | Contracts → Employees | Hệ thống | B |
| `work_history_id` | `INT UNSIGNED` | Có | `NULL` | ID lịch sử công tác của nhân viên | Quá trình công tác | Ẩn ở popup | Tùy chọn | Mặc định từ cha khi Add, override qua API hợp lệ theo cùng Employee | WorkHistories theo Employee | API | A |
| `contract_id` | `INT UNSIGNED` | Có | `NULL` | ID hợp đồng gốc, liên kết logic với contracts.id | Hợp đồng gốc | Ngữ cảnh cha | Có | ID của cha đang hiệu lực trong URL | Contracts | Hệ thống | B |
| `appendix_contract_type_id` | `INT UNSIGNED` | Có | `NULL` | ID loại phụ lục, liên kết logic với app_contract_types.id | Loại phụ lục | Dropdown | Có | ID hợp lệ, cờ 0 khi chọn mới | AppContractTypes | Sửa | A |
| `date_effect` | `DATETIME` | Có | `NULL` | Ngày giờ phụ lục bắt đầu hiệu lực | Ngày hiệu lực | Ngày | Có | Ngày lịch hợp lệ, giữ giờ đã lưu khi đổi ngày | — | Sửa | A |
| `date_end` | `DATETIME` | Có | `NULL` | Ngày giờ kết thúc hiệu lực phụ lục | Ngày kết thúc | Ngày | Tùy chọn | Cùng ngày hoặc sau ngày hiệu lực, giữ giờ đã lưu khi đổi ngày | — | Sửa | A |
| `date_signed` | `DATETIME` | Có | `NULL` | Ngày giờ ký phụ lục hợp đồng | Ngày ký | Ngày | Tùy chọn | Ngày lịch hợp lệ, giữ giờ đã lưu khi đổi ngày | — | Sửa | A |
| `employee_signed_id` | `INT UNSIGNED` | Có | `NULL` | ID nhân viên đại diện ký phụ lục | Người ký | Employee Lookup | Tùy chọn | ID Employees, cờ 0 khi chọn mới | Employees | Sửa | A |
| `salary_rank_id` | `INT UNSIGNED` | Có | `NULL` | ID bậc lương áp dụng trong phụ lục | Ngạch lương | Dropdown | Tùy chọn | ID hợp lệ, cờ 0 khi chọn mới | SalaryRanks | Sửa | A |
| `salary_rank_detail_id` | `INT UNSIGNED` | Có | `NULL` | ID chi tiết bậc lương áp dụng trong phụ lục | Bậc lương | Dropdown phụ thuộc | Tùy chọn | ID thuộc ngạch, cờ 0 khi chọn mới | SalaryRankDetails theo ngạch | Sửa | A |
| `basic_salary` | `VARCHAR(100)` | Có | `NULL` | Lương cơ bản trong phụ lục; giữ VARCHAR(100) theo dữ liệu gốc | Lương cơ bản | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `salary_currency_id` | `INT UNSIGNED` | Có | `NULL` | ID tiền tệ của lương cơ bản trong phụ lục | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `insurance_salary` | `VARCHAR(100)` | Có | `NULL` | Lương đóng bảo hiểm trong phụ lục; giữ VARCHAR(100) | Lương đóng bảo hiểm | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `ins_sal_currency_id` | `INT UNSIGNED` | Có | `NULL` | ID tiền tệ của lương đóng bảo hiểm trong phụ lục | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `personal_rate` | `DECIMAL(12,4)` | Có | `NULL` | Tỷ lệ hoặc hệ số cá nhân trong phụ lục, cần xác nhận đơn vị tính | Hệ số cá nhân | Text decimal | Tùy chọn | Chuỗi số tối đa 8 chữ số nguyên và 4 thập phân | — | Sửa | A |
| `allowance_currency_id1` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 1 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value1` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 1; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 1 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id2` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 2 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value2` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 2; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 2 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id3` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 3 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value3` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 3; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 3 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id4` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 4 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value4` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 4; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 4 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id5` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 5 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value5` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 5; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 5 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id6` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 6 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value6` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 6; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 6 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id7` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 7 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value7` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 7; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 7 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id8` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 8 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value8` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 8; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 8 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `allowance_currency_id9` | `INT UNSIGNED` | Có | `NULL` | ID loại tiền tệ của khoản phụ cấp số 9 | Mã tiền tệ | Output | Tùy chọn | Giữ ID đã lưu | Currencies chưa xác minh | Chỉ đọc | C |
| `allowance_value9` | `VARCHAR(100)` | Có | `NULL` | Giá trị khoản phụ cấp số 9; giữ VARCHAR(100) theo dữ liệu gốc | Phụ cấp 9 | Text tiền | Tùy chọn | VARCHAR tối đa 100 ký tự sau bỏ dấu nhóm cho chuỗi tiền chuẩn | — | Sửa | A |
| `description` | `VARCHAR(100)` | Có | `NULL` | Mô tả, ghi chú | Ghi chú | Textarea | Tùy chọn | Tối đa 100 ký tự | — | Sửa | A |
| `created_by` | `VARCHAR(32)` | Có | `NULL` | Mã người tạo từ UserCreate của hệ thống SQL Server cũ | Người tạo | Ẩn | Hệ thống | ID phiên đăng nhập ghi dưới dạng chuỗi | Users | Hệ thống | B |
| `modified_by` | `VARCHAR(32)` | Có | `NULL` | Mã người cập nhật từ UserUpdate của hệ thống SQL Server cũ | Người sửa | Ẩn | Hệ thống | ID phiên đăng nhập ghi dưới dạng chuỗi | Users | Hệ thống | B |
| `created` | `DATETIME` | Có | `NULL` | Ngày giờ tạo bản ghi | Thời điểm tạo | Ẩn | Hệ thống | Timestamp lúc tạo | — | Hệ thống | B |
| `modified` | `DATETIME` | Có | `NULL` | Ngày giờ cập nhật bản ghi | Thời điểm sửa | Ẩn | Hệ thống | Timestamp lúc lưu hoặc xóa mềm | — | Hệ thống | B |
| `is_deleted` | `TINYINT(1)` | Có | `0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa | Cờ xóa | Ẩn | Hệ thống | Cờ 0 khi tạo, 1 khi xóa, chỉ đọc bản ghi cờ 0 | — | Hệ thống | B |
| `file_attached` | `VARCHAR(500)` | Có | `NULL` | Thông tin hoặc đường dẫn tệp phụ lục đính kèm | Tệp đính kèm (tham chiếu) | Text | Tùy chọn | Tối đa 500 ký tự, dữ liệu văn bản | — | Sửa | A |

Chỉ mục thường theo mã, `(contract_id, date_effect)`, `(employee_id, date_effect)` và loại phụ lục.

Xem thêm [Nghiệp vụ hợp đồng](../business/contract-management.md), [Hiệu lực](../business/contract-effective-dates.md) và [Nguồn Payroll](../business/payroll-source-data.md).

Phase 8.9 đối chiếu 22 cột tiền tệ với hai form V1. Mỗi cột giữ `INT UNSIGNED NULL`. Chính sách gợi ý mặc định chỉ áp dụng Add khi được bật, không thay các ID đã có trên Edit/View. [Báo cáo refinement](phase-08-09-contract-refinement-review.md)
