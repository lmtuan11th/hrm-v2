# BusinessTrips

## Quản lý công tác · AE.4 · 16/12/2026

Quản lý chuyến công tác của nhân viên đứng tên, thời gian kế hoạch, thực tế và duyệt để phân tích công. [Báo cáo AE và kiểm thử](../migration/attendance-inputs-review.md)

### Sử dụng và phân quyền

Mở Chấm công → Nghiệp vụ chấm công → Quản lý công tác (`/business-trips`). Tìm kiếm hoặc đặt lại bộ lọc. Chọn Thêm hoặc dùng cột Thao tác để xem, sửa, xóa mềm. Chọn nhân viên rồi nhập ít nhất một cặp thời gian đầy đủ. Có thể lập kế hoạch trước. Bổ sung thời gian thực tế trước khi duyệt. Đối chiếu người đề xuất, người dự kiến duyệt tiếp, địa chỉ, giấy tờ, chi phí và tiền tệ. Nhấn Duyệt rồi xác nhận.

Các quyền độc lập gồm `business_trips.view`, `business_trips.create`, `business_trips.edit`, `business_trips.delete`, `business_trips.approve`. Employees nối trái qua `employee_id`. Đơn vị trên danh sách lấy từ hồ sơ hiện tại, lịch phân ca vẫn theo WorkHistories. Không có khóa trực tiếp tới LeaveTypes. Loại nghỉ được cấu hình trên phương thức tính công.

### Hiệu lực và mapping với bộ tính công

- `WorkdayAnalysisService::analyse/load` và `AttendanceCalculationService` chỉ lấy `status = Approved` có `date_start_actual` và `date_end_actual` giao khoảng xét. `employee_id` là người đứng tên. Ngày dự kiến và bảng thành viên không được dùng để cấp công.
- `AttendanceLegacyWorkday::onDate/analyseScheduledDay` tính cả hai biên ngày. Nếu có ca, không phải ngày lễ, không thai sản và không nghỉ trọn ca thì dùng `att_grade_types.business_leave_id` kể cả không có log. Ngoại lệ ngăn tự tạo mốc NoInOut. Không ca thì nhánh Weekend/Holiday không gán loại nghỉ công tác. Không tự cấp tăng ca.
- Thêm mới để trống trạng thái. Chỉ duyệt từ trạng thái trống với quyền xem và duyệt, tài khoản hoạt động liên kết nhân viên còn hiệu lực. Ghi `current_approve_by` từ `users.employee_id` và cập nhật audit. Không có `approved_at` riêng. Không nhận trạng thái từ form. Giữ nguyên mã cũ chưa xác định, chưa có căn cứ triển khai từ chối, hủy hoặc nhiều cấp. Trường phản hồi và ghi chú từ chối không chuyển trạng thái. Cờ email không gửi thư. Thay đổi chuyến đã duyệt cần thêm quyền duyệt.
- Lọc và chặn trùng theo thực tế, dùng kế hoạch khi thiếu thực tế. Kiểm tra giao ngày với nghỉ phép Approved và thai sản khi lưu hoặc duyệt, báo xung đột để HR đối soát. Không tự sửa hồ sơ khác. Việc nhập nghỉ sau khi duyệt công tác vẫn có thể tạo giao nhau. Kiểm tra từng cặp thời gian, chuỗi địa chỉ, mã tiền tệ và số tiền dạng chuỗi DECIMAL(18,2). Không xóa khi còn thành viên hay chi phí liên kết.
- Employees liên kết thêm qua `proposed_by`, `current_approve_by`, `next_approve_by`. Currencies qua `currency_id`. OptionService tải countries → provinces → districts → wards theo cha. Chưa xác minh tập mã `business_type`.

### Schema `business_trips`

Đối chiếu CREATE TABLE trong `data/reference/hrm.sql` và metadata local. InnoDB, utf8mb4_unicode_ci, khóa chính `id`. Cột NULL và mặc định dưới đây mô tả database. Ràng buộc nhập mới ở trên chặt hơn dữ liệu cũ.

