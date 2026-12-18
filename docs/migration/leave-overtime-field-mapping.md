# Mapping trường nghỉ phép và tăng ca

Schema tham chiếu giữ nguyên PK INT có dấu, index thường, DATETIME tới giây và soft delete. Bảng ghi dưới đây phân biệt trường bắt buộc trong form với thuộc tính NULL vật lý. PUT bỏ qua trường không gửi. DB type DECIMAL(10,2) là giờ, không có phép đổi sang phút trong CRUD. [DDL](../../data/reference/hrm.sql)

## leave_days

| Cột | Kiểu | NULL / mặc định | Nhãn và nghiệp vụ | Control, nguồn và validation | Sửa được | Đơn vị và consumer |
| --- | --- | --- | --- | --- | --- | --- |
| `id` | INT | NOT NULL / AUTO_INCREMENT | ID bản ghi | Hệ thống tự sinh | Hệ thống | PK và định danh route |
| `code` | VARCHAR(32) | NULL / NULL | Mã đơn | Text tùy chọn, tối đa 32 | Có | V1 lọc dạng chứa, index thường, cho phép trùng |
| `employee_id` | INT | NULL / NULL | Nhân viên | Employee Lookup, bắt buộc, ID dương tồn tại | Có | Employees; hai runner chia bản ghi theo employee ID |
| `date_start` | DATETIME | NULL / NULL | Bắt đầu nghỉ | DateTime bắt buộc | Có | Biên đầu, lọc danh sách theo mốc này, Workday/Attendance giao khoảng kỳ |
| `date_end` | DATETIME | NULL / NULL | Kết thúc nghỉ | DateTime bắt buộc, bằng hoặc sau bắt đầu | Có | Biên cuối của đơn, gồm cả giây |
| `leave_type_id` | INT | NULL / NULL | Loại nghỉ phép | Dropdown LeaveTypes bắt buộc, ID dương, bản ghi mới cần cờ 0 | Có | LeaveTypes.company_rate và remove_holiday trong Attendance |
| `duration_type` | VARCHAR(32) | NULL / NULL | Hình thức nghỉ | Dropdown tùy chọn theo [LeaveDurationType](../../src/Enum/LeaveDurationType.php) | Có | API giữ nguyên mã chuỗi. PUT bỏ qua trường này nếu giữ mã lịch sử. Workday và Attendance tiếp tục đọc bốn mã cũ. |
| `status` | VARCHAR(32) | NULL / NULL | Trạng thái | Text tùy chọn, tối đa 32 | Có | Hai runner lọc Approved cho nghiệp vụ có sử dụng |
| `current_approve_by` | INT | NULL / NULL | Người đang duyệt | Employee Lookup tùy chọn, ID dương tồn tại | Có | Employees qua CurrentApprovers, độc lập audit actor |
| `next_approve_by` | INT | NULL / NULL | Người duyệt tiếp | Employee Lookup tùy chọn, ID dương tồn tại | Có | Employees qua NextApprovers, độc lập audit actor |
| `is_feedback` | TINYINT(1) | NULL / NULL | Đã phản hồi | Dropdown Có/Không tùy chọn | Có | Metadata quản trị, không phát tác vụ |
| `is_send_mail` | TINYINT(1) | NULL / NULL | Đã gửi email | Dropdown Có/Không tùy chọn | Có | Cờ lưu dữ liệu, không gửi email |
| `feedback_comment` | VARCHAR(1000) | NULL / NULL | Nội dung phản hồi | Textarea tùy chọn, tối đa 1000 | Có | Metadata quản trị |
| `reject_comment` | VARCHAR(1000) | NULL / NULL | Lý do từ chối | Textarea tùy chọn, tối đa 1000 | Có | Metadata quản trị |
| `date_inform` | DATETIME | NULL / NULL | Ngày giờ thông báo | DateTime tùy chọn | Có | DATETIME tới giây, metadata quản trị, không phải ngày duyệt |
| `is_document_ins` | TINYINT(1) | NULL / NULL | Có chứng từ bảo hiểm | Dropdown Có/Không tùy chọn | Có | Metadata quản trị |
| `is_pregnant` | TINYINT(1) | NULL / NULL | Liên quan thai sản | Dropdown Có/Không tùy chọn | Có | Metadata đơn; phân tích thai sản đọc nguồn nghiệp vụ độc lập |
| `description` | VARCHAR(100) | NULL / NULL | Ghi chú | Textarea tùy chọn, tối đa 100 | Có | Metadata quản trị |
| `created_by` | INT | NULL / NULL | Người tạo | Hệ thống ghi khi tạo | Hệ thống | LeaveDays INT ký số, Overtimes VARCHAR(32) giữ dữ liệu tên cũ. V2 ghi ID phiên |
| `modified_by` | INT | NULL / NULL | Người sửa | Hệ thống ghi khi sửa/xóa | Hệ thống | Cùng kiểu actor với created_by |
| `created` | DATETIME | NULL / NULL | Thời điểm tạo | Timestamp Behavior | Hệ thống | DATETIME tới giây, hiển thị trên grid |
| `modified` | DATETIME | NULL / NULL | Thời điểm sửa | Timestamp Behavior | Hệ thống | DATETIME tới giây |
| `is_deleted` | TINYINT(1) | NOT NULL / 0 | Cờ xóa | Hệ thống ghi 0 khi thêm, 1 khi xóa mềm | Hệ thống | CRUD đọc 0. DDL NOT NULL; helper runner V1 còn xét NULL theo bộ lọc chung |

