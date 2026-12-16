# Pregnancies

## Quản lý thai kỳ · AE.2 · 16/12/2026

Quản lý thời gian áp dụng chế độ đi trễ, về sớm của nhân viên. Chỉ cấp quyền cho người cần xử lý hồ sơ nhạy cảm. Màn hình không thu thập bệnh án. [Báo cáo AE và kiểm thử](../migration/attendance-inputs-review.md)

### Sử dụng và phân quyền

Mở Chấm công → Nghiệp vụ chấm công → Quản lý thai kỳ (`/pregnancies`). Tìm kiếm hoặc đặt lại bộ lọc. Chọn Thêm hoặc dùng cột Thao tác để xem, sửa, xóa mềm. Chọn nhân viên, bắt đầu và kết thúc. Chọn hình thức áp dụng nếu có. Mã loại chế độ vẫn là chuỗi gốc. Ô đang mang thai có ba giá trị. Tên con và ngày sinh chỉ có ở chi tiết. Không nhận thay đổi `relative_id` vì chưa có bảng thân nhân đã xác minh.

Các quyền độc lập gồm `pregnancies.view`, `pregnancies.create`, `pregnancies.edit`, `pregnancies.delete`. Employees nối trái qua `employee_id`. Đơn vị trên danh sách lấy từ hồ sơ hiện tại, lịch phân ca vẫn theo WorkHistories. Không có khóa trực tiếp tới LeaveTypes.

### Hiệu lực và mapping với bộ tính công

- `WorkdayAnalysisService::analyse/load` nhóm theo `employee_id`, lấy `date_start`, `date_end`, `early_type`. Không có trạng thái duyệt hay điều kiện giới tính. `pregnancy_type` của hồ sơ, `is_pregnant` và dữ liệu con không tham gia quyết định.
- `AttendanceLegacyWorkday::onDate/analyseLateEarly` lấy dòng đầu bao phủ ngày, kể cả hai biên. Với Workday có đủ IN/OUT và phương thức InOut hoặc trống, không nghỉ trọn ca, `Late` dịch mốc vào thêm một giờ, `Early` dịch mốc ra và mốc nửa đầu sớm một giờ. `ShiftLateEarly` hoặc ca bật `pregnancy_priority` dùng `shifts.pregnancy_type`. Đây là giá trị có sẵn trong engine. Form không cấu hình số phút.
- Nhánh trên có thể ghi `pregnancy_hours = 1` ngay cả khi mã trống hoặc không khớp. Nhánh bù mốc thiếu WDeposit tại `analyseScheduledDay` chỉ cộng phần được nhận diện. NoInOut bỏ qua bước tính đi trễ, về sớm. Attendance dùng kết quả Workday, không đọc trực tiếp hồ sơ.
- Chặn hai kỳ cùng nhân viên giao nhau theo ngày. Không rút ngắn thai sản hay tạo nghỉ phép. Chưa có danh mục xác thực mã `pregnancy_type`.

### Schema `pregnancies`

Đối chiếu CREATE TABLE trong `data/reference/hrm.sql` và metadata local. InnoDB, utf8mb4_unicode_ci, khóa chính `id`. Cột NULL và mặc định dưới đây mô tả database. Ràng buộc nhập mới ở trên chặt hơn dữ liệu cũ.

