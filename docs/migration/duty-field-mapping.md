# Mapping dữ liệu trực, ra trực và đối soát

DDL tham chiếu giữ tất cả khóa INT UNSIGNED, datetime, enum mã nghiệp vụ và audit dạng chuỗi. Tập khóa duy nhất gồm mã và legacy_value ở DutyTypes, mã DutyPolicies, bộ khóa policy/rest/worked ở DutyCreditRules và duty_rest_id của snapshot. Khoảng cấu hình cùng scope/hiệu lực, một phân công theo nhân viên/ngày và một ra trực theo nguồn/nhân viên/D+1 là kiểm nghiệp vụ. [DDL](../../data/reference/hrm.sql) · [Metadata V1](../../../hrm/src/Service/DutyCatalogConfig.php) · [Validation V1](../../../hrm/src/Service/DutyCatalogService.php)

## duty_types (12 cột)

| Cột | Kiểu | NULL / mặc định | Nhãn | Control, nguồn và quyền sửa | Quy tắc, đơn vị và liên kết |
| --- | --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | NOT NULL / AUTO_INCREMENT | Hệ thống | Hệ thống quản lý | PK tự tăng, ID giữ nguyên khi phục hồi theo khóa V1. |
| `code` | VARCHAR(32) | NOT NULL / — | Mã loại trực | text / 32 / bắt buộc | Mã loại trực |
| `duty_type_name` | VARCHAR(100) | NOT NULL / — | Tên loại trực | text / 100 / bắt buộc | Tên loại trực |
| `legacy_value` | TINYINT UNSIGNED | NOT NULL / — | Tổ hợp buổi trực | enum / legacy / bắt buộc | Số nguyên 1–7. Server diễn giải thành period_mask. |
| `period_mask` | TINYINT UNSIGNED | NOT NULL / — | Hệ thống | Hệ thống quản lý | Biểu diễn bit con 1 sáng, 2 chiều, 4 đêm. Server lấy từ legacy_value. |
| `description` | VARCHAR(255) | NULL / NULL | Mô tả | textarea / 255 / tùy chọn | Diễn giải |
| `is_active` | TINYINT(1) | NOT NULL / 1 | Đang sử dụng | boolean / tùy chọn | Cờ được chọn vào phân công mới. Các lựa chọn cũ vẫn đọc nhãn đã lưu. |
| `created_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên, giữ nguyên actor gốc khi sửa/phục hồi. |
| `modified_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên ở thao tác ghi. |
| `created` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi tạo, Timestamp Behavior. |
| `modified` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi cập nhật, Timestamp Behavior. |
| `is_deleted` | TINYINT(1) | NOT NULL / 0 | Hệ thống | Hệ thống quản lý | Cờ xóa mềm. DDL NOT NULL mặc định 0. V1 findVisible xem cả dữ liệu 0 và NULL lịch sử. |

Consumer V1 gồm `DutyCatalogService::input/checkDutyPolicy; WorkdayAnalysisService::analyse; DutyCreditEngine::calculate`.

## duty_policies (23 cột)

