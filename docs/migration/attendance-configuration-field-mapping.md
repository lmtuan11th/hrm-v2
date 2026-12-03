# Ánh xạ cấu hình chấm công

Mapping bao phủ 96 cột của bốn module ghi và 12 cột Holidays tham chiếu. Đọc Nullable/Default theo DDL, yêu cầu nhập theo nghiệp vụ khi tạo hoặc sửa field. Các tên đơn vị chưa được xác nhận giữ nguyên dữ liệu. Các trường cấu hình chưa thấy consumer chỉ được lưu để tương thích.

**Nguồn và ký hiệu**

- T/S/G dùng [AttendanceCatalogConfig](../../../hrm/src/Service/AttendanceCatalogConfig.php), [AttendanceCatalogService::validate](../../../hrm/src/Service/AttendanceCatalogService.php) và DDL từng bảng. L dùng [LeaveTypesTable::validationDefault](../../../hrm/src/Model/Table/LeaveTypesTable.php) và consumer. H chỉ đọc theo [WorkdayAnalysisService::analyse](../../../hrm/src/Service/WorkdayAnalysisService.php#L54) và [AttendanceCalculationService::calculate](../../../hrm/src/Service/AttendanceCalculationService.php#L88).
- W là [AttendanceLegacyWorkday](../../../hrm/src/Service/AttendanceLegacyWorkday.php) và [WorkdayAnalysisService](../../../hrm/src/Service/WorkdayAnalysisService.php). A là [AttendanceLegacyEngine](../../../hrm/src/Service/AttendanceLegacyEngine.php) và [AttendanceCalculationService](../../../hrm/src/Service/AttendanceCalculationService.php). P là [AttendanceLegacyPeriod::build](../../../hrm/src/Service/AttendanceLegacyPeriod.php#L13). R là [AttendanceLegacyRoster::getShiftTimes](../../../hrm/src/Service/AttendanceLegacyRoster.php#L73). G trong cột consumer là [AttendanceLegacyGrade::available](../../../hrm/src/Service/AttendanceLegacyGrade.php#L14). D là [DutyCreditEngine](../../../hrm/src/Service/DutyCreditEngine.php) và [DutyCatalogService](../../../hrm/src/Service/DutyCatalogService.php#L299).

## AttGradeTypes — Loại phương thức tính công

[DDL `att_grade_types`](../../data/reference/hrm.sql#L106)

| Cột | Kiểu | Nullable | Default | Nhãn | Ý nghĩa | Control | Bắt buộc | Validation | Đơn vị | Options | Ghi | Consumer | Nguồn |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | Không | Tự tăng | Khóa chính | Khóa chính loại phương thức tính công | Hệ thống | — | AUTO_INCREMENT | ID | — | Hệ thống | Liên kết bản ghi | T |
| `code` | `VARCHAR(32)` | Có | NULL | Mã phương thức | Mã phương thức tính công | Text | Có | UTF-8, tối đa 32 ký tự, kiểm trùng đang hiệu lực | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `att_grade_name` | `VARCHAR(100)` | Có | NULL | Tên phương thức | Tên phương thức tính công | Text | Có | UTF-8, tối đa 100 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `std_work_day` | `VARCHAR(1000)` | Có | NULL | Biểu thức công chuẩn | Biểu thức tính số ngày công chuẩn trong kỳ | Textarea | Tùy chọn | UTF-8, tối đa 1000 ký tự | — | — | Sửa | A, D · công chuẩn | T |
| `w_from` | `INT` | Có | NULL | Bắt đầu kỳ công (ngày) | Ngày bắt đầu kỳ tính công theo cấu hình | Text số nguyên | Tùy chọn | Số nguyên 1–31 | Ngày trong tháng | — | Sửa | P · kỳ công | T |
| `w_end` | `INT` | Có | NULL | Kết thúc kỳ công (ngày) | Ngày kết thúc kỳ tính công theo cấu hình | Text số nguyên | Tùy chọn | Số nguyên 1–31 | Ngày trong tháng | — | Sửa | P, W · kỳ công/cửa tạm tính | T |
| `ot_from` | `INT` | Có | NULL | Bắt đầu kỳ tăng ca (ngày) | Ngày bắt đầu kỳ tổng hợp tăng ca | Text số nguyên | Tùy chọn | Số nguyên 1–31 | Ngày trong tháng | — | Sửa | P · kỳ OT | T |
| `ot_end` | `INT` | Có | NULL | Kết thúc kỳ tăng ca (ngày) | Ngày kết thúc kỳ tổng hợp tăng ca | Text số nguyên | Tùy chọn | Số nguyên 1–31 | Ngày trong tháng | — | Sửa | P · kỳ OT | T |
| `l_from` | `INT` | Có | NULL | Bắt đầu kỳ phép (ngày) | Ngày bắt đầu kỳ tổng hợp nghỉ phép | Text số nguyên | Tùy chọn | Số nguyên 1–31 | Ngày trong tháng | — | Sửa | P · kỳ phép | T |
| `l_end` | `INT` | Có | NULL | Kết thúc kỳ phép (ngày) | Ngày kết thúc kỳ tổng hợp nghỉ phép | Text số nguyên | Tùy chọn | Số nguyên 1–31 | Ngày trong tháng | — | Sửa | P · kỳ phép | T |
| `w_closed` | `INT` | Có | NULL | Ngày chốt công | Cấu hình ngày chốt kỳ công, cần xác nhận giá trị | Text số nguyên | Tùy chọn | INT có dấu theo schema | Ngày theo cấu hình | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `w_deposit` | `INT` | Có | NULL | Ngày tạm tính công | Cấu hình ngày tạm tính hoặc ứng công, cần xác nhận giá trị | Text số nguyên | Tùy chọn | INT có dấu theo schema | Ngày theo cấu hình | — | Sửa | W · khi thiếu IN/OUT | T |
| `method_count_type` | `VARCHAR(32)` | Có | NULL | Cách tính công | Mã phương pháp cộng hoặc trừ công | Dropdown Jqx | Tùy chọn | Enum V1 | — | Addition / Subtraction | Sửa | A, D · Cộng/Trừ | T |
| `min_work_day` | `DECIMAL(10,2)` | Có | NULL | Công tối thiểu | Số công tối thiểu theo cấu hình | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Công | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `tracking_method_type` | `VARCHAR(32)` | Có | NULL | Ghi nhận công | Mã phương thức theo dõi công, ví dụ không quẹt thẻ | Dropdown Jqx | Tùy chọn | Enum V1 | — | InOut / NoInOut | Sửa | W, A, D · có/không quẹt | T |
| `is_overtime` | `TINYINT(1)` | Có | NULL | Áp dụng tăng ca | Cờ cho phép hoặc áp dụng tăng ca | Dropdown | Tùy chọn | 0, 1 hoặc NULL | Cờ 0/1 | Không / Có / Chưa chọn | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `annual_leave_on_year` | `DECIMAL(10,2)` | Có | NULL | Phép năm (ngày) | Số ngày phép năm theo cấu hình | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Ngày | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `annual_seniority_year` | `DECIMAL(10,2)` | Có | NULL | Mốc thâm niên (năm) | Mốc thâm niên tính phép năm theo cấu hình | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Năm theo metadata | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `annual_seniority_type` | `VARCHAR(32)` | Có | NULL | Mã quy tắc thâm niên | Mã quy tắc hoặc loại thâm niên tính phép | Text | Tùy chọn | UTF-8, tối đa 32 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `annual_leave_formula` | `VARCHAR(1000)` | Có | NULL | Công thức phép năm | Biểu thức tính phép năm | Textarea | Tùy chọn | UTF-8, tối đa 1000 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `is_annual_probation` | `TINYINT(1)` | Có | NULL | Tính phép trong thử việc | Cờ áp dụng phép năm trong thử việc | Dropdown | Tùy chọn | 0, 1 hoặc NULL | Cờ 0/1 | Không / Có / Chưa chọn | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `annual_is_advance` | `TINYINT(1)` | Có | NULL | Cho phép ứng trước | Cờ cho phép ứng trước phép năm | Dropdown | Tùy chọn | 0, 1 hoặc NULL | Cờ 0/1 | Không / Có / Chưa chọn | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `annual_advance_no` | `DECIMAL(10,2)` | Có | NULL | Phép ứng trước (ngày) | Số ngày phép được ứng trước theo cấu hình | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Ngày | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `shift_monday_id` | `INT UNSIGNED` | Có | NULL | Thứ hai | ID ca mặc định thứ Hai | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | shifts | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `shift_tuesday_id` | `INT UNSIGNED` | Có | NULL | Thứ ba | ID ca mặc định thứ Ba | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | shifts | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `shift_wednesday_id` | `INT UNSIGNED` | Có | NULL | Thứ tư | ID ca mặc định thứ Tư | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | shifts | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `shift_thursday_id` | `INT UNSIGNED` | Có | NULL | Thứ năm | ID ca mặc định thứ Năm | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | shifts | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `shift_friday_id` | `INT UNSIGNED` | Có | NULL | Thứ sáu | ID ca mặc định thứ Sáu | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | shifts | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `shift_saturday_id` | `INT UNSIGNED` | Có | NULL | Thứ bảy | ID ca mặc định thứ Bảy | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | shifts | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `shift_sunday_id` | `INT UNSIGNED` | Có | NULL | Chủ nhật | ID ca mặc định Chủ nhật | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | shifts | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `late_min_formular` | `VARCHAR(300)` | Có | NULL | Công thức làm tròn trễ (phút) | Biểu thức làm tròn số phút đi trễ, giữ nguyên tên gốc Formular | Textarea | Tùy chọn | UTF-8, tối đa 300 ký tự | — | — | Sửa | W · phút trễ | T |
| `early_min_formular` | `VARCHAR(300)` | Có | NULL | Công thức làm tròn sớm (phút) | Biểu thức làm tròn số phút về sớm, giữ nguyên tên gốc Formular | Textarea | Tùy chọn | UTF-8, tối đa 300 ký tự | — | — | Sửa | W · phút sớm | T |
| `miss_in_out_leave_id` | `INT UNSIGNED` | Có | NULL | Loại phép khi thiếu IN/OUT | ID loại nghỉ tự động khi thiếu giờ vào hoặc ra | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | leave_types | Sửa | A · thiếu lượt | T |
| `pregnant_leave_id` | `INT UNSIGNED` | Có | NULL | Loại phép thai sản | ID loại nghỉ tự động cho kỳ thai sản | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | leave_types | Sửa | W, A · thai sản | T |
| `business_leave_id` | `INT UNSIGNED` | Có | NULL | Loại phép công tác | ID loại nghỉ tự động khi đi công tác | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | leave_types | Sửa | W, A · công tác | T |
| `holiday_leave_id` | `INT UNSIGNED` | Có | NULL | Loại phép ngày lễ | ID loại nghỉ tự động vào ngày lễ | Dropdown Jqx | Tùy chọn | ID dương, chọn mới cần bản ghi còn hiệu lực | — | leave_types | Sửa | W, A · ngày lễ | T |
| `night_shift_formular` | `VARCHAR(300)` | Có | NULL | Công thức phút ca đêm | Biểu thức làm tròn số phút ca đêm, giữ nguyên tên gốc Formular | Textarea | Tùy chọn | UTF-8, tối đa 300 ký tự | — | — | Sửa | A · phút ca đêm | T |
| `description` | `VARCHAR(100)` | Có | NULL | Ghi chú | Mô tả hoặc ghi chú | Textarea | Tùy chọn | UTF-8, tối đa 100 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | T |
| `created_by` | `VARCHAR(32)` | Có | NULL | Người tạo | Mã người tạo trong hệ thống cũ | Ẩn | — | Theo phiên | Chuỗi/ID | — | Hệ thống | Audit / lưu trữ | T |
| `modified_by` | `VARCHAR(32)` | Có | NULL | Người sửa | Mã người cập nhật trong hệ thống cũ | Ẩn | — | Theo phiên | Chuỗi/ID | — | Hệ thống | Audit / lưu trữ | T |
| `created` | `DATETIME` | Có | NULL | Ngày giờ tạo | Thời gian tạo bản ghi | Ẩn | — | Timestamp | DATETIME | — | Hệ thống | Audit / lưu trữ | T |
| `modified` | `DATETIME` | Có | NULL | Ngày giờ cập nhật | Thời gian cập nhật bản ghi | Ẩn | — | Timestamp | DATETIME | — | Hệ thống | Audit / lưu trữ | T |
| `is_deleted` | `TINYINT(1)` | Có | 0 | Cờ xóa mềm | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa | Ẩn | — | Set khi tạo/xóa | Cờ | — | Hệ thống | Audit / lưu trữ | T |

## Shifts — Ca làm việc

[DDL `shifts`](../../data/reference/hrm.sql#L3354)

| Cột | Kiểu | Nullable | Default | Nhãn | Ý nghĩa | Control | Bắt buộc | Validation | Đơn vị | Options | Ghi | Consumer | Nguồn |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | Không | Tự tăng | Khóa chính | Khóa chính ca làm việc | Hệ thống | — | AUTO_INCREMENT | ID | — | Hệ thống | Liên kết bản ghi | S |
| `code` | `VARCHAR(32)` | Có | NULL | Mã ca | Mã ca làm việc | Text | Có | UTF-8, tối đa 32 ký tự, kiểm trùng đang hiệu lực | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | S |
| `statistic_code` | `VARCHAR(32)` | Có | NULL | Mã thống kê | Mã thống kê ca làm việc | Text | Tùy chọn | UTF-8, tối đa 32 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | S |
| `shift_name` | `VARCHAR(100)` | Có | NULL | Tên ca | Tên ca làm việc | Text | Có | UTF-8, tối đa 100 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | S |
| `work_hours` | `DECIMAL(10,2)` | Có | NULL | Giờ làm | Số giờ làm việc của ca | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Giờ | — | Sửa | W, A, D · giờ cấu hình | S |
| `paid_hours` | `DECIMAL(10,2)` | Có | NULL | Giờ tính công | Số giờ được tính công hoặc trả lương | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Giờ | — | Sửa | A · giờ hưởng | S |
| `time_start` | `DATETIME` | Có | NULL | Bắt đầu ca | Thời điểm bắt đầu ca theo dữ liệu gốc | Time HH:mm:ss | Có | Giờ hợp lệ, hai mốc theo cặp, giữ ngày lịch sử | Giờ trong ngày | — | Sửa | R, W · mốc ca | S |
| `time_end` | `DATETIME` | Có | NULL | Kết thúc ca | Thời điểm kết thúc ca theo dữ liệu gốc | Time HH:mm:ss | Có | Giờ hợp lệ, hai mốc theo cặp, giữ ngày lịch sử | Giờ trong ngày | — | Sửa | R, W · mốc ca | S |
| `before_hours` | `DECIMAL(10,2)` | Có | NULL | Nhận log trước ca (giờ) | Số giờ trước ca theo cấu hình | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Giờ | — | Sửa | W · cửa trước ca | S |
| `after_hours` | `DECIMAL(10,2)` | Có | NULL | Nhận log sau ca (giờ) | Số giờ sau ca theo cấu hình | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Giờ | — | Sửa | W · cửa sau ca | S |
| `break_time_start` | `DATETIME` | Có | NULL | Bắt đầu nghỉ giữa ca | Thời điểm bắt đầu nghỉ giữa ca | Time HH:mm:ss | Tùy chọn | Giờ hợp lệ, hai mốc theo cặp, giữ ngày lịch sử | Giờ trong ngày | — | Sửa | R, W · mốc nghỉ | S |
| `break_time_end` | `DATETIME` | Có | NULL | Kết thúc nghỉ giữa ca | Thời điểm kết thúc nghỉ giữa ca | Time HH:mm:ss | Tùy chọn | Giờ hợp lệ, hai mốc theo cặp, giữ ngày lịch sử | Giờ trong ngày | — | Sửa | R, W · mốc nghỉ | S |
| `is_night_shift` | `TINYINT(1)` | Có | NULL | Ca đêm | Đánh dấu ca đêm: 1 có, 0 không | Dropdown | Tùy chọn | 0, 1 hoặc NULL | Cờ 0/1 | Không / Có / Chưa chọn | Sửa | Hiển thị cấu hình. Engine tính từ cặp mốc khung đêm | S |
| `night_shift_start` | `DATETIME` | Có | NULL | Bắt đầu khung đêm | Thời điểm bắt đầu khung ca đêm | Time HH:mm:ss | Tùy chọn | Giờ hợp lệ, hai mốc theo cặp, giữ ngày lịch sử | Giờ trong ngày | — | Sửa | R, W · giờ đêm | S |
| `night_shift_end` | `DATETIME` | Có | NULL | Kết thúc khung đêm | Thời điểm kết thúc khung ca đêm | Time HH:mm:ss | Tùy chọn | Giờ hợp lệ, hai mốc theo cặp, giữ ngày lịch sử | Giờ trong ngày | — | Sửa | R, W · giờ đêm | S |
| `first_half_as_full` | `TINYINT(1)` | Có | NULL | Quy đổi nửa đầu ca | Cờ quy đổi nửa ca đầu thành công đủ, cần xác nhận nghiệp vụ | Dropdown | Tùy chọn | 0, 1 hoặc NULL | Cờ 0/1 | Không / Có / Chưa chọn | Sửa | W · nhánh quy đổi nửa đầu | S |
| `color_shift` | `VARCHAR(32)` | Có | NULL | Mã màu | Mã màu hiển thị của ca | Text | Tùy chọn | UTF-8, tối đa 32 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | S |
| `pregnancy_type` | `VARCHAR(32)` | Có | NULL | Mã xử lý thai kỳ | Mã loại áp dụng cho thai sản, cần xác nhận danh mục | Text | Tùy chọn | UTF-8, tối đa 32 ký tự | — | — | Sửa | W · lựa chọn khi áp rule ca | S |
| `pregnancy_priority` | `TINYINT(1)` | Có | NULL | Ưu tiên rule thai kỳ của ca | Cờ ưu tiên thai sản | Dropdown | Tùy chọn | 0, 1 hoặc NULL | Cờ 0/1 | Không / Có / Chưa chọn | Sửa | W · ưu tiên cấu hình ca | S |
| `description` | `VARCHAR(100)` | Có | NULL | Ghi chú | Mô tả, ghi chú ca làm việc | Textarea | Tùy chọn | UTF-8, tối đa 100 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | S |
| `created_by` | `VARCHAR(32)` | Có | NULL | Người tạo | Người tạo theo mã chuỗi từ UserCreate hệ thống cũ | Ẩn | — | Theo phiên | Chuỗi/ID | — | Hệ thống | Audit / lưu trữ | S |
| `modified_by` | `VARCHAR(32)` | Có | NULL | Người sửa | Người cập nhật theo mã chuỗi từ UserUpdate hệ thống cũ | Ẩn | — | Theo phiên | Chuỗi/ID | — | Hệ thống | Audit / lưu trữ | S |
| `created` | `DATETIME` | Có | NULL | Ngày giờ tạo | Ngày giờ tạo dữ liệu | Ẩn | — | Timestamp | DATETIME | — | Hệ thống | Audit / lưu trữ | S |
| `modified` | `DATETIME` | Có | NULL | Ngày giờ cập nhật | Ngày giờ cập nhật dữ liệu | Ẩn | — | Timestamp | DATETIME | — | Hệ thống | Audit / lưu trữ | S |
| `is_deleted` | `TINYINT(1)` | Có | 0 | Cờ xóa mềm | Xóa mềm: 0 chưa xóa, 1 đã xóa | Ẩn | — | Set khi tạo/xóa | Cờ | — | Hệ thống | Audit / lưu trữ | S |

## AttGrades — Phân công phương thức tính công

[DDL `att_grades`](../../data/reference/hrm.sql#L164)

| Cột | Kiểu | Nullable | Default | Nhãn | Ý nghĩa | Control | Bắt buộc | Validation | Đơn vị | Options | Ghi | Consumer | Nguồn |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | Không | Tự tăng | Khóa chính | Khóa chính lịch sử phương thức công | Hệ thống | — | AUTO_INCREMENT | ID | — | Hệ thống | Liên kết bản ghi | G |
| `code` | `VARCHAR(32)` | Có | NULL | Mã phân công | Mã dòng lịch sử phương thức công | Text | Tùy chọn | UTF-8, tối đa 32 ký tự, kiểm trùng đang hiệu lực | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | G |
| `employee_id` | `INT UNSIGNED` | Có | NULL | Nhân viên | ID nhân viên áp dụng phương thức công | Employee Lookup | Có | ID dương trong giới hạn Employees, chọn mới cần bản ghi còn hiệu lực | — | Employee Lookup | Sửa | G, W, D · chọn theo Employee | G |
| `att_grade_type_id` | `INT UNSIGNED` | Có | NULL | Phương thức tính công | ID phương thức tính công | Dropdown Jqx | Có | ID dương, chọn mới cần bản ghi còn hiệu lực | — | att_grade_types | Sửa | G, W, D · tra cấu hình | G |
| `date_effective` | `DATETIME` | Có | NULL | Ngày giờ hiệu lực | Ngày bắt đầu áp dụng phương thức công | Jqx DATETIME | Có | DATETIME hợp lệ, chống trùng Employee và đúng giây hiệu lực | Ngày giờ | — | Sửa | G, W, D · chọn theo mốc | G |
| `description` | `VARCHAR(100)` | Có | NULL | Ghi chú | Mô tả hoặc ghi chú | Textarea | Tùy chọn | UTF-8, tối đa 100 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | G |
| `created_by` | `VARCHAR(32)` | Có | NULL | Người tạo | Mã người tạo trong hệ thống cũ | Ẩn | — | Theo phiên | Chuỗi/ID | — | Hệ thống | Audit / lưu trữ | G |
| `modified_by` | `VARCHAR(32)` | Có | NULL | Người sửa | Mã người cập nhật trong hệ thống cũ | Ẩn | — | Theo phiên | Chuỗi/ID | — | Hệ thống | Audit / lưu trữ | G |
| `created` | `DATETIME` | Có | NULL | Ngày giờ tạo | Thời gian tạo bản ghi | Ẩn | — | Timestamp | DATETIME | — | Hệ thống | Audit / lưu trữ | G |
| `modified` | `DATETIME` | Có | NULL | Ngày giờ cập nhật | Thời gian cập nhật bản ghi | Ẩn | — | Timestamp | DATETIME | — | Hệ thống | Audit / lưu trữ | G |
| `is_deleted` | `TINYINT(1)` | Có | 0 | Cờ xóa mềm | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa | Ẩn | — | Set khi tạo/xóa | Cờ | — | Hệ thống | Audit / lưu trữ | G |

## LeaveTypes — Loại nghỉ phép

[DDL `leave_types`](../../data/reference/hrm.sql#L2034)

| Cột | Kiểu | Nullable | Default | Nhãn | Ý nghĩa | Control | Bắt buộc | Validation | Đơn vị | Options | Ghi | Consumer | Nguồn |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | Không | Tự tăng | Khóa chính | Khóa bản ghi loại nghỉ phép | Hệ thống | — | AUTO_INCREMENT | ID | — | Hệ thống | W, A · liên kết loại | L |
| `code` | `VARCHAR(32)` | Không | — | Mã loại phép | Mã danh mục | Text | Có | UTF-8, tối đa 32 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `name` | `VARCHAR(100)` | Không | — | Tên loại phép | Tên hiển thị | Text | Có | UTF-8, tối đa 100 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `leave_type` | `VARCHAR(32)` | Có | NULL | Mã nhóm nghỉ | Nhóm loại nghỉ theo mã có sẵn | Text | Tùy chọn | UTF-8, tối đa 32 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `max_per_time` | `DECIMAL(10,2)` | Có | NULL | Hạn mức mỗi lần | Giới hạn ghi nhận cho một lần | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Chưa xác nhận | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `max_per_year` | `DECIMAL(10,2)` | Có | NULL | Hạn mức mỗi năm | Giới hạn ghi nhận trong năm | Text decimal | Tùy chọn | DECIMAL(10,2), giữ phần lẻ | Chưa xác nhận | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `ins_doc_type` | `VARCHAR(32)` | Có | NULL | Mã chứng từ bảo hiểm | Mã loại chứng từ bảo hiểm | Text | Tùy chọn | UTF-8, tối đa 32 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `company_rate` | `DECIMAL(5,2)` | Có | NULL | Tỷ lệ công ty | Giá trị tỷ lệ do công ty áp dụng | Text decimal | Tùy chọn | DECIMAL(5,2), giữ phần lẻ | Tỷ lệ gốc | — | Sửa | A · > 0 là phép hưởng công | L |
| `insurance_rate` | `DECIMAL(5,2)` | Có | NULL | Tỷ lệ bảo hiểm | Giá trị tỷ lệ bảo hiểm đã lưu | Text decimal | Tùy chọn | DECIMAL(5,2), giữ phần lẻ | Tỷ lệ gốc | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `remove_holiday` | `TINYINT(1)` | Không | 0 | Loại ngày lễ khi áp dụng phép | Cờ loại ngày lễ khi áp phép | Dropdown | Có mặc định 0 | 0 hoặc 1 | Cờ 0/1 | Không / Có | Sửa | W, A · ngoại lệ ngày lễ | L |
| `is_not_show_portal` | `TINYINT(1)` | Không | 0 | Ẩn trên cổng thông tin | Cờ ẩn trên portal | Dropdown | Có mặc định 0 | 0 hoặc 1 | Cờ 0/1 | Không / Có | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `description` | `VARCHAR(100)` | Có | NULL | Ghi chú | Ghi chú | Textarea | Tùy chọn | UTF-8, tối đa 100 ký tự | — | — | Sửa | Lưu/tra cứu, chưa thấy engine dùng trực tiếp | L |
| `created_by` | `INT UNSIGNED` | Có | NULL | Người tạo | ID tài khoản tạo | Ẩn | — | Theo phiên | ID số | — | Hệ thống | Audit / lưu trữ | L |
| `modified_by` | `INT UNSIGNED` | Có | NULL | Người sửa | ID tài khoản sửa | Ẩn | — | Theo phiên | ID số | — | Hệ thống | Audit / lưu trữ | L |
| `created` | `DATETIME` | Có | NULL | Ngày giờ tạo | Thời điểm tạo | Ẩn | — | Timestamp | DATETIME | — | Hệ thống | Audit / lưu trữ | L |
| `modified` | `DATETIME` | Có | NULL | Ngày giờ cập nhật | Thời điểm sửa | Ẩn | — | Timestamp | DATETIME | — | Hệ thống | Audit / lưu trữ | L |
| `is_deleted` | `TINYINT(1)` | Không | 0 | Cờ xóa mềm | Cờ xóa mềm | Ẩn | — | Set khi tạo/xóa | Cờ | — | Hệ thống | Audit / lưu trữ | L |

## Holidays — Ngày lễ, tham chiếu

[DDL `holidays`](../../data/reference/hrm.sql#L1795)

| Cột | Kiểu | Nullable | Default | Nhãn | Ý nghĩa | Control | Bắt buộc | Validation | Đơn vị | Options | Ghi | Consumer | Nguồn |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED` | Không | Tự tăng | Khóa chính | Khóa chính ngày lễ, ngày nghỉ | Chỉ đọc | — | — | — | — | Hệ thống | Liên kết bản ghi | H |
| `code` | `VARCHAR(32)` | Có | NULL | Mã lịch lễ | Mã ngày lễ, ngày nghỉ | Chỉ đọc | — | — | — | — | Chỉ đọc | Audit / lưu trữ | H |
| `holiday_name` | `VARCHAR(100)` | Có | NULL | Tên ngày lễ | Tên ngày lễ, ngày nghỉ | Chỉ đọc | — | — | — | — | Chỉ đọc | Audit / lưu trữ | H |
| `holiday_type` | `VARCHAR(32)` | Có | NULL | Mã loại | Mã loại ngày lễ hoặc ngày nghỉ | Chỉ đọc | — | — | — | — | Chỉ đọc | Audit / lưu trữ | H |
| `country_id` | `INT UNSIGNED` | Có | NULL | Quốc gia | ID quốc gia áp dụng ngày lễ, liên kết logic với countries.id | Chỉ đọc | — | — | — | Countries | Chỉ đọc | Audit / lưu trữ | H |
| `holiday_date` | `DATETIME` | Có | NULL | Ngày giờ lễ | Ngày giờ diễn ra ngày lễ hoặc ngày nghỉ | Chỉ đọc | — | Reader V1 nhận ngày lễ tại 00:00:00 | Ngày giờ | — | Chỉ đọc | W, A · ghi nhận tại 00:00 | H |
| `description` | `VARCHAR(100)` | Có | NULL | Ghi chú | Mô tả, ghi chú ngày lễ hoặc ngày nghỉ | Chỉ đọc | — | — | — | — | Chỉ đọc | Audit / lưu trữ | H |
| `created_by` | `VARCHAR(32)` | Có | NULL | Người tạo | Mã người tạo từ trường UserCreate của hệ thống cũ | Chỉ đọc | — | — | — | — | Hệ thống | Audit / lưu trữ | H |
| `modified_by` | `VARCHAR(32)` | Có | NULL | Người sửa | Mã người cập nhật từ trường UserUpdate của hệ thống cũ | Chỉ đọc | — | — | — | — | Hệ thống | Audit / lưu trữ | H |
| `created` | `DATETIME` | Có | NULL | Ngày giờ tạo | Ngày giờ tạo bản ghi | Chỉ đọc | — | — | — | — | Hệ thống | Audit / lưu trữ | H |
| `modified` | `DATETIME` | Có | NULL | Ngày giờ cập nhật | Ngày giờ cập nhật bản ghi | Chỉ đọc | — | — | — | — | Hệ thống | Audit / lưu trữ | H |
| `is_deleted` | `TINYINT(1)` | Có | 0 | Cờ xóa mềm | Trạng thái xóa mềm: 0 chưa xóa, 1 đã xóa | Chỉ đọc | — | — | — | — | Hệ thống | Audit / lưu trữ | H |
