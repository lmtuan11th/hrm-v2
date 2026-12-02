# Phase 3 — Bằng chứng schema từng bảng HRM V1

Nguồn vật lý là data/reference/hrm.sql của workspace. Dump có 78 CREATE TABLE và không có INSERT/REPLACE. Có cả DROP TABLE và lệnh SET nên file chỉ dùng tham chiếu. Liên kết tới file này cần bản local đã được cung cấp, thư mục được Git bỏ qua. SQL cài đặt tách DDL nghiệp vụ và dùng Core Starter. [Kiểm kê](database-table-inventory.md) · [Từ điển](../database/data-dictionary.md) · [Mapping](database-schema-mapping.md)

Cả 78 bảng dùng InnoDB/utf8mb4. Có 1442 cột, 78 PK trong đó 3 PK ghép, 75 cột AUTO_INCREMENT, 17 unique index ngoài PK, 251 index thường và 4 FK vật lý trong hai bảng nối Core V1. user_permissions có collation utf8mb4_0900_ai_ci, các bảng còn lại utf8mb4_unicode_ci. Kiểu, signedness, NULL, DEFAULT, charset/collation theo cột, thuộc tính AUTO_INCREMENT và COMMENT dưới đây lấy từ CREATE TABLE. Số bộ đếm AUTO_INCREMENT ở cấp bảng chỉ phản ánh snapshot. Quan hệ ORM và FK vật lý được ghi riêng.

## app_contract_types