| Cột | Kiểu | NULL / mặc định | Nhãn | Control, nguồn và quyền sửa | Quy tắc, đơn vị và liên kết |
| --- | --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | NOT NULL / AUTO_INCREMENT | Hệ thống | Hệ thống quản lý | PK tự tăng, ID giữ nguyên khi phục hồi theo khóa V1. |
| `code` | VARCHAR(32) | NOT NULL / — | Mã chính sách | text / 32 / bắt buộc | Mã chính sách |
| `policy_name` | VARCHAR(100) | NOT NULL / — | Tên chính sách | text / 100 / bắt buộc | Tên chính sách trực và ra trực |
| `org_structure_id` | INT UNSIGNED | NULL / NULL | Đơn vị áp dụng | organization / org_structures / tùy chọn | Đơn vị chính xác của WorkHistory theo ngày trực; NULL là mọi đơn vị. |
| `att_grade_type_id` | INT UNSIGNED | NULL / NULL | Phương thức công | reference / att_grade_types / tùy chọn | Loại công từ AttGrades theo ngày trực; NULL là mọi loại. |
| `date_effective` | DATE | NOT NULL / — | Ngày bắt đầu áp dụng | date / bắt buộc | Ngày hiệu lực phiên bản, dùng kiểm trước hoặc bằng ngày trực. |
| `morning_start` | TIME | NULL / NULL | Sáng bắt đầu | time / tùy chọn | TIME khung giờ chính sách, lưu HH:mm:ss. |
| `morning_end` | TIME | NULL / NULL | Sáng kết thúc | time / tùy chọn | TIME khung giờ chính sách, lưu HH:mm:ss. |
| `afternoon_start` | TIME | NULL / NULL | Chiều bắt đầu | time / tùy chọn | TIME khung giờ chính sách, lưu HH:mm:ss. |
| `afternoon_end` | TIME | NULL / NULL | Chiều kết thúc | time / tùy chọn | TIME khung giờ chính sách, lưu HH:mm:ss. |
| `night_start` | TIME | NULL / NULL | Đêm bắt đầu | time / tùy chọn | TIME khung giờ chính sách, lưu HH:mm:ss. |
| `night_end` | TIME | NULL / NULL | Đêm kết thúc | time / tùy chọn | TIME khung giờ chính sách, lưu HH:mm:ss. |
| `night_end_next_day` | TINYINT(1) | NOT NULL / 1 | Đêm kết thúc ngày hôm sau | boolean / tùy chọn | Đêm kết thúc vào ngày kế tiếp |
| `auto_suggest_rest` | TINYINT(1) | NOT NULL / 1 | Gợi ý ra trực sau khi duyệt trực đêm | boolean / tùy chọn | Duyệt trực đêm sinh Draft nếu chưa có bản ghi cùng nguồn hoặc cùng nhân viên/ngày. |
| `default_rest_type` | TINYINT UNSIGNED | NULL / 3 | Ra trực mặc định | enum / rest / tùy chọn | Kiểu đề xuất. NULL dùng 3 khi tự tạo đề xuất. |
| `overtime_handling` | VARCHAR(32) | NOT NULL / 'SEPARATE' | Xử lý tăng ca | enum / overtime / bắt buộc | SEPARATE. Trực là dữ liệu độc lập với tăng ca. |
| `description` | VARCHAR(500) | NULL / NULL | Ghi chú | textarea / 500 / tùy chọn | Ghi chú nghiệp vụ. |
| `is_active` | TINYINT(1) | NOT NULL / 1 | Đang sử dụng | boolean / tùy chọn | Cờ được chọn vào phân công mới. Các lựa chọn cũ vẫn đọc nhãn đã lưu. |
| `created_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên, giữ nguyên actor gốc khi sửa/phục hồi. |
| `modified_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên ở thao tác ghi. |
| `created` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi tạo, Timestamp Behavior. |
| `modified` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi cập nhật, Timestamp Behavior. |
| `is_deleted` | TINYINT(1) | NOT NULL / 0 | Hệ thống | Hệ thống quản lý | Cờ xóa mềm. DDL NOT NULL mặc định 0. V1 findVisible xem cả dữ liệu 0 và NULL lịch sử. |

Consumer V1 gồm `DutyCatalogService::validatePolicyTimes/checkPolicyScope/checkDutyPolicy; DutyCreditEngine::workedMask`.

## duty_credit_rules (11 cột)

| Cột | Kiểu | NULL / mặc định | Nhãn | Control, nguồn và quyền sửa | Quy tắc, đơn vị và liên kết |
| --- | --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | NOT NULL / AUTO_INCREMENT | Hệ thống | Hệ thống quản lý | PK tự tăng, ID giữ nguyên khi phục hồi theo khóa V1. |
| `duty_policy_id` | INT UNSIGNED | NOT NULL / — | Chính sách | reference / duty_policies / bắt buộc | DutyPolicies. Policy lưu theo phiên bản áp dụng tại ngày trực. |
| `rest_type` | TINYINT UNSIGNED | NOT NULL / — | Kiểu ra trực | enum / rest / bắt buộc | Kiểu ra trực 0 Đi làm, 1 sáng, 2 chiều, 3 cả ngày. |
| `worked_mask` | TINYINT UNSIGNED | NOT NULL / — | Buổi thực làm | enum / worked / bắt buộc | Mặt nạ sáng/chiều thực làm 0–3. Rule do người có quyền nhập, snapshot do Attendance ghi. |
| `target_paid_days` | DECIMAL(6, 2) | NOT NULL / — | Tổng công mục tiêu | decimal / 6 / bắt buộc | Tổng công mục tiêu theo ngày, thang 2. Rule kiểm 0–3, snapshot ghi kết quả. |
| `description` | VARCHAR(255) | NULL / NULL | Diễn giải | textarea / 255 / tùy chọn | Ghi chú nghiệp vụ. |
| `created_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên, giữ nguyên actor gốc khi sửa/phục hồi. |
| `modified_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên ở thao tác ghi. |
| `created` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi tạo, Timestamp Behavior. |
| `modified` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi cập nhật, Timestamp Behavior. |
| `is_deleted` | TINYINT(1) | NOT NULL / 0 | Hệ thống | Hệ thống quản lý | Cờ xóa mềm. DDL NOT NULL mặc định 0. V1 findVisible xem cả dữ liệu 0 và NULL lịch sử. |

Consumer V1 gồm `DutyCatalogService::validate; DutyCreditEngine::findRule/calculate`.

