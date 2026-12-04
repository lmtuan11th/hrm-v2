# Mapping trường lịch làm việc

Nguồn lưu trữ là `data/reference/hrm.sql`. Hai bảng dùng PK INT UNSIGNED, chỉ mục thường, DATETIME lưu theo giây, cờ xóa mềm và audit chuỗi. Mọi cột ngoài PK có NULL và DEFAULT NULL. Quy tắc bắt buộc của form được đối chiếu với cấu hình và validator V1.

**Nguồn**: [DDL](../../data/reference/hrm.sql) · [AttendanceCatalogConfig](../../../hrm/src/Service/AttendanceCatalogConfig.php) · [AttendanceCatalogService](../../../hrm/src/Service/AttendanceCatalogService.php) · [AttendanceLegacyRoster](../../../hrm/src/Service/AttendanceLegacyRoster.php)

## Rosters

| Cột | Kiểu | Nghĩa và nhãn | Control, yêu cầu và validation | Đơn vị / liên kết / option | Quyền sửa / consumer |
| --- | --- | --- | --- | --- | --- |
| `code` | VARCHAR(32) | Mã | Text, tùy chọn, duy nhất trong bản ghi còn hiệu lực | Mã tự nhập | Có / quản trị |
| `employee_id` | INT UNSIGNED | Nhân viên | Employee Lookup, bắt buộc, ID dương hợp lệ | Employees; lookup theo quyền Rosters | Có / chọn lịch cá nhân |
| `date_start` | DATETIME | Ngày giờ bắt đầu | jqx DateTime, bắt buộc | Giây; giờ ứng dụng | Có / biên đầu |
| `date_end` | DATETIME | Ngày giờ kết thúc | jqx DateTime, bắt buộc khi thêm hoặc gửi trường; ≥ bắt đầu | Giây; giờ ứng dụng | Có / biên cuối, NULL lịch sử có nghĩa mở |
| `roster_type` | VARCHAR(32) | Loại lịch cá nhân | jqx, bắt buộc, Daily/Switch/Off | Danh mục enum V1 | Có / thứ tự chọn lịch |
| `mon_shift_id` | INT UNSIGNED | Ca Thứ Hai | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot theo ngày |
| `tue_shift_id` | INT UNSIGNED | Ca Thứ Ba | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot theo ngày |
| `wed_shift_id` | INT UNSIGNED | Ca Thứ Tư | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot theo ngày |
| `thu_shift_id` | INT UNSIGNED | Ca Thứ Năm | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot theo ngày |
| `fri_shift_id` | INT UNSIGNED | Ca Thứ Sáu | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot theo ngày |
| `sat_shift_id` | INT UNSIGNED | Ca Thứ Bảy | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot theo ngày |
| `sun_shift_id` | INT UNSIGNED | Ca Chủ nhật | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot theo ngày |
| `status` | VARCHAR(32) | Trạng thái | Text, tùy chọn, giữ chuỗi `0` | Mã tự nhập, chưa có enum đã xác minh | Có / quản trị |
| `description` | VARCHAR(100) | Ghi chú | Textarea, tùy chọn | Văn bản | Có / quản trị |

## OrgRosters