| Cột | Kiểu | NULL | Mặc định | Chú thích schema |
| --- | --- | --- | --- | --- |
| `id` | int UNSIGNED | Không | AUTO_INCREMENT | Khóa chính hồ sơ chế độ liên quan thai sản |
| `code` | varchar(32) | Có | `NULL` | Mã hồ sơ thai sản |
| `employee_id` | int UNSIGNED | Có | `NULL` | ID nhân viên có hồ sơ |
| `date_start` | datetime | Có | `NULL` | Ngày giờ bắt đầu thời gian áp dụng |
| `date_end` | datetime | Có | `NULL` | Ngày giờ kết thúc thời gian áp dụng |
| `pregnancy_type` | varchar(32) | Có | `NULL` | Mã loại chế độ thai sản, cần xác nhận danh mục |
| `early_type` | varchar(32) | Có | `NULL` | Mã hình thức về sớm hoặc ưu tiên thời gian, cần xác nhận nghiệp vụ |
| `relative_id` | int UNSIGNED | Có | `NULL` | ID thân nhân liên quan hồ sơ |
| `children_name` | varchar(100) | Có | `NULL` | Họ và tên con |
| `children_birthday` | datetime | Có | `NULL` | Ngày giờ sinh của con |
| `is_pregnant` | tinyint(1) | Có | `NULL` | Cờ xác định trạng thái mang thai theo hệ thống cũ |
| `description` | varchar(100) | Có | `NULL` | Mô tả hoặc ghi chú hồ sơ |
| `created_by` | varchar(32) | Có | `NULL` | Mã người tạo trên hệ thống cũ |
| `modified_by` | varchar(32) | Có | `NULL` | Mã người cập nhật trên hệ thống cũ |
| `created` | datetime | Có | `NULL` | Ngày giờ tạo bản ghi |
| `modified` | datetime | Có | `NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | tinyint(1) | Có | `NULL` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

Chỉ mục phụ `idx_pregnancies_employee_dates`(`employee_id`, `date_start`, `date_end`), `idx_pregnancies_relative_id`(`relative_id`), `idx_pregnancies_code`(`code`), `idx_pregnancies_is_deleted`(`is_deleted`). Không thêm khóa ngoại vật lý. Hai bước công đọc `is_deleted = 0` hoặc NULL. Ghi mới đặt 0, xóa mềm đặt 1. Tài khoản đăng nhập và Timestamp quản lý audit. PUT giữ nguyên trường không gửi.

### Ca kiểm thử với dữ liệu tổng hợp

Hồ sơ từ 09 đến 11/12/2025, log 08:30 và 16:30, ca 08:00–17:00. Ngày 08 và 12 không có giờ ưu tiên. Từ 09 đến 11 có một giờ. Ngày 10 chọn Late thì còn về sớm 30 phút. Ca ưu tiên Early thì còn đi trễ 30 phút.

---

## Hồ sơ khảo sát trước AE

Phần dưới lưu lại kết quả tại thời điểm khảo sát. Trạng thái triển khai hiện tại theo AE.2.

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm WorkdayAnalysisService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [pregnancies](../migration/database-schema-evidence.md#pregnancies). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `employee_id` | nonNegativeInteger L69, allowEmptyString L70 |
| `date_start` | dateTime L73, allowEmptyDateTime L74 |
| `date_end` | dateTime L77, allowEmptyDateTime L78 |
| `pregnancy_type` | scalar L81, maxLength L82, allowEmptyString L83 |
| `early_type` | scalar L86, maxLength L87, allowEmptyString L88 |
| `relative_id` | nonNegativeInteger L91, allowEmptyString L92 |
| `children_name` | scalar L95, maxLength L96, allowEmptyString L97 |
| `children_birthday` | dateTime L100, allowEmptyDateTime L101 |
| `is_pregnant` | boolean L104, allowEmptyString L105 |
| `description` | scalar L108, maxLength L109, allowEmptyString L110 |
| `created_by` | scalar L113, maxLength L114, allowEmptyString L115 |
| `modified_by` | scalar L118, maxLength L119, allowEmptyString L120 |
| `is_deleted` | boolean L123, allowEmptyString L124 |

Nguồn [src/Model/Table/PregnanciesTable.php](../../../hrm/src/Model/Table/PregnanciesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/PregnanciesTable.php:138](../../../hrm/src/Model/Table/PregnanciesTable.php#L138).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/PregnanciesTableTest.php](../../../hrm/tests/TestCase/Model/Table/PregnanciesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/PregnanciesTable.php](../../../hrm/src/Model/Table/PregnanciesTable.php) · [src/Model/Entity/Pregnancy.php](../../../hrm/src/Model/Entity/Pregnancy.php) · [tests/Fixture/PregnanciesFixture.php](../../../hrm/tests/Fixture/PregnanciesFixture.php)