## employee_duties (16 cột)

| Cột | Kiểu | NULL / mặc định | Nhãn | Control, nguồn và quyền sửa | Quy tắc, đơn vị và liên kết |
| --- | --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | NOT NULL / AUTO_INCREMENT | Hệ thống | Hệ thống quản lý | PK tự tăng, ID giữ nguyên khi phục hồi theo khóa V1. |
| `code` | VARCHAR(32) | NULL / NULL | Mã phân công | text / 32 / tùy chọn | Mã phân công trực |
| `employee_id` | INT UNSIGNED | NOT NULL / — | Nhân viên | employee / bắt buộc | Employees. Nguồn trong DutyRests lấy từ phân công trực; snapshot lấy từ runner. |
| `duty_date` | DATE | NOT NULL / — | Ngày bắt đầu trực | date / bắt buộc | DATE ngày bắt đầu lịch trực, nguồn tính D+1. |
| `duty_type_id` | INT UNSIGNED | NOT NULL / — | Loại trực | reference / duty_types / bắt buộc | DutyTypes. period_mask xác định trực đêm. |
| `duty_policy_id` | INT UNSIGNED | NOT NULL / — | Chính sách | reference / duty_policies / bắt buộc | DutyPolicies. Policy lưu theo phiên bản áp dụng tại ngày trực. |
| `night_shift_id` | INT UNSIGNED | NULL / NULL | Ca trực đêm (nếu có) | reference / shifts / tùy chọn | Shifts tùy chọn, chỉ dùng với tổ hợp có phần đêm. |
| `status` | VARCHAR(32) | NOT NULL / 'Draft' | Hệ thống | Hệ thống quản lý | Draft/Pending/Approved/Rejected/Cancelled. Chỉ workflow ghi. |
| `approved_by` | INT UNSIGNED | NULL / NULL | Hệ thống | Hệ thống quản lý | Actor duyệt theo Users.id như V1 ghi từ currentUserId. Chưa xác minh quy chiếu của dữ liệu cũ. |
| `approved_at` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME lúc duyệt, do server ghi. |
| `description` | VARCHAR(500) | NULL / NULL | Ghi chú | textarea / 500 / tùy chọn | Ghi chú nghiệp vụ. |
| `created_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên, giữ nguyên actor gốc khi sửa/phục hồi. |
| `modified_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên ở thao tác ghi. |
| `created` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi tạo, Timestamp Behavior. |
| `modified` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi cập nhật, Timestamp Behavior. |
| `is_deleted` | TINYINT(1) | NOT NULL / 0 | Hệ thống | Hệ thống quản lý | Cờ xóa mềm. DDL NOT NULL mặc định 0. V1 findVisible xem cả dữ liệu 0 và NULL lịch sử. |

Consumer V1 gồm `DutyCatalogCrudTrait::saveDuty/changeStatus; DutyCatalogService::checkDutyPolicy; DutyAdjustmentService::preload`.

## duty_rests (15 cột)