| Cột | Kiểu | Nghĩa và nhãn | Control, yêu cầu và validation | Đơn vị / liên kết / option | Quyền sửa / consumer |
| --- | --- | --- | --- | --- | --- |
| `code` | VARCHAR(32) | Mã | Text, tùy chọn, duy nhất trong bản ghi còn hiệu lực | Mã tự nhập | Có / quản trị |
| `org_structure_id` | INT UNSIGNED | Đơn vị tổ chức | Cây chọn đơn, bắt buộc, ID dương hợp lệ | OrgStructures qua OrgStructureHierarchyService | Có / khớp đúng đơn vị của WorkHistory |
| `date_effective` | DATETIME | Ngày giờ hiệu lực | jqx DateTime, bắt buộc, duy nhất theo đơn vị và thời điểm | Giây; giờ ứng dụng | Có / chọn mốc gần nhất tại đầu ngày |
| `mon_shift_id1` | INT UNSIGNED | Ca Thứ Hai, tuần lẻ | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần lẻ |
| `tue_shift_id1` | INT UNSIGNED | Ca Thứ Ba, tuần lẻ | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần lẻ |
| `wed_shift_id1` | INT UNSIGNED | Ca Thứ Tư, tuần lẻ | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần lẻ |
| `thu_shift_id1` | INT UNSIGNED | Ca Thứ Năm, tuần lẻ | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần lẻ |
| `fri_shift_id1` | INT UNSIGNED | Ca Thứ Sáu, tuần lẻ | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần lẻ |
| `sat_shift_id1` | INT UNSIGNED | Ca Thứ Bảy, tuần lẻ | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần lẻ |
| `sun_shift_id1` | INT UNSIGNED | Ca Chủ nhật, tuần lẻ | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần lẻ |
| `mon_shift_id2` | INT UNSIGNED | Ca Thứ Hai, tuần chẵn | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần chẵn |
| `tue_shift_id2` | INT UNSIGNED | Ca Thứ Ba, tuần chẵn | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần chẵn |
| `wed_shift_id2` | INT UNSIGNED | Ca Thứ Tư, tuần chẵn | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần chẵn |
| `thu_shift_id2` | INT UNSIGNED | Ca Thứ Năm, tuần chẵn | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần chẵn |
| `fri_shift_id2` | INT UNSIGNED | Ca Thứ Sáu, tuần chẵn | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần chẵn |
| `sat_shift_id2` | INT UNSIGNED | Ca Thứ Bảy, tuần chẵn | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần chẵn |
| `sun_shift_id2` | INT UNSIGNED | Ca Chủ nhật, tuần chẵn | jqx, tùy chọn, ID dương của ca đang hoạt động khi đổi | Shifts qua OptionService | Có / slot ISO tuần chẵn |
| `status` | VARCHAR(32) | Trạng thái | Text, tùy chọn, giữ chuỗi `0` | Mã tự nhập, chưa có enum đã xác minh | Có / quản trị |
| `description` | VARCHAR(100) | Ghi chú | Textarea, tùy chọn | Văn bản | Có / quản trị |

## Cột hệ thống trên cả hai bảng

| Cột | Kiểu / NULL / default | Ý nghĩa / chỗ sử dụng |
| --- | --- | --- |
| `id` | INT UNSIGNED / NOT NULL / AUTO_INCREMENT | PK, route và định danh lịch sử. |
| `created_by` | VARCHAR(32) / NULL / NULL | Người tạo, V2 ghi ID đăng nhập dưới dạng chuỗi. Giữ nguyên giá trị V1 đã có. |
| `modified_by` | VARCHAR(32) / NULL / NULL | Người cập nhật, V2 ghi ID đăng nhập dưới dạng chuỗi. |
| `created` | DATETIME / NULL / NULL | Thời gian tạo, Timestamp Behavior, đơn vị giây. |
| `modified` | DATETIME / NULL / NULL | Thời gian sửa gồm xóa mềm, Timestamp Behavior, đơn vị giây. |
| `is_deleted` | TINYINT(1) / NULL / NULL | V2 thêm với 0, xóa bằng 1. V1/V2 đọc cả 0 và NULL là còn hiệu lực. |

Các cột hệ thống không có control nhập liệu. Hai bảng lưu ca trực tiếp trên từng cột. Bản DDL và metadata V1 không có bảng con của cấu hình lịch. Quy tắc ứng dụng nằm ở `AttendanceCatalogConfig::get()`, `AttendanceCatalogService::validate()`, `validateReferences()`, `validateDateRanges()`, `checkSameRoster()`, `checkDuplicateDate()` và `AttendanceLegacyRoster::getShifts()`.