| Cột | Kiểu | NULL | Mặc định | Chú thích schema |
| --- | --- | --- | --- | --- |
| `id` | int UNSIGNED | Không | AUTO_INCREMENT | Khóa chính chuyến công tác |
| `code` | varchar(32) | Có | `NULL` | Mã chuyến công tác |
| `employee_id` | int UNSIGNED | Có | `NULL` | ID nhân viên đứng tên chuyến công tác |
| `business_trip_name` | varchar(100) | Có | `NULL` | Tên hoặc tiêu đề chuyến công tác |
| `business_type` | varchar(32) | Có | `NULL` | Mã loại công tác |
| `proposed_by` | int UNSIGNED | Có | `NULL` | ID nhân viên đề xuất |
| `country_id` | int UNSIGNED | Có | `NULL` | ID quốc gia nơi công tác |
| `province_id` | int UNSIGNED | Có | `NULL` | ID tỉnh hoặc thành phố nơi công tác |
| `district_id` | int UNSIGNED | Có | `NULL` | ID quận hoặc huyện nơi công tác |
| `ward_id` | int UNSIGNED | Có | `NULL` | ID phường hoặc xã nơi công tác |
| `address` | varchar(200) | Có | `NULL` | Địa chỉ công tác |
| `inviter` | varchar(100) | Có | `NULL` | Đơn vị hoặc cá nhân mời công tác |
| `date_from_plan` | datetime | Có | `NULL` | Ngày giờ bắt đầu công tác dự kiến |
| `date_end_plan` | datetime | Có | `NULL` | Ngày giờ kết thúc công tác dự kiến |
| `date_start_actual` | datetime | Có | `NULL` | Ngày giờ bắt đầu công tác thực tế |
| `date_end_actual` | datetime | Có | `NULL` | Ngày giờ kết thúc công tác thực tế |
| `total_business_cost` | decimal(18, 2) | Có | `NULL` | Tổng chi phí công tác |
| `currency_id` | int UNSIGNED | Có | `NULL` | ID đơn vị tiền tệ |
| `is_required_visa` | tinyint(1) | Có | `NULL` | Cờ có yêu cầu thị thực (visa) |
| `date_issued` | datetime | Có | `NULL` | Ngày cấp thị thực hoặc giấy tờ |
| `date_expiry` | datetime | Có | `NULL` | Ngày hết hạn thị thực hoặc giấy tờ |
| `status` | varchar(32) | Có | `NULL` | Mã trạng thái phê duyệt chuyến công tác |
| `is_send_mail` | tinyint(1) | Có | `NULL` | Cờ liên quan việc gửi email |
| `current_approve_by` | int UNSIGNED | Có | `NULL` | ID nhân viên duyệt hiện tại |
| `next_approve_by` | int UNSIGNED | Có | `NULL` | ID nhân viên dự kiến duyệt tiếp theo |
| `feedback_comment` | varchar(500) | Có | `NULL` | Nội dung phản hồi |
| `reject_comment` | varchar(500) | Có | `NULL` | Nội dung hoặc lý do từ chối |
| `description` | varchar(100) | Có | `NULL` | Mô tả hoặc ghi chú |
| `created_by` | varchar(32) | Có | `NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | varchar(32) | Có | `NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | datetime | Có | `NULL` | Thời gian tạo bản ghi |
| `modified` | datetime | Có | `NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | tinyint(1) | Có | `0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

Chỉ mục phụ `idx_business_trips_1`(`employee_id`, `date_start_actual`, `date_end_actual`), `idx_business_trips_2`(`status`, `date_start_actual`), `idx_business_trips_3`(`current_approve_by`), `idx_business_trips_4`(`is_deleted`). Không thêm khóa ngoại vật lý. Hai bước công đọc `is_deleted = 0` hoặc NULL. Ghi mới đặt 0, xóa mềm đặt 1. Tài khoản đăng nhập và Timestamp quản lý audit. PUT giữ nguyên trường không gửi.

### Ca kiểm thử với dữ liệu tổng hợp

Chuyến 09–11/12/2025 chưa duyệt không tạo loại nghỉ. Sau khi duyệt, ngày 09 và 11 không log vẫn nhận loại nghỉ công tác. Ngày 10 trùng lễ dùng loại nghỉ lễ. Nếu dữ liệu lịch sử có thêm thai sản thì dùng loại nghỉ thai sản khi không nghỉ trọn ca.

---

## Hồ sơ khảo sát trước AE