| Cột | Kiểu | NULL / mặc định | Nhãn | Control, nguồn và quyền sửa | Quy tắc, đơn vị và liên kết |
| --- | --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | NOT NULL / AUTO_INCREMENT | Hệ thống | Hệ thống quản lý | PK tự tăng, ID giữ nguyên khi phục hồi theo khóa V1. |
| `employee_duty_id` | INT UNSIGNED | NOT NULL / — | Lịch trực đêm đã duyệt | reference / approved_night_duties / bắt buộc | Lịch trực nguồn Approved có bit 4. Khi tạo, nhân viên và D+1 lấy từ dòng này. |
| `employee_id` | INT UNSIGNED | NOT NULL / — | Hệ thống | Hệ thống quản lý | Employees. Nguồn trong DutyRests lấy từ phân công trực; snapshot lấy từ runner. |
| `rest_date` | DATE | NOT NULL / — | Hệ thống | Hệ thống quản lý | DATE ngày ra trực do server tạo từ duty_date + 1 ngày, cả khi qua tháng. |
| `rest_type` | TINYINT UNSIGNED | NOT NULL / — | Kiểu ra trực | enum / rest / bắt buộc | Kiểu ra trực 0 Đi làm, 1 sáng, 2 chiều, 3 cả ngày. |
| `status` | VARCHAR(32) | NOT NULL / 'Draft' | Hệ thống | Hệ thống quản lý | Draft/Pending/Approved/Rejected/Cancelled. Chỉ workflow ghi. |
| `is_suggested` | TINYINT(1) | NOT NULL / 0 | Hệ thống | Hệ thống quản lý | Cờ đề xuất trong giao dịch duyệt, người nhập không gửi. |
| `approved_by` | INT UNSIGNED | NULL / NULL | Hệ thống | Hệ thống quản lý | Actor duyệt theo Users.id như V1 ghi từ currentUserId. Chưa xác minh quy chiếu của dữ liệu cũ. |
| `approved_at` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME lúc duyệt, do server ghi. |
| `description` | VARCHAR(500) | NULL / NULL | Ghi chú | textarea / 500 / tùy chọn | Ghi chú nghiệp vụ. |
| `created_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên, giữ nguyên actor gốc khi sửa/phục hồi. |
| `modified_by` | VARCHAR(32) | NULL / NULL | Hệ thống | Hệ thống quản lý | Audit chuỗi ghi từ ID phiên ở thao tác ghi. |
| `created` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi tạo, Timestamp Behavior. |
| `modified` | DATETIME | NULL / NULL | Hệ thống | Hệ thống quản lý | DATETIME khi cập nhật, Timestamp Behavior. |
| `is_deleted` | TINYINT(1) | NOT NULL / 0 | Hệ thống | Hệ thống quản lý | Cờ xóa mềm. DDL NOT NULL mặc định 0. V1 findVisible xem cả dữ liệu 0 và NULL lịch sử. |

Consumer V1 gồm `DutyCatalogService::enrich/checkDutyRest/suggestRestForApprovedNightDuty; DutyCreditEngine::calculate`.

## duty_daily_adjustments (16 cột)

| Cột | Kiểu | NULL / mặc định | Nhãn | Control, nguồn và quyền sửa | Quy tắc, đơn vị và liên kết |
| --- | --- | --- | --- | --- | --- |
| `id` | INT UNSIGNED | NOT NULL / AUTO_INCREMENT | Chi tiết đối soát | Chỉ đọc | PK tự tăng, ID giữ nguyên khi phục hồi theo khóa V1. |
| `duty_rest_id` | INT UNSIGNED | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | DutyRests. Snapshot duy nhất một dòng theo nguồn. |
| `employee_id` | INT UNSIGNED | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | Employees. Nguồn trong DutyRests lấy từ phân công trực; snapshot lấy từ runner. |
| `work_date` | DATE | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | DATE hạch toán snapshot theo rest_date. |
| `attendance_id` | INT UNSIGNED | NULL / NULL | Chi tiết đối soát | Chỉ đọc | ID bảng công kỳ do Attendance gắn nếu có. |
| `duty_policy_id` | INT UNSIGNED | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | DutyPolicies. Policy lưu theo phiên bản áp dụng tại ngày trực. |
| `worked_mask` | TINYINT UNSIGNED | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | Mặt nạ sáng/chiều thực làm 0–3. Rule do người có quyền nhập, snapshot do Attendance ghi. |
| `base_paid_days` | DECIMAL(6, 2) | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | Công ngày gốc theo Attendance. Snapshot thang 2. |
| `target_paid_days` | DECIMAL(6, 2) | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | Tổng công mục tiêu theo ngày, thang 2. Rule kiểm 0–3, snapshot ghi kết quả. |
| `adjustment_paid_days` | DECIMAL(7, 2) | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | Công mục tiêu trừ công gốc. Snapshot signed DECIMAL(7,2). |
| `calculated_at` | DATETIME | NOT NULL / — | Chi tiết đối soát | Chỉ đọc | DATETIME lúc Attendance tính snapshot. |
| `created_by` | VARCHAR(32) | NULL / NULL | Chi tiết đối soát | Chỉ đọc | Audit chuỗi ghi từ ID phiên, giữ nguyên actor gốc khi sửa/phục hồi. |
| `modified_by` | VARCHAR(32) | NULL / NULL | Chi tiết đối soát | Chỉ đọc | Audit chuỗi ghi từ ID phiên ở thao tác ghi. |
| `created` | DATETIME | NULL / NULL | Chi tiết đối soát | Chỉ đọc | DATETIME khi tạo, Timestamp Behavior. |
| `modified` | DATETIME | NULL / NULL | Chi tiết đối soát | Chỉ đọc | DATETIME khi cập nhật, Timestamp Behavior. |
| `is_deleted` | TINYINT(1) | NOT NULL / 0 | Chi tiết đối soát | Chỉ đọc | Cờ xóa mềm. DDL NOT NULL mặc định 0. V1 findVisible xem cả dữ liệu 0 và NULL lịch sử. |

Consumer V1 gồm `DutyAdjustmentService::assertSourcesStillApproved/syncSnapshots; AttendanceCalculationService::saveEmployee`.

Lưu Date và Time theo đúng đơn vị. DATETIME chứa thông tin phê duyệt, tính snapshot và audit. Số công dùng đơn vị ngày, lưu chuỗi thập phân theo scale. ID và label từ catalog và Employee Lookup đã authorize. [Giờ trực](../business/duty-time-handling.md) · [Consumer](../business/duty-attendance-dependencies.md)