Nguồn quy tắc ghi gồm `LeaveDaysController::saveLeaveDay()`, `getLeaveDays()` và `LeaveDaysTable::validationDefault()`, `buildRules()`. Ngày thông báo tùy chọn. Bốn cờ mặc định false khi thêm mới theo V1. [Controller V1](../../../hrm/src/Controller/LeaveDaysController.php) · [Table V1](../../../hrm/src/Model/Table/LeaveDaysTable.php)

## overtimes

| Cột | Kiểu | NULL / mặc định | Nhãn và nghiệp vụ | Control, nguồn và validation | Sửa được | Đơn vị và consumer |
| --- | --- | --- | --- | --- | --- | --- |
| `id` | INT | NOT NULL / AUTO_INCREMENT | ID bản ghi | Hệ thống tự sinh | Hệ thống | PK và định danh route |
| `code` | VARCHAR(32) | NULL / NULL | Mã đơn | Text tùy chọn, tối đa 32 | Có | V1 lọc dạng chứa, index thường, cho phép trùng |
| `employee_id` | INT | NULL / NULL | Nhân viên | Employee Lookup, bắt buộc, ID dương tồn tại | Có | Employees; hai runner chia bản ghi theo employee ID |
| `duration_type` | VARCHAR(32) | NULL / NULL | Thời lượng nghỉ / Hình thức | Text tùy chọn, tối đa 32 | Có | LeaveDays có bốn mã engine nhận. Overtimes là metadata text trong CRUD |
| `shift_id` | INT | NULL / NULL | Ca làm việc | Dropdown Shifts tùy chọn, ID dương và cờ 0 cho lựa chọn mới | Có | Shifts; Attendance phân giờ theo work_date của Workday |
| `work_date` | DATETIME | NULL / NULL | Ngày giờ ghi nhận tăng ca | DateTime bắt buộc | Có | Khóa đối chiếu DATETIME đầy đủ của Workday, không cắt về DATE |
| `in_time` | DATETIME | NULL / NULL | Bắt đầu tăng ca | DateTime tùy chọn theo cặp với out_time | Có | Thời gian đăng ký, DATETIME tới giây |
| `out_time` | DATETIME | NULL / NULL | Kết thúc tăng ca | DateTime tùy chọn theo cặp, bằng hoặc sau in_time | Có | Qua ngày khi nhập ngày kế tiếp |
| `register_hours1` | DECIMAL(10,2) | NULL / NULL | Số giờ nhóm 1 | Decimal theo cặp với loại cùng nhóm, không âm, tối đa hai chữ số thập phân | Có | Giờ đăng ký, tiêu thụ theo thứ tự 1 → 4 |
| `overtime_type_id1` | INT | NULL / NULL | Loại tăng ca nhóm 1 | Dropdown OvertimeTypes theo cặp với số giờ cùng nhóm | Có | ID tham chiếu, phân nhóm theo ID trong Attendance |
| `register_hours2` | DECIMAL(10,2) | NULL / NULL | Số giờ nhóm 2 | Decimal theo cặp với loại cùng nhóm, không âm, tối đa hai chữ số thập phân | Có | Giờ đăng ký, tiêu thụ theo thứ tự 1 → 4 |
| `overtime_type_id2` | INT | NULL / NULL | Loại tăng ca nhóm 2 | Dropdown OvertimeTypes theo cặp với số giờ cùng nhóm | Có | ID tham chiếu, phân nhóm theo ID trong Attendance |
| `register_hours3` | DECIMAL(10,2) | NULL / NULL | Số giờ nhóm 3 | Decimal theo cặp với loại cùng nhóm, không âm, tối đa hai chữ số thập phân | Có | Giờ đăng ký, tiêu thụ theo thứ tự 1 → 4 |
| `overtime_type_id3` | INT | NULL / NULL | Loại tăng ca nhóm 3 | Dropdown OvertimeTypes theo cặp với số giờ cùng nhóm | Có | ID tham chiếu, phân nhóm theo ID trong Attendance |
| `register_hours4` | DECIMAL(10,2) | NULL / NULL | Số giờ nhóm 4 | Decimal theo cặp với loại cùng nhóm, không âm, tối đa hai chữ số thập phân | Có | Giờ đăng ký, tiêu thụ theo thứ tự 1 → 4 |
| `overtime_type_id4` | INT | NULL / NULL | Loại tăng ca nhóm 4 | Dropdown OvertimeTypes theo cặp với số giờ cùng nhóm | Có | ID tham chiếu, phân nhóm theo ID trong Attendance |
| `approved_hours` | DECIMAL(10,2) | NULL / NULL | Số giờ đã duyệt | Decimal tùy chọn, không âm, tối đa hai chữ số thập phân | Có | Giờ duyệt là giới hạn tổng phân bổ trong Attendance |
| `reason_ot` | VARCHAR(200) | NULL / NULL | Lý do tăng ca | Textarea tùy chọn, tối đa 200 | Có | Metadata quản trị |
| `status` | VARCHAR(32) | NULL / NULL | Trạng thái | Text tùy chọn, tối đa 32 | Có | Hai runner lọc Approved cho nghiệp vụ có sử dụng |
| `current_approve_by` | INT | NULL / NULL | Người đang duyệt | Employee Lookup tùy chọn, ID dương tồn tại | Có | Employees qua CurrentApprovers, độc lập audit actor |
| `next_approve_by` | INT | NULL / NULL | Người duyệt tiếp | Employee Lookup tùy chọn, ID dương tồn tại | Có | Employees qua NextApprovers, độc lập audit actor |
| `is_feedback` | TINYINT(1) | NULL / NULL | Đã phản hồi | Dropdown Có/Không tùy chọn | Có | Metadata quản trị, không phát tác vụ |
| `is_send_mail` | TINYINT(1) | NULL / NULL | Đã gửi email | Dropdown Có/Không tùy chọn | Có | Cờ lưu dữ liệu, không gửi email |
| `feedback_comment` | VARCHAR(1000) | NULL / NULL | Nội dung phản hồi | Textarea tùy chọn, tối đa 1000 | Có | Metadata quản trị |
| `reject_comment` | VARCHAR(1000) | NULL / NULL | Lý do từ chối | Textarea tùy chọn, tối đa 1000 | Có | Metadata quản trị |
| `description` | VARCHAR(100) | NULL / NULL | Ghi chú | Textarea tùy chọn, tối đa 100 | Có | Metadata quản trị |
| `created_by` | VARCHAR(32) | NULL / NULL | Người tạo | Hệ thống ghi khi tạo | Hệ thống | LeaveDays INT ký số, Overtimes VARCHAR(32) giữ dữ liệu tên cũ. V2 ghi ID phiên |
| `modified_by` | VARCHAR(32) | NULL / NULL | Người sửa | Hệ thống ghi khi sửa/xóa | Hệ thống | Cùng kiểu actor với created_by |
| `created` | DATETIME | NULL / NULL | Thời điểm tạo | Timestamp Behavior | Hệ thống | DATETIME tới giây, hiển thị trên grid |
| `modified` | DATETIME | NULL / NULL | Thời điểm sửa | Timestamp Behavior | Hệ thống | DATETIME tới giây |
| `is_deleted` | TINYINT(1) | NOT NULL / 0 | Cờ xóa | Hệ thống ghi 0 khi thêm, 1 khi xóa mềm | Hệ thống | CRUD đọc 0. DDL NOT NULL; helper runner V1 còn xét NULL theo bộ lọc chung |

