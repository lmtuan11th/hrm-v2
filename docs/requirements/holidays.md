# Holidays

## Ngày lễ, ngày nghỉ · AE.5 · 16/12/2026

Quản lý từng ngày lễ, ngày nghỉ dùng trong phân tích công. Không tự sinh lịch theo quốc gia hoặc năm tiếp theo. [Báo cáo AE và kiểm thử](../migration/attendance-inputs-review.md)

### Sử dụng và phân quyền

Mở Chấm công → Cấu hình chấm công → Ngày lễ, ngày nghỉ (`/holidays`). Tìm kiếm hoặc đặt lại bộ lọc. Chọn Thêm hoặc dùng cột Thao tác để xem, sửa, xóa mềm. Lọc theo từ khóa, năm, quốc gia hoặc khoảng ngày. Nhập tên, ngày áp dụng và thông tin bổ sung nếu có. Mỗi bản ghi chỉ có một ngày. Không có bước duyệt. Quốc gia là thông tin tra cứu từ OptionService.

Các quyền độc lập gồm `holidays.view`, `holidays.create`, `holidays.edit`, `holidays.delete`. Quốc gia nối trái qua `country_id` tới `countries.id`. Không có khóa trực tiếp tới LeaveTypes. Loại nghỉ được cấu hình trên phương thức tính công.

### Hiệu lực và mapping với bộ tính công

- `WorkdayAnalysisService::analyse` dùng `holiday_date` đúng 00:00:00, kể cả ngày đầu tháng sau phục vụ ca qua đêm. Không lọc `country_id` hoặc `holiday_type`. `generate` và `AttendanceLegacyWorkday::analyseScheduledDay` xác định Holiday, dùng `att_grade_types.holiday_leave_id` nếu không bị thai sản hoặc nghỉ trọn ca với `remove_holiday` chặn.
- Ngày có ca vẫn xét log theo phương thức công và xử lý tăng ca như cũ. Ngày không lịch ca, `detectUnscheduledLogs` có thể nhận diện ca từ log. Đủ hai mốc vào ra cho kết quả Extraordinary trong nhánh lễ không ca.
- `AttendanceCalculationService` chuyển danh sách ngày lễ sang `AttendanceLegacyEngine::calculateStandardDays`. Công thức CountHoliday có thể đếm từng dòng trong khoảng, kể cả dòng khác nửa đêm. Do vậy chặn trùng theo ngày toàn hệ thống dù khác quốc gia. Ngày mới lưu lúc nửa đêm. Danh sách hiện cả giờ bất thường, chỉnh trường khác không sửa giờ lịch sử. Chưa có danh mục xác thực `holiday_type` hoặc quy tắc phân lịch theo quốc gia.

### Schema `holidays`

Đối chiếu CREATE TABLE trong `data/reference/hrm.sql` và metadata local. InnoDB, utf8mb4_unicode_ci, khóa chính `id`. Cột NULL và mặc định dưới đây mô tả database. Ràng buộc nhập mới ở trên chặt hơn dữ liệu cũ.

