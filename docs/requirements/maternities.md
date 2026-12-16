# Maternities

## Quản lý thai sản · AE.3 · 16/12/2026

Quản lý kỳ nghỉ thai sản và ngày kết thúc thực tế của nhân viên. Không tự tính thời lượng nghỉ. [Báo cáo AE và kiểm thử](../migration/attendance-inputs-review.md)

### Sử dụng và phân quyền

Mở Chấm công → Nghiệp vụ chấm công → Quản lý thai sản (`/maternities`). Tìm kiếm hoặc đặt lại bộ lọc. Chọn Thêm hoặc dùng cột Thao tác để xem, sửa, xóa mềm. Nhập nhân viên, ngày bắt đầu, ngày kết thúc dự kiến và ngày kết thúc thực tế nếu đã biết. Cả hai ngày kết thúc phải từ ngày bắt đầu trở đi. Không có bước duyệt trên bảng này.

Các quyền độc lập gồm `maternities.view`, `maternities.create`, `maternities.edit`, `maternities.delete`. Employees nối trái qua `employee_id`. Đơn vị trên danh sách lấy từ hồ sơ hiện tại, lịch phân ca vẫn theo WorkHistories. Không có khóa trực tiếp tới LeaveTypes. Loại nghỉ được cấu hình trên phương thức tính công.

### Hiệu lực và mapping với bộ tính công

- `WorkdayAnalysisService::analyse/load` lấy `employee_id`, `date_start`, `date_end`, `date_end_real`. `AttendanceLegacyWorkday::hasMaternity` kiểm tra từ ngày bắt đầu đến hết ngày dự kiến **hoặc** ngày thực tế. `AttendanceCalculationService` và `AttendanceLegacyEngine::hasRange` cũng dùng hai ngày kết thúc. Cờ `is_pregnant` không quyết định hiệu lực.
- Ngày có ca, `analyseScheduledDay` dùng `att_grade_types.pregnant_leave_id` nếu không nghỉ trọn ca. Thai sản ngăn gán loại nghỉ lễ và công tác. Không tự sinh log NoInOut. Riêng ngày lễ không ca, `WorkdayAnalysisService::generate` kiểm tra `date_end` khi xét loại nghỉ lễ.
- Lọc và chặn chồng lấn cùng nhân viên đến ngày kết thúc muộn hơn. Với hồ sơ cũ, nếu chỉ một ngày kết thúc có giá trị thì dùng ngày đó. Đi làm lại sớm cần đối soát ngày dự kiến. Ngày kế tiếp sau cả hai mốc trở về quy tắc lịch bình thường. Không cập nhật Employees, WorkHistories, Pregnancies hoặc LeaveDays.

### Schema `maternities`

Đối chiếu CREATE TABLE trong `data/reference/hrm.sql` và metadata local. InnoDB, utf8mb4_unicode_ci, khóa chính `id`. Cột NULL và mặc định dưới đây mô tả database. Ràng buộc nhập mới ở trên chặt hơn dữ liệu cũ.

| Cột | Kiểu | NULL | Mặc định | Chú thích schema |
| --- | --- | --- | --- | --- |
| `id` | int UNSIGNED | Không | AUTO_INCREMENT | Khóa chính kỳ nghỉ thai sản |
| `code` | varchar(32) | Có | `NULL` | Mã kỳ nghỉ thai sản |
| `employee_id` | int UNSIGNED | Có | `NULL` | ID nhân viên nghỉ thai sản |
| `date_start` | datetime | Có | `NULL` | Ngày bắt đầu kỳ thai sản |
| `date_end` | datetime | Có | `NULL` | Ngày kết thúc dự kiến kỳ thai sản |
| `date_end_real` | datetime | Có | `NULL` | Ngày kết thúc thai sản thực tế |
| `is_pregnant` | tinyint(1) | Có | `NULL` | Cờ mang thai theo hệ thống gốc |
| `description` | varchar(100) | Có | `NULL` | Mô tả hoặc ghi chú |
| `created_by` | varchar(32) | Có | `NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | varchar(32) | Có | `NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | datetime | Có | `NULL` | Thời gian tạo bản ghi |
| `modified` | datetime | Có | `NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | tinyint(1) | Có | `0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

Chỉ mục phụ `idx_maternities_1`(`employee_id`, `date_start`, `date_end`), `idx_maternities_2`(`is_deleted`). Không thêm khóa ngoại vật lý. Hai bước công đọc `is_deleted = 0` hoặc NULL. Ghi mới đặt 0, xóa mềm đặt 1. Tài khoản đăng nhập và Timestamp quản lý audit. PUT giữ nguyên trường không gửi.

### Ca kiểm thử với dữ liệu tổng hợp

Kỳ nghỉ 09–11/12/2025, thực tế đến 12/12. Ngày 08 và 13 không có loại nghỉ thai sản. Các ngày 09–12 dùng loại nghỉ từ phương thức công. Đổi ngày thực tế thành 10/12 vẫn áp dụng ngày 11/12.

---

## Hồ sơ khảo sát trước AE

Phần dưới lưu lại kết quả tại thời điểm khảo sát. Trạng thái triển khai hiện tại theo AE.3.

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Hai bước chấm công. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [maternities](../migration/database-schema-evidence.md#maternities). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L50.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L64, maxLength L65, allowEmptyString L66 |
| `employee_id` | nonNegativeInteger L69, allowEmptyString L70 |
| `date_start` | dateTime L73, allowEmptyDateTime L74 |
| `date_end` | dateTime L77, allowEmptyDateTime L78 |
| `date_end_real` | dateTime L81, allowEmptyDateTime L82 |
| `is_pregnant` | boolean L85, allowEmptyString L86 |
| `description` | scalar L89, maxLength L90, allowEmptyString L91 |
| `created_by` | scalar L94, maxLength L95, allowEmptyString L96 |
| `modified_by` | scalar L99, maxLength L100, allowEmptyString L101 |
| `is_deleted` | boolean L104, allowEmptyString L105 |

Nguồn [src/Model/Table/MaternitiesTable.php](../../../hrm/src/Model/Table/MaternitiesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/MaternitiesTable.php:119](../../../hrm/src/Model/Table/MaternitiesTable.php#L119).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/MaternitiesTableTest.php](../../../hrm/tests/TestCase/Model/Table/MaternitiesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/MaternitiesTable.php](../../../hrm/src/Model/Table/MaternitiesTable.php) · [src/Model/Entity/Maternity.php](../../../hrm/src/Model/Entity/Maternity.php) · [tests/Fixture/MaternitiesFixture.php](../../../hrm/tests/Fixture/MaternitiesFixture.php)