Nguồn quy tắc ghi gồm `OvertimesController::saveOvertime()`, `getOvertimes()` và `OvertimesTable::validationDefault()`, `buildRules()`. Giới hạn số giờ không âm lấy từ validator giao diện nguồn. Bốn cặp giữ riêng theo thứ tự và có thể chọn cùng ID. Lựa chọn lịch sử đã lưu được giữ khi không đổi. [Controller V1](../../../hrm/src/Controller/OvertimesController.php) · [Table V1](../../../hrm/src/Model/Table/OvertimesTable.php) · [Validator UI V1](../../../hrm/webroot/js/modules/overtimes.js)

## OvertimeTypeID1234 và ShiftID

| Legacy | MySQL | Giá trị / nhãn / ý nghĩa |
| --- | --- | --- |
| `OvertimeTypeID1` | `overtimes.overtime_type_id1` | ID dương catalog `overtime_types`, tên từ `overtime_type_name`, phân nhóm số giờ trong `register_hours1`. |
| `OvertimeTypeID2` | `overtimes.overtime_type_id2` | ID dương catalog `overtime_types`, tên từ `overtime_type_name`, phân nhóm số giờ trong `register_hours2`. |
| `OvertimeTypeID3` | `overtimes.overtime_type_id3` | ID dương catalog `overtime_types`, tên từ `overtime_type_name`, phân nhóm số giờ trong `register_hours3`. |
| `OvertimeTypeID4` | `overtimes.overtime_type_id4` | ID dương catalog `overtime_types`, tên từ `overtime_type_name`, phân nhóm số giờ trong `register_hours4`. |
| `ShiftID` | `overtimes.shift_id` | ID `shifts`, chọn thủ công và có thể NULL. Lịch sử 0 hoặc ID lưu trữ được giữ khi bỏ qua field. |

Hậu tố là vị trí cặp trong đơn. Một dòng tham chiếu có mã phân loại nội bộ `Workday`; chưa đủ bằng chứng để suy ra enum 1–4, các ID tương ứng ngày lễ hoặc hệ số. Danh mục còn có hệ số DECIMAL(10,4), chỉ phục vụ lookup tên ở Phase 12. [OvertimeTypes V1](../../../hrm/src/Model/Table/OvertimeTypesTable.php) · [Consumer](../business/leave-overtime-attendance-dependencies.md)