Phần dưới lưu lại kết quả tại thời điểm khảo sát. Trạng thái triển khai hiện tại theo AE.4.

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Hai bước chấm công. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [business_trips](../migration/database-schema-evidence.md#business_trips). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L56<br>belongsTo `Countries` foreignKey `country_id` L59<br>belongsTo `Provinces` foreignKey `province_id` L62<br>belongsTo `Districts` foreignKey `district_id` L65<br>belongsTo `Wards` foreignKey `ward_id` L68<br>hasMany `BusinessTripCosts` foreignKey `business_trip_id` L71<br>hasMany `BusinessTripEmployees` foreignKey `business_trip_id` L74.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L88, maxLength L89, allowEmptyString L90 |
| `employee_id` | nonNegativeInteger L93, allowEmptyString L94 |
| `business_trip_name` | scalar L97, maxLength L98, allowEmptyString L99 |
| `business_type` | scalar L102, maxLength L103, allowEmptyString L104 |
| `proposed_by` | nonNegativeInteger L107, allowEmptyString L108 |
| `country_id` | nonNegativeInteger L111, allowEmptyString L112 |
| `province_id` | nonNegativeInteger L115, allowEmptyString L116 |
| `district_id` | nonNegativeInteger L119, allowEmptyString L120 |
| `ward_id` | nonNegativeInteger L123, allowEmptyString L124 |
| `address` | scalar L127, maxLength L128, allowEmptyString L129 |
| `inviter` | scalar L132, maxLength L133, allowEmptyString L134 |
| `date_from_plan` | dateTime L137, allowEmptyDateTime L138 |
| `date_end_plan` | dateTime L141, allowEmptyDateTime L142 |
| `date_start_actual` | dateTime L145, allowEmptyDateTime L146 |
| `date_end_actual` | dateTime L149, allowEmptyDateTime L150 |
| `total_business_cost` | decimal L153, allowEmptyString L154 |
| `currency_id` | nonNegativeInteger L157, allowEmptyString L158 |
| `is_required_visa` | boolean L161, allowEmptyString L162 |
| `date_issued` | dateTime L165, allowEmptyDateTime L166 |
| `date_expiry` | dateTime L169, allowEmptyDateTime L170 |
| `status` | scalar L173, maxLength L174, allowEmptyString L175 |
| `is_send_mail` | boolean L178, allowEmptyString L179 |
| `current_approve_by` | nonNegativeInteger L182, allowEmptyString L183 |
| `next_approve_by` | nonNegativeInteger L186, allowEmptyString L187 |
| `feedback_comment` | scalar L190, maxLength L191, allowEmptyString L192 |
| `reject_comment` | scalar L195, maxLength L196, allowEmptyString L197 |
| `description` | scalar L200, maxLength L201, allowEmptyString L202 |
| `created_by` | scalar L205, maxLength L206, allowEmptyString L207 |
| `modified_by` | scalar L210, maxLength L211, allowEmptyString L212 |
| `is_deleted` | boolean L215, allowEmptyString L216 |

Nguồn [src/Model/Table/BusinessTripsTable.php](../../../hrm/src/Model/Table/BusinessTripsTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/BusinessTripsTable.php:230](../../../hrm/src/Model/Table/BusinessTripsTable.php#L230) · [src/Model/Table/BusinessTripsTable.php:231](../../../hrm/src/Model/Table/BusinessTripsTable.php#L231) · [src/Model/Table/BusinessTripsTable.php:232](../../../hrm/src/Model/Table/BusinessTripsTable.php#L232) · [src/Model/Table/BusinessTripsTable.php:233](../../../hrm/src/Model/Table/BusinessTripsTable.php#L233) · [src/Model/Table/BusinessTripsTable.php:234](../../../hrm/src/Model/Table/BusinessTripsTable.php#L234).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/BusinessTripsTableTest.php](../../../hrm/tests/TestCase/Model/Table/BusinessTripsTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/BusinessTripsTable.php](../../../hrm/src/Model/Table/BusinessTripsTable.php) · [src/Model/Entity/BusinessTrip.php](../../../hrm/src/Model/Entity/BusinessTrip.php) · [tests/Fixture/BusinessTripsFixture.php](../../../hrm/tests/Fixture/BusinessTripsFixture.php)