[hrm.sql:24](../../data/reference/hrm.sql#L24) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/AppContractTypesTable.php](../../../hrm/src/Model/Table/AppContractTypesTable.php) · [src/Model/Entity/AppContractType.php](../../../hrm/src/Model/Entity/AppContractType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `AppendixContracts` foreignKey `appendix_contract_type_id` L20

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính loại phụ lục hợp đồng, tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại phụ lục hợp đồng |
| `app_contract_type_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại phụ lục hợp đồng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |
| `export_id` | `int UNSIGNED NULL DEFAULT NULL` | ID cấu hình xuất biểu mẫu phụ lục hợp đồng |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ UserCreate của hệ thống SQL Server cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ UserUpdate của hệ thống SQL Server cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_app_contract_types_code(code ASC) USING BTREE`

## appendix_contracts

[hrm.sql:43](../../data/reference/hrm.sql#L43) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/AppendixContractsTable.php](../../../hrm/src/Model/Table/AppendixContractsTable.php) · [src/Model/Entity/AppendixContract.php](../../../hrm/src/Model/Entity/AppendixContract.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 42 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Contracts` className `Contracts`, foreignKey `contract_id`, joinType `LEFT` L20<br>belongsTo `Employees` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L25<br>belongsTo `AppContractTypes` className `AppContractTypes`, foreignKey `appendix_contract_type_id`, joinType `LEFT` L30<br>belongsTo `WorkHistories` className `WorkHistories`, foreignKey `work_history_id`, joinType `LEFT` L35<br>belongsTo `Signers` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L40<br>belongsTo `SalaryRanks` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L45<br>belongsTo `SalaryRankDetails` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính phụ lục hợp đồng, tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã bản ghi phụ lục hợp đồng |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên được lập phụ lục hợp đồng |
| `work_history_id` | `int UNSIGNED NULL DEFAULT NULL` | ID lịch sử công tác của nhân viên |
| `contract_id` | `int UNSIGNED NULL DEFAULT NULL` | ID hợp đồng gốc, liên kết logic với contracts.id |
| `appendix_contract_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại phụ lục, liên kết logic với app_contract_types.id |
| `date_effect` | `datetime NULL DEFAULT NULL` | Ngày giờ phụ lục bắt đầu hiệu lực |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc hiệu lực phụ lục |
| `date_signed` | `datetime NULL DEFAULT NULL` | Ngày giờ ký phụ lục hợp đồng |
| `employee_signed_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên đại diện ký phụ lục |
| `salary_rank_id` | `int UNSIGNED NULL DEFAULT NULL` | ID bậc lương áp dụng trong phụ lục |
| `salary_rank_detail_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chi tiết bậc lương áp dụng trong phụ lục |
| `basic_salary` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lương cơ bản trong phụ lục; giữ VARCHAR(100) theo dữ liệu gốc |
| `salary_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tiền tệ của lương cơ bản trong phụ lục |
| `insurance_salary` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lương đóng bảo hiểm trong phụ lục; giữ VARCHAR(100) |
| `ins_sal_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tiền tệ của lương đóng bảo hiểm trong phụ lục |
| `personal_rate` | `decimal(12, 4) NULL DEFAULT NULL` | Tỷ lệ hoặc hệ số cá nhân trong phụ lục, cần xác nhận đơn vị tính |
| `allowance_currency_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 1 |
| `allowance_value1` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 1; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 2 |
| `allowance_value2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 2; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 3 |
| `allowance_value3` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 3; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 4 |
| `allowance_value4` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 4; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id5` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 5 |
| `allowance_value5` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 5; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id6` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 6 |
| `allowance_value6` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 6; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id7` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 7 |
| `allowance_value7` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 7; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id8` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 8 |
| `allowance_value8` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 8; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id9` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 9 |
| `allowance_value9` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 9; giữ VARCHAR(100) theo dữ liệu gốc |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ UserCreate của hệ thống SQL Server cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ UserUpdate của hệ thống SQL Server cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin hoặc đường dẫn tệp phụ lục đính kèm |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_appendix_contracts_code(code ASC) USING BTREE`
- `INDEX idx_appendix_contracts_contract_effect(contract_id ASC, date_effect ASC) USING BTREE`
- `INDEX idx_appendix_contracts_employee_effect(employee_id ASC, date_effect ASC) USING BTREE`
- `INDEX idx_appendix_contracts_type(appendix_contract_type_id ASC) USING BTREE`

## att_grade_types

[hrm.sql:97](../../data/reference/hrm.sql#L97) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/AttGradeTypesTable.php](../../../hrm/src/Model/Table/AttGradeTypesTable.php) · [src/Model/Entity/AttGradeType.php](../../../hrm/src/Model/Entity/AttGradeType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 43 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `MissInOutLeave` className `LeaveTypes`, foreignKey `miss_in_out_leave_id`, joinType `LEFT` L17<br>belongsTo `PregnantLeave` className `LeaveTypes`, foreignKey `pregnant_leave_id`, joinType `LEFT` L22<br>belongsTo `BusinessLeave` className `LeaveTypes`, foreignKey `business_leave_id`, joinType `LEFT` L27<br>belongsTo `HolidayLeave` className `LeaveTypes`, foreignKey `holiday_leave_id`, joinType `LEFT` L32<br>hasMany `AttGrades` foreignKey `att_grade_type_id` L37
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính loại phương thức tính công |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã phương thức tính công |
| `att_grade_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên phương thức tính công |
| `std_work_day` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức tính số ngày công chuẩn trong kỳ |
| `w_from` | `int NULL DEFAULT NULL` | Ngày bắt đầu kỳ tính công theo cấu hình |
| `w_end` | `int NULL DEFAULT NULL` | Ngày kết thúc kỳ tính công theo cấu hình |
| `ot_from` | `int NULL DEFAULT NULL` | Ngày bắt đầu kỳ tổng hợp tăng ca |
| `ot_end` | `int NULL DEFAULT NULL` | Ngày kết thúc kỳ tổng hợp tăng ca |
| `l_from` | `int NULL DEFAULT NULL` | Ngày bắt đầu kỳ tổng hợp nghỉ phép |
| `l_end` | `int NULL DEFAULT NULL` | Ngày kết thúc kỳ tổng hợp nghỉ phép |
| `w_closed` | `int NULL DEFAULT NULL` | Cấu hình ngày chốt kỳ công; cần xác nhận giá trị |
| `w_deposit` | `int NULL DEFAULT NULL` | Cấu hình ngày tạm tính hoặc ứng công; cần xác nhận giá trị |
| `method_count_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã phương pháp cộng hoặc trừ công |
| `min_work_day` | `decimal(10, 2) NULL DEFAULT NULL` | Số công tối thiểu theo cấu hình |
| `tracking_method_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã phương thức theo dõi công, ví dụ không quẹt thẻ |
| `is_overtime` | `tinyint(1) NULL DEFAULT NULL` | Cờ cho phép hoặc áp dụng tăng ca |
| `annual_leave_on_year` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm theo cấu hình |
| `annual_seniority_year` | `decimal(10, 2) NULL DEFAULT NULL` | Mốc thâm niên tính phép năm theo cấu hình |
| `annual_seniority_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã quy tắc hoặc loại thâm niên tính phép |
| `annual_leave_formula` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức tính phép năm |
| `is_annual_probation` | `tinyint(1) NULL DEFAULT NULL` | Cờ áp dụng phép năm trong thử việc |
| `annual_is_advance` | `tinyint(1) NULL DEFAULT NULL` | Cờ cho phép ứng trước phép năm |
| `annual_advance_no` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép được ứng trước theo cấu hình |
| `shift_monday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Hai |
| `shift_tuesday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Ba |
| `shift_wednesday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Tư |
| `shift_thursday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Năm |
| `shift_friday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Sáu |
| `shift_saturday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Bảy |
| `shift_sunday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định Chủ nhật |
| `late_min_formular` | `varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức làm tròn số phút đi trễ; giữ nguyên tên gốc Formular |
| `early_min_formular` | `varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức làm tròn số phút về sớm; giữ nguyên tên gốc Formular |
| `miss_in_out_leave_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ tự động khi thiếu giờ vào hoặc ra |
| `pregnant_leave_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ tự động cho kỳ thai sản |
| `business_leave_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ tự động khi đi công tác |
| `holiday_leave_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ tự động vào ngày lễ |
| `night_shift_formular` | `varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức làm tròn số phút ca đêm; giữ nguyên tên gốc Formular |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_att_grade_types_1(code ASC) USING BTREE`
- `INDEX idx_att_grade_types_2(is_deleted ASC) USING BTREE`

## att_grades

[hrm.sql:150](../../data/reference/hrm.sql#L150) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/AttGradesTable.php](../../../hrm/src/Model/Table/AttGradesTable.php) · [src/Model/Entity/AttGrade.php](../../../hrm/src/Model/Entity/AttGrade.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 11 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employee` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L17<br>belongsTo `AttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L22
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính lịch sử phương thức công |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã dòng lịch sử phương thức công |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên áp dụng phương thức công |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phương thức tính công |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu áp dụng phương thức công |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_att_grades_1(employee_id ASC, date_effective ASC) USING BTREE`
- `INDEX idx_att_grades_2(att_grade_type_id ASC) USING BTREE`
- `INDEX idx_att_grades_3(is_deleted ASC) USING BTREE`

## attendance_items

[hrm.sql:172](../../data/reference/hrm.sql#L172) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/AttendanceItemsTable.php](../../../hrm/src/Model/Table/AttendanceItemsTable.php) · [src/Model/Entity/AttendanceItem.php](../../../hrm/src/Model/Entity/AttendanceItem.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 46 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Attendances` foreignKey `attendance_id` L51<br>belongsTo `Shifts` foreignKey `shift_id` L54

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính chi tiết bảng công |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã chi tiết bảng công |
| `attendance_id` | `int UNSIGNED NULL DEFAULT NULL` | ID bảng tổng hợp công cha |
| `attendance_date` | `datetime NULL DEFAULT NULL` | Ngày phát sinh chi tiết công |
| `workday_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại ngày công: ngày thường, ngày nghỉ, ngày lễ |
| `first_time_in` | `datetime NULL DEFAULT NULL` | Thời điểm vào làm được sử dụng khi tổng hợp |
| `last_time_out` | `datetime NULL DEFAULT NULL` | Thời điểm ra về được sử dụng khi tổng hợp |
| `break_time_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu nghỉ giữa ca |
| `break_time_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc nghỉ giữa ca |
| `shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc |
| `late_min` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút đi trễ ban đầu |
| `early_min` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút về sớm ban đầu |
| `late_min_round` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút đi trễ sau làm tròn |
| `early_min_round` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút về sớm sau làm tròn |
| `work_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm việc thực tế được tính |
| `un_paid_leave_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ không lương |
| `paid_leave_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ có lương |
| `work_paid_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm việc dùng để quy đổi công hưởng lương |
| `night_shift_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ban đêm ngày thường |
| `weekend_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ngày nghỉ hàng tuần |
| `weekend_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ban đêm ngày nghỉ hàng tuần |
| `holiday_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ngày lễ |
| `holiday_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ban đêm ngày lễ |
| `is_holiday` | `tinyint(1) NULL DEFAULT NULL` | Cờ đánh dấu ngày lễ |
| `late_early_count` | `int NULL DEFAULT NULL` | Số lần đi trễ hoặc về sớm trong chi tiết công |
| `leave_type_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 1 trong kết quả công |
| `leave_type_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 2 trong kết quả công |
| `leave_type_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 3 trong kết quả công |
| `leave_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 1 |
| `leave_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 2 |
| `leave_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 3 |
| `overtime_type_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 1 trong kết quả công |
| `overtime_type_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 2 trong kết quả công |
| `overtime_type_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 3 trong kết quả công |
| `overtime_type_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 4 trong kết quả công |
| `overtime_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 1 |
| `overtime_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 2 |
| `overtime_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 3 |
| `overtime_hours4` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 4 |
| `pregnancy_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ liên quan chế độ thai sản |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_attendance_items_1(attendance_id ASC, attendance_date ASC) USING BTREE`
- `INDEX idx_attendance_items_2(shift_id ASC) USING BTREE`
- `INDEX idx_attendance_items_3(is_deleted ASC) USING BTREE`

## attendance_logs

[hrm.sql:229](../../data/reference/hrm.sql#L229) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/AttendanceLogsTable.php](../../../hrm/src/Model/Table/AttendanceLogsTable.php) · [src/Model/Entity/AttendanceLog.php](../../../hrm/src/Model/Entity/AttendanceLog.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 16 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính nhật ký chấm công |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhật ký chấm công |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên phát sinh nhật ký |
| `card_code` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã thẻ hoặc mã nhận diện chấm công |
| `machine_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hoặc số máy chấm công |
| `location` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Vị trí phát sinh nhật ký chấm công |
| `time_log` | `datetime NULL DEFAULT NULL` | Ngày giờ quẹt thẻ hoặc ghi nhận chấm công |
| `log_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại nhật ký chấm công |
| `status_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái nhật ký chấm công |
| `miss_scan_reason_id` | `int UNSIGNED NULL DEFAULT NULL` | ID lý do thiếu lần quẹt thẻ |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_attendance_logs_1(employee_id ASC, time_log ASC) USING BTREE`
- `INDEX idx_attendance_logs_2(card_code ASC, time_log ASC) USING BTREE`
- `INDEX idx_attendance_logs_3(machine_no ASC, time_log ASC) USING BTREE`
- `INDEX idx_attendance_logs_4(miss_scan_reason_id ASC) USING BTREE`
- `INDEX idx_attendance_logs_5(is_deleted ASC) USING BTREE`

## attendances

[hrm.sql:258](../../data/reference/hrm.sql#L258) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/AttendancesTable.php](../../../hrm/src/Model/Table/AttendancesTable.php) · [src/Model/Entity/Attendance.php](../../../hrm/src/Model/Entity/Attendance.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 58 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `WorkHistories` foreignKey `work_history_id` L55<br>hasMany `AttendanceItems` foreignKey `attendance_id` L58

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính bảng tổng hợp công |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã bảng tổng hợp công |
| `attendance_month` | `datetime NULL DEFAULT NULL` | Tháng hoặc kỳ công được tổng hợp |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên được tổng hợp công |
| `work_history_id` | `int UNSIGNED NULL DEFAULT NULL` | ID lịch sử công tác sử dụng khi tổng hợp |
| `std_work_day` | `decimal(10, 2) NULL DEFAULT NULL` | Số công chuẩn của kỳ |
| `real_work_day` | `decimal(10, 2) NULL DEFAULT NULL` | Số công thực tế theo thuật toán tổng hợp |
| `paid_work_day` | `decimal(10, 2) NULL DEFAULT NULL` | Số công được tính hưởng lương |
| `night_shift_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ làm việc ban đêm ngày thường |
| `weekend_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ làm vào ngày nghỉ hàng tuần |
| `weekend_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ đêm vào ngày nghỉ hàng tuần |
| `holiday_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ làm vào ngày lễ |
| `holiday_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ đêm vào ngày lễ |
| `paid_leave_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ nghỉ được phân loại có lương |
| `un_paid_leave_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ nghỉ không lương |
| `leave_type_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 1 trong kết quả công |
| `leave_type_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 2 trong kết quả công |
| `leave_type_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 3 trong kết quả công |
| `leave_type_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 4 trong kết quả công |
| `leave_type_id5` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 5 trong kết quả công |
| `leave_type_id6` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 6 trong kết quả công |
| `leave_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 1 |
| `leave_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 2 |
| `leave_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 3 |
| `leave_hours4` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 4 |
| `leave_hours5` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 5 |
| `leave_hours6` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 6 |
| `overtime_type_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 1 trong kết quả công |
| `overtime_type_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 2 trong kết quả công |
| `overtime_type_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 3 trong kết quả công |
| `overtime_type_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 4 trong kết quả công |
| `overtime_type_id5` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 5 trong kết quả công |
| `overtime_type_id6` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 6 trong kết quả công |
| `overtime_type_id7` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 7 trong kết quả công |
| `overtime_type_id8` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 8 trong kết quả công |
| `overtime_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 1 |
| `overtime_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 2 |
| `overtime_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 3 |
| `overtime_hours4` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 4 |
| `overtime_hours5` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 5 |
| `overtime_hours6` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 6 |
| `overtime_hours7` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 7 |
| `overtime_hours8` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 8 |
| `sick_day_taken` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày nghỉ ốm đã sử dụng |
| `sick_day_remain` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày nghỉ ốm còn lại |
| `anl_day_available` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm có thể sử dụng |
| `anl_day_addin` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm cộng bổ sung |
| `anl_day_using` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm đã sử dụng |
| `anl_day_remain` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm còn lại |
| `late_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ đi trễ đã quy đổi |
| `early_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ về sớm đã quy đổi |
| `late_early_count` | `int NULL DEFAULT NULL` | Tổng số lần đi trễ hoặc về sớm |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_attendances_1(employee_id ASC, attendance_month ASC) USING BTREE`
- `INDEX idx_attendances_2(attendance_month ASC) USING BTREE`
- `INDEX idx_attendances_3(work_history_id ASC) USING BTREE`
- `INDEX idx_attendances_4(is_deleted ASC) USING BTREE`

## banks

[hrm.sql:328](../../data/reference/hrm.sql#L328) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/BanksTable.php](../../../hrm/src/Model/Table/BanksTable.php) · [src/Model/Entity/Bank.php](../../../hrm/src/Model/Entity/Bank.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã ngân hàng |
| `bank_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ngân hàng |
| `bank_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại ngân hàng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_banks_code(code ASC) USING BTREE`
- `INDEX idx_banks_is_deleted(is_deleted ASC) USING BTREE`

## business_trip_costs

[hrm.sql:348](../../data/reference/hrm.sql#L348) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/BusinessTripCostsTable.php](../../../hrm/src/Model/Table/BusinessTripCostsTable.php) · [src/Model/Entity/BusinessTripCost.php](../../../hrm/src/Model/Entity/BusinessTripCost.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 14 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `BusinessTrips` foreignKey `business_trip_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính khoản chi phí công tác |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã khoản chi phí công tác |
| `business_trip_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chuyến công tác |
| `business_cost_id` | `int UNSIGNED NULL DEFAULT NULL` | ID danh mục loại chi phí công tác |
| `cost_submited` | `decimal(18, 2) NULL DEFAULT NULL` | Số tiền chi phí đề nghị; giữ nguyên chính tả Submited của bảng gốc |
| `cost_approved` | `decimal(18, 2) NULL DEFAULT NULL` | Số tiền chi phí được duyệt |
| `cost_payment` | `decimal(18, 2) NULL DEFAULT NULL` | Số tiền chi phí thanh toán |
| `currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị tiền tệ |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_business_trip_costs_1(business_trip_id ASC, business_cost_id ASC) USING BTREE`
- `INDEX idx_business_trip_costs_2(is_deleted ASC) USING BTREE`

## business_trip_employees

[hrm.sql:372](../../data/reference/hrm.sql#L372) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/BusinessTripEmployeesTable.php](../../../hrm/src/Model/Table/BusinessTripEmployeesTable.php) · [src/Model/Entity/BusinessTripEmployee.php](../../../hrm/src/Model/Entity/BusinessTripEmployee.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 15 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `BusinessTrips` foreignKey `business_trip_id` L51<br>belongsTo `Employees` foreignKey `employee_id` L54

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính nhân viên tham gia công tác |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã bản ghi nhân viên công tác |
| `business_trip_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chuyến công tác |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên tham gia công tác |
| `is_required_visa` | `tinyint(1) NULL DEFAULT NULL` | Cờ nhân viên cần thị thực |
| `date_issued` | `datetime NULL DEFAULT NULL` | Ngày cấp thị thực hoặc giấy tờ |
| `date_expiry` | `datetime NULL DEFAULT NULL` | Ngày hết hạn thị thực hoặc giấy tờ |
| `business_cost` | `decimal(18, 2) NULL DEFAULT NULL` | Chi phí công tác phân bổ cho nhân viên |
| `currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tiền tệ áp dụng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_business_trip_employees_1(business_trip_id ASC, employee_id ASC) USING BTREE`
- `INDEX idx_business_trip_employees_2(employee_id ASC) USING BTREE`
- `INDEX idx_business_trip_employees_3(is_deleted ASC) USING BTREE`

## business_trips

[hrm.sql:398](../../data/reference/hrm.sql#L398) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/BusinessTripsTable.php](../../../hrm/src/Model/Table/BusinessTripsTable.php) · [src/Model/Entity/BusinessTrip.php](../../../hrm/src/Model/Entity/BusinessTrip.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 33 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id` L56<br>belongsTo `Countries` foreignKey `country_id` L59<br>belongsTo `Provinces` foreignKey `province_id` L62<br>belongsTo `Districts` foreignKey `district_id` L65<br>belongsTo `Wards` foreignKey `ward_id` L68<br>hasMany `BusinessTripCosts` foreignKey `business_trip_id` L71<br>hasMany `BusinessTripEmployees` foreignKey `business_trip_id` L74

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính chuyến công tác |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã chuyến công tác |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên đứng tên chuyến công tác |
| `business_trip_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên hoặc tiêu đề chuyến công tác |
| `business_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại công tác |
| `proposed_by` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên đề xuất |
| `country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia nơi công tác |
| `province_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh hoặc thành phố nơi công tác |
| `district_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quận hoặc huyện nơi công tác |
| `ward_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phường hoặc xã nơi công tác |
| `address` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ công tác |
| `inviter` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đơn vị hoặc cá nhân mời công tác |
| `date_from_plan` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu công tác dự kiến |
| `date_end_plan` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc công tác dự kiến |
| `date_start_actual` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu công tác thực tế |
| `date_end_actual` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc công tác thực tế |
| `total_business_cost` | `decimal(18, 2) NULL DEFAULT NULL` | Tổng chi phí công tác |
| `currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị tiền tệ |
| `is_required_visa` | `tinyint(1) NULL DEFAULT NULL` | Cờ có yêu cầu thị thực (visa) |
| `date_issued` | `datetime NULL DEFAULT NULL` | Ngày cấp thị thực hoặc giấy tờ |
| `date_expiry` | `datetime NULL DEFAULT NULL` | Ngày hết hạn thị thực hoặc giấy tờ |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái phê duyệt chuyến công tác |
| `is_send_mail` | `tinyint(1) NULL DEFAULT NULL` | Cờ liên quan việc gửi email |
| `current_approve_by` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên duyệt hiện tại |
| `next_approve_by` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên dự kiến duyệt tiếp theo |
| `feedback_comment` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung phản hồi |
| `reject_comment` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung hoặc lý do từ chối |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_business_trips_1(employee_id ASC, date_start_actual ASC, date_end_actual ASC) USING BTREE`
- `INDEX idx_business_trips_2(status ASC, date_start_actual ASC) USING BTREE`
- `INDEX idx_business_trips_3(current_approve_by ASC) USING BTREE`
- `INDEX idx_business_trips_4(is_deleted ASC) USING BTREE`

## candidates

[hrm.sql:443](../../data/reference/hrm.sql#L443) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/CandidatesTable.php](../../../hrm/src/Model/Table/CandidatesTable.php) · [src/Model/Entity/Candidate.php](../../../hrm/src/Model/Entity/Candidate.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 58 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Countries` foreignKey `country_id` L59<br>belongsTo `Provinces` foreignKey `province_id` L62<br>belongsTo `Districts` foreignKey `district_id` L65<br>belongsTo `Wards` foreignKey `ward_id` L68<br>belongsTo `Educations` foreignKey `education_id` L71<br>belongsTo `Ethnics` foreignKey `ethnic_id` L74<br>belongsTo `Religions` foreignKey `religion_id` L77<br>belongsTo `Nationalities` foreignKey `nationality_id` L80<br>belongsTo `Graduations` foreignKey `graduation_id` L83<br>hasMany `Employees` foreignKey `candidate_id` L86

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã ứng viên |
| `candidate_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại ứng viên |
| `candidate_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ và tên ứng viên |
| `date_of_birth` | `datetime NULL DEFAULT NULL` | Ngày sinh |
| `yob` | `int NULL DEFAULT NULL` | Năm sinh |
| `place_of_birth` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi sinh |
| `place_of_birth_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành nơi sinh |
| `gender` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giới tính |
| `id_number` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số giấy tờ tùy thân (CCCD/CMND) |
| `date_id_number` | `datetime NULL DEFAULT NULL` | Ngày cấp giấy tờ tùy thân |
| `place_id_number` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp giấy tờ tùy thân |
| `place_id_number_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành nơi cấp giấy tờ |
| `cell_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại di động |
| `email` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ email |
| `country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia địa chỉ thường trú |
| `province_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành thường trú |
| `district_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quận, huyện thường trú |
| `ward_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phường, xã thường trú |
| `address` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ thường trú chi tiết |
| `tem_country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia tạm trú (TemCountryID từ nguồn) |
| `tem_province_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành tạm trú (TemProvinceID) |
| `tem_district_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quận, huyện tạm trú (TemDistrictID) |
| `tem_ward_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phường, xã tạm trú (TemWardID) |
| `team_address` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ tạm trú; giữ đúng tên TeamAddress của nguồn |
| `education_id` | `int UNSIGNED NULL DEFAULT NULL` | ID trình độ học vấn |
| `candidate_source_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nguồn tuyển dụng |
| `requisition_id` | `int UNSIGNED NULL DEFAULT NULL` | ID yêu cầu tuyển dụng |
| `years_of_experience` | `decimal(10, 2) NULL DEFAULT NULL` | Số năm kinh nghiệm |
| `achievements` | `varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thành tích |
| `strength` | `varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Điểm mạnh |
| `weakness` | `varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Điểm yếu |
| `interests` | `varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Sở thích |
| `picture` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn ảnh ứng viên |
| `application_stage_id` | `int UNSIGNED NULL DEFAULT NULL` | ID giai đoạn tuyển dụng |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trạng thái hồ sơ ứng viên |
| `sal_current` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mức lương hiện tại theo dữ liệu nguồn |
| `sal_current_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền mức lương hiện tại |
| `sal_expect` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mức lương kỳ vọng theo dữ liệu nguồn |
| `sal_expect_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền mức lương kỳ vọng |
| `join_date_expect` | `datetime NULL DEFAULT NULL` | Ngày dự kiến bắt đầu làm việc |
| `marital_status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tình trạng hôn nhân |
| `ethnic_id` | `int UNSIGNED NULL DEFAULT NULL` | ID dân tộc |
| `religion_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tôn giáo |
| `nationality_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc tịch |
| `origin_country` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin nguyên quán, quê quán |
| `origin_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành nguyên quán |
| `graduation_id` | `int UNSIGNED NULL DEFAULT NULL` | ID trình độ tốt nghiệp |
| `date_send_email` | `datetime NULL DEFAULT NULL` | Ngày gửi email tuyển dụng |
| `is_analyse` | `tinyint(1) NULL DEFAULT NULL` | Đánh dấu đã phân tích hồ sơ |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tệp đính kèm thứ nhất |
| `file_attached1` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tệp đính kèm thứ hai |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo hệ thống nguồn |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo hệ thống nguồn |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo hồ sơ |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật hồ sơ |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_candidates_code(code ASC) USING BTREE`
- `INDEX idx_candidates_name(candidate_name ASC) USING BTREE`
- `INDEX idx_candidates_phone(cell_phone ASC) USING BTREE`
- `INDEX idx_candidates_source_id(candidate_source_id ASC) USING BTREE`
- `INDEX idx_candidates_requisition_id(requisition_id ASC) USING BTREE`
- `INDEX idx_candidates_stage_id(application_stage_id ASC) USING BTREE`
- `INDEX idx_candidates_status(status ASC) USING BTREE`
- `INDEX idx_candidates_is_deleted(is_deleted ASC) USING BTREE`

## companies

[hrm.sql:517](../../data/reference/hrm.sql#L517) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 21 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** Alias Companies có Table vật lý. OrgStructures.company_id tham chiếu theo ORM. Chưa có lớp Table/Entity Companies tùy biến.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục công ty |
| `company_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã công ty |
| `company_name` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên công ty |
| `company_name_en` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên công ty tiếng Anh |
| `address` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ công ty |
| `address_en` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ tiếng Anh |
| `company_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại công ty |
| `company_fax` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số fax công ty |
| `account_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số tài khoản (AccoountNo hệ thống cũ) |
| `license_information` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin giấy phép |
| `discipline_information` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin kỷ luật |
| `reward_information` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin khen thưởng |
| `logo` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn hoặc thông tin logo |
| `insurance_unit_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị bảo hiểm (quan hệ logic) |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_companies_code(code ASC) USING BTREE`
- `INDEX idx_companies_company_code(company_code ASC) USING BTREE`
- `INDEX idx_companies_insurance_unit_id(insurance_unit_id ASC) USING BTREE`
- `INDEX idx_companies_is_deleted(is_deleted ASC) USING BTREE`

## contract_types

[hrm.sql:550](../../data/reference/hrm.sql#L550) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/ContractTypesTable.php](../../../hrm/src/Model/Table/ContractTypesTable.php) · [src/Model/Entity/ContractType.php](../../../hrm/src/Model/Entity/ContractType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 17 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `Contracts` foreignKey `contract_type_id` L20

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính loại hợp đồng, tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại hợp đồng |
| `contract_type_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại hợp đồng lao động |
| `contract_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhóm phân loại hợp đồng, cần đối chiếu danh mục nghiệp vụ |
| `duration_month` | `decimal(10, 2) NULL DEFAULT NULL` | Thời hạn hợp đồng, tính theo tháng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |
| `is_social_ins` | `tinyint(1) NULL DEFAULT NULL` | Cờ áp dụng bảo hiểm xã hội |
| `is_health_ins` | `tinyint(1) NULL DEFAULT NULL` | Cờ áp dụng bảo hiểm y tế |
| `is_un_employ_ins` | `tinyint(1) NULL DEFAULT NULL` | Cờ áp dụng bảo hiểm thất nghiệp |
| `next_contract_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại hợp đồng kế tiếp, tham chiếu logic đến contract_types.id |
| `export_id` | `int UNSIGNED NULL DEFAULT NULL` | ID cấu hình xuất biểu mẫu hợp đồng, liên kết logic với bảng xuất |
| `day_expire_warning` | `int NULL DEFAULT NULL` | Số ngày cảnh báo trước khi hợp đồng hết hạn |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ UserCreate của hệ thống SQL Server cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ UserUpdate của hệ thống SQL Server cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_contract_types_code(code ASC) USING BTREE`
- `INDEX idx_contract_types_next(next_contract_id ASC) USING BTREE`

## contracts

[hrm.sql:577](../../data/reference/hrm.sql#L577) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/ContractsTable.php](../../../hrm/src/Model/Table/ContractsTable.php) · [src/Model/Entity/Contract.php](../../../hrm/src/Model/Entity/Contract.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 43 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `ContractTypes` className `ContractTypes`, foreignKey `contract_type_id`, joinType `LEFT` L25<br>belongsTo `WorkHistories` className `WorkHistories`, foreignKey `work_history_id`, joinType `LEFT` L30<br>belongsTo `Signers` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L35<br>belongsTo `SalaryRanks` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L40<br>belongsTo `SalaryRankDetails` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L45<br>hasMany `AppendixContracts` foreignKey `contract_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính hợp đồng lao động, tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã bản ghi hợp đồng |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên có hợp đồng, liên kết logic với employees.id |
| `work_history_id` | `int UNSIGNED NULL DEFAULT NULL` | ID lịch sử công tác của nhân viên |
| `contract_no` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số hợp đồng lao động |
| `contract_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại hợp đồng, liên kết logic với contract_types.id |
| `date_signed` | `datetime NULL DEFAULT NULL` | Ngày giờ ký hợp đồng |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu hiệu lực hợp đồng |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc hợp đồng |
| `employee_signed_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên đại diện ký hợp đồng |
| `salary_rank_id` | `int UNSIGNED NULL DEFAULT NULL` | ID bậc lương |
| `salary_rank_detail_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chi tiết bậc lương |
| `basic_salary` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lương cơ bản; giữ VARCHAR(100) theo dữ liệu gốc |
| `salary_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của lương cơ bản |
| `insurance_salary` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lương đóng bảo hiểm; giữ VARCHAR(100) theo dữ liệu gốc |
| `ins_sal_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của lương đóng bảo hiểm |
| `personal_rate` | `decimal(12, 4) NULL DEFAULT NULL` | Tỷ lệ hoặc hệ số cá nhân, cần xác nhận đơn vị tính |
| `allowance_currency_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 1 |
| `allowance_value1` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 1; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 2 |
| `allowance_value2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 2; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 3 |
| `allowance_value3` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 3; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 4 |
| `allowance_value4` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 4; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id5` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 5 |
| `allowance_value5` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 5; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id6` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 6 |
| `allowance_value6` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 6; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id7` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 7 |
| `allowance_value7` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 7; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id8` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 8 |
| `allowance_value8` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 8; giữ VARCHAR(100) theo dữ liệu gốc |
| `allowance_currency_id9` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 9 |
| `allowance_value9` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 9; giữ VARCHAR(100) theo dữ liệu gốc |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái hợp đồng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ UserCreate của hệ thống SQL Server cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ UserUpdate của hệ thống SQL Server cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin hoặc đường dẫn tệp hợp đồng đính kèm |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_contracts_code(code ASC) USING BTREE`
- `INDEX idx_contracts_contract_no(contract_no ASC) USING BTREE`
- `INDEX idx_contracts_employee_start(employee_id ASC, date_start ASC) USING BTREE`
- `INDEX idx_contracts_type_status(contract_type_id ASC, status ASC) USING BTREE`
- `INDEX idx_contracts_end_deleted(date_end ASC, is_deleted ASC) USING BTREE`
- `INDEX idx_contracts_work_history(work_history_id ASC) USING BTREE`

## cost_centers

[hrm.sql:634](../../data/reference/hrm.sql#L634) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/CostCentersTable.php](../../../hrm/src/Model/Table/CostCentersTable.php) · [src/Model/Entity/CostCenter.php](../../../hrm/src/Model/Entity/CostCenter.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `Employees` foreignKey `cost_center_id` L52<br>hasMany `JobTitles` foreignKey `cost_center_id` L55<br>hasMany `WorkHistories` foreignKey `cost_center_id` L58

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trung tâm chi phí |
| `cost_center_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên trung tâm chi phí |
| `cost_center_group` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nhóm trung tâm chi phí |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_cost_centers_code(code ASC) USING BTREE`
- `INDEX idx_cost_centers_group(cost_center_group ASC) USING BTREE`
- `INDEX idx_cost_centers_is_deleted(is_deleted ASC) USING BTREE`

## countries

[hrm.sql:655](../../data/reference/hrm.sql#L655) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/CountriesTable.php](../../../hrm/src/Model/Table/CountriesTable.php) · [src/Model/Entity/Country.php](../../../hrm/src/Model/Entity/Country.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 14 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `Provinces` foreignKey `country_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | — |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `ins_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `tax_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `name_en` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `is_default` | `tinyint(1) NOT NULL DEFAULT 0` | — |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `order_no` | `int NULL DEFAULT NULL` | — |
| `created_by` | `int NULL DEFAULT NULL` | — |
| `modified_by` | `int NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_countries_code(code ASC) USING BTREE`
- `INDEX idx_countries_is_deleted(is_deleted ASC) USING BTREE`

## discipline_types

[hrm.sql:679](../../data/reference/hrm.sql#L679) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DisciplineTypesTable.php](../../../hrm/src/Model/Table/DisciplineTypesTable.php) · [src/Model/Entity/DisciplineType.php](../../../hrm/src/Model/Entity/DisciplineType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 9 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ/danh mục |
| `discipline_type_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại kỷ luật |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người tạo theo hệ thống |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người cập nhật theo hệ thống |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Đã xóa mềm: 0 chưa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_discipline_types_code(code ASC) USING BTREE`
- `INDEX idx_discipline_types_is_deleted(is_deleted ASC) USING BTREE`

## disciplines

[hrm.sql:698](../../data/reference/hrm.sql#L698) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DisciplinesTable.php](../../../hrm/src/Model/Table/DisciplinesTable.php) · [src/Model/Entity/Discipline.php](../../../hrm/src/Model/Entity/Discipline.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 23 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L22<br>belongsTo `DisciplineTypes` foreignKey `discipline_type_id`, joinType `LEFT` L27<br>belongsTo `FaultTypes` foreignKey `fault_type_id`, joinType `LEFT` L32<br>belongsTo `SignedEmployees` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L37

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ/danh mục |
| `discipline_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số quyết định kỷ luật |
| `discipline_level` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mức độ kỷ luật (giá trị gốc dạng chuỗi) |
| `employee_id` | `int NULL DEFAULT NULL` | ID nhân viên |
| `discipline_type_id` | `int NULL DEFAULT NULL` | ID danh mục loại kỷ luật |
| `discipline_reason` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do kỷ luật |
| `fault_type_id` | `int NULL DEFAULT NULL` | ID loại vi phạm |
| `description_fault` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả chi tiết hành vi vi phạm |
| `date_violation` | `datetime NULL DEFAULT NULL` | Ngày xảy ra vi phạm |
| `date_review` | `datetime NULL DEFAULT NULL` | Ngày xem xét xử lý |
| `date_issued` | `datetime NULL DEFAULT NULL` | Ngày ban hành quyết định |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu hiệu lực |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày kết thúc hiệu lực |
| `discipline_value` | `decimal(18, 2) NULL DEFAULT NULL` | Giá trị liên quan kỷ luật (không mặc định khấu trừ lương) |
| `employee_signed_id` | `int NULL DEFAULT NULL` | ID nhân viên ký quyết định |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người tạo theo hệ thống |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người cập nhật theo hệ thống |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Đã xóa mềm: 0 chưa, 1 đã xóa |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn tệp đính kèm |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_disciplines_code(code ASC) USING BTREE`
- `INDEX idx_disciplines_employee_id(employee_id ASC) USING BTREE`
- `INDEX idx_disciplines_discipline_type_id(discipline_type_id ASC) USING BTREE`
- `INDEX idx_disciplines_fault_type_id(fault_type_id ASC) USING BTREE`
- `INDEX idx_disciplines_employee_signed_id(employee_signed_id ASC) USING BTREE`
- `INDEX idx_disciplines_date_issued(date_issued ASC) USING BTREE`
- `INDEX idx_disciplines_is_deleted(is_deleted ASC) USING BTREE`

## districts

[hrm.sql:736](../../data/reference/hrm.sql#L736) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DistrictsTable.php](../../../hrm/src/Model/Table/DistrictsTable.php) · [src/Model/Entity/District.php](../../../hrm/src/Model/Entity/District.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 13 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Provinces` foreignKey `province_id` L51<br>hasMany `Wards` foreignKey `district_id` L54

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | — |
| `province_id` | `int NULL DEFAULT NULL` | — |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `ins_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `tax_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `order_no` | `int NULL DEFAULT NULL` | — |
| `created_by` | `int NULL DEFAULT NULL` | — |
| `modified_by` | `int NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_districts_province_id(province_id ASC) USING BTREE`
- `INDEX idx_districts_code(code ASC) USING BTREE`

## document_requests

[hrm.sql:759](../../data/reference/hrm.sql#L759) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DocumentRequestsTable.php](../../../hrm/src/Model/Table/DocumentRequestsTable.php) · [src/Model/Entity/DocumentRequest.php](../../../hrm/src/Model/Entity/DocumentRequest.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã giấy tờ yêu cầu |
| `paper_type_name` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại giấy tờ yêu cầu |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_document_requests_code(code ASC) USING BTREE`
- `INDEX idx_document_requests_order_number(order_number ASC) USING BTREE`
- `INDEX idx_document_requests_is_deleted(is_deleted ASC) USING BTREE`

## documents

[hrm.sql:780](../../data/reference/hrm.sql#L780) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DocumentsTable.php](../../../hrm/src/Model/Table/DocumentsTable.php) · [src/Model/Entity/Document.php](../../../hrm/src/Model/Entity/Document.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 12 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `ParentDocuments` className `Documents`, foreignKey `parent_id` L51<br>hasMany `ChildDocuments` className `Documents`, foreignKey `parent_id` L55

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã tài liệu |
| `document_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên tài liệu |
| `parent_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tài liệu cha, tự tham chiếu; không tạo khóa ngoại |
| `org_structure` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Dữ liệu cơ cấu tổ chức theo dạng chuỗi của hệ thống cũ |
| `employee` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Dữ liệu nhân viên theo dạng chuỗi của hệ thống cũ |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_documents_code(code ASC) USING BTREE`
- `INDEX idx_documents_parent_id(parent_id ASC) USING BTREE`
- `INDEX idx_documents_is_deleted(is_deleted ASC) USING BTREE`

## duty_credit_rules

[hrm.sql:803](../../data/reference/hrm.sql#L803) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DutyCreditRulesTable.php](../../../hrm/src/Model/Table/DutyCreditRulesTable.php) · [src/Model/Entity/DutyCreditRule.php](../../../hrm/src/Model/Entity/DutyCreditRule.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 11 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `duty_policy_id`, `rest_type`, `worked_mask`, `target_paid_days`, `description`.
- **Field khai báo trong ORM nhưng vắng ở DDL** `status`, `approved_by`, `approved_at`. Xác minh ở thời điểm port, giữ DDL gốc.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Quy tắc quy đổi công sau trực |
| `duty_policy_id` | `int UNSIGNED NOT NULL` | Chính sách trực |
| `rest_type` | `tinyint UNSIGNED NOT NULL` | 0 Đi làm, 1 RT sáng, 2 RT chiều, 3 RT cả ngày |
| `worked_mask` | `tinyint UNSIGNED NOT NULL` | 0 Không làm, 1 Sáng, 2 Chiều, 3 Cả ngày |
| `target_paid_days` | `decimal(6, 2) NOT NULL` | TỔNG công hưởng lương mục tiêu cho ngày ra trực |
| `description` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_duty_credit_rule(duty_policy_id ASC, rest_type ASC, worked_mask ASC) USING BTREE`
- `INDEX idx_duty_credit_rules_deleted(is_deleted ASC) USING BTREE`

## duty_daily_adjustments

[hrm.sql:824](../../data/reference/hrm.sql#L824) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DutyDailyAdjustmentsTable.php](../../../hrm/src/Model/Table/DutyDailyAdjustmentsTable.php) · [src/Model/Entity/DutyDailyAdjustment.php](../../../hrm/src/Model/Entity/DutyDailyAdjustment.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 16 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `duty_rest_id`, `employee_id`, `work_date`, `attendance_id`, `duty_policy_id`, `worked_mask`, `base_paid_days`, `target_paid_days`, `adjustment_paid_days`, `calculated_at`.
- **Field khai báo trong ORM nhưng vắng ở DDL** `status`, `approved_by`, `approved_at`. Xác minh ở thời điểm port, giữ DDL gốc.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Kết quả tính điều chỉnh công trực cho ngày |
| `duty_rest_id` | `int UNSIGNED NOT NULL` | Nguồn đăng ký ra trực |
| `employee_id` | `int UNSIGNED NOT NULL` | — |
| `work_date` | `date NOT NULL` | Ngày điều chỉnh; dùng để hạch toán đúng tháng |
| `attendance_id` | `int UNSIGNED NULL DEFAULT NULL` | Bảng công tháng liên quan |
| `duty_policy_id` | `int UNSIGNED NOT NULL` | Chính sách đã dùng |
| `worked_mask` | `tinyint UNSIGNED NOT NULL` | Mặt nạ sáng/chiều thực làm đã xác thực |
| `base_paid_days` | `decimal(6, 2) NOT NULL` | Công ngày theo thuật toán gốc (trước trực) |
| `target_paid_days` | `decimal(6, 2) NOT NULL` | Công ngày mục tiêu theo chính sách trực |
| `adjustment_paid_days` | `decimal(7, 2) NOT NULL` | Phần chênh = công mục tiêu - công gốc |
| `calculated_at` | `datetime NOT NULL` | Thời điểm tính |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_duty_daily_adjustments_source(duty_rest_id ASC) USING BTREE`
- `INDEX idx_duty_daily_adjustments_emp_date(employee_id ASC, work_date ASC, is_deleted ASC) USING BTREE`
- `INDEX idx_duty_daily_adjustments_attendance(attendance_id ASC) USING BTREE`

## duty_policies

[hrm.sql:851](../../data/reference/hrm.sql#L851) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DutyPoliciesTable.php](../../../hrm/src/Model/Table/DutyPoliciesTable.php) · [src/Model/Entity/DutyPolicy.php](../../../hrm/src/Model/Entity/DutyPolicy.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 23 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `code`, `policy_name`, `org_structure_id`, `att_grade_type_id`, `date_effective`, `morning_start`, `morning_end`, `afternoon_start`, `afternoon_end`, `night_start`, `night_end`, `night_end_next_day`, `auto_suggest_rest`, `default_rest_type`, `overtime_handling`, `description`, `is_active`.
- **Field khai báo trong ORM nhưng vắng ở DDL** `status`, `approved_by`, `approved_at`. Xác minh ở thời điểm port, giữ DDL gốc.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính chính sách trực |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã chính sách |
| `policy_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Tên chính sách trực và ra trực |
| `org_structure_id` | `int UNSIGNED NULL DEFAULT NULL` | Phạm vi đơn vị; NULL là mặc định chung |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Phạm vi phương thức công; NULL là mặc định chung |
| `date_effective` | `date NOT NULL` | Ngày bắt đầu áp dụng; dùng để phiên bản hóa chính sách |
| `morning_start` | `time NULL DEFAULT NULL` | Giờ bắt đầu phần trực sáng |
| `morning_end` | `time NULL DEFAULT NULL` | Giờ kết thúc phần trực sáng |
| `afternoon_start` | `time NULL DEFAULT NULL` | Giờ bắt đầu phần trực chiều |
| `afternoon_end` | `time NULL DEFAULT NULL` | Giờ kết thúc phần trực chiều |
| `night_start` | `time NULL DEFAULT NULL` | Giờ bắt đầu phần trực đêm |
| `night_end` | `time NULL DEFAULT NULL` | Giờ kết thúc phần trực đêm |
| `night_end_next_day` | `tinyint(1) NOT NULL DEFAULT 1` | Đêm kết thúc vào ngày kế tiếp |
| `auto_suggest_rest` | `tinyint(1) NOT NULL DEFAULT 1` | Gợi ý tạo đăng ký RT hôm sau, không tự duyệt |
| `default_rest_type` | `tinyint UNSIGNED NULL DEFAULT 3` | 0 Đi làm, 1 RT sáng, 2 RT chiều, 3 RT cả ngày |
| `overtime_handling` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SEPARATE'` | SEPARATE: trực không tự chuyển thành tăng ca |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | — |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_duty_policies_code(code ASC) USING BTREE`
- `INDEX idx_duty_policies_scope(org_structure_id ASC, att_grade_type_id ASC, date_effective ASC) USING BTREE`
- `INDEX idx_duty_policies_active(is_active ASC, is_deleted ASC) USING BTREE`

## duty_rests

[hrm.sql:885](../../data/reference/hrm.sql#L885) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DutyRestsTable.php](../../../hrm/src/Model/Table/DutyRestsTable.php) · [src/Model/Entity/DutyRest.php](../../../hrm/src/Model/Entity/DutyRest.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 15 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `employee_duty_id`, `employee_id`, `rest_date`, `rest_type`, `is_suggested`, `description`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính nghỉ ra trực |
| `employee_duty_id` | `int UNSIGNED NOT NULL` | Lịch trực đêm trước đó |
| `employee_id` | `int UNSIGNED NOT NULL` | ID nhân viên |
| `rest_date` | `date NOT NULL` | Ngày ra trực; có thể nằm ở tháng kế tiếp |
| `rest_type` | `tinyint UNSIGNED NOT NULL` | 0 Đi làm, 1 RT sáng, 2 RT chiều, 3 RT cả ngày |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft'` | Draft / Pending / Approved / Rejected / Cancelled |
| `is_suggested` | `tinyint(1) NOT NULL DEFAULT 0` | Được hệ thống đề xuất từ lịch trực đêm |
| `approved_by` | `int UNSIGNED NULL DEFAULT NULL` | — |
| `approved_at` | `datetime NULL DEFAULT NULL` | — |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_duty_rests_emp_date(employee_id ASC, rest_date ASC, status ASC, is_deleted ASC) USING BTREE`
- `INDEX idx_duty_rests_duty(employee_duty_id ASC) USING BTREE`

## duty_types

[hrm.sql:910](../../data/reference/hrm.sql#L910) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/DutyTypesTable.php](../../../hrm/src/Model/Table/DutyTypesTable.php) · [src/Model/Entity/DutyType.php](../../../hrm/src/Model/Entity/DutyType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 12 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `code`, `duty_type_name`, `legacy_value`, `period_mask`, `description`, `is_active`.
- **Field khai báo trong ORM nhưng vắng ở DDL** `status`, `approved_by`, `approved_at`. Xác minh ở thời điểm port, giữ DDL gốc.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính loại trực |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã loại trực |
| `duty_type_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Tên loại trực |
| `legacy_value` | `tinyint UNSIGNED NOT NULL` | Giá trị dropdown của hệ thống cũ (1..7) |
| `period_mask` | `tinyint UNSIGNED NOT NULL` | Bitmask: sáng=1, chiều=2, đêm=4 |
| `description` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Diễn giải |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | Còn sử dụng |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_duty_types_code(code ASC) USING BTREE`
- `UNIQUE INDEX uq_duty_types_legacy_value(legacy_value ASC) USING BTREE`
- `INDEX idx_duty_types_active(is_active ASC, is_deleted ASC) USING BTREE`

## educations

[hrm.sql:933](../../data/reference/hrm.sql#L933) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EducationsTable.php](../../../hrm/src/Model/Table/EducationsTable.php) · [src/Model/Entity/Education.php](../../../hrm/src/Model/Entity/Education.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 11 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `RefGraduation` className `Graduations`, foreignKey `graduation_id`, joinType `LEFT` L17
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `order_no` | `int NULL DEFAULT NULL` | Thứ tự |
| `education_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên trình độ học vấn |
| `graduation_id` | `int UNSIGNED NULL DEFAULT NULL` | Trình độ tốt nghiệp |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người tạo theo mã nguồn (VARCHAR(32)) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người sửa theo mã nguồn (VARCHAR(32)) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đã xóa mềm: 1 có, 0 không |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_educations_code(code ASC) USING BTREE`
- `INDEX idx_educations_graduation_id(graduation_id ASC) USING BTREE`
- `INDEX idx_educations_is_deleted(is_deleted ASC) USING BTREE`

## employee_bank_accounts

[hrm.sql:955](../../data/reference/hrm.sql#L955) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeeBankAccountsTable.php](../../../hrm/src/Model/Table/EmployeeBankAccountsTable.php) · [src/Model/Entity/EmployeeBankAccount.php](../../../hrm/src/Model/Entity/EmployeeBankAccount.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 27 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `PrimaryBanks` className `Banks`, foreignKey `bank_id_1`, joinType `LEFT` L24<br>belongsTo `SecondaryBanks` className `Banks`, foreignKey `bank_id_2`, joinType `LEFT` L30

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã bản ghi |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhân viên (employees.id) |
| `is_transfer` | `tinyint(1) NULL DEFAULT NULL` | Trả qua chuyển khoản: 1 có, 0 không |
| `is_cash` | `tinyint(1) NULL DEFAULT NULL` | Trả bằng tiền mặt: 1 có, 0 không |
| `bank_id_1` | `int UNSIGNED NULL DEFAULT NULL` | Ngân hàng tài khoản 1 (banks.id) |
| `bank_branch_1` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chi nhánh ngân hàng 1 |
| `account_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chủ tài khoản 1 |
| `account_no` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số tài khoản 1, lưu VARCHAR tránh mất số 0 đầu |
| `iban` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | IBAN tài khoản 1 |
| `swift_code` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | SWIFT tài khoản 1 |
| `sort_code` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Sort code tài khoản 1 |
| `date_expiry_1` | `datetime NULL DEFAULT NULL` | Ngày hết hạn 1 |
| `bank_id_2` | `int UNSIGNED NULL DEFAULT NULL` | Ngân hàng tài khoản 2 (banks.id) |
| `bank_branch_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chi nhánh ngân hàng 2 |
| `account_name_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chủ tài khoản 2 |
| `account_no_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số tài khoản 2 |
| `iban_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | IBAN tài khoản 2 |
| `swift_code_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | SWIFT tài khoản 2 |
| `sort_code_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Sort code tài khoản 2 |
| `date_expiry_2` | `datetime NULL DEFAULT NULL` | Ngày hết hạn 2 |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo, giữ kiểu chuỗi hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người sửa, giữ kiểu chuỗi hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian sửa |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_employee_bank_accounts_code(code ASC) USING BTREE`
- `INDEX idx_employee_bank_accounts_employee_id(employee_id ASC) USING BTREE`
- `INDEX idx_employee_bank_accounts_bank_id_1(bank_id_1 ASC) USING BTREE`
- `INDEX idx_employee_bank_accounts_bank_id_2(bank_id_2 ASC) USING BTREE`
- `INDEX idx_employee_bank_accounts_is_transfer(is_transfer ASC) USING BTREE`
- `INDEX idx_employee_bank_accounts_is_cash(is_cash ASC) USING BTREE`
- `INDEX idx_employee_bank_accounts_is_deleted(is_deleted ASC) USING BTREE`

## employee_certificates

[hrm.sql:997](../../data/reference/hrm.sql#L997) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeeCertificatesTable.php](../../../hrm/src/Model/Table/EmployeeCertificatesTable.php) · [src/Model/Entity/EmployeeCertificate.php](../../../hrm/src/Model/Entity/EmployeeCertificate.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 14 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã chứng chỉ |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhân viên (employees.id) |
| `date_issue` | `datetime NULL DEFAULT NULL` | Ngày cấp chứng chỉ |
| `date_expired` | `datetime NULL DEFAULT NULL` | Ngày hết hạn chứng chỉ; nguồn DateExpried |
| `speciality` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chuyên môn / chuyên khoa |
| `place_issue` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp |
| `is_practicing` | `tinyint(1) NULL DEFAULT NULL` | Là chứng chỉ hành nghề: 1 có, 0 không |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo, giữ kiểu chuỗi hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người sửa, giữ kiểu chuỗi hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian sửa |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_employee_certificates_code(code ASC) USING BTREE`
- `INDEX idx_employee_certificates_employee_id(employee_id ASC) USING BTREE`
- `INDEX idx_employee_certificates_is_practicing(is_practicing ASC) USING BTREE`
- `INDEX idx_employee_certificates_is_deleted(is_deleted ASC) USING BTREE`

## employee_document_requests

[hrm.sql:1023](../../data/reference/hrm.sql#L1023) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeeDocumentRequestsTable.php](../../../hrm/src/Model/Table/EmployeeDocumentRequestsTable.php) · [src/Model/Entity/EmployeeDocumentRequest.php](../../../hrm/src/Model/Entity/EmployeeDocumentRequest.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 11 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `DocumentRequests` foreignKey `document_request_id`, joinType `LEFT` L25

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã bản ghi yêu cầu giấy tờ |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhân viên liên quan (employees.id) |
| `document_request_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại giấy tờ được yêu cầu (document_requests.id) |
| `is_submit` | `tinyint(1) NULL DEFAULT 0` | Đã nộp giấy tờ: 1 đã nộp, 0 chưa nộp |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người tạo, giữ dạng chuỗi như dữ liệu gốc |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người sửa, giữ dạng chuỗi như dữ liệu gốc |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 hoạt động, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_edr_code(code ASC) USING BTREE`
- `INDEX idx_edr_employee_id(employee_id ASC) USING BTREE`
- `INDEX idx_edr_document_request_id(document_request_id ASC) USING BTREE`
- `INDEX idx_edr_is_submit(is_submit ASC) USING BTREE`
- `INDEX idx_edr_is_deleted(is_deleted ASC) USING BTREE`
- `INDEX idx_edr_employee_document(employee_id ASC, document_request_id ASC) USING BTREE`

## employee_duties

[hrm.sql:1048](../../data/reference/hrm.sql#L1048) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeeDutiesTable.php](../../../hrm/src/Model/Table/EmployeeDutiesTable.php) · [src/Model/Entity/EmployeeDuty.php](../../../hrm/src/Model/Entity/EmployeeDuty.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 16 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `code`, `employee_id`, `duty_date`, `duty_type_id`, `duty_policy_id`, `night_shift_id`, `description`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính lịch trực nhân viên |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã phân công trực |
| `employee_id` | `int UNSIGNED NOT NULL` | ID nhân viên |
| `duty_date` | `date NOT NULL` | Ngày bắt đầu trực, làm mốc ca qua đêm |
| `duty_type_id` | `int UNSIGNED NOT NULL` | Tham chiếu logic duty_types |
| `duty_policy_id` | `int UNSIGNED NOT NULL` | Chính sách tại thời điểm trực |
| `night_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | Ca trực đêm cụ thể nếu cần dùng Shifts; không bắt buộc |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft'` | Draft / Pending / Approved / Rejected / Cancelled |
| `approved_by` | `int UNSIGNED NULL DEFAULT NULL` | Nhân viên duyệt |
| `approved_at` | `datetime NULL DEFAULT NULL` | Thời điểm duyệt |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_employee_duties_emp_date(employee_id ASC, duty_date ASC, status ASC, is_deleted ASC) USING BTREE`
- `INDEX idx_employee_duties_type(duty_type_id ASC) USING BTREE`
- `INDEX idx_employee_duties_policy(duty_policy_id ASC) USING BTREE`

## employee_groups

[hrm.sql:1075](../../data/reference/hrm.sql#L1075) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeeGroupsTable.php](../../../hrm/src/Model/Table/EmployeeGroupsTable.php) · [src/Model/Entity/EmployeeGroup.php](../../../hrm/src/Model/Entity/EmployeeGroup.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 9 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `employee_group_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên nhóm nhân viên |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo dữ liệu gốc |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo dữ liệu gốc |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đánh dấu xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_employee_groups_code(code ASC) USING BTREE`
- `INDEX idx_employee_groups_is_deleted(is_deleted ASC) USING BTREE`

## employee_levels

[hrm.sql:1094](../../data/reference/hrm.sql#L1094) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeeLevelsTable.php](../../../hrm/src/Model/Table/EmployeeLevelsTable.php) · [src/Model/Entity/EmployeeLevel.php](../../../hrm/src/Model/Entity/EmployeeLevel.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 12 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `employee_level_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên cấp bậc nhân viên |
| `salary_range_from` | `decimal(18, 2) NULL DEFAULT NULL` | Mức lương từ |
| `salary_range_to` | `decimal(18, 2) NULL DEFAULT NULL` | Mức lương đến |
| `bonus_rate` | `decimal(18, 6) NULL DEFAULT NULL` | Tỷ lệ thưởng, chuyển từ float(53) sang decimal |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo dữ liệu gốc |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo dữ liệu gốc |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đánh dấu xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_employee_levels_code(code ASC) USING BTREE`
- `INDEX idx_employee_levels_is_deleted(is_deleted ASC) USING BTREE`

## employee_qualifications

[hrm.sql:1116](../../data/reference/hrm.sql#L1116) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeeQualificationsTable.php](../../../hrm/src/Model/Table/EmployeeQualificationsTable.php) · [src/Model/Entity/EmployeeQualification.php](../../../hrm/src/Model/Entity/EmployeeQualification.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 14 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `Graduations` foreignKey `graduation_id`, joinType `LEFT` L24

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã bản ghi |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhân viên (employees.id) |
| `graduation_id` | `int UNSIGNED NULL DEFAULT NULL` | Trình độ tốt nghiệp (graduations.id) |
| `subject` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chuyên ngành, môn học |
| `academy` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trường, cơ sở đào tạo |
| `grade` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Xếp loại tốt nghiệp |
| `year` | `int NULL DEFAULT NULL` | Năm tốt nghiệp |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo, giữ kiểu chuỗi hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người sửa, giữ kiểu chuỗi hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian sửa |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_employee_qualifications_code(code ASC) USING BTREE`
- `INDEX idx_employee_qualifications_employee_id(employee_id ASC) USING BTREE`
- `INDEX idx_employee_qualifications_graduation_id(graduation_id ASC) USING BTREE`
- `INDEX idx_employee_qualifications_is_deleted(is_deleted ASC) USING BTREE`

## employee_types

[hrm.sql:1142](../../data/reference/hrm.sql#L1142) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeeTypesTable.php](../../../hrm/src/Model/Table/EmployeeTypesTable.php) · [src/Model/Entity/EmployeeType.php](../../../hrm/src/Model/Entity/EmployeeType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `employee_type_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại nhân viên |
| `bonus_rate` | `decimal(18, 6) NULL DEFAULT NULL` | Tỷ lệ thưởng, chuyển từ float(53) sang decimal |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo dữ liệu gốc |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo dữ liệu gốc |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đánh dấu xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_employee_types_code(code ASC) USING BTREE`
- `INDEX idx_employee_types_is_deleted(is_deleted ASC) USING BTREE`

## employees

[hrm.sql:1162](../../data/reference/hrm.sql#L1162) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EmployeesTable.php](../../../hrm/src/Model/Table/EmployeesTable.php) · [src/Model/Entity/Employee.php](../../../hrm/src/Model/Entity/Employee.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 116 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Ethnics` foreignKey `ethnic_id` L48<br>belongsTo `OrgStructures` foreignKey `org_structure_id`, joinType `LEFT` L52<br>belongsTo `Positions` foreignKey `position_id`, joinType `LEFT` L57<br>belongsTo `JobTitles` foreignKey `job_title_id`, joinType `LEFT` L62<br>belongsTo `LaborForms` foreignKey `labor_form_id`, joinType `LEFT` L67<br>belongsTo `LaborTypes` foreignKey `labor_type_id`, joinType `LEFT` L72<br>belongsTo `Educations` foreignKey `education_id`, joinType `LEFT` L77<br>belongsTo `AttGradeTypes` foreignKey `att_grade_type_id`, joinType `LEFT` L82<br>belongsTo `DirectSupervisors` className `Employees`, foreignKey `direct_supervisor_id`, joinType `LEFT` L87<br>belongsTo `SeniorManagers` className `Employees`, foreignKey `senior_manager_id`, joinType `LEFT` L93<br>belongsTo `TemporaryCountries` className `Countries`, foreignKey `temporary_country_id`, joinType `LEFT` L99<br>belongsTo `TemporaryProvinces` className `Provinces`, foreignKey `temporary_province_id`, joinType `LEFT` L104<br>belongsTo `TemporaryDistricts` className `Districts`, foreignKey `temporary_district_id`, joinType `LEFT` L109<br>belongsTo `TemporaryWards` className `Wards`, foreignKey `temporary_ward_id`, joinType `LEFT` L114<br>belongsTo `PermanentCountries` className `Countries`, foreignKey `permanent_country_id`, joinType `LEFT` L119<br>belongsTo `PermanentProvinces` className `Provinces`, foreignKey `permanent_province_id`, joinType `LEFT` L124<br>belongsTo `PermanentDistricts` className `Districts`, foreignKey `permanent_district_id`, joinType `LEFT` L129<br>belongsTo `PermanentWards` className `Wards`, foreignKey `permanent_ward_id`, joinType `LEFT` L134<br>hasMany `Contracts` foreignKey `employee_id` L140<br>hasMany `AppendixContracts` foreignKey `employee_id` L144<br>hasMany `SignedContracts` className `Contracts`, foreignKey `employee_signed_id` L148<br>hasOne `Users` foreignKey `employee_id` L153

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính nhân viên |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhân viên |
| `employee_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ và tên nhân viên |
| `nick_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên gọi khác |
| `card_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã thẻ chấm công hoặc thẻ nhân viên |
| `date_card_code` | `datetime NULL DEFAULT NULL` | Ngày cấp hoặc kích hoạt thẻ |
| `dob` | `datetime NULL DEFAULT NULL` | Ngày sinh |
| `yob` | `int NULL DEFAULT NULL` | Năm sinh |
| `place_of_birth_id` | `int NULL DEFAULT NULL` | ID tỉnh thành nơi sinh |
| `place_of_birth` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi sinh dạng văn bản |
| `gender` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giới tính |
| `marital_status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tình trạng hôn nhân |
| `employee_type_id` | `int NULL DEFAULT NULL` | ID loại nhân viên |
| `employee_group_id` | `int NULL DEFAULT NULL` | ID nhóm nhân viên |
| `employee_level_id` | `int NULL DEFAULT NULL` | ID cấp bậc nhân viên |
| `org_structure_id` | `int NULL DEFAULT NULL` | ID đơn vị trong cơ cấu tổ chức |
| `location_id` | `int NULL DEFAULT NULL` | ID địa điểm làm việc |
| `position_id` | `int NULL DEFAULT NULL` | ID vị trí công việc |
| `job_title_id` | `int NULL DEFAULT NULL` | ID chức danh công việc |
| `direct_supervisor_id` | `int NULL DEFAULT NULL` | ID người quản lý trực tiếp |
| `senior_manager_id` | `int NULL DEFAULT NULL` | ID quản lý cấp cao |
| `labor_form_id` | `int NULL DEFAULT NULL` | ID hình thức lao động |
| `labor_type_id` | `int NULL DEFAULT NULL` | ID loại lao động |
| `cost_center_id` | `int NULL DEFAULT NULL` | ID trung tâm chi phí |
| `payroll_group_id` | `int NULL DEFAULT NULL` | ID nhóm tính lương |
| `att_grade_type_id` | `int NULL DEFAULT NULL` | ID loại cấp bậc chấm công |
| `payroll_table_id` | `int NULL DEFAULT NULL` | ID bảng lương |
| `job_rotation_type` | `int NULL DEFAULT NULL` | ID loại điều chuyển công việc |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu có hiệu lực |
| `business_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại công việc |
| `mobile_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại di động |
| `home_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại nhà |
| `business_email` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Email công việc |
| `private_email` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Email cá nhân |
| `emergency_contact_tem_adress` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ tạm trú của người liên hệ khẩn cấp |
| `emergency_contact_adress` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ người liên hệ khẩn cấp |
| `emergency_contact_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ tên người liên hệ khẩn cấp |
| `emergency_relation_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mối quan hệ với người liên hệ khẩn cấp |
| `emergency_contact_phone` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Điện thoại liên hệ khẩn cấp |
| `date_employment` | `datetime NULL DEFAULT NULL` | Ngày vào làm việc |
| `date_end_probation` | `datetime NULL DEFAULT NULL` | Ngày kết thúc thử việc |
| `date_quit` | `datetime NULL DEFAULT NULL` | Ngày nghỉ việc |
| `date_quit_request` | `datetime NULL DEFAULT NULL` | Ngày đề nghị nghỉ việc |
| `termination_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại chấm dứt lao động |
| `reason_resign_id` | `int NULL DEFAULT NULL` | ID lý do nghỉ việc |
| `other_reason_resign` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do nghỉ việc khác |
| `is_black_list` | `tinyint(1) NULL DEFAULT NULL` | Có thuộc danh sách hạn chế hay không |
| `back_list_reason` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do đưa vào danh sách hạn chế |
| `id_number` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số CCCD hoặc giấy tờ định danh |
| `date_id_number` | `datetime NULL DEFAULT NULL` | Ngày cấp giấy tờ định danh |
| `place_id_number_id` | `int NULL DEFAULT NULL` | ID tỉnh thành nơi cấp giấy tờ |
| `place_id_number` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp giấy tờ định danh |
| `passport_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số hộ chiếu |
| `date_passport` | `datetime NULL DEFAULT NULL` | Ngày cấp hộ chiếu |
| `place_passport` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp hộ chiếu |
| `date_expiry_passport` | `datetime NULL DEFAULT NULL` | Ngày hết hạn hộ chiếu |
| `annual_leave_days` | `double NULL DEFAULT NULL` | Số ngày phép năm |
| `nationality_id` | `int NULL DEFAULT NULL` | ID quốc tịch |
| `origin_id` | `int NULL DEFAULT NULL` | ID tỉnh thành nguyên quán |
| `origin_country` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Quốc gia nguyên quán |
| `pit_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã số thuế thu nhập cá nhân |
| `date_pit_code` | `datetime NULL DEFAULT NULL` | Ngày cấp mã số thuế |
| `place_pit_code` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp mã số thuế |
| `ethnic_id` | `int NULL DEFAULT NULL` | ID dân tộc |
| `religion_id` | `int NULL DEFAULT NULL` | ID tôn giáo |
| `graduation_id` | `int NULL DEFAULT NULL` | ID trình độ tốt nghiệp |
| `education_id` | `int NULL DEFAULT NULL` | ID trình độ học vấn |
| `temporary_country_id` | `int NULL DEFAULT NULL` | ID quốc gia tạm trú |
| `temporary_province_id` | `int NULL DEFAULT NULL` | ID tỉnh thành tạm trú |
| `temporary_district_id` | `int NULL DEFAULT NULL` | ID quận huyện tạm trú |
| `temporary_ward_id` | `int NULL DEFAULT NULL` | ID phường xã tạm trú |
| `temporary_address` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ tạm trú chi tiết |
| `permanent_country_id` | `int NULL DEFAULT NULL` | ID quốc gia thường trú |
| `permanent_province_id` | `int NULL DEFAULT NULL` | ID tỉnh thành thường trú |
| `permanent_district_id` | `int NULL DEFAULT NULL` | ID quận huyện thường trú |
| `permanent_ward_id` | `int NULL DEFAULT NULL` | ID phường xã thường trú |
| `permanent_address` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ thường trú chi tiết |
| `household_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ tên chủ hộ |
| `household_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại hộ gia đình |
| `household_book_no` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số sổ hộ khẩu |
| `household_papers_type` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại giấy tờ hộ gia đình |
| `household_id_number` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số giấy tờ định danh chủ hộ |
| `house_hold_date_of_birth` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ngày sinh chủ hộ lưu dạng chuỗi theo nguồn |
| `house_holder_relation_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Quan hệ với chủ hộ |
| `house_hold_code` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hộ gia đình |
| `social_ins_no` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số bảo hiểm xã hội |
| `social_ins_register_date` | `datetime NULL DEFAULT NULL` | Ngày đăng ký bảo hiểm xã hội |
| `social_ins_issued_date` | `datetime NULL DEFAULT NULL` | Ngày cấp bảo hiểm xã hội |
| `social_ins_issued_place` | `varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp bảo hiểm xã hội |
| `socical_ins_no_join` | `tinyint(1) NULL DEFAULT NULL` | Đánh dấu không tham gia bảo hiểm xã hội |
| `status_book_social` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trạng thái sổ bảo hiểm xã hội |
| `unemployment_ins_register_date` | `datetime NULL DEFAULT NULL` | Ngày đăng ký bảo hiểm thất nghiệp |
| `union_joined_date` | `datetime NULL DEFAULT NULL` | Ngày gia nhập công đoàn |
| `health_type` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Phân loại sức khỏe |
| `blood_group` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nhóm máu |
| `description_health` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú tình trạng sức khỏe |
| `height` | `double NULL DEFAULT NULL` | Chiều cao nhân viên |
| `weight` | `double NULL DEFAULT NULL` | Cân nặng nhân viên |
| `shoe_size` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Cỡ giày |
| `pant_size` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Cỡ quần |
| `coat_size` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Cỡ áo |
| `password` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trường mật khẩu từ hệ thống cũ; không dùng lưu mật khẩu dạng rõ |
| `picture` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn ảnh nhân viên |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trạng thái nhân viên theo hệ thống cũ |
| `original_employee_id` | `int NULL DEFAULT NULL` | ID hồ sơ nhân viên gốc |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tệp đính kèm |
| `is_handover` | `tinyint(1) NULL DEFAULT NULL` | Đã bàn giao hay chưa |
| `date_handover` | `datetime NULL DEFAULT NULL` | Ngày bàn giao |
| `file_attached1` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tệp đính kèm bổ sung |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú nhân viên |
| `user_create` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo |
| `user_update` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật |
| `date_create` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `date_update` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Cờ xóa mềm |
| `candidate_id` | `int NULL DEFAULT NULL` | ID ứng viên liên quan |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`

## ethnics

[hrm.sql:1286](../../data/reference/hrm.sql#L1286) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/EthnicsTable.php](../../../hrm/src/Model/Table/EthnicsTable.php) · [src/Model/Entity/Ethnic.php](../../../hrm/src/Model/Entity/Ethnic.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | — |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `order_no` | `int NULL DEFAULT NULL` | — |
| `created_by` | `int NULL DEFAULT NULL` | — |
| `modified_by` | `int NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_ethnics_code(code ASC) USING BTREE`
- `INDEX idx_ethnics_name(name ASC) USING BTREE`

## fault_types

[hrm.sql:1306](../../data/reference/hrm.sql#L1306) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/FaultTypesTable.php](../../../hrm/src/Model/Table/FaultTypesTable.php) · [src/Model/Entity/FaultType.php](../../../hrm/src/Model/Entity/FaultType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 9 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ/danh mục |
| `fault_type_name` | `varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại vi phạm |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người tạo theo hệ thống |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người cập nhật theo hệ thống |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Đã xóa mềm: 0 chưa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_fault_types_code(code ASC) USING BTREE`
- `INDEX idx_fault_types_is_deleted(is_deleted ASC) USING BTREE`

## graduations

[hrm.sql:1325](../../data/reference/hrm.sql#L1325) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/GraduationsTable.php](../../../hrm/src/Model/Table/GraduationsTable.php) · [src/Model/Entity/Graduation.php](../../../hrm/src/Model/Entity/Graduation.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị, từ OrderNo |
| `graduation_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên trình độ tốt nghiệp |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo dữ liệu gốc |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo dữ liệu gốc |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đánh dấu xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_graduations_code(code ASC) USING BTREE`
- `INDEX idx_graduations_is_deleted(is_deleted ASC) USING BTREE`
- `INDEX idx_graduations_order_number(order_number ASC) USING BTREE`

## holidays

[hrm.sql:1346](../../data/reference/hrm.sql#L1346) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/HolidaysTable.php](../../../hrm/src/Model/Table/HolidaysTable.php) · [src/Model/Entity/Holiday.php](../../../hrm/src/Model/Entity/Holiday.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 12 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Countries` foreignKey `country_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính ngày lễ, ngày nghỉ |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã ngày lễ, ngày nghỉ |
| `holiday_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ngày lễ, ngày nghỉ |
| `holiday_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại ngày lễ hoặc ngày nghỉ |
| `country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia áp dụng ngày lễ, liên kết logic với countries.id |
| `holiday_date` | `datetime NULL DEFAULT NULL` | Ngày giờ diễn ra ngày lễ hoặc ngày nghỉ |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú ngày lễ hoặc ngày nghỉ |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ trường UserCreate của hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ trường UserUpdate của hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_holidays_code(code ASC) USING BTREE`
- `INDEX idx_holidays_country_date(country_id ASC, holiday_date ASC) USING BTREE`
- `INDEX idx_holidays_deleted_date(is_deleted ASC, holiday_date ASC) USING BTREE`

## job_titles

[hrm.sql:1369](../../data/reference/hrm.sql#L1369) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/JobTitlesTable.php](../../../hrm/src/Model/Table/JobTitlesTable.php) · [src/Model/Entity/JobTitle.php](../../../hrm/src/Model/Entity/JobTitle.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 29 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `RefPosition` className `Positions`, foreignKey `position_id`, joinType `LEFT` L17<br>belongsTo `RefEmployeeType` className `EmployeeTypes`, foreignKey `employee_type_id`, joinType `LEFT` L22<br>belongsTo `RefEmployeeGroup` className `EmployeeGroups`, foreignKey `employee_group_id`, joinType `LEFT` L27<br>belongsTo `RefEmployeeLevel` className `EmployeeLevels`, foreignKey `employee_level_id`, joinType `LEFT` L32<br>belongsTo `RefLaborForm` className `LaborForms`, foreignKey `labor_form_id`, joinType `LEFT` L37<br>belongsTo `RefLaborType` className `LaborTypes`, foreignKey `labor_type_id`, joinType `LEFT` L42<br>belongsTo `RefPayrollTable` className `PayrollTables`, foreignKey `payroll_table_id`, joinType `LEFT` L47<br>belongsTo `RefPayrollGroup` className `PayrollGroups`, foreignKey `payroll_group_id`, joinType `LEFT` L52<br>belongsTo `RefCostCenter` className `CostCenters`, foreignKey `cost_center_id`, joinType `LEFT` L57<br>belongsTo `RefAttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L62
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `position_id` | `int UNSIGNED NULL DEFAULT NULL` | Vị trí công việc |
| `job_title_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên chức danh |
| `job_title_name_en` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên chức danh tiếng Anh |
| `job_title_name_ins` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên chức danh dùng bảo hiểm |
| `annual_leave_days` | `decimal(12, 2) NULL DEFAULT NULL` | Số ngày phép năm |
| `bonus_rate` | `decimal(12, 4) NULL DEFAULT NULL` | Tỷ lệ thưởng |
| `employee_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại nhân viên |
| `employee_group_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhóm nhân viên |
| `employee_level_id` | `int UNSIGNED NULL DEFAULT NULL` | Cấp bậc nhân viên |
| `labor_form_id` | `int UNSIGNED NULL DEFAULT NULL` | Hình thức lao động |
| `labor_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại lao động |
| `payroll_table_id` | `int UNSIGNED NULL DEFAULT NULL` | Bảng lương |
| `payroll_group_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhóm tính lương |
| `cost_center_id` | `int UNSIGNED NULL DEFAULT NULL` | Trung tâm chi phí |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại phương thức tính công |
| `max_ins_accident` | `decimal(12, 2) NULL DEFAULT NULL` | Mức tối đa bảo hiểm tai nạn |
| `color_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Kiểu màu |
| `style` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Kiểu hiển thị |
| `is_assign_uniform` | `tinyint(1) NULL DEFAULT NULL` | Có cấp đồng phục |
| `probation_days` | `int NULL DEFAULT NULL` | Số ngày thử việc |
| `headcount` | `int NULL DEFAULT NULL` | Biên chế |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người tạo theo mã nguồn (VARCHAR(32)) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người sửa theo mã nguồn (VARCHAR(32)) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đã xóa mềm: 1 có, 0 không |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_job_titles_code(code ASC) USING BTREE`
- `INDEX idx_job_titles_position_id(position_id ASC) USING BTREE`
- `INDEX idx_job_titles_employee_type_id(employee_type_id ASC) USING BTREE`
- `INDEX idx_job_titles_employee_group_id(employee_group_id ASC) USING BTREE`
- `INDEX idx_job_titles_employee_level_id(employee_level_id ASC) USING BTREE`
- `INDEX idx_job_titles_labor_form_id(labor_form_id ASC) USING BTREE`
- `INDEX idx_job_titles_labor_type_id(labor_type_id ASC) USING BTREE`
- `INDEX idx_job_titles_payroll_table_id(payroll_table_id ASC) USING BTREE`
- `INDEX idx_job_titles_payroll_group_id(payroll_group_id ASC) USING BTREE`
- `INDEX idx_job_titles_cost_center_id(cost_center_id ASC) USING BTREE`
- `INDEX idx_job_titles_att_grade_type_id(att_grade_type_id ASC) USING BTREE`
- `INDEX idx_job_titles_is_deleted(is_deleted ASC) USING BTREE`

## labor_forms

[hrm.sql:1418](../../data/reference/hrm.sql#L1418) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/LaborFormsTable.php](../../../hrm/src/Model/Table/LaborFormsTable.php) · [src/Model/Entity/LaborForm.php](../../../hrm/src/Model/Entity/LaborForm.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 11 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `RefJobTitle` className `JobTitles`, foreignKey `job_title_id`, joinType `LEFT` L17
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `labor_form_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên hình thức lao động |
| `job_title_id` | `int UNSIGNED NULL DEFAULT NULL` | Chức danh công việc |
| `bonus_rate` | `decimal(12, 4) NULL DEFAULT NULL` | Tỷ lệ thưởng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người tạo theo mã nguồn (VARCHAR(32)) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người sửa theo mã nguồn (VARCHAR(32)) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đã xóa mềm: 1 có, 0 không |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_labor_forms_code(code ASC) USING BTREE`
- `INDEX idx_labor_forms_job_title_id(job_title_id ASC) USING BTREE`
- `INDEX idx_labor_forms_is_deleted(is_deleted ASC) USING BTREE`

## labor_types

[hrm.sql:1440](../../data/reference/hrm.sql#L1440) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/LaborTypesTable.php](../../../hrm/src/Model/Table/LaborTypesTable.php) · [src/Model/Entity/LaborType.php](../../../hrm/src/Model/Entity/LaborType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 9 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `labor_type_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại lao động |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người tạo theo mã nguồn (VARCHAR(32)) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người sửa theo mã nguồn (VARCHAR(32)) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đã xóa mềm: 1 có, 0 không |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_labor_types_code(code ASC) USING BTREE`
- `INDEX idx_labor_types_is_deleted(is_deleted ASC) USING BTREE`

## leave_days

[hrm.sql:1459](../../data/reference/hrm.sql#L1459) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/LeaveDaysTable.php](../../../hrm/src/Model/Table/LeaveDaysTable.php) · [src/Model/Entity/LeaveDay.php](../../../hrm/src/Model/Entity/LeaveDay.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 23 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L51<br>belongsTo `LeaveTypes` foreignKey `leave_type_id`, joinType `LEFT` L56<br>belongsTo `CurrentApprovers` className `Employees`, foreignKey `current_approve_by`, joinType `LEFT` L61<br>belongsTo `NextApprovers` className `Employees`, foreignKey `next_approve_by`, joinType `LEFT` L67

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | ID đơn nghỉ phép |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã đơn nghỉ phép |
| `employee_id` | `int NULL DEFAULT NULL` | ID nhân viên xin nghỉ phép |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu nghỉ phép |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc nghỉ phép |
| `leave_type_id` | `int NULL DEFAULT NULL` | ID loại nghỉ phép |
| `duration_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại thời gian nghỉ (nguyên ngày, nửa ngày...) |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trạng thái đơn nghỉ phép |
| `current_approve_by` | `int NULL DEFAULT NULL` | ID người phê duyệt hiện tại |
| `next_approve_by` | `int NULL DEFAULT NULL` | ID người phê duyệt tiếp theo |
| `is_feedback` | `tinyint(1) NULL DEFAULT NULL` | Đã có phản hồi |
| `is_send_mail` | `tinyint(1) NULL DEFAULT NULL` | Đã gửi email thông báo |
| `feedback_comment` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung phản hồi |
| `reject_comment` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do từ chối đơn |
| `date_inform` | `datetime NULL DEFAULT NULL` | Ngày giờ thông báo |
| `is_document_ins` | `tinyint(1) NULL DEFAULT NULL` | Có chứng từ bảo hiểm |
| `is_pregnant` | `tinyint(1) NULL DEFAULT NULL` | Liên quan đến thai sản |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú đơn nghỉ phép |
| `created_by` | `int NULL DEFAULT NULL` | ID người tạo |
| `modified_by` | `int NULL DEFAULT NULL` | ID người cập nhật |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái xóa mềm: 0 - Chưa xóa, 1 - Đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_leave_days_code(code ASC) USING BTREE`
- `INDEX idx_leave_days_employee_id(employee_id ASC) USING BTREE`
- `INDEX idx_leave_days_leave_type_id(leave_type_id ASC) USING BTREE`
- `INDEX idx_leave_days_date_start(date_start ASC) USING BTREE`
- `INDEX idx_leave_days_date_end(date_end ASC) USING BTREE`
- `INDEX idx_leave_days_status(status ASC) USING BTREE`
- `INDEX idx_leave_days_current_approve_by(current_approve_by ASC) USING BTREE`
- `INDEX idx_leave_days_next_approve_by(next_approve_by ASC) USING BTREE`
- `INDEX idx_leave_days_employee_deleted_dates(employee_id ASC, is_deleted ASC, date_start ASC, date_end ASC) USING BTREE`

## leave_types

[hrm.sql:1499](../../data/reference/hrm.sql#L1499) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/LeaveTypesTable.php](../../../hrm/src/Model/Table/LeaveTypesTable.php) · [src/Model/Entity/LeaveType.php](../../../hrm/src/Model/Entity/LeaveType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 17 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `LeaveDays` foreignKey `leave_type_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | — |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `leave_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `max_per_time` | `decimal(10, 2) NULL DEFAULT NULL` | — |
| `max_per_year` | `decimal(10, 2) NULL DEFAULT NULL` | — |
| `ins_doc_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `company_rate` | `decimal(5, 2) NULL DEFAULT NULL` | — |
| `insurance_rate` | `decimal(5, 2) NULL DEFAULT NULL` | — |
| `remove_holiday` | `tinyint(1) NOT NULL DEFAULT 0` | — |
| `is_not_show_portal` | `tinyint(1) NOT NULL DEFAULT 0` | — |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created_by` | `int UNSIGNED NULL DEFAULT NULL` | — |
| `modified_by` | `int UNSIGNED NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_leave_types_code(code ASC) USING BTREE`
- `INDEX idx_leave_types_leave_type(leave_type ASC) USING BTREE`
- `INDEX idx_leave_types_is_deleted(is_deleted ASC) USING BTREE`

## locations

[hrm.sql:1527](../../data/reference/hrm.sql#L1527) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/LocationsTable.php](../../../hrm/src/Model/Table/LocationsTable.php) · [src/Model/Entity/Location.php](../../../hrm/src/Model/Entity/Location.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 15 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Countries` foreignKey `country_id` L56<br>belongsTo `Provinces` foreignKey `province_id` L59<br>belongsTo `Districts` foreignKey `district_id` L62<br>belongsTo `Wards` foreignKey `ward_id` L65<br>hasMany `Employees` foreignKey `location_id` L68<br>hasMany `OrgStructures` foreignKey `location_id` L71<br>hasMany `WorkHistories` foreignKey `location_id` L74

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã địa điểm làm việc |
| `location_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên địa điểm làm việc |
| `region_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại khu vực của địa điểm |
| `country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia (quan hệ logic) |
| `province_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh/thành phố (quan hệ logic) |
| `district_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quận/huyện (quan hệ logic) |
| `ward_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phường/xã (quan hệ logic) |
| `address` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ chi tiết |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_locations_code(code ASC) USING BTREE`
- `INDEX idx_locations_country_id(country_id ASC) USING BTREE`
- `INDEX idx_locations_province_id(province_id ASC) USING BTREE`
- `INDEX idx_locations_district_id(district_id ASC) USING BTREE`
- `INDEX idx_locations_ward_id(ward_id ASC) USING BTREE`
- `INDEX idx_locations_is_deleted(is_deleted ASC) USING BTREE`

## maternities

[hrm.sql:1556](../../data/reference/hrm.sql#L1556) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/MaternitiesTable.php](../../../hrm/src/Model/Table/MaternitiesTable.php) · [src/Model/Entity/Maternity.php](../../../hrm/src/Model/Entity/Maternity.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 13 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính kỳ nghỉ thai sản |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã kỳ nghỉ thai sản |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên nghỉ thai sản |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu kỳ thai sản |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày kết thúc dự kiến kỳ thai sản |
| `date_end_real` | `datetime NULL DEFAULT NULL` | Ngày kết thúc thai sản thực tế |
| `is_pregnant` | `tinyint(1) NULL DEFAULT NULL` | Cờ mang thai theo hệ thống gốc |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_maternities_1(employee_id ASC, date_start ASC, date_end ASC) USING BTREE`
- `INDEX idx_maternities_2(is_deleted ASC) USING BTREE`

## nationalities

[hrm.sql:1579](../../data/reference/hrm.sql#L1579) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/NationalitiesTable.php](../../../hrm/src/Model/Table/NationalitiesTable.php) · [src/Model/Entity/Nationality.php](../../../hrm/src/Model/Entity/Nationality.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `Employees` foreignKey `nationality_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã quốc tịch, ưu tiên ISO 3166-1 alpha-2 |
| `nationality_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên quốc tịch hiển thị tiếng Việt |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị (Việt Nam ưu tiên đầu) |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Xóa mềm: 0 còn hiệu lực, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_nationalities_code(code ASC) USING BTREE`
- `INDEX idx_nationalities_name(nationality_name ASC) USING BTREE`
- `INDEX idx_nationalities_order_number(order_number ASC) USING BTREE`
- `INDEX idx_nationalities_is_deleted(is_deleted ASC) USING BTREE`

## org_rosters

[hrm.sql:1601](../../data/reference/hrm.sql#L1601) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/OrgRostersTable.php](../../../hrm/src/Model/Table/OrgRostersTable.php) · [src/Model/Entity/OrgRoster.php](../../../hrm/src/Model/Entity/OrgRoster.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 25 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `OrgStructure` className `OrgStructures`, foreignKey `org_structure_id`, joinType `LEFT` L17
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính lịch làm việc theo cơ cấu tổ chức |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã lịch làm việc của đơn vị tổ chức |
| `org_structure_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị trong cơ cấu tổ chức |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu hiệu lực lịch đơn vị |
| `mon_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Hai |
| `tue_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Ba |
| `wed_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Tư |
| `thu_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Năm |
| `fri_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Sáu |
| `sat_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Bảy |
| `sun_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 Chủ nhật |
| `mon_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Hai |
| `tue_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Ba |
| `wed_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Tư |
| `thu_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Năm |
| `fri_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Sáu |
| `sat_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Bảy |
| `sun_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 Chủ nhật |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái lịch tổ chức, cần xác nhận giá trị |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú lịch đơn vị |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trên hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trên hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_org_rosters_org_effective(org_structure_id ASC, date_effective ASC) USING BTREE`
- `INDEX idx_org_rosters_code(code ASC) USING BTREE`
- `INDEX idx_org_rosters_status_deleted(status ASC, is_deleted ASC) USING BTREE`

## org_structures

[hrm.sql:1637](../../data/reference/hrm.sql#L1637) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/OrgStructuresTable.php](../../../hrm/src/Model/Table/OrgStructuresTable.php) · [src/Model/Entity/OrgStructure.php](../../../hrm/src/Model/Entity/OrgStructure.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 25 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `ParentOrgStructure` className `OrgStructures`, foreignKey `parent_id`, joinType `LEFT` L17<br>belongsTo `Manager` className `Employees`, foreignKey `manager_id`, joinType `LEFT` L22<br>belongsTo `SeniorManager` className `Employees`, foreignKey `senior_manager_id`, joinType `LEFT` L27<br>belongsTo `Region` className `Regions`, foreignKey `region_id`, joinType `LEFT` L32<br>belongsTo `Province` className `Provinces`, foreignKey `province_id`, joinType `LEFT` L37<br>belongsTo `District` className `Districts`, foreignKey `district_id`, joinType `LEFT` L42<br>belongsTo `Ward` className `Wards`, foreignKey `ward_id`, joinType `LEFT` L47<br>belongsTo `Company` className `Companies`, foreignKey `company_id`, joinType `LEFT` L52<br>belongsTo `Location` className `Locations`, foreignKey `location_id`, joinType `LEFT` L57<br>hasMany `OrgRosters` foreignKey `org_structure_id` L62<br>hasMany `ChildOrgStructures` className `OrgStructures`, foreignKey `parent_id` L65
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `parent_id` | `int UNSIGNED NULL DEFAULT NULL` | Đơn vị tổ chức cha |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị |
| `org_structure_level` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Cấp tổ chức |
| `org_structure_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên đơn vị tổ chức |
| `org_structure_name_en` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên đơn vị tổ chức tiếng Anh |
| `manager_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên quản lý đơn vị |
| `senior_manager_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên quản lý cấp cao |
| `region_id` | `int UNSIGNED NULL DEFAULT NULL` | Vùng hoạt động |
| `province_id` | `int UNSIGNED NULL DEFAULT NULL` | Tỉnh thành |
| `district_id` | `int UNSIGNED NULL DEFAULT NULL` | Quận huyện |
| `ward_id` | `int UNSIGNED NULL DEFAULT NULL` | Phường xã |
| `address` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `headcount_plan` | `decimal(12, 2) NULL DEFAULT NULL` | Biên chế dự kiến |
| `company_id` | `int UNSIGNED NULL DEFAULT NULL` | Công ty |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày kết thúc |
| `location_id` | `int UNSIGNED NULL DEFAULT NULL` | Địa điểm làm việc |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người tạo theo mã nguồn (VARCHAR(32)) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người sửa theo mã nguồn (VARCHAR(32)) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đã xóa mềm: 1 có, 0 không |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_org_structures_parent_id(parent_id ASC) USING BTREE`
- `INDEX idx_org_structures_code(code ASC) USING BTREE`
- `INDEX idx_org_structures_manager_id(manager_id ASC) USING BTREE`
- `INDEX idx_org_structures_senior_manager_id(senior_manager_id ASC) USING BTREE`
- `INDEX idx_org_structures_region_id(region_id ASC) USING BTREE`
- `INDEX idx_org_structures_province_id(province_id ASC) USING BTREE`
- `INDEX idx_org_structures_district_id(district_id ASC) USING BTREE`
- `INDEX idx_org_structures_ward_id(ward_id ASC) USING BTREE`
- `INDEX idx_org_structures_company_id(company_id ASC) USING BTREE`
- `INDEX idx_org_structures_location_id(location_id ASC) USING BTREE`
- `INDEX idx_org_structures_is_deleted(is_deleted ASC) USING BTREE`

## overtime_types

[hrm.sql:1681](../../data/reference/hrm.sql#L1681) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/OvertimeTypesTable.php](../../../hrm/src/Model/Table/OvertimeTypesTable.php) · [src/Model/Entity/OvertimeType.php](../../../hrm/src/Model/Entity/OvertimeType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 15 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính, ID loại tăng ca |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại tăng ca |
| `overtime_type_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại tăng ca |
| `overtime_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhóm hoặc tính chất loại tăng ca |
| `overtime_rate` | `decimal(10, 4) NULL DEFAULT NULL` | Hệ số hoặc tỷ lệ tăng ca, cần xác định đơn vị |
| `payment_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã phương thức chi trả tăng ca |
| `cash_rate` | `decimal(10, 4) NULL DEFAULT NULL` | Hệ số hoặc tỷ lệ quy đổi thanh toán tiền |
| `compensatory_rate` | `decimal(10, 4) NULL DEFAULT NULL` | Hệ số hoặc tỷ lệ quy đổi nghỉ bù |
| `tax_rate` | `decimal(10, 4) NULL DEFAULT NULL` | Hệ số hoặc tỷ lệ thuế liên quan tăng ca |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả loại tăng ca |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong dữ liệu cũ (UserCreate) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong dữ liệu cũ (UserUpdate) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_overtime_types_code(code ASC) USING BTREE`
- `INDEX idx_overtime_types_type(overtime_type ASC) USING BTREE`
- `INDEX idx_overtime_types_is_deleted(is_deleted ASC) USING BTREE`

## overtimes

[hrm.sql:1707](../../data/reference/hrm.sql#L1707) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/OvertimesTable.php](../../../hrm/src/Model/Table/OvertimesTable.php) · [src/Model/Entity/Overtime.php](../../../hrm/src/Model/Entity/Overtime.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 31 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `Shifts` foreignKey `shift_id` L55<br>belongsTo `OvertimeTypes` className `OvertimeTypes`, foreignKey `overtime_type_id`, joinType `LEFT` L60<br>belongsTo `CurrentApprovers` className `Employees`, foreignKey `current_approve_by`, joinType `LEFT` L67<br>belongsTo `NextApprovers` className `Employees`, foreignKey `next_approve_by`, joinType `LEFT` L73

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính, ID đơn đăng ký tăng ca |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã đơn tăng ca |
| `employee_id` | `int NULL DEFAULT NULL` | ID nhân viên đăng ký, bảng employees |
| `duration_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hình thức hoặc cách xác định thời lượng tăng ca |
| `shift_id` | `int NULL DEFAULT NULL` | ID ca làm việc, bảng shifts, không phải shift_overtimes |
| `work_date` | `datetime NULL DEFAULT NULL` | Ngày làm việc có đăng ký tăng ca |
| `in_time` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu tăng ca |
| `out_time` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc tăng ca |
| `register_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ đăng ký cho nhóm loại tăng ca số 1 |
| `overtime_type_id1` | `int NULL DEFAULT NULL` | ID loại tăng ca ứng với register_hours1, bảng overtime_types |
| `register_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ đăng ký cho nhóm loại tăng ca số 2 |
| `overtime_type_id2` | `int NULL DEFAULT NULL` | ID loại tăng ca ứng với register_hours2, bảng overtime_types |
| `register_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ đăng ký cho nhóm loại tăng ca số 3 |
| `overtime_type_id3` | `int NULL DEFAULT NULL` | ID loại tăng ca ứng với register_hours3, bảng overtime_types |
| `register_hours4` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ đăng ký cho nhóm loại tăng ca số 4 |
| `overtime_type_id4` | `int NULL DEFAULT NULL` | ID loại tăng ca ứng với register_hours4, bảng overtime_types |
| `approved_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca được phê duyệt |
| `reason_ot` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do đề nghị tăng ca |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái xử lý hoặc phê duyệt đơn |
| `current_approve_by` | `int NULL DEFAULT NULL` | ID nhân viên duyệt tại bước hiện tại, bảng employees |
| `next_approve_by` | `int NULL DEFAULT NULL` | ID nhân viên dự kiến duyệt bước tiếp theo, bảng employees |
| `is_feedback` | `tinyint(1) NULL DEFAULT NULL` | Cờ có phản hồi trên đơn tăng ca |
| `is_send_mail` | `tinyint(1) NULL DEFAULT NULL` | Cờ xử lý gửi email hoặc thông báo |
| `feedback_comment` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung phản hồi đối với đơn |
| `reject_comment` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do hoặc ghi chú khi từ chối đơn |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú bổ sung |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong dữ liệu cũ (UserCreate) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong dữ liệu cũ (UserUpdate) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo đơn |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật đơn |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_overtimes_code(code ASC) USING BTREE`
- `INDEX idx_overtimes_employee_work_date(employee_id ASC, work_date ASC) USING BTREE`
- `INDEX idx_overtimes_shift_id(shift_id ASC) USING BTREE`
- `INDEX idx_overtimes_status(status ASC) USING BTREE`
- `INDEX idx_overtimes_current_approver(current_approve_by ASC) USING BTREE`
- `INDEX idx_overtimes_next_approver(next_approve_by ASC) USING BTREE`
- `INDEX idx_overtimes_type1(overtime_type_id1 ASC) USING BTREE`
- `INDEX idx_overtimes_type2(overtime_type_id2 ASC) USING BTREE`
- `INDEX idx_overtimes_type3(overtime_type_id3 ASC) USING BTREE`
- `INDEX idx_overtimes_type4(overtime_type_id4 ASC) USING BTREE`
- `INDEX idx_overtimes_is_deleted(is_deleted ASC) USING BTREE`

## payroll_groups

[hrm.sql:1757](../../data/reference/hrm.sql#L1757) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/PayrollGroupsTable.php](../../../hrm/src/Model/Table/PayrollGroupsTable.php) · [src/Model/Entity/PayrollGroup.php](../../../hrm/src/Model/Entity/PayrollGroup.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 9 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `Employees` foreignKey `payroll_group_id` L53<br>hasMany `JobTitles` foreignKey `payroll_group_id` L56<br>hasMany `Positions` foreignKey `payroll_group_id` L59<br>hasMany `WorkHistories` foreignKey `payroll_group_id` L62

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhóm tính lương |
| `payroll_group_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên nhóm tính lương |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_payroll_groups_code(code ASC) USING BTREE`
- `INDEX idx_payroll_groups_is_deleted(is_deleted ASC) USING BTREE`

## payroll_tables

[hrm.sql:1776](../../data/reference/hrm.sql#L1776) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/PayrollTablesTable.php](../../../hrm/src/Model/Table/PayrollTablesTable.php) · [src/Model/Entity/PayrollTable.php](../../../hrm/src/Model/Entity/PayrollTable.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `Employees` foreignKey `payroll_table_id` L52<br>hasMany `JobTitles` foreignKey `payroll_table_id` L55<br>hasMany `WorkHistories` foreignKey `payroll_table_id` L58

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã bảng lương |
| `payroll_table_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên bảng lương |
| `export_id` | `int UNSIGNED NULL DEFAULT NULL` | ID cấu hình xuất dữ liệu (từ D02_Export; chưa khai báo khóa ngoại) |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_payroll_tables_code(code ASC) USING BTREE`
- `INDEX idx_payroll_tables_export_id(export_id ASC) USING BTREE`
- `INDEX idx_payroll_tables_is_deleted(is_deleted ASC) USING BTREE`

## permissions

[hrm.sql:1797](../../data/reference/hrm.sql#L1797) · [DDL Core Starter](../../data/starter_system.sql) · [src/Model/Table/PermissionsTable.php](../../../hrm/src/Model/Table/PermissionsTable.php) · [src/Model/Entity/Permission.php](../../../hrm/src/Model/Entity/Permission.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 7 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `RolePermissions` foreignKey `permission_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `bigint UNSIGNED NOT NULL AUTO_INCREMENT` | — |
| `code` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `name` | `varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `module` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_permissions_code(code ASC) USING BTREE`
- `INDEX idx_permissions_module(module ASC) USING BTREE`

## positions

[hrm.sql:1814](../../data/reference/hrm.sql#L1814) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/PositionsTable.php](../../../hrm/src/Model/Table/PositionsTable.php) · [src/Model/Entity/Position.php](../../../hrm/src/Model/Entity/Position.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 17 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `RefSalaryRank` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L17<br>belongsTo `RefSalaryRankDetail` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L22<br>belongsTo `RefAttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L27<br>belongsTo `RefPayrollGroup` className `PayrollGroups`, foreignKey `payroll_group_id`, joinType `LEFT` L32
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `position_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên vị trí |
| `position_name_en` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên vị trí tiếng Anh |
| `position_name_ins` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên vị trí dùng bảo hiểm |
| `annual_leave_days` | `decimal(12, 2) NULL DEFAULT NULL` | Số ngày phép năm |
| `is_sign_nda` | `tinyint(1) NULL DEFAULT NULL` | Yêu cầu ký thỏa thuận bảo mật |
| `salary_rank_id` | `int UNSIGNED NULL DEFAULT NULL` | Ngạch lương |
| `salary_rank_detail_id` | `int UNSIGNED NULL DEFAULT NULL` | Bậc lương |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại phương thức tính công |
| `payroll_group_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhóm tính lương |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người tạo theo mã nguồn (VARCHAR(32)) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người sửa theo mã nguồn (VARCHAR(32)) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đã xóa mềm: 1 có, 0 không |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_positions_code(code ASC) USING BTREE`
- `INDEX idx_positions_salary_rank_id(salary_rank_id ASC) USING BTREE`
- `INDEX idx_positions_salary_rank_detail_id(salary_rank_detail_id ASC) USING BTREE`
- `INDEX idx_positions_att_grade_type_id(att_grade_type_id ASC) USING BTREE`
- `INDEX idx_positions_payroll_group_id(payroll_group_id ASC) USING BTREE`
- `INDEX idx_positions_is_deleted(is_deleted ASC) USING BTREE`

## pregnancies

[hrm.sql:1845](../../data/reference/hrm.sql#L1845) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/PregnanciesTable.php](../../../hrm/src/Model/Table/PregnanciesTable.php) · [src/Model/Entity/Pregnancy.php](../../../hrm/src/Model/Entity/Pregnancy.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 17 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính hồ sơ chế độ liên quan thai sản |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hồ sơ thai sản |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên có hồ sơ |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu thời gian áp dụng |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc thời gian áp dụng |
| `pregnancy_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại chế độ thai sản, cần xác nhận danh mục |
| `early_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hình thức về sớm hoặc ưu tiên thời gian, cần xác nhận nghiệp vụ |
| `relative_id` | `int UNSIGNED NULL DEFAULT NULL` | ID thân nhân liên quan hồ sơ |
| `children_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ và tên con |
| `children_birthday` | `datetime NULL DEFAULT NULL` | Ngày giờ sinh của con |
| `is_pregnant` | `tinyint(1) NULL DEFAULT NULL` | Cờ xác định trạng thái mang thai theo hệ thống cũ |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú hồ sơ |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trên hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trên hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_pregnancies_employee_dates(employee_id ASC, date_start ASC, date_end ASC) USING BTREE`
- `INDEX idx_pregnancies_relative_id(relative_id ASC) USING BTREE`
- `INDEX idx_pregnancies_code(code ASC) USING BTREE`
- `INDEX idx_pregnancies_is_deleted(is_deleted ASC) USING BTREE`

## processes

[hrm.sql:1874](../../data/reference/hrm.sql#L1874) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/ProcessesTable.php](../../../hrm/src/Model/Table/ProcessesTable.php) · [src/Model/Entity/Process.php](../../../hrm/src/Model/Entity/Process.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 19 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Users` foreignKey `user_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tiến trình xử lý |
| `user_id` | `int UNSIGNED NULL DEFAULT NULL` | ID người dùng yêu cầu hoặc thực hiện tiến trình |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã tiến trình |
| `process_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại tiến trình nghiệp vụ |
| `process_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên tiến trình |
| `process_content` | `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL` | Nội dung hoặc dữ liệu đầu vào của tiến trình |
| `process_percent` | `decimal(18, 2) NULL DEFAULT NULL` | Tỷ lệ phần trăm hoàn thành tiến trình |
| `sub_process_percent` | `decimal(18, 2) NULL DEFAULT NULL` | Tỷ lệ phần trăm hoàn thành tiến trình con |
| `process_result` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Kết quả tóm tắt của tiến trình |
| `process_error` | `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL` | Chi tiết lỗi phát sinh trong tiến trình |
| `time_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu chạy tiến trình |
| `time_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc hoặc cập nhật tiến trình |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái tiến trình |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_processes_1(user_id ASC, time_start ASC) USING BTREE`
- `INDEX idx_processes_2(process_type ASC, status ASC) USING BTREE`
- `INDEX idx_processes_3(is_deleted ASC) USING BTREE`

## provinces

[hrm.sql:1904](../../data/reference/hrm.sql#L1904) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/ProvincesTable.php](../../../hrm/src/Model/Table/ProvincesTable.php) · [src/Model/Entity/Province.php](../../../hrm/src/Model/Entity/Province.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 15 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Countries` foreignKey `country_id` L51<br>hasMany `Districts` foreignKey `province_id` L54

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | — |
| `country_id` | `int NULL DEFAULT NULL` | — |
| `region_id` | `int NULL DEFAULT NULL` | — |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `ins_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `tax_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `map_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `order_no` | `int NULL DEFAULT NULL` | — |
| `created_by` | `int NULL DEFAULT NULL` | — |
| `modified_by` | `int NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_provinces_country_id(country_id ASC) USING BTREE`
- `INDEX idx_provinces_region_id(region_id ASC) USING BTREE`
- `INDEX idx_provinces_code(code ASC) USING BTREE`

## reason_resigns

[hrm.sql:1930](../../data/reference/hrm.sql#L1930) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/ReasonResignsTable.php](../../../hrm/src/Model/Table/ReasonResignsTable.php) · [src/Model/Entity/ReasonResign.php](../../../hrm/src/Model/Entity/ReasonResign.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 9 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `reason_resign_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên lý do nghỉ việc |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo dữ liệu gốc |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo dữ liệu gốc |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đánh dấu xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_reason_resigns_code(code ASC) USING BTREE`
- `INDEX idx_reason_resigns_is_deleted(is_deleted ASC) USING BTREE`

## regions

[hrm.sql:1949](../../data/reference/hrm.sql#L1949) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/RegionsTable.php](../../../hrm/src/Model/Table/RegionsTable.php) · [src/Model/Entity/Region.php](../../../hrm/src/Model/Entity/Region.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã vùng |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị (OrderNo hệ thống cũ) |
| `region_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên vùng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo từ hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật từ hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_regions_code(code ASC) USING BTREE`
- `INDEX idx_regions_is_deleted(is_deleted ASC) USING BTREE`
- `INDEX idx_regions_order_number(order_number ASC) USING BTREE`

## religions

[hrm.sql:1970](../../data/reference/hrm.sql#L1970) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/ReligionsTable.php](../../../hrm/src/Model/Table/ReligionsTable.php) · [src/Model/Entity/Religion.php](../../../hrm/src/Model/Entity/Religion.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã danh mục |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị, từ OrderNo |
| `religion_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên tôn giáo |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo theo dữ liệu gốc |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật theo dữ liệu gốc |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Đánh dấu xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_religions_code(code ASC) USING BTREE`
- `INDEX idx_religions_is_deleted(is_deleted ASC) USING BTREE`
- `INDEX idx_religions_order_number(order_number ASC) USING BTREE`

## reward_types

[hrm.sql:1991](../../data/reference/hrm.sql#L1991) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/RewardTypesTable.php](../../../hrm/src/Model/Table/RewardTypesTable.php) · [src/Model/Entity/RewardType.php](../../../hrm/src/Model/Entity/RewardType.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 9 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** —

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ/danh mục |
| `reward_type_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại khen thưởng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người tạo theo hệ thống |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người cập nhật theo hệ thống |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Đã xóa mềm: 0 chưa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_reward_types_code(code ASC) USING BTREE`
- `INDEX idx_reward_types_is_deleted(is_deleted ASC) USING BTREE`

## rewards

[hrm.sql:2010](../../data/reference/hrm.sql#L2010) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/RewardsTable.php](../../../hrm/src/Model/Table/RewardsTable.php) · [src/Model/Entity/Reward.php](../../../hrm/src/Model/Entity/Reward.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 19 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L22<br>belongsTo `RewardTypes` foreignKey `reward_type_id`, joinType `LEFT` L27

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính tự tăng |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ/danh mục |
| `reward_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số quyết định khen thưởng |
| `employee_id` | `int NULL DEFAULT NULL` | ID nhân viên |
| `reward_type_id` | `int NULL DEFAULT NULL` | ID danh mục loại khen thưởng |
| `department_submit` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Bộ phận trình khen thưởng |
| `date_issued` | `datetime NULL DEFAULT NULL` | Ngày ban hành quyết định |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày hiệu lực |
| `date_expiry` | `datetime NULL DEFAULT NULL` | Ngày hết hiệu lực |
| `reward_reason` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do khen thưởng |
| `reward_material` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Hình thức hiện vật khen thưởng |
| `reward_value` | `decimal(18, 2) NULL DEFAULT NULL` | Giá trị khen thưởng |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người tạo theo hệ thống |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ID hoặc mã người cập nhật theo hệ thống |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Đã xóa mềm: 0 chưa, 1 đã xóa |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn tệp đính kèm |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_rewards_code(code ASC) USING BTREE`
- `INDEX idx_rewards_employee_id(employee_id ASC) USING BTREE`
- `INDEX idx_rewards_reward_type_id(reward_type_id ASC) USING BTREE`
- `INDEX idx_rewards_date_issued(date_issued ASC) USING BTREE`
- `INDEX idx_rewards_is_deleted(is_deleted ASC) USING BTREE`

## role_permissions

[hrm.sql:2042](../../data/reference/hrm.sql#L2042) · [DDL Core Starter](../../data/starter_system.sql) · [src/Model/Table/RolePermissionsTable.php](../../../hrm/src/Model/Table/RolePermissionsTable.php) · [src/Model/Entity/RolePermission.php](../../../hrm/src/Model/Entity/RolePermission.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 3 cột, 0 cột AUTO_INCREMENT. PK `role_id`, `permission_id`.
- **Quan hệ ORM V1** belongsTo `Roles` foreignKey `role_id`, joinType `INNER` L51<br>belongsTo `Permissions` foreignKey `permission_id`, joinType `INNER` L55

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `role_id` | `bigint UNSIGNED NOT NULL` | — |
| `permission_id` | `bigint UNSIGNED NOT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (role_id, permission_id) USING BTREE`
- `INDEX idx_role_permissions_permission(permission_id ASC) USING BTREE`
- `CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE ON UPDATE RESTRICT`
- `CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE ON UPDATE RESTRICT`

## roles

[hrm.sql:2056](../../data/reference/hrm.sql#L2056) · [DDL Core Starter](../../data/starter_system.sql) · [src/Model/Table/RolesTable.php](../../../hrm/src/Model/Table/RolesTable.php) · [src/Model/Entity/Role.php](../../../hrm/src/Model/Entity/Role.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 7 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `RolePermissions` foreignKey `role_id` L51<br>hasMany `UserRoles` foreignKey `role_id` L54

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `bigint UNSIGNED NOT NULL AUTO_INCREMENT` | — |
| `code` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `name` | `varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_roles_code(code ASC) USING BTREE`

## rosters

[hrm.sql:2072](../../data/reference/hrm.sql#L2072) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/RostersTable.php](../../../hrm/src/Model/Table/RostersTable.php) · [src/Model/Entity/Roster.php](../../../hrm/src/Model/Entity/Roster.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 20 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employee` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L17
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính lịch làm việc nhân viên |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã lịch làm việc |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên được xếp lịch |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu áp dụng lịch |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc áp dụng lịch |
| `roster_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại lịch làm việc, cần đối chiếu danh mục nghiệp vụ |
| `mon_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Hai |
| `tue_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Ba |
| `wed_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Tư |
| `thu_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Năm |
| `fri_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Sáu |
| `sat_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Bảy |
| `sun_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc Chủ nhật |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái lịch làm việc, cần xác nhận giá trị |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú lịch làm việc |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trên hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trên hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_rosters_employee_dates(employee_id ASC, date_start ASC, date_end ASC) USING BTREE`
- `INDEX idx_rosters_code(code ASC) USING BTREE`
- `INDEX idx_rosters_status_deleted(status ASC, is_deleted ASC) USING BTREE`

## salary_rank_details

[hrm.sql:2103](../../data/reference/hrm.sql#L2103) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/SalaryRankDetailsTable.php](../../../hrm/src/Model/Table/SalaryRankDetailsTable.php) · [src/Model/Entity/SalaryRankDetail.php](../../../hrm/src/Model/Entity/SalaryRankDetail.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 16 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `SalaryRanks` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L20

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | — |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `salary_rank_id` | `int UNSIGNED NULL DEFAULT NULL` | salary_ranks.id |
| `salary_rank_detail_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `amount` | `decimal(20, 4) NULL DEFAULT NULL` | — |
| `amount2` | `decimal(20, 4) NULL DEFAULT NULL` | — |
| `amount_ins` | `decimal(20, 4) NULL DEFAULT NULL` | — |
| `rate_amount` | `double NULL DEFAULT NULL` | SQL Server float(53) |
| `rate_amount_ins` | `double NULL DEFAULT NULL` | SQL Server float(53) |
| `rank_type` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `user_create` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `user_update` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `date_create` | `datetime NULL DEFAULT NULL` | — |
| `date_update` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_salary_rank_details_rank(salary_rank_id ASC, is_deleted ASC) USING BTREE`
- `INDEX idx_salary_rank_details_code(code ASC) USING BTREE`

## salary_ranks

[hrm.sql:2129](../../data/reference/hrm.sql#L2129) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/SalaryRanksTable.php](../../../hrm/src/Model/Table/SalaryRanksTable.php) · [src/Model/Entity/SalaryRank.php](../../../hrm/src/Model/Entity/SalaryRank.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `SalaryRankDetails` foreignKey `salary_rank_id` L20

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | — |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã ngạch lương |
| `salary_rank_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ngạch lương |
| `increase_year` | `double NULL DEFAULT NULL` | Chu kỳ tăng lương (giữ kiểu float(53) tương đương) |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `user_create` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `user_update` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `date_create` | `datetime NULL DEFAULT NULL` | — |
| `date_update` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_salary_ranks_code(code ASC) USING BTREE`
- `INDEX idx_salary_ranks_deleted(is_deleted ASC) USING BTREE`

## shift_overtimes

[hrm.sql:2149](../../data/reference/hrm.sql#L2149) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/ShiftOvertimesTable.php](../../../hrm/src/Model/Table/ShiftOvertimesTable.php) · [src/Model/Entity/ShiftOvertime.php](../../../hrm/src/Model/Entity/ShiftOvertime.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Shifts` foreignKey `shift_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Khóa chính, ID danh mục ca tăng ca |
| `shift_id` | `int NULL DEFAULT NULL` | ID ca làm việc trong bảng shifts (gốc C06_Shift) |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã ca tăng ca |
| `shift_overtime_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ca tăng ca |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả ca tăng ca |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong dữ liệu cũ (UserCreate) |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong dữ liệu cũ (UserUpdate) |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_shift_overtimes_shift(shift_id ASC) USING BTREE`
- `INDEX idx_shift_overtimes_code(code ASC) USING BTREE`
- `INDEX idx_shift_overtimes_is_deleted(is_deleted ASC) USING BTREE`

## shifts

[hrm.sql:2170](../../data/reference/hrm.sql#L2170) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/ShiftsTable.php](../../../hrm/src/Model/Table/ShiftsTable.php) · [src/Model/Entity/Shift.php](../../../hrm/src/Model/Entity/Shift.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 25 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `Workdays` foreignKey `shift_id` L17
- **Cột có trong DDL ngoài bảng bằng chứng Phase 1** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính ca làm việc |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã ca làm việc |
| `statistic_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã thống kê ca làm việc |
| `shift_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ca làm việc |
| `work_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm việc của ca |
| `paid_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ được tính công hoặc trả lương |
| `time_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu ca theo dữ liệu gốc |
| `time_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc ca theo dữ liệu gốc |
| `before_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ trước ca theo cấu hình |
| `after_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ sau ca theo cấu hình |
| `break_time_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu nghỉ giữa ca |
| `break_time_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc nghỉ giữa ca |
| `is_night_shift` | `tinyint(1) NULL DEFAULT NULL` | Đánh dấu ca đêm: 1 có, 0 không |
| `night_shift_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu khung ca đêm |
| `night_shift_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc khung ca đêm |
| `first_half_as_full` | `tinyint(1) NULL DEFAULT NULL` | Cờ quy đổi nửa ca đầu thành công đủ, cần xác nhận nghiệp vụ |
| `color_shift` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã màu hiển thị của ca |
| `pregnancy_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại áp dụng cho thai sản, cần xác nhận danh mục |
| `pregnancy_priority` | `tinyint(1) NULL DEFAULT NULL` | Cờ ưu tiên thai sản |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú ca làm việc |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người tạo theo mã chuỗi từ UserCreate hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Người cập nhật theo mã chuỗi từ UserUpdate hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Ngày giờ tạo dữ liệu |
| `modified` | `datetime NULL DEFAULT NULL` | Ngày giờ cập nhật dữ liệu |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_shifts_code(code ASC) USING BTREE`
- `INDEX idx_shifts_statistic_code(statistic_code ASC) USING BTREE`
- `INDEX idx_shifts_is_deleted(is_deleted ASC) USING BTREE`

## user_permissions

[hrm.sql:2206](../../data/reference/hrm.sql#L2206) · [DDL Core Starter](../../data/starter_system.sql) · [src/Model/Table/UserPermissionsTable.php](../../../hrm/src/Model/Table/UserPermissionsTable.php) · [src/Model/Entity/UserPermission.php](../../../hrm/src/Model/Entity/UserPermission.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_0900_ai_ci. 4 cột, 0 cột AUTO_INCREMENT. PK `user_id`, `permission_id`.
- **Quan hệ ORM V1** belongsTo `Users` foreignKey `user_id`, joinType `INNER` L51<br>belongsTo `Permissions` foreignKey `permission_id`, joinType `INNER` L55

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `user_id` | `int NOT NULL` | — |
| `permission_id` | `int NOT NULL` | — |
| `is_allowed` | `tinyint(1) NOT NULL DEFAULT 1` | — |
| `created` | `datetime NOT NULL DEFAULT CURRENT_TIMESTAMP` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (user_id, permission_id) USING BTREE`
- `INDEX idx_user_permissions_permission_id(permission_id ASC) USING BTREE`

## user_roles

[hrm.sql:2219](../../data/reference/hrm.sql#L2219) · [DDL Core Starter](../../data/starter_system.sql) · [src/Model/Table/UserRolesTable.php](../../../hrm/src/Model/Table/UserRolesTable.php) · [src/Model/Entity/UserRole.php](../../../hrm/src/Model/Entity/UserRole.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 3 cột, 0 cột AUTO_INCREMENT. PK `user_id`, `role_id`.
- **Quan hệ ORM V1** belongsTo `Users` foreignKey `user_id`, joinType `INNER` L51<br>belongsTo `Roles` foreignKey `role_id`, joinType `INNER` L55

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `user_id` | `bigint UNSIGNED NOT NULL` | — |
| `role_id` | `bigint UNSIGNED NOT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (user_id, role_id) USING BTREE`
- `INDEX idx_user_roles_role(role_id ASC) USING BTREE`
- `CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE ON UPDATE RESTRICT`
- `CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE RESTRICT`

## users

[hrm.sql:2233](../../data/reference/hrm.sql#L2233) · [DDL Core Starter](../../data/starter_system.sql) · [src/Model/Table/UsersTable.php](../../../hrm/src/Model/Table/UsersTable.php) · [src/Model/Entity/User.php](../../../hrm/src/Model/Entity/User.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 10 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** hasMany `UserRoles` foreignKey `user_id` L53<br>belongsToMany `Roles` foreignKey `user_id`, targetForeignKey `role_id`, joinTable `user_roles` L59

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `bigint UNSIGNED NOT NULL AUTO_INCREMENT` | — |
| `employee_id` | `bigint UNSIGNED NULL DEFAULT NULL` | — |
| `username` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `password` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `email` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `full_name` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | — |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | — |
| `last_login` | `datetime NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `UNIQUE INDEX uq_users_username(username ASC) USING BTREE`
- `UNIQUE INDEX uq_users_email(email ASC) USING BTREE`
- `UNIQUE INDEX uq_users_employee(employee_id ASC) USING BTREE`
- `INDEX idx_users_active(is_active ASC) USING BTREE`

## wards

[hrm.sql:2255](../../data/reference/hrm.sql#L2255) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/WardsTable.php](../../../hrm/src/Model/Table/WardsTable.php) · [src/Model/Entity/Ward.php](../../../hrm/src/Model/Entity/Ward.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 14 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Districts` foreignKey `district_id` L50

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | — |
| `district_id` | `int NULL DEFAULT NULL` | — |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `ins_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `tax_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `full_address` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | — |
| `order_no` | `int NULL DEFAULT NULL` | — |
| `created_by` | `int NULL DEFAULT NULL` | — |
| `modified_by` | `int NULL DEFAULT NULL` | — |
| `created` | `datetime NULL DEFAULT NULL` | — |
| `modified` | `datetime NULL DEFAULT NULL` | — |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | — |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_wards_district_id(district_id ASC) USING BTREE`
- `INDEX idx_wards_code(code ASC) USING BTREE`

## work_histories

[hrm.sql:2279](../../data/reference/hrm.sql#L2279) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/WorkHistoriesTable.php](../../../hrm/src/Model/Table/WorkHistoriesTable.php) · [src/Model/Entity/WorkHistory.php](../../../hrm/src/Model/Entity/WorkHistory.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 31 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `AttGradeTypes` foreignKey `att_grade_type_id` L55<br>hasMany `Attendances` foreignKey `work_history_id` L58

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Khóa chính lịch sử công tác |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã lịch sử công tác |
| `employee_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhân viên tại bản ghi lịch sử |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên |
| `employee_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nhân viên |
| `payroll_table_id` | `int UNSIGNED NULL DEFAULT NULL` | ID bảng lương áp dụng |
| `payroll_group_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhóm tính lương |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phương thức tính công tại thời điểm lịch sử |
| `employee_level_id` | `int UNSIGNED NULL DEFAULT NULL` | ID cấp bậc nhân viên |
| `employee_group_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhóm nhân viên |
| `org_structure_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị trong cơ cấu tổ chức |
| `location_id` | `int UNSIGNED NULL DEFAULT NULL` | ID địa điểm làm việc |
| `job_title_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chức danh công việc |
| `position_id` | `int UNSIGNED NULL DEFAULT NULL` | ID vị trí công tác |
| `direct_supervisor_id` | `int UNSIGNED NULL DEFAULT NULL` | ID người quản lý trực tiếp |
| `senior_manager_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quản lý cấp cao |
| `labor_form_id` | `int UNSIGNED NULL DEFAULT NULL` | ID hình thức lao động |
| `labor_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại lao động |
| `cost_center_id` | `int UNSIGNED NULL DEFAULT NULL` | ID trung tâm chi phí |
| `job_rotation_type` | `int UNSIGNED NULL DEFAULT NULL` | ID loại điều chuyển công tác; tên gốc không có ID |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày có hiệu lực thay đổi công tác |
| `date_expiry` | `datetime NULL DEFAULT NULL` | Ngày hết hiệu lực thông tin công tác |
| `date_quit` | `datetime NULL DEFAULT NULL` | Ngày nhân viên nghỉ việc theo lịch sử |
| `reason_resign_id` | `int UNSIGNED NULL DEFAULT NULL` | ID lý do nghỉ việc |
| `other_reason_resign` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung lý do nghỉ việc khác |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo trong hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật trong hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo bản ghi |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian cập nhật bản ghi |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Cờ xóa mềm: 0 chưa xóa, 1 đã xóa |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_work_histories_1(employee_id ASC, date_effective ASC) USING BTREE`
- `INDEX idx_work_histories_2(org_structure_id ASC, date_effective ASC) USING BTREE`
- `INDEX idx_work_histories_3(att_grade_type_id ASC) USING BTREE`
- `INDEX idx_work_histories_4(is_deleted ASC) USING BTREE`

## workdays

[hrm.sql:2322](../../data/reference/hrm.sql#L2322) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql) · [src/Model/Table/WorkdaysTable.php](../../../hrm/src/Model/Table/WorkdaysTable.php) · [src/Model/Entity/Workday.php](../../../hrm/src/Model/Entity/Workday.php)

- **Bảng vật lý** InnoDB, utf8mb4, utf8mb4_unicode_ci. 29 cột, 1 cột AUTO_INCREMENT. PK `id`.
- **Quan hệ ORM V1** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `Shifts` foreignKey `shift_id`, joinType `LEFT` L25

| Cột | Định nghĩa vật lý | COMMENT nguồn |
| --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | ID ngày công |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã ngày công |
| `data_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Phân loại Valid / MissIn / MissOut / MissInOut / Extraordinary |
| `workday_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại ngày Workday / Weekend / Holiday |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên |
| `work_date` | `datetime NULL DEFAULT NULL` | Ngày làm việc |
| `in_time` | `datetime NULL DEFAULT NULL` | Giờ vào đã xử lý |
| `out_time` | `datetime NULL DEFAULT NULL` | Giờ ra đã xử lý |
| `in_time_root` | `datetime NULL DEFAULT NULL` | Giờ vào trước khi xử lý |
| `out_time_root` | `datetime NULL DEFAULT NULL` | Giờ ra trước khi xử lý |
| `shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc |
| `late_min` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút đi trễ gốc |
| `early_min` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút về sớm gốc |
| `late_min_round` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút đi trễ theo công thức |
| `early_min_round` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút về sớm theo công thức |
| `pregnancy_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ chế độ thai kỳ |
| `weekend_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ ngày nghỉ |
| `weekend_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ đêm ngày nghỉ |
| `holiday_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ ngày lễ |
| `holiday_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ đêm ngày lễ |
| `leave_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại nghỉ tự động |
| `work_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ làm thực tế |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nguồn Machine / Manual |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo hệ thống cũ |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người sửa hệ thống cũ |
| `created` | `datetime NULL DEFAULT NULL` | Thời gian tạo |
| `modified` | `datetime NULL DEFAULT NULL` | Thời gian sửa |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Trạng thái xóa mềm |

**Khóa, indexes và ràng buộc vật lý**

- `PRIMARY KEY (id) USING BTREE`
- `INDEX idx_workdays_emp_date(employee_id ASC, work_date ASC) USING BTREE`
- `INDEX idx_workdays_date_status(work_date ASC, status ASC, is_deleted ASC) USING BTREE`
- `INDEX idx_workdays_shift(shift_id ASC) USING BTREE`


## DDL vật lý trong repository

- 72 bảng nghiệp vụ dùng [DDL trích từ V1](../../data/hrm_v1_business_schema.sql), gồm 1408 cột, 12 unique index ngoài PK, 246 index thường và 0 FK. Cột, index, default và comment giữ theo nguồn, bỏ bộ đếm runtime và lệnh ngoài CREATE TABLE.
- 6 bảng Core dùng [DDL Starter](../../data/starter_system.sql). Xem chênh lệch với V1 ở [đối chiếu](database-comparison.md). DemoCategories, sessions và i18n là [mẫu Demo](../../data/demo_categories.sql), [sessions](../../config/schema/sessions.sql) và [i18n](../../config/schema/i18n.sql), nằm ngoài số 78 của bản dump.