| Cột | Kiểu | NULL | Mặc định | Chú thích schema |
| --- | --- | --- | --- | --- |
| `id` | int UNSIGNED | Không | AUTO_INCREMENT | Khóa chính ngày lễ, ngày nghỉ |
| `code` | varchar(32) | Có | `NULL` | Mã ngày lễ, ngày nghỉ |
| `holiday_name` | varchar(100) | Có | `NULL` | Tên ngày lễ, ngày nghỉ |
| `holiday_type` | varchar(32) | Có | `NULL` | Mã loại ngày lễ hoặc ngày nghỉ |
| `country_id` | int UNSIGNED | Có | `NULL` | ID quốc gia áp dụng ngày lễ, liên kết logic với countries.id |
| `holiday_date` | datetime | Có | `NULL` | Ngày giờ diễn ra ngày lễ hoặc ngày nghỉ |
| `description` | varchar(100) | Có | `NULL` | Mô tả, ghi chú ngày lễ hoặc ngày nghỉ |
| `created_by` | varchar(32) | Có | `NULL` | Mã người tạo từ trường UserCreate của hệ thống cũ |
| `modified_by` | varchar(32) | Có | `NULL` | Mã người cập nhật từ trường UserUpdate của hệ thống cũ |
| `created` | datetime | Có | `NULL` | Ngày giờ tạo bản ghi |
| `modified` | datetime | Có | `NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | tinyint(1) | Có | `0` | Trạng thái xóa mềm: 0 chưa xóa, 1 đã xóa |

Chỉ mục phụ `idx_holidays_code`(`code`), `idx_holidays_country_date`(`country_id`, `holiday_date`), `idx_holidays_deleted_date`(`is_deleted`, `holiday_date`). Không thêm khóa ngoại vật lý. Hai bước công đọc `is_deleted = 0` hoặc NULL. Ghi mới đặt 0, xóa mềm đặt 1. Tài khoản đăng nhập và Timestamp quản lý audit. PUT giữ nguyên trường không gửi.

### Ca kiểm thử với dữ liệu tổng hợp

Ngày 09/12/2025 là Workday. Ngày 10/12 là Holiday có log. Khi bỏ ca vẫn phát hiện ca từ log. Ngày 17 không ca, không log vẫn là Holiday. Sau khi xóa mềm ngày 10 và không có lịch ca, kết quả là Weekend. Dòng 26/12 lúc 00:00:01 không đổi ngày công thành Holiday.

---

## Hồ sơ khảo sát trước AE

Phần dưới lưu lại kết quả tại thời điểm khảo sát. Trạng thái triển khai hiện tại theo AE.5.

## Phase 10 V2

**LOOKUP_ONLY**. Holidays là nguồn đọc; màn hình quản lý độc lập `NOT_APPLICABLE` trong Phase 10. Có Table/Entity và DDL `holidays` nhưng chưa tìm thấy Controller/Policy/menu quản lý nguồn. Reader V1 nhận ngày lễ có `holiday_date` lúc 00:00:00, không dùng `country_id` để lọc trong nhánh đã đối chiếu. Không tạo lịch lễ mới. [Field mapping](../migration/attendance-configuration-field-mapping.md) · [Báo cáo Phase 10](../migration/phase-10-attendance-configuration-review.md)


## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm WorkdayAnalysisService, AttendanceLegacyEngine. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [holidays](../migration/database-schema-evidence.md#holidays). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Countries` foreignKey `country_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `holiday_name` | scalar L69, maxLength L70, allowEmptyString L71 |
| `holiday_type` | scalar L74, maxLength L75, allowEmptyString L76 |
| `country_id` | nonNegativeInteger L79, allowEmptyString L80 |
| `holiday_date` | dateTime L83, allowEmptyDateTime L84 |
| `description` | scalar L87, maxLength L88, allowEmptyString L89 |
| `created_by` | scalar L92, maxLength L93, allowEmptyString L94 |
| `modified_by` | scalar L97, maxLength L98, allowEmptyString L99 |
| `is_deleted` | boolean L102, allowEmptyString L103 |

Nguồn [src/Model/Table/HolidaysTable.php](../../../hrm/src/Model/Table/HolidaysTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/HolidaysTable.php:117](../../../hrm/src/Model/Table/HolidaysTable.php#L117).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/HolidaysTableTest.php](../../../hrm/tests/TestCase/Model/Table/HolidaysTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/HolidaysTable.php](../../../hrm/src/Model/Table/HolidaysTable.php) · [src/Model/Entity/Holiday.php](../../../hrm/src/Model/Entity/Holiday.php) · [tests/Fixture/HolidaysFixture.php](../../../hrm/tests/Fixture/HolidaysFixture.php)
