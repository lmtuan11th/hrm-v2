# Phase 1 — Hồ sơ bằng chứng schema từng bảng

77 Table/Entity nguồn. Các field tổng hợp từ khai báo ORM, annotation, mass assignment và Validator. Kiểu và null trong annotation là hợp đồng ứng dụng PHP. DDL vật lý trong repo được liệt kê riêng. Tên cột và ràng buộc ở DB thực tế cần export schema-only. Fixture dùng để định vị nguồn kiểm thử, dữ liệu mẫu không được chép vào tài liệu. [So sánh database](database-comparison.md)

## app_contract_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** AppendixContracts. [AppContractTypes](../requirements/app-contract-types.md).
- **Associations** hasMany `AppendixContracts` foreignKey `appendix_contract_type_id` L20.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | integer L27 | — |
| `code` | `string\|null` L12 | — | L34 |
| `app_contract_type_name` | `string\|null` L13 | — | L35 |
| `description` | `string\|null` L14 | — | L36 |
| `export_id` | `int\|null` L15 | — | L37 |
| `created_by` | `string\|null` L16 | — | L38 |
| `modified_by` | `string\|null` L17 | — | L39 |
| `created` | `\Cake\I18n\DateTime\|null` L18 | — | L40 |
| `modified` | `\Cake\I18n\DateTime\|null` L19 | — | L41 |
| `is_deleted` | `bool\|null` L20 | — | L42 |

Nguồn [src/Model/Table/AppContractTypesTable.php](../../../hrm/src/Model/Table/AppContractTypesTable.php) · [src/Model/Entity/AppContractType.php](../../../hrm/src/Model/Entity/AppContractType.php) · [tests/Fixture/AppContractTypesFixture.php](../../../hrm/tests/Fixture/AppContractTypesFixture.php).

## appendix_contracts

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** AppendixContracts. [AppendixContracts](../requirements/appendix-contracts.md).
- **Associations** belongsTo `Contracts` className `Contracts`, foreignKey `contract_id`, joinType `LEFT` L20<br>belongsTo `Employees` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L25<br>belongsTo `AppContractTypes` className `AppContractTypes`, foreignKey `appendix_contract_type_id`, joinType `LEFT` L30<br>belongsTo `WorkHistories` className `WorkHistories`, foreignKey `work_history_id`, joinType `LEFT` L35<br>belongsTo `Signers` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L40<br>belongsTo `SalaryRanks` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L45<br>belongsTo `SalaryRankDetails` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | integer L59 | — |
| `code` | `string\|null` L12 | — | L70 |
| `employee_id` | `int\|null` L13 | — | L71 |
| `work_history_id` | `int\|null` L14 | — | L72 |
| `contract_id` | `int\|null` L15 | requirePresence L62, notEmptyString L63 | L73 |
| `appendix_contract_type_id` | `int\|null` L16 | requirePresence L65, notEmptyString L66 | L74 |
| `date_effect` | `\Cake\I18n\DateTime\|null` L17 | requirePresence L68, notEmptyDateTime L69 | L75 |
| `date_end` | `\Cake\I18n\DateTime\|null` L18 | allowEmptyDateTime L70 | L76 |
| `date_signed` | `\Cake\I18n\DateTime\|null` L19 | allowEmptyDateTime L71 | L77 |
| `employee_signed_id` | `int\|null` L20 | — | L78 |
| `salary_rank_id` | `int\|null` L21 | — | L79 |
| `salary_rank_detail_id` | `int\|null` L22 | — | L80 |
| `basic_salary` | `string\|null` L23 | — | L81 |
| `salary_currency_id` | `int\|null` L24 | — | L82 |
| `insurance_salary` | `string\|null` L25 | — | L83 |
| `ins_sal_currency_id` | `int\|null` L26 | — | L84 |
| `personal_rate` | `string\|null` L27 | — | L85 |
| `allowance_currency_id1` | `int\|null` L28 | — | L86 |
| `allowance_value1` | `string\|null` L29 | — | L87 |
| `allowance_currency_id2` | `int\|null` L30 | — | L88 |
| `allowance_value2` | `string\|null` L31 | — | L89 |
| `allowance_currency_id3` | `int\|null` L32 | — | L90 |
| `allowance_value3` | `string\|null` L33 | — | L91 |
| `allowance_currency_id4` | `int\|null` L34 | — | L92 |
| `allowance_value4` | `string\|null` L35 | — | L93 |
| `allowance_currency_id5` | `int\|null` L36 | — | L94 |
| `allowance_value5` | `string\|null` L37 | — | L95 |
| `allowance_currency_id6` | `int\|null` L38 | — | L96 |
| `allowance_value6` | `string\|null` L39 | — | L97 |
| `allowance_currency_id7` | `int\|null` L40 | — | L98 |
| `allowance_value7` | `string\|null` L41 | — | L99 |
| `allowance_currency_id8` | `int\|null` L42 | — | L100 |
| `allowance_value8` | `string\|null` L43 | — | L101 |
| `allowance_currency_id9` | `int\|null` L44 | — | L102 |
| `allowance_value9` | `string\|null` L45 | — | L103 |
| `description` | `string\|null` L46 | — | L104 |
| `created_by` | `string\|null` L47 | — | L105 |
| `modified_by` | `string\|null` L48 | — | L106 |
| `created` | `\Cake\I18n\DateTime\|null` L49 | — | L107 |
| `modified` | `\Cake\I18n\DateTime\|null` L50 | — | L108 |
| `is_deleted` | `bool\|null` L51 | — | L109 |
| `file_attached` | `string\|null` L52 | — | L110 |
| `employee` | — | — | L111 |
| `work_history` | — | — | L112 |
| `contract` | — | — | L113 |

Nguồn [src/Model/Table/AppendixContractsTable.php](../../../hrm/src/Model/Table/AppendixContractsTable.php) · [src/Model/Entity/AppendixContract.php](../../../hrm/src/Model/Entity/AppendixContract.php) · [tests/Fixture/AppendixContractsFixture.php](../../../hrm/tests/Fixture/AppendixContractsFixture.php).

## att_grade_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** AttGradeTypes. [AttGradeTypes](../requirements/att-grade-types.md).
- **Associations** belongsTo `MissInOutLeave` className `LeaveTypes`, foreignKey `miss_in_out_leave_id`, joinType `LEFT` L17<br>belongsTo `PregnantLeave` className `LeaveTypes`, foreignKey `pregnant_leave_id`, joinType `LEFT` L22<br>belongsTo `BusinessLeave` className `LeaveTypes`, foreignKey `business_leave_id`, joinType `LEFT` L27<br>belongsTo `HolidayLeave` className `LeaveTypes`, foreignKey `holiday_leave_id`, joinType `LEFT` L32<br>hasMany `AttGrades` foreignKey `att_grade_type_id` L37.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L44 | L13 |
| `att_grade_name` | — | notEmptyString L45 | L14 |
| `std_work_day` | — | — | L15 |
| `w_from` | — | — | L16 |
| `w_end` | — | — | L17 |
| `ot_from` | — | — | L18 |
| `ot_end` | — | — | L19 |
| `l_from` | — | — | L20 |
| `l_end` | — | — | L21 |
| `w_closed` | — | — | L22 |
| `w_deposit` | — | — | L23 |
| `method_count_type` | — | — | L24 |
| `min_work_day` | — | — | L25 |
| `tracking_method_type` | — | — | L26 |
| `is_overtime` | — | — | L27 |
| `annual_leave_on_year` | — | — | L28 |
| `annual_seniority_year` | — | — | L29 |
| `annual_seniority_type` | — | — | L30 |
| `annual_leave_formula` | — | — | L31 |
| `is_annual_probation` | — | — | L32 |
| `annual_is_advance` | — | — | L33 |
| `annual_advance_no` | — | — | L34 |
| `shift_monday_id` | — | — | L35 |
| `shift_tuesday_id` | — | — | L36 |
| `shift_wednesday_id` | — | — | L37 |
| `shift_thursday_id` | — | — | L38 |
| `shift_friday_id` | — | — | L39 |
| `shift_saturday_id` | — | — | L40 |
| `shift_sunday_id` | — | — | L41 |
| `late_min_formular` | — | — | L42 |
| `early_min_formular` | — | — | L43 |
| `miss_in_out_leave_id` | — | — | L44 |
| `pregnant_leave_id` | — | — | L45 |
| `business_leave_id` | — | — | L46 |
| `holiday_leave_id` | — | — | L47 |
| `night_shift_formular` | — | — | L48 |
| `description` | — | — | L49 |

Nguồn [src/Model/Table/AttGradeTypesTable.php](../../../hrm/src/Model/Table/AttGradeTypesTable.php) · [src/Model/Entity/AttGradeType.php](../../../hrm/src/Model/Entity/AttGradeType.php) · [tests/Fixture/AttGradeTypesFixture.php](../../../hrm/tests/Fixture/AttGradeTypesFixture.php).

## att_grades

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** AttGrades. [AttGrades](../requirements/att-grades.md).
- **Associations** belongsTo `Employee` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L17<br>belongsTo `AttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L22.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `date_effective` | — | notEmptyString L31 | L16 |
| `code` | — | — | L13 |
| `employee_id` | — | — | L14 |
| `att_grade_type_id` | — | — | L15 |
| `description` | — | — | L17 |

Nguồn [src/Model/Table/AttGradesTable.php](../../../hrm/src/Model/Table/AttGradesTable.php) · [src/Model/Entity/AttGrade.php](../../../hrm/src/Model/Entity/AttGrade.php) · [tests/Fixture/AttGradesFixture.php](../../../hrm/tests/Fixture/AttGradesFixture.php).

## attendance_items

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L47.
- **Consumer** Attendances, AttendanceCalculationService, DutyCreditEngine. [AttendanceItems](../requirements/attendance-items.md).
- **Associations** belongsTo `Attendances` foreignKey `attendance_id` L51<br>belongsTo `Shifts` foreignKey `shift_id` L54.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L68, maxLength L69, allowEmptyString L70 | L73 |
| `attendance_id` | `int\|null` L13 | nonNegativeInteger L73, allowEmptyString L74 | L74 |
| `attendance_date` | `\Cake\I18n\DateTime\|null` L14 | dateTime L77, allowEmptyDateTime L78 | L75 |
| `workday_type` | `string\|null` L15 | scalar L81, maxLength L82, allowEmptyString L83 | L76 |
| `first_time_in` | `\Cake\I18n\DateTime\|null` L16 | dateTime L86, allowEmptyDateTime L87 | L77 |
| `last_time_out` | `\Cake\I18n\DateTime\|null` L17 | dateTime L90, allowEmptyDateTime L91 | L78 |
| `break_time_start` | `\Cake\I18n\DateTime\|null` L18 | dateTime L94, allowEmptyDateTime L95 | L79 |
| `break_time_end` | `\Cake\I18n\DateTime\|null` L19 | dateTime L98, allowEmptyDateTime L99 | L80 |
| `shift_id` | `int\|null` L20 | nonNegativeInteger L102, allowEmptyString L103 | L81 |
| `late_min` | `string\|null` L21 | decimal L106, allowEmptyString L107 | L82 |
| `early_min` | `string\|null` L22 | decimal L110, allowEmptyString L111 | L83 |
| `late_min_round` | `string\|null` L23 | decimal L114, allowEmptyString L115 | L84 |
| `early_min_round` | `string\|null` L24 | decimal L118, allowEmptyString L119 | L85 |
| `work_hours` | `string\|null` L25 | decimal L122, allowEmptyString L123 | L86 |
| `un_paid_leave_hours` | `string\|null` L26 | decimal L126, allowEmptyString L127 | L87 |
| `paid_leave_hours` | `string\|null` L27 | decimal L130, allowEmptyString L131 | L88 |
| `work_paid_hours` | `string\|null` L28 | decimal L134, allowEmptyString L135 | L89 |
| `night_shift_hours` | `string\|null` L29 | decimal L138, allowEmptyString L139 | L90 |
| `weekend_hours` | `string\|null` L30 | decimal L142, allowEmptyString L143 | L91 |
| `weekend_night_hours` | `string\|null` L31 | decimal L146, allowEmptyString L147 | L92 |
| `holiday_hours` | `string\|null` L32 | decimal L150, allowEmptyString L151 | L93 |
| `holiday_night_hours` | `string\|null` L33 | decimal L154, allowEmptyString L155 | L94 |
| `is_holiday` | `bool\|null` L34 | boolean L158, allowEmptyString L159 | L95 |
| `late_early_count` | `int\|null` L35 | integer L162, allowEmptyString L163 | L96 |
| `leave_type_id1` | `int\|null` L36 | nonNegativeInteger L166, allowEmptyString L167 | L97 |
| `leave_type_id2` | `int\|null` L37 | nonNegativeInteger L170, allowEmptyString L171 | L98 |
| `leave_type_id3` | `int\|null` L38 | nonNegativeInteger L174, allowEmptyString L175 | L99 |
| `leave_hours1` | `string\|null` L39 | decimal L178, allowEmptyString L179 | L100 |
| `leave_hours2` | `string\|null` L40 | decimal L182, allowEmptyString L183 | L101 |
| `leave_hours3` | `string\|null` L41 | decimal L186, allowEmptyString L187 | L102 |
| `overtime_type_id1` | `int\|null` L42 | nonNegativeInteger L190, allowEmptyString L191 | L103 |
| `overtime_type_id2` | `int\|null` L43 | nonNegativeInteger L194, allowEmptyString L195 | L104 |
| `overtime_type_id3` | `int\|null` L44 | nonNegativeInteger L198, allowEmptyString L199 | L105 |
| `overtime_type_id4` | `int\|null` L45 | nonNegativeInteger L202, allowEmptyString L203 | L106 |
| `overtime_hours1` | `string\|null` L46 | decimal L206, allowEmptyString L207 | L107 |
| `overtime_hours2` | `string\|null` L47 | decimal L210, allowEmptyString L211 | L108 |
| `overtime_hours3` | `string\|null` L48 | decimal L214, allowEmptyString L215 | L109 |
| `overtime_hours4` | `string\|null` L49 | decimal L218, allowEmptyString L219 | L110 |
| `pregnancy_hours` | `string\|null` L50 | decimal L222, allowEmptyString L223 | L111 |
| `description` | `string\|null` L51 | scalar L226, maxLength L227, allowEmptyString L228 | L112 |
| `created_by` | `string\|null` L52 | scalar L231, maxLength L232, allowEmptyString L233 | L113 |
| `modified_by` | `string\|null` L53 | scalar L236, maxLength L237, allowEmptyString L238 | L114 |
| `created` | `\Cake\I18n\DateTime\|null` L54 | — | L115 |
| `modified` | `\Cake\I18n\DateTime\|null` L55 | — | L116 |
| `is_deleted` | `bool\|null` L56 | boolean L241, allowEmptyString L242 | L117 |
| `attendance` | — | — | L118 |
| `shift` | — | — | L119 |

Nguồn [src/Model/Table/AttendanceItemsTable.php](../../../hrm/src/Model/Table/AttendanceItemsTable.php) · [src/Model/Entity/AttendanceItem.php](../../../hrm/src/Model/Entity/AttendanceItem.php) · [tests/Fixture/AttendanceItemsFixture.php](../../../hrm/tests/Fixture/AttendanceItemsFixture.php).

## attendance_logs

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** WorkdayAnalysisService. [AttendanceLogs](../requirements/attendance-logs.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L64, maxLength L65, allowEmptyString L66 | L42 |
| `employee_id` | `int\|null` L13 | nonNegativeInteger L69, allowEmptyString L70 | L43 |
| `card_code` | `string\|null` L14 | scalar L73, maxLength L74, allowEmptyString L75 | L44 |
| `machine_no` | `string\|null` L15 | scalar L78, maxLength L79, allowEmptyString L80 | L45 |
| `location` | `string\|null` L16 | scalar L83, maxLength L84, allowEmptyString L85 | L46 |
| `time_log` | `\Cake\I18n\DateTime\|null` L17 | dateTime L88, allowEmptyDateTime L89 | L47 |
| `log_type` | `string\|null` L18 | scalar L92, maxLength L93, allowEmptyString L94 | L48 |
| `status_type` | `string\|null` L19 | scalar L97, maxLength L98, allowEmptyString L99 | L49 |
| `miss_scan_reason_id` | `int\|null` L20 | nonNegativeInteger L102, allowEmptyString L103 | L50 |
| `description` | `string\|null` L21 | scalar L106, maxLength L107, allowEmptyString L108 | L51 |
| `created_by` | `string\|null` L22 | scalar L111, maxLength L112, allowEmptyString L113 | L52 |
| `modified_by` | `string\|null` L23 | scalar L116, maxLength L117, allowEmptyString L118 | L53 |
| `created` | `\Cake\I18n\DateTime\|null` L24 | — | L54 |
| `modified` | `\Cake\I18n\DateTime\|null` L25 | — | L55 |
| `is_deleted` | `bool\|null` L26 | boolean L121, allowEmptyString L122 | L56 |
| `employee` | — | — | L57 |

Nguồn [src/Model/Table/AttendanceLogsTable.php](../../../hrm/src/Model/Table/AttendanceLogsTable.php) · [src/Model/Entity/AttendanceLog.php](../../../hrm/src/Model/Entity/AttendanceLog.php) · [tests/Fixture/AttendanceLogsFixture.php](../../../hrm/tests/Fixture/AttendanceLogsFixture.php).

## attendances

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L48.
- **Consumer** Attendances. [Attendances](../requirements/attendances.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `WorkHistories` foreignKey `work_history_id` L55<br>hasMany `AttendanceItems` foreignKey `attendance_id` L58.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L72, maxLength L73, allowEmptyString L74 | L86 |
| `attendance_month` | `\Cake\I18n\DateTime\|null` L13 | dateTime L77, allowEmptyDateTime L78 | L87 |
| `employee_id` | `int\|null` L14 | nonNegativeInteger L81, allowEmptyString L82 | L88 |
| `work_history_id` | `int\|null` L15 | nonNegativeInteger L85, allowEmptyString L86 | L89 |
| `std_work_day` | `string\|null` L16 | decimal L89, allowEmptyString L90 | L90 |
| `real_work_day` | `string\|null` L17 | decimal L93, allowEmptyString L94 | L91 |
| `paid_work_day` | `string\|null` L18 | decimal L97, allowEmptyString L98 | L92 |
| `night_shift_hours` | `string\|null` L19 | decimal L101, allowEmptyString L102 | L93 |
| `weekend_hours` | `string\|null` L20 | decimal L105, allowEmptyString L106 | L94 |
| `weekend_night_hours` | `string\|null` L21 | decimal L109, allowEmptyString L110 | L95 |
| `holiday_hours` | `string\|null` L22 | decimal L113, allowEmptyString L114 | L96 |
| `holiday_night_hours` | `string\|null` L23 | decimal L117, allowEmptyString L118 | L97 |
| `paid_leave_hours` | `string\|null` L24 | decimal L121, allowEmptyString L122 | L98 |
| `un_paid_leave_hours` | `string\|null` L25 | decimal L125, allowEmptyString L126 | L99 |
| `leave_type_id1` | `int\|null` L26 | nonNegativeInteger L129, allowEmptyString L130 | L100 |
| `leave_type_id2` | `int\|null` L27 | nonNegativeInteger L133, allowEmptyString L134 | L101 |
| `leave_type_id3` | `int\|null` L28 | nonNegativeInteger L137, allowEmptyString L138 | L102 |
| `leave_type_id4` | `int\|null` L29 | nonNegativeInteger L141, allowEmptyString L142 | L103 |
| `leave_type_id5` | `int\|null` L30 | nonNegativeInteger L145, allowEmptyString L146 | L104 |
| `leave_type_id6` | `int\|null` L31 | nonNegativeInteger L149, allowEmptyString L150 | L105 |
| `leave_hours1` | `string\|null` L32 | decimal L153, allowEmptyString L154 | L106 |
| `leave_hours2` | `string\|null` L33 | decimal L157, allowEmptyString L158 | L107 |
| `leave_hours3` | `string\|null` L34 | decimal L161, allowEmptyString L162 | L108 |
| `leave_hours4` | `string\|null` L35 | decimal L165, allowEmptyString L166 | L109 |
| `leave_hours5` | `string\|null` L36 | decimal L169, allowEmptyString L170 | L110 |
| `leave_hours6` | `string\|null` L37 | decimal L173, allowEmptyString L174 | L111 |
| `overtime_type_id1` | `int\|null` L38 | nonNegativeInteger L177, allowEmptyString L178 | L112 |
| `overtime_type_id2` | `int\|null` L39 | nonNegativeInteger L181, allowEmptyString L182 | L113 |
| `overtime_type_id3` | `int\|null` L40 | nonNegativeInteger L185, allowEmptyString L186 | L114 |
| `overtime_type_id4` | `int\|null` L41 | nonNegativeInteger L189, allowEmptyString L190 | L115 |
| `overtime_type_id5` | `int\|null` L42 | nonNegativeInteger L193, allowEmptyString L194 | L116 |
| `overtime_type_id6` | `int\|null` L43 | nonNegativeInteger L197, allowEmptyString L198 | L117 |
| `overtime_type_id7` | `int\|null` L44 | nonNegativeInteger L201, allowEmptyString L202 | L118 |
| `overtime_type_id8` | `int\|null` L45 | nonNegativeInteger L205, allowEmptyString L206 | L119 |
| `overtime_hours1` | `string\|null` L46 | decimal L209, allowEmptyString L210 | L120 |
| `overtime_hours2` | `string\|null` L47 | decimal L213, allowEmptyString L214 | L121 |
| `overtime_hours3` | `string\|null` L48 | decimal L217, allowEmptyString L218 | L122 |
| `overtime_hours4` | `string\|null` L49 | decimal L221, allowEmptyString L222 | L123 |
| `overtime_hours5` | `string\|null` L50 | decimal L225, allowEmptyString L226 | L124 |
| `overtime_hours6` | `string\|null` L51 | decimal L229, allowEmptyString L230 | L125 |
| `overtime_hours7` | `string\|null` L52 | decimal L233, allowEmptyString L234 | L126 |
| `overtime_hours8` | `string\|null` L53 | decimal L237, allowEmptyString L238 | L127 |
| `sick_day_taken` | `string\|null` L54 | decimal L241, allowEmptyString L242 | L128 |
| `sick_day_remain` | `string\|null` L55 | decimal L245, allowEmptyString L246 | L129 |
| `anl_day_available` | `string\|null` L56 | decimal L249, allowEmptyString L250 | L130 |
| `anl_day_addin` | `string\|null` L57 | decimal L253, allowEmptyString L254 | L131 |
| `anl_day_using` | `string\|null` L58 | decimal L257, allowEmptyString L258 | L132 |
| `anl_day_remain` | `string\|null` L59 | decimal L261, allowEmptyString L262 | L133 |
| `late_hours` | `string\|null` L60 | decimal L265, allowEmptyString L266 | L134 |
| `early_hours` | `string\|null` L61 | decimal L269, allowEmptyString L270 | L135 |
| `late_early_count` | `int\|null` L62 | integer L273, allowEmptyString L274 | L136 |
| `description` | `string\|null` L63 | scalar L277, maxLength L278, allowEmptyString L279 | L137 |
| `created_by` | `string\|null` L64 | scalar L282, maxLength L283, allowEmptyString L284 | L138 |
| `modified_by` | `string\|null` L65 | scalar L287, maxLength L288, allowEmptyString L289 | L139 |
| `created` | `\Cake\I18n\DateTime\|null` L66 | — | L140 |
| `modified` | `\Cake\I18n\DateTime\|null` L67 | — | L141 |
| `is_deleted` | `bool\|null` L68 | boolean L292, allowEmptyString L293 | L142 |
| `employee` | — | — | L143 |
| `work_history` | — | — | L144 |

Nguồn [src/Model/Table/AttendancesTable.php](../../../hrm/src/Model/Table/AttendancesTable.php) · [src/Model/Entity/Attendance.php](../../../hrm/src/Model/Entity/Attendance.php) · [tests/Fixture/AttendancesFixture.php](../../../hrm/tests/Fixture/AttendancesFixture.php).

## banks

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L44.
- **Consumer** EmployeeBankAccounts. [Banks](../requirements/banks.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L58, maxLength L59, allowEmptyString L60 | L34 |
| `bank_name` | `string\|null` L13 | scalar L63, maxLength L64, allowEmptyString L65 | L35 |
| `bank_type` | `string\|null` L14 | scalar L68, maxLength L69, allowEmptyString L70 | L36 |
| `description` | `string\|null` L15 | scalar L73, maxLength L74, allowEmptyString L75 | L37 |
| `created_by` | `string\|null` L16 | scalar L78, maxLength L79, allowEmptyString L80 | L38 |
| `modified_by` | `string\|null` L17 | scalar L83, maxLength L84, allowEmptyString L85 | L39 |
| `created` | `\Cake\I18n\DateTime\|null` L18 | — | L40 |
| `modified` | `\Cake\I18n\DateTime\|null` L19 | — | L41 |
| `is_deleted` | `bool\|null` L20 | boolean L88, allowEmptyString L89 | L42 |

Nguồn [src/Model/Table/BanksTable.php](../../../hrm/src/Model/Table/BanksTable.php) · [src/Model/Entity/Bank.php](../../../hrm/src/Model/Entity/Bank.php) · [tests/Fixture/BanksFixture.php](../../../hrm/tests/Fixture/BanksFixture.php).

## business_trip_costs

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** BusinessTrips ORM. [BusinessTripCosts](../requirements/business-trip-costs.md).
- **Associations** belongsTo `BusinessTrips` foreignKey `business_trip_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L64, maxLength L65, allowEmptyString L66 | L40 |
| `business_trip_id` | `int\|null` L13 | nonNegativeInteger L69, allowEmptyString L70 | L41 |
| `business_cost_id` | `int\|null` L14 | nonNegativeInteger L73, allowEmptyString L74 | L42 |
| `cost_submited` | `string\|null` L15 | decimal L77, allowEmptyString L78 | L43 |
| `cost_approved` | `string\|null` L16 | decimal L81, allowEmptyString L82 | L44 |
| `cost_payment` | `string\|null` L17 | decimal L85, allowEmptyString L86 | L45 |
| `currency_id` | `int\|null` L18 | nonNegativeInteger L89, allowEmptyString L90 | L46 |
| `description` | `string\|null` L19 | scalar L93, maxLength L94, allowEmptyString L95 | L47 |
| `created_by` | `string\|null` L20 | scalar L98, maxLength L99, allowEmptyString L100 | L48 |
| `modified_by` | `string\|null` L21 | scalar L103, maxLength L104, allowEmptyString L105 | L49 |
| `created` | `\Cake\I18n\DateTime\|null` L22 | — | L50 |
| `modified` | `\Cake\I18n\DateTime\|null` L23 | — | L51 |
| `is_deleted` | `bool\|null` L24 | boolean L108, allowEmptyString L109 | L52 |
| `business_trip` | — | — | L53 |

Nguồn [src/Model/Table/BusinessTripCostsTable.php](../../../hrm/src/Model/Table/BusinessTripCostsTable.php) · [src/Model/Entity/BusinessTripCost.php](../../../hrm/src/Model/Entity/BusinessTripCost.php) · [tests/Fixture/BusinessTripCostsFixture.php](../../../hrm/tests/Fixture/BusinessTripCostsFixture.php).

## business_trip_employees

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L47.
- **Consumer** BusinessTrips ORM. [BusinessTripEmployees](../requirements/business-trip-employees.md).
- **Associations** belongsTo `BusinessTrips` foreignKey `business_trip_id` L51<br>belongsTo `Employees` foreignKey `employee_id` L54.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L68, maxLength L69, allowEmptyString L70 | L42 |
| `business_trip_id` | `int\|null` L13 | nonNegativeInteger L73, allowEmptyString L74 | L43 |
| `employee_id` | `int\|null` L14 | nonNegativeInteger L77, allowEmptyString L78 | L44 |
| `is_required_visa` | `bool\|null` L15 | boolean L81, allowEmptyString L82 | L45 |
| `date_issued` | `\Cake\I18n\DateTime\|null` L16 | dateTime L85, allowEmptyDateTime L86 | L46 |
| `date_expiry` | `\Cake\I18n\DateTime\|null` L17 | dateTime L89, allowEmptyDateTime L90 | L47 |
| `business_cost` | `string\|null` L18 | decimal L93, allowEmptyString L94 | L48 |
| `currency_id` | `int\|null` L19 | nonNegativeInteger L97, allowEmptyString L98 | L49 |
| `description` | `string\|null` L20 | scalar L101, maxLength L102, allowEmptyString L103 | L50 |
| `created_by` | `string\|null` L21 | scalar L106, maxLength L107, allowEmptyString L108 | L51 |
| `modified_by` | `string\|null` L22 | scalar L111, maxLength L112, allowEmptyString L113 | L52 |
| `created` | `\Cake\I18n\DateTime\|null` L23 | — | L53 |
| `modified` | `\Cake\I18n\DateTime\|null` L24 | — | L54 |
| `is_deleted` | `bool\|null` L25 | boolean L116, allowEmptyString L117 | L55 |
| `business_trip` | — | — | L56 |
| `employee` | — | — | L57 |

Nguồn [src/Model/Table/BusinessTripEmployeesTable.php](../../../hrm/src/Model/Table/BusinessTripEmployeesTable.php) · [src/Model/Entity/BusinessTripEmployee.php](../../../hrm/src/Model/Entity/BusinessTripEmployee.php) · [tests/Fixture/BusinessTripEmployeesFixture.php](../../../hrm/tests/Fixture/BusinessTripEmployeesFixture.php).

## business_trips

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L52.
- **Consumer** Hai bước chấm công. [BusinessTrips](../requirements/business-trips.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id` L56<br>belongsTo `Countries` foreignKey `country_id` L59<br>belongsTo `Provinces` foreignKey `province_id` L62<br>belongsTo `Districts` foreignKey `district_id` L65<br>belongsTo `Wards` foreignKey `ward_id` L68<br>hasMany `BusinessTripCosts` foreignKey `business_trip_id` L71<br>hasMany `BusinessTripEmployees` foreignKey `business_trip_id` L74.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L88, maxLength L89, allowEmptyString L90 | L65 |
| `employee_id` | `int\|null` L13 | nonNegativeInteger L93, allowEmptyString L94 | L66 |
| `business_trip_name` | `string\|null` L14 | scalar L97, maxLength L98, allowEmptyString L99 | L67 |
| `business_type` | `string\|null` L15 | scalar L102, maxLength L103, allowEmptyString L104 | L68 |
| `proposed_by` | `int\|null` L16 | nonNegativeInteger L107, allowEmptyString L108 | L69 |
| `country_id` | `int\|null` L17 | nonNegativeInteger L111, allowEmptyString L112 | L70 |
| `province_id` | `int\|null` L18 | nonNegativeInteger L115, allowEmptyString L116 | L71 |
| `district_id` | `int\|null` L19 | nonNegativeInteger L119, allowEmptyString L120 | L72 |
| `ward_id` | `int\|null` L20 | nonNegativeInteger L123, allowEmptyString L124 | L73 |
| `address` | `string\|null` L21 | scalar L127, maxLength L128, allowEmptyString L129 | L74 |
| `inviter` | `string\|null` L22 | scalar L132, maxLength L133, allowEmptyString L134 | L75 |
| `date_from_plan` | `\Cake\I18n\DateTime\|null` L23 | dateTime L137, allowEmptyDateTime L138 | L76 |
| `date_end_plan` | `\Cake\I18n\DateTime\|null` L24 | dateTime L141, allowEmptyDateTime L142 | L77 |
| `date_start_actual` | `\Cake\I18n\DateTime\|null` L25 | dateTime L145, allowEmptyDateTime L146 | L78 |
| `date_end_actual` | `\Cake\I18n\DateTime\|null` L26 | dateTime L149, allowEmptyDateTime L150 | L79 |
| `total_business_cost` | `string\|null` L27 | decimal L153, allowEmptyString L154 | L80 |
| `currency_id` | `int\|null` L28 | nonNegativeInteger L157, allowEmptyString L158 | L81 |
| `is_required_visa` | `bool\|null` L29 | boolean L161, allowEmptyString L162 | L82 |
| `date_issued` | `\Cake\I18n\DateTime\|null` L30 | dateTime L165, allowEmptyDateTime L166 | L83 |
| `date_expiry` | `\Cake\I18n\DateTime\|null` L31 | dateTime L169, allowEmptyDateTime L170 | L84 |
| `status` | `string\|null` L32 | scalar L173, maxLength L174, allowEmptyString L175 | L85 |
| `is_send_mail` | `bool\|null` L33 | boolean L178, allowEmptyString L179 | L86 |
| `current_approve_by` | `int\|null` L34 | nonNegativeInteger L182, allowEmptyString L183 | L87 |
| `next_approve_by` | `int\|null` L35 | nonNegativeInteger L186, allowEmptyString L187 | L88 |
| `feedback_comment` | `string\|null` L36 | scalar L190, maxLength L191, allowEmptyString L192 | L89 |
| `reject_comment` | `string\|null` L37 | scalar L195, maxLength L196, allowEmptyString L197 | L90 |
| `description` | `string\|null` L38 | scalar L200, maxLength L201, allowEmptyString L202 | L91 |
| `created_by` | `string\|null` L39 | scalar L205, maxLength L206, allowEmptyString L207 | L92 |
| `modified_by` | `string\|null` L40 | scalar L210, maxLength L211, allowEmptyString L212 | L93 |
| `created` | `\Cake\I18n\DateTime\|null` L41 | — | L94 |
| `modified` | `\Cake\I18n\DateTime\|null` L42 | — | L95 |
| `is_deleted` | `bool\|null` L43 | boolean L215, allowEmptyString L216 | L96 |
| `employee` | — | — | L97 |
| `country` | — | — | L98 |
| `province` | — | — | L99 |
| `district` | — | — | L100 |
| `ward` | — | — | L101 |

Nguồn [src/Model/Table/BusinessTripsTable.php](../../../hrm/src/Model/Table/BusinessTripsTable.php) · [src/Model/Entity/BusinessTrip.php](../../../hrm/src/Model/Entity/BusinessTrip.php) · [tests/Fixture/BusinessTripsFixture.php](../../../hrm/tests/Fixture/BusinessTripsFixture.php).

## candidates

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L55.
- **Consumer** Employees form và OptionService. [Candidates](../requirements/candidates.md).
- **Associations** belongsTo `Countries` foreignKey `country_id` L59<br>belongsTo `Provinces` foreignKey `province_id` L62<br>belongsTo `Districts` foreignKey `district_id` L65<br>belongsTo `Wards` foreignKey `ward_id` L68<br>belongsTo `Educations` foreignKey `education_id` L71<br>belongsTo `Ethnics` foreignKey `ethnic_id` L74<br>belongsTo `Religions` foreignKey `religion_id` L77<br>belongsTo `Nationalities` foreignKey `nationality_id` L80<br>belongsTo `Graduations` foreignKey `graduation_id` L83<br>hasMany `Employees` foreignKey `candidate_id` L86.
- **Audit/cờ lưu trữ** `modified_by`, `created_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L100, maxLength L101, allowEmptyString L102 | L93 |
| `candidate_type` | `string\|null` L13 | scalar L105, maxLength L106, allowEmptyString L107 | L94 |
| `candidate_name` | `string\|null` L14 | scalar L110, maxLength L111, allowEmptyString L112 | L95 |
| `date_of_birth` | `\Cake\I18n\DateTime\|null` L15 | dateTime L115, allowEmptyDateTime L116 | L96 |
| `yob` | `int\|null` L16 | integer L119, allowEmptyString L120 | L97 |
| `place_of_birth` | `string\|null` L17 | scalar L123, maxLength L124, allowEmptyString L125 | L98 |
| `place_of_birth_id` | `int\|null` L18 | nonNegativeInteger L128, allowEmptyString L129 | L99 |
| `gender` | `string\|null` L19 | scalar L132, maxLength L133, allowEmptyString L134 | L100 |
| `id_number` | `string\|null` L20 | scalar L137, maxLength L138, allowEmptyString L139 | L101 |
| `date_id_number` | `\Cake\I18n\DateTime\|null` L21 | dateTime L142, allowEmptyDateTime L143 | L102 |
| `place_id_number` | `string\|null` L22 | scalar L146, maxLength L147, allowEmptyString L148 | L103 |
| `place_id_number_id` | `int\|null` L23 | nonNegativeInteger L151, allowEmptyString L152 | L104 |
| `cell_phone` | `string\|null` L24 | scalar L155, maxLength L156, allowEmptyString L157 | L105 |
| `email` | `string\|null` L25 | email L160, allowEmptyString L161 | L106 |
| `country_id` | `int\|null` L26 | nonNegativeInteger L164, allowEmptyString L165 | L107 |
| `province_id` | `int\|null` L27 | nonNegativeInteger L168, allowEmptyString L169 | L108 |
| `district_id` | `int\|null` L28 | nonNegativeInteger L172, allowEmptyString L173 | L109 |
| `ward_id` | `int\|null` L29 | nonNegativeInteger L176, allowEmptyString L177 | L110 |
| `address` | `string\|null` L30 | scalar L180, maxLength L181, allowEmptyString L182 | L111 |
| `tem_country_id` | `int\|null` L31 | nonNegativeInteger L185, allowEmptyString L186 | L112 |
| `tem_province_id` | `int\|null` L32 | nonNegativeInteger L189, allowEmptyString L190 | L113 |
| `tem_district_id` | `int\|null` L33 | nonNegativeInteger L193, allowEmptyString L194 | L114 |
| `tem_ward_id` | `int\|null` L34 | nonNegativeInteger L197, allowEmptyString L198 | L115 |
| `team_address` | `string\|null` L35 | scalar L201, maxLength L202, allowEmptyString L203 | L116 |
| `education_id` | `int\|null` L36 | nonNegativeInteger L206, allowEmptyString L207 | L117 |
| `candidate_source_id` | `int\|null` L37 | nonNegativeInteger L210, allowEmptyString L211 | L118 |
| `requisition_id` | `int\|null` L38 | nonNegativeInteger L214, allowEmptyString L215 | L119 |
| `years_of_experience` | `string\|null` L39 | decimal L218, allowEmptyString L219 | L120 |
| `achievements` | `string\|null` L40 | scalar L222, maxLength L223, allowEmptyString L224 | L121 |
| `strength` | `string\|null` L41 | scalar L227, maxLength L228, allowEmptyString L229 | L122 |
| `weakness` | `string\|null` L42 | scalar L232, maxLength L233, allowEmptyString L234 | L123 |
| `interests` | `string\|null` L43 | scalar L237, maxLength L238, allowEmptyString L239 | L124 |
| `picture` | `string\|null` L44 | scalar L242, maxLength L243, allowEmptyString L244 | L125 |
| `application_stage_id` | `int\|null` L45 | nonNegativeInteger L247, allowEmptyString L248 | L126 |
| `status` | `string\|null` L46 | scalar L251, maxLength L252, allowEmptyString L253 | L127 |
| `sal_current` | `string\|null` L47 | scalar L256, maxLength L257, allowEmptyString L258 | L128 |
| `sal_current_currency_id` | `int\|null` L48 | nonNegativeInteger L261, allowEmptyString L262 | L129 |
| `sal_expect` | `string\|null` L49 | scalar L265, maxLength L266, allowEmptyString L267 | L130 |
| `sal_expect_currency_id` | `int\|null` L50 | nonNegativeInteger L270, allowEmptyString L271 | L131 |
| `join_date_expect` | `\Cake\I18n\DateTime\|null` L51 | dateTime L274, allowEmptyDateTime L275 | L132 |
| `marital_status` | `string\|null` L52 | scalar L278, maxLength L279, allowEmptyString L280 | L133 |
| `ethnic_id` | `int\|null` L53 | nonNegativeInteger L283, allowEmptyString L284 | L134 |
| `religion_id` | `int\|null` L54 | nonNegativeInteger L287, allowEmptyString L288 | L135 |
| `nationality_id` | `int\|null` L55 | nonNegativeInteger L291, allowEmptyString L292 | L136 |
| `origin_country` | `string\|null` L56 | scalar L295, maxLength L296, allowEmptyString L297 | L137 |
| `origin_id` | `int\|null` L57 | nonNegativeInteger L300, allowEmptyString L301 | L138 |
| `graduation_id` | `int\|null` L58 | nonNegativeInteger L304, allowEmptyString L305 | L139 |
| `date_send_email` | `\Cake\I18n\DateTime\|null` L59 | dateTime L308, allowEmptyDateTime L309 | L140 |
| `is_analyse` | `bool\|null` L60 | boolean L312, allowEmptyString L313 | L141 |
| `file_attached` | `string\|null` L61 | scalar L316, maxLength L317, allowEmptyString L318 | L142 |
| `file_attached1` | `string\|null` L62 | scalar L321, maxLength L322, allowEmptyString L323 | L143 |
| `description` | `string\|null` L63 | scalar L326, maxLength L327, allowEmptyString L328 | L144 |
| `modified_by` | `string\|null` L64 | scalar L331, maxLength L332, allowEmptyString L333 | L145 |
| `created_by` | `string\|null` L65 | scalar L336, maxLength L337, allowEmptyString L338 | L146 |
| `created` | `\Cake\I18n\DateTime\|null` L66 | — | L147 |
| `modified` | `\Cake\I18n\DateTime\|null` L67 | — | L148 |
| `is_deleted` | `bool` L68 | boolean L341, notEmptyString L342 | L149 |
| `country` | — | — | L150 |
| `province` | — | — | L151 |
| `district` | — | — | L152 |
| `ward` | — | — | L153 |
| `education` | — | — | L154 |
| `ethnic` | — | — | L155 |
| `religion` | — | — | L156 |
| `nationality` | — | — | L157 |
| `graduation` | — | — | L158 |

Nguồn [src/Model/Table/CandidatesTable.php](../../../hrm/src/Model/Table/CandidatesTable.php) · [src/Model/Entity/Candidate.php](../../../hrm/src/Model/Entity/Candidate.php) · [tests/Fixture/CandidatesFixture.php](../../../hrm/tests/Fixture/CandidatesFixture.php).

## contract_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** Contracts. [ContractTypes](../requirements/contract-types.md).
- **Associations** hasMany `Contracts` foreignKey `contract_type_id` L20.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | integer L27 | — |
| `code` | `string\|null` L12 | — | L43 |
| `contract_type_name` | `string\|null` L13 | — | L44 |
| `contract_type` | `string\|null` L14 | — | L45 |
| `duration_month` | `string\|null` L15 | — | L46 |
| `description` | `string\|null` L16 | — | L47 |
| `is_social_ins` | `bool\|null` L17 | — | L48 |
| `is_health_ins` | `bool\|null` L18 | — | L49 |
| `is_un_employ_ins` | `bool\|null` L19 | — | L50 |
| `next_contract_id` | `int\|null` L20 | — | L51 |
| `export_id` | `int\|null` L21 | — | L52 |
| `day_expire_warning` | `int\|null` L22 | — | L53 |
| `created_by` | `string\|null` L23 | — | L54 |
| `modified_by` | `string\|null` L24 | — | L55 |
| `created` | `\Cake\I18n\DateTime\|null` L25 | — | L56 |
| `modified` | `\Cake\I18n\DateTime\|null` L26 | — | L57 |
| `is_deleted` | `bool\|null` L27 | — | L58 |

Nguồn [src/Model/Table/ContractTypesTable.php](../../../hrm/src/Model/Table/ContractTypesTable.php) · [src/Model/Entity/ContractType.php](../../../hrm/src/Model/Entity/ContractType.php) · [tests/Fixture/ContractTypesFixture.php](../../../hrm/tests/Fixture/ContractTypesFixture.php).

## contracts

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** Contracts. [Contracts](../requirements/contracts.md).
- **Associations** belongsTo `Employees` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `ContractTypes` className `ContractTypes`, foreignKey `contract_type_id`, joinType `LEFT` L25<br>belongsTo `WorkHistories` className `WorkHistories`, foreignKey `work_history_id`, joinType `LEFT` L30<br>belongsTo `Signers` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L35<br>belongsTo `SalaryRanks` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L40<br>belongsTo `SalaryRankDetails` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L45<br>hasMany `AppendixContracts` foreignKey `contract_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | integer L57 | — |
| `code` | `string\|null` L12 | — | L72 |
| `employee_id` | `int\|null` L13 | requirePresence L60, notEmptyString L61 | L73 |
| `work_history_id` | `int\|null` L14 | — | L74 |
| `contract_no` | `string\|null` L15 | — | L75 |
| `contract_type_id` | `int\|null` L16 | requirePresence L63, notEmptyString L64 | L76 |
| `date_signed` | `\Cake\I18n\DateTime\|null` L17 | allowEmptyDateTime L69 | L77 |
| `date_start` | `\Cake\I18n\DateTime\|null` L18 | requirePresence L66, notEmptyDateTime L67 | L78 |
| `date_end` | `\Cake\I18n\DateTime\|null` L19 | allowEmptyDateTime L68 | L79 |
| `employee_signed_id` | `int\|null` L20 | — | L80 |
| `salary_rank_id` | `int\|null` L21 | — | L81 |
| `salary_rank_detail_id` | `int\|null` L22 | — | L82 |
| `basic_salary` | `string\|null` L23 | — | L83 |
| `salary_currency_id` | `int\|null` L24 | — | L84 |
| `insurance_salary` | `string\|null` L25 | — | L85 |
| `ins_sal_currency_id` | `int\|null` L26 | — | L86 |
| `personal_rate` | `string\|null` L27 | — | L87 |
| `allowance_currency_id1` | `int\|null` L28 | — | L88 |
| `allowance_value1` | `string\|null` L29 | — | L89 |
| `allowance_currency_id2` | `int\|null` L30 | — | L90 |
| `allowance_value2` | `string\|null` L31 | — | L91 |
| `allowance_currency_id3` | `int\|null` L32 | — | L92 |
| `allowance_value3` | `string\|null` L33 | — | L93 |
| `allowance_currency_id4` | `int\|null` L34 | — | L94 |
| `allowance_value4` | `string\|null` L35 | — | L95 |
| `allowance_currency_id5` | `int\|null` L36 | — | L96 |
| `allowance_value5` | `string\|null` L37 | — | L97 |
| `allowance_currency_id6` | `int\|null` L38 | — | L98 |
| `allowance_value6` | `string\|null` L39 | — | L99 |
| `allowance_currency_id7` | `int\|null` L40 | — | L100 |
| `allowance_value7` | `string\|null` L41 | — | L101 |
| `allowance_currency_id8` | `int\|null` L42 | — | L102 |
| `allowance_value8` | `string\|null` L43 | — | L103 |
| `allowance_currency_id9` | `int\|null` L44 | — | L104 |
| `allowance_value9` | `string\|null` L45 | — | L105 |
| `status` | `string\|null` L46 | — | L106 |
| `description` | `string\|null` L47 | — | L107 |
| `created_by` | `string\|null` L48 | — | L108 |
| `modified_by` | `string\|null` L49 | — | L109 |
| `created` | `\Cake\I18n\DateTime\|null` L50 | — | L110 |
| `modified` | `\Cake\I18n\DateTime\|null` L51 | — | L111 |
| `is_deleted` | `bool\|null` L52 | — | L112 |
| `file_attached` | `string\|null` L53 | — | L113 |
| `employee` | — | — | L114 |
| `work_history` | — | — | L115 |
| `contract_type` | — | — | L116 |

Nguồn [src/Model/Table/ContractsTable.php](../../../hrm/src/Model/Table/ContractsTable.php) · [src/Model/Entity/Contract.php](../../../hrm/src/Model/Entity/Contract.php) · [tests/Fixture/ContractsFixture.php](../../../hrm/tests/Fixture/ContractsFixture.php).

## cost_centers

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L48.
- **Consumer** Employees, WorkHistories. [CostCenters](../requirements/cost-centers.md).
- **Associations** hasMany `Employees` foreignKey `cost_center_id` L52<br>hasMany `JobTitles` foreignKey `cost_center_id` L55<br>hasMany `WorkHistories` foreignKey `cost_center_id` L58.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L72, maxLength L73, allowEmptyString L74 | L38 |
| `cost_center_name` | `string\|null` L13 | scalar L77, maxLength L78, allowEmptyString L79 | L39 |
| `cost_center_group` | `string\|null` L14 | scalar L82, maxLength L83, allowEmptyString L84 | L40 |
| `description` | `string\|null` L15 | scalar L87, maxLength L88, allowEmptyString L89 | L41 |
| `created_by` | `string\|null` L16 | scalar L92, maxLength L93, allowEmptyString L94 | L42 |
| `modified_by` | `string\|null` L17 | scalar L97, maxLength L98, allowEmptyString L99 | L43 |
| `created` | `\Cake\I18n\DateTime\|null` L18 | — | L44 |
| `modified` | `\Cake\I18n\DateTime\|null` L19 | — | L45 |
| `is_deleted` | `bool` L20 | boolean L102, notEmptyString L103 | L46 |

Nguồn [src/Model/Table/CostCentersTable.php](../../../hrm/src/Model/Table/CostCentersTable.php) · [src/Model/Entity/CostCenter.php](../../../hrm/src/Model/Entity/CostCenter.php) · [tests/Fixture/CostCentersFixture.php](../../../hrm/tests/Fixture/CostCentersFixture.php).

## countries

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** Employees địa chỉ và OptionService. [Countries](../requirements/countries.md).
- **Associations** hasMany `Provinces` foreignKey `country_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L64, maxLength L65, allowEmptyString L66 | L40 |
| `ins_code` | `string\|null` L13 | scalar L69, maxLength L70, allowEmptyString L71 | L41 |
| `tax_code` | `string\|null` L14 | scalar L74, maxLength L75, allowEmptyString L76 | L42 |
| `name` | `string\|null` L15 | scalar L79, maxLength L80, allowEmptyString L81 | L43 |
| `name_en` | `string\|null` L16 | scalar L84, maxLength L85, allowEmptyString L86 | L44 |
| `is_default` | `bool` L17 | boolean L89, notEmptyString L90 | L45 |
| `description` | `string\|null` L18 | scalar L93, maxLength L94, allowEmptyString L95 | L46 |
| `order_no` | `int\|null` L19 | integer L98, allowEmptyString L99 | L47 |
| `created_by` | `int\|null` L20 | integer L102, allowEmptyString L103 | L48 |
| `modified_by` | `int\|null` L21 | integer L106, allowEmptyString L107 | L49 |
| `created` | `\Cake\I18n\DateTime\|null` L22 | — | L50 |
| `modified` | `\Cake\I18n\DateTime\|null` L23 | — | L51 |
| `is_deleted` | `bool` L24 | boolean L110, notEmptyString L111 | L52 |

Nguồn [src/Model/Table/CountriesTable.php](../../../hrm/src/Model/Table/CountriesTable.php) · [src/Model/Entity/Country.php](../../../hrm/src/Model/Entity/Country.php) · [tests/Fixture/CountriesFixture.php](../../../hrm/tests/Fixture/CountriesFixture.php).

## discipline_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** DisciplineTypes. [DisciplineTypes](../requirements/discipline-types.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | requirePresence L26, notEmptyString L27, maxLength L32 | L24 |
| `discipline_type_name` | `string\|null` L13 | requirePresence L29, notEmptyString L30, maxLength L34 | L25 |
| `description` | `string\|null` L14 | maxLength L36 | L26 |
| `created_by` | `string\|null` L15 | maxLength L38 | L27 |
| `modified_by` | `string\|null` L16 | maxLength L40 | L28 |
| `created` | `\Cake\I18n\DateTime\|null` L17 | — | L29 |
| `modified` | `\Cake\I18n\DateTime\|null` L18 | — | L30 |
| `is_deleted` | `bool` L19 | — | L31 |

Nguồn [src/Model/Table/DisciplineTypesTable.php](../../../hrm/src/Model/Table/DisciplineTypesTable.php) · [src/Model/Entity/DisciplineType.php](../../../hrm/src/Model/Entity/DisciplineType.php).

## disciplines

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** Disciplines. [Disciplines](../requirements/disciplines.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L22<br>belongsTo `DisciplineTypes` foreignKey `discipline_type_id`, joinType `LEFT` L27<br>belongsTo `FaultTypes` foreignKey `fault_type_id`, joinType `LEFT` L32<br>belongsTo `SignedEmployees` className `Employees`, foreignKey `employee_signed_id`, joinType `LEFT` L37.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | requirePresence L47, notEmptyString L48, maxLength L59 | L38 |
| `discipline_no` | `string\|null` L13 | requirePresence L50, notEmptyString L51, maxLength L61 | L39 |
| `discipline_level` | `string\|null` L14 | maxLength L63 | L40 |
| `employee_id` | `int\|null` L15 | requirePresence L53, notEmptyString L54 | L41 |
| `discipline_type_id` | `int\|null` L16 | requirePresence L56, notEmptyString L57 | L42 |
| `discipline_reason` | `string\|null` L17 | maxLength L65 | L43 |
| `fault_type_id` | `int\|null` L18 | — | L44 |
| `description_fault` | `string\|null` L19 | maxLength L67 | L45 |
| `date_violation` | `\Cake\I18n\DateTime\|null` L20 | — | L46 |
| `date_review` | `\Cake\I18n\DateTime\|null` L21 | — | L47 |
| `date_issued` | `\Cake\I18n\DateTime\|null` L22 | — | L48 |
| `date_start` | `\Cake\I18n\DateTime\|null` L23 | — | L49 |
| `date_end` | `\Cake\I18n\DateTime\|null` L24 | — | L50 |
| `discipline_value` | `string\|null` L25 | numeric L77, allowEmptyString L78 | L51 |
| `employee_signed_id` | `int\|null` L26 | — | L52 |
| `description` | `string\|null` L27 | maxLength L69 | L53 |
| `created_by` | `string\|null` L28 | maxLength L71 | L54 |
| `modified_by` | `string\|null` L29 | maxLength L73 | L55 |
| `created` | `\Cake\I18n\DateTime\|null` L30 | — | L56 |
| `modified` | `\Cake\I18n\DateTime\|null` L31 | — | L57 |
| `is_deleted` | `bool` L32 | — | L58 |
| `file_attached` | `string\|null` L33 | maxLength L75 | L59 |

Nguồn [src/Model/Table/DisciplinesTable.php](../../../hrm/src/Model/Table/DisciplinesTable.php) · [src/Model/Entity/Discipline.php](../../../hrm/src/Model/Entity/Discipline.php).

## districts

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L47.
- **Consumer** Employees, OrgStructures và OptionService. [Districts](../requirements/districts.md).
- **Associations** belongsTo `Provinces` foreignKey `province_id` L51<br>hasMany `Wards` foreignKey `district_id` L54.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `province_id` | `int\|null` L12 | integer L68, allowEmptyString L69 | L40 |
| `code` | `string\|null` L13 | scalar L72, maxLength L73, allowEmptyString L74 | L41 |
| `ins_code` | `string\|null` L14 | scalar L77, maxLength L78, allowEmptyString L79 | L42 |
| `tax_code` | `string\|null` L15 | scalar L82, maxLength L83, allowEmptyString L84 | L43 |
| `name` | `string\|null` L16 | scalar L87, maxLength L88, allowEmptyString L89 | L44 |
| `description` | `string\|null` L17 | scalar L92, maxLength L93, allowEmptyString L94 | L45 |
| `order_no` | `int\|null` L18 | integer L97, allowEmptyString L98 | L46 |
| `created_by` | `int\|null` L19 | integer L101, allowEmptyString L102 | L47 |
| `modified_by` | `int\|null` L20 | integer L105, allowEmptyString L106 | L48 |
| `created` | `\Cake\I18n\DateTime\|null` L21 | — | L49 |
| `modified` | `\Cake\I18n\DateTime\|null` L22 | — | L50 |
| `is_deleted` | `bool` L23 | boolean L109, notEmptyString L110 | L51 |
| `province` | — | — | L52 |

Nguồn [src/Model/Table/DistrictsTable.php](../../../hrm/src/Model/Table/DistrictsTable.php) · [src/Model/Entity/District.php](../../../hrm/src/Model/Entity/District.php) · [tests/Fixture/DistrictsFixture.php](../../../hrm/tests/Fixture/DistrictsFixture.php).

## document_requests

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L44.
- **Consumer** EmployeeDocumentRequests. [DocumentRequests](../requirements/document-requests.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L58, maxLength L59, allowEmptyString L60 | L34 |
| `paper_type_name` | `string\|null` L13 | scalar L63, maxLength L64, allowEmptyString L65 | L35 |
| `order_number` | `int\|null` L14 | integer L68, allowEmptyString L69 | L36 |
| `description` | `string\|null` L15 | scalar L72, maxLength L73, allowEmptyString L74 | L37 |
| `created_by` | `string\|null` L16 | scalar L77, maxLength L78, allowEmptyString L79 | L38 |
| `modified_by` | `string\|null` L17 | scalar L82, maxLength L83, allowEmptyString L84 | L39 |
| `created` | `\Cake\I18n\DateTime\|null` L18 | — | L40 |
| `modified` | `\Cake\I18n\DateTime\|null` L19 | — | L41 |
| `is_deleted` | `bool\|null` L20 | boolean L87, allowEmptyString L88 | L42 |

Nguồn [src/Model/Table/DocumentRequestsTable.php](../../../hrm/src/Model/Table/DocumentRequestsTable.php) · [src/Model/Entity/DocumentRequest.php](../../../hrm/src/Model/Entity/DocumentRequest.php) · [tests/Fixture/DocumentRequestsFixture.php](../../../hrm/tests/Fixture/DocumentRequestsFixture.php).

## documents

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L47.
- **Consumer** Cây Documents trong ORM. [Documents](../requirements/documents.md).
- **Associations** belongsTo `ParentDocuments` className `Documents`, foreignKey `parent_id` L51<br>hasMany `ChildDocuments` className `Documents`, foreignKey `parent_id` L55.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L70, maxLength L71, allowEmptyString L72 | L39 |
| `document_name` | `string\|null` L13 | scalar L75, maxLength L76, allowEmptyString L77 | L40 |
| `parent_id` | `int\|null` L14 | nonNegativeInteger L80, allowEmptyString L81 | L41 |
| `org_structure` | `string\|null` L15 | scalar L84, maxLength L85, allowEmptyString L86 | L42 |
| `employee` | `string\|null` L16 | scalar L89, maxLength L90, allowEmptyString L91 | L43 |
| `description` | `string\|null` L17 | scalar L94, maxLength L95, allowEmptyString L96 | L44 |
| `created_by` | `string\|null` L18 | scalar L99, maxLength L100, allowEmptyString L101 | L45 |
| `modified_by` | `string\|null` L19 | scalar L104, maxLength L105, allowEmptyString L106 | L46 |
| `created` | `\Cake\I18n\DateTime\|null` L20 | — | L47 |
| `modified` | `\Cake\I18n\DateTime\|null` L21 | — | L48 |
| `is_deleted` | `bool\|null` L22 | boolean L109, allowEmptyString L110 | L49 |
| `parent_document` | — | — | L50 |

Nguồn [src/Model/Table/DocumentsTable.php](../../../hrm/src/Model/Table/DocumentsTable.php) · [src/Model/Entity/Document.php](../../../hrm/src/Model/Entity/Document.php) · [tests/Fixture/DocumentsFixture.php](../../../hrm/tests/Fixture/DocumentsFixture.php).

## duty_credit_rules

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L15.
- **Consumer** DutyCreditRules. [DutyCreditRules](../requirements/duty-credit-rules.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | L13 |
| `created_by` | — | — | L14 |
| `modified_by` | — | — | L15 |
| `created` | — | — | L16 |
| `modified` | — | — | L17 |
| `is_deleted` | — | — | L18 |
| `status` | — | — | L19 |
| `approved_by` | — | — | L20 |
| `approved_at` | — | — | L21 |

Nguồn [src/Model/Table/DutyCreditRulesTable.php](../../../hrm/src/Model/Table/DutyCreditRulesTable.php) · [src/Model/Entity/DutyCreditRule.php](../../../hrm/src/Model/Entity/DutyCreditRule.php).

## duty_daily_adjustments

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L15.
- **Consumer** DutyDailyAdjustments. [DutyDailyAdjustments](../requirements/duty-daily-adjustments.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | L13 |
| `created_by` | — | — | L14 |
| `modified_by` | — | — | L15 |
| `created` | — | — | L16 |
| `modified` | — | — | L17 |
| `is_deleted` | — | — | L18 |
| `status` | — | — | L19 |
| `approved_by` | — | — | L20 |
| `approved_at` | — | — | L21 |

Nguồn [src/Model/Table/DutyDailyAdjustmentsTable.php](../../../hrm/src/Model/Table/DutyDailyAdjustmentsTable.php) · [src/Model/Entity/DutyDailyAdjustment.php](../../../hrm/src/Model/Entity/DutyDailyAdjustment.php).

## duty_policies

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L15.
- **Consumer** DutyPolicies. [DutyPolicies](../requirements/duty-policies.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | L13 |
| `created_by` | — | — | L14 |
| `modified_by` | — | — | L15 |
| `created` | — | — | L16 |
| `modified` | — | — | L17 |
| `is_deleted` | — | — | L18 |
| `status` | — | — | L19 |
| `approved_by` | — | — | L20 |
| `approved_at` | — | — | L21 |

Nguồn [src/Model/Table/DutyPoliciesTable.php](../../../hrm/src/Model/Table/DutyPoliciesTable.php) · [src/Model/Entity/DutyPolicy.php](../../../hrm/src/Model/Entity/DutyPolicy.php).

## duty_rests

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L15.
- **Consumer** DutyRests. [DutyRests](../requirements/duty-rests.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | L13 |
| `created_by` | — | — | L14 |
| `modified_by` | — | — | L15 |
| `created` | — | — | L16 |
| `modified` | — | — | L17 |
| `is_deleted` | — | — | L18 |
| `status` | — | — | L19 |
| `approved_by` | — | — | L20 |
| `approved_at` | — | — | L21 |

Nguồn [src/Model/Table/DutyRestsTable.php](../../../hrm/src/Model/Table/DutyRestsTable.php) · [src/Model/Entity/DutyRest.php](../../../hrm/src/Model/Entity/DutyRest.php).

## duty_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L15.
- **Consumer** DutyTypes. [DutyTypes](../requirements/duty-types.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | L13 |
| `created_by` | — | — | L14 |
| `modified_by` | — | — | L15 |
| `created` | — | — | L16 |
| `modified` | — | — | L17 |
| `is_deleted` | — | — | L18 |
| `status` | — | — | L19 |
| `approved_by` | — | — | L20 |
| `approved_at` | — | — | L21 |

Nguồn [src/Model/Table/DutyTypesTable.php](../../../hrm/src/Model/Table/DutyTypesTable.php) · [src/Model/Entity/DutyType.php](../../../hrm/src/Model/Entity/DutyType.php).

## educations

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** Educations. [Educations](../requirements/educations.md).
- **Associations** belongsTo `RefGraduation` className `Graduations`, foreignKey `graduation_id`, joinType `LEFT` L17.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L26, maxLength L28 | L13 |
| `education_name` | — | notEmptyString L27, maxLength L29 | L15 |
| `description` | — | maxLength L30 | L17 |
| `order_no` | — | — | L14 |
| `graduation_id` | — | — | L16 |

Nguồn [src/Model/Table/EducationsTable.php](../../../hrm/src/Model/Table/EducationsTable.php) · [src/Model/Entity/Education.php](../../../hrm/src/Model/Entity/Education.php).

## employee_bank_accounts

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** EmployeeBankAccounts. [EmployeeBankAccounts](../requirements/employee-bank-accounts.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `PrimaryBanks` className `Banks`, foreignKey `bank_id_1`, joinType `LEFT` L24<br>belongsTo `SecondaryBanks` className `Banks`, foreignKey `bank_id_2`, joinType `LEFT` L30.
- **Audit/cờ lưu trữ** `is_deleted`, `created_by`, `modified_by`, `created`, `modified`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | integer L39 | L34 |
| `code` | — | scalar L41 | L13 |
| `employee_id` | — | integer L43, requirePresence L44, notEmptyString L45 | L14 |
| `is_transfer` | — | boolean L47 | L15 |
| `is_cash` | — | boolean L49 | L16 |
| `bank_id_1` | — | integer L51 | L17 |
| `bank_branch_1` | — | scalar L53 | L18 |
| `account_name` | — | scalar L55 | L19 |
| `account_no` | — | scalar L57 | L20 |
| `iban` | — | scalar L59 | L21 |
| `swift_code` | — | scalar L61 | L22 |
| `sort_code` | — | scalar L63 | L23 |
| `date_expiry_1` | — | dateTime L65 | L24 |
| `bank_id_2` | — | integer L67 | L25 |
| `bank_branch_2` | — | scalar L69 | L26 |
| `account_name_2` | — | scalar L71 | L27 |
| `account_no_2` | — | scalar L73 | L28 |
| `iban_2` | — | scalar L75 | L29 |
| `swift_code_2` | — | scalar L77 | L30 |
| `sort_code_2` | — | scalar L79 | L31 |
| `date_expiry_2` | — | dateTime L81 | L32 |
| `description` | — | scalar L83 | L33 |
| `is_deleted` | — | — | L35 |
| `created_by` | — | — | L36 |
| `modified_by` | — | — | L37 |
| `created` | — | — | L38 |
| `modified` | — | — | L39 |

Nguồn [src/Model/Table/EmployeeBankAccountsTable.php](../../../hrm/src/Model/Table/EmployeeBankAccountsTable.php) · [src/Model/Entity/EmployeeBankAccount.php](../../../hrm/src/Model/Entity/EmployeeBankAccount.php).

## employee_certificates

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** EmployeeCertificates. [EmployeeCertificates](../requirements/employee-certificates.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20.
- **Audit/cờ lưu trữ** `is_deleted`, `created_by`, `modified_by`, `created`, `modified`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | integer L28 | L21 |
| `code` | — | scalar L30 | L13 |
| `employee_id` | — | integer L32, requirePresence L33, notEmptyString L34 | L14 |
| `date_issue` | — | dateTime L36 | L15 |
| `date_expired` | — | dateTime L38 | L16 |
| `speciality` | — | scalar L40 | L17 |
| `place_issue` | — | scalar L42 | L18 |
| `is_practicing` | — | boolean L44 | L19 |
| `description` | — | scalar L46 | L20 |
| `is_deleted` | — | — | L22 |
| `created_by` | — | — | L23 |
| `modified_by` | — | — | L24 |
| `created` | — | — | L25 |
| `modified` | — | — | L26 |

Nguồn [src/Model/Table/EmployeeCertificatesTable.php](../../../hrm/src/Model/Table/EmployeeCertificatesTable.php) · [src/Model/Entity/EmployeeCertificate.php](../../../hrm/src/Model/Entity/EmployeeCertificate.php).

## employee_document_requests

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** EmployeeDocumentRequests. [EmployeeDocumentRequests](../requirements/employee-document-requests.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `DocumentRequests` foreignKey `document_request_id`, joinType `LEFT` L25.
- **Audit/cờ lưu trữ** `is_deleted`, `created`, `modified`, `created_by`, `modified_by`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | integer L34, allowEmptyString L35 | L20 |
| `code` | — | scalar L38, maxLength L39, allowEmptyString L40 | L15 |
| `employee_id` | — | integer L43, requirePresence L44, notEmptyString L45 | L16 |
| `document_request_id` | — | integer L48, requirePresence L49, notEmptyString L50 | L17 |
| `is_submit` | — | boolean L53, allowEmptyString L54 | L18 |
| `description` | — | scalar L57, maxLength L58, allowEmptyString L59 | L19 |
| `is_deleted` | — | — | L21 |
| `created` | — | — | L22 |
| `modified` | — | — | L23 |
| `created_by` | — | — | L24 |
| `modified_by` | — | — | L25 |

Nguồn [src/Model/Table/EmployeeDocumentRequestsTable.php](../../../hrm/src/Model/Table/EmployeeDocumentRequestsTable.php) · [src/Model/Entity/EmployeeDocumentRequest.php](../../../hrm/src/Model/Entity/EmployeeDocumentRequest.php).

## employee_duties

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L15.
- **Consumer** EmployeeDuties. [EmployeeDuties](../requirements/employee-duties.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | L13 |
| `created_by` | — | — | L14 |
| `modified_by` | — | — | L15 |
| `created` | — | — | L16 |
| `modified` | — | — | L17 |
| `is_deleted` | — | — | L18 |
| `status` | — | — | L19 |
| `approved_by` | — | — | L20 |
| `approved_at` | — | — | L21 |

Nguồn [src/Model/Table/EmployeeDutiesTable.php](../../../hrm/src/Model/Table/EmployeeDutiesTable.php) · [src/Model/Entity/EmployeeDuty.php](../../../hrm/src/Model/Entity/EmployeeDuty.php).

## employee_groups

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** EmployeeGroups. [EmployeeGroups](../requirements/employee-groups.md).
- **Associations** —.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L22, maxLength L24 | L13 |
| `employee_group_name` | — | notEmptyString L23, maxLength L25 | L14 |
| `description` | — | maxLength L26 | L15 |

Nguồn [src/Model/Table/EmployeeGroupsTable.php](../../../hrm/src/Model/Table/EmployeeGroupsTable.php) · [src/Model/Entity/EmployeeGroup.php](../../../hrm/src/Model/Entity/EmployeeGroup.php).

## employee_levels

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** EmployeeLevels. [EmployeeLevels](../requirements/employee-levels.md).
- **Associations** —.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L22, maxLength L24 | L13 |
| `employee_level_name` | — | notEmptyString L23, maxLength L25 | L14 |
| `description` | — | maxLength L26 | L18 |
| `salary_range_from` | — | — | L15 |
| `salary_range_to` | — | — | L16 |
| `bonus_rate` | — | — | L17 |

Nguồn [src/Model/Table/EmployeeLevelsTable.php](../../../hrm/src/Model/Table/EmployeeLevelsTable.php) · [src/Model/Entity/EmployeeLevel.php](../../../hrm/src/Model/Entity/EmployeeLevel.php).

## employee_qualifications

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** EmployeeQualifications. [EmployeeQualifications](../requirements/employee-qualifications.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `Graduations` foreignKey `graduation_id`, joinType `LEFT` L24.
- **Audit/cờ lưu trữ** `is_deleted`, `created_by`, `modified_by`, `created`, `modified`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | integer L32 | L21 |
| `code` | — | scalar L34 | L13 |
| `employee_id` | — | integer L36, requirePresence L37, notEmptyString L38 | L14 |
| `graduation_id` | — | integer L40 | L15 |
| `subject` | — | scalar L42 | L16 |
| `academy` | — | scalar L44 | L17 |
| `grade` | — | scalar L46 | L18 |
| `year` | — | integer L48 | L19 |
| `description` | — | scalar L50 | L20 |
| `is_deleted` | — | — | L22 |
| `created_by` | — | — | L23 |
| `modified_by` | — | — | L24 |
| `created` | — | — | L25 |
| `modified` | — | — | L26 |

Nguồn [src/Model/Table/EmployeeQualificationsTable.php](../../../hrm/src/Model/Table/EmployeeQualificationsTable.php) · [src/Model/Entity/EmployeeQualification.php](../../../hrm/src/Model/Entity/EmployeeQualification.php).

## employee_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** EmployeeTypes. [EmployeeTypes](../requirements/employee-types.md).
- **Associations** —.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L22, maxLength L24 | L13 |
| `employee_type_name` | — | notEmptyString L23, maxLength L25 | L14 |
| `description` | — | maxLength L26 | L16 |
| `bonus_rate` | — | — | L15 |

Nguồn [src/Model/Table/EmployeeTypesTable.php](../../../hrm/src/Model/Table/EmployeeTypesTable.php) · [src/Model/Entity/EmployeeType.php](../../../hrm/src/Model/Entity/EmployeeType.php).

## employees

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** Employees. [Employees](../requirements/employees.md).
- **Associations** belongsTo `Ethnics` foreignKey `ethnic_id` L48<br>belongsTo `OrgStructures` foreignKey `org_structure_id`, joinType `LEFT` L52<br>belongsTo `Positions` foreignKey `position_id`, joinType `LEFT` L57<br>belongsTo `JobTitles` foreignKey `job_title_id`, joinType `LEFT` L62<br>belongsTo `LaborForms` foreignKey `labor_form_id`, joinType `LEFT` L67<br>belongsTo `LaborTypes` foreignKey `labor_type_id`, joinType `LEFT` L72<br>belongsTo `Educations` foreignKey `education_id`, joinType `LEFT` L77<br>belongsTo `AttGradeTypes` foreignKey `att_grade_type_id`, joinType `LEFT` L82<br>belongsTo `DirectSupervisors` className `Employees`, foreignKey `direct_supervisor_id`, joinType `LEFT` L87<br>belongsTo `SeniorManagers` className `Employees`, foreignKey `senior_manager_id`, joinType `LEFT` L93<br>belongsTo `TemporaryCountries` className `Countries`, foreignKey `temporary_country_id`, joinType `LEFT` L99<br>belongsTo `TemporaryProvinces` className `Provinces`, foreignKey `temporary_province_id`, joinType `LEFT` L104<br>belongsTo `TemporaryDistricts` className `Districts`, foreignKey `temporary_district_id`, joinType `LEFT` L109<br>belongsTo `TemporaryWards` className `Wards`, foreignKey `temporary_ward_id`, joinType `LEFT` L114<br>belongsTo `PermanentCountries` className `Countries`, foreignKey `permanent_country_id`, joinType `LEFT` L119<br>belongsTo `PermanentProvinces` className `Provinces`, foreignKey `permanent_province_id`, joinType `LEFT` L124<br>belongsTo `PermanentDistricts` className `Districts`, foreignKey `permanent_district_id`, joinType `LEFT` L129<br>belongsTo `PermanentWards` className `Wards`, foreignKey `permanent_ward_id`, joinType `LEFT` L134<br>hasMany `Contracts` foreignKey `employee_id` L140<br>hasMany `AppendixContracts` foreignKey `employee_id` L144<br>hasMany `SignedContracts` className `Contracts`, foreignKey `employee_signed_id` L148<br>hasOne `Users` foreignKey `employee_id` L153.
- **Audit/cờ lưu trữ** `user_create`, `user_update`, `date_create`, `date_update`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L167, maxLength L168, allowEmptyString L169 | L149 |
| `employee_name` | `string\|null` L13 | scalar L172, maxLength L173, allowEmptyString L174 | L150 |
| `nick_name` | `string\|null` L14 | scalar L177, maxLength L178, allowEmptyString L179 | L151 |
| `card_code` | `string\|null` L15 | scalar L182, maxLength L183, allowEmptyString L184 | L152 |
| `date_card_code` | `\Cake\I18n\DateTime\|null` L16 | dateTime L187, allowEmptyDateTime L188 | L153 |
| `dob` | `\Cake\I18n\DateTime\|null` L17 | dateTime L191, allowEmptyDateTime L192 | L154 |
| `yob` | `int\|null` L18 | integer L195, allowEmptyString L196 | L155 |
| `place_of_birth_id` | `int\|null` L19 | integer L199, allowEmptyString L200 | L156 |
| `place_of_birth` | `string\|null` L20 | scalar L203, maxLength L204, allowEmptyString L205 | L157 |
| `gender` | `string\|null` L21 | scalar L208, maxLength L209, allowEmptyString L210 | L158 |
| `marital_status` | `string\|null` L22 | scalar L213, maxLength L214, allowEmptyString L215 | L159 |
| `employee_type_id` | `int\|null` L23 | integer L218, allowEmptyString L219 | L160 |
| `employee_group_id` | `int\|null` L24 | integer L222, allowEmptyString L223 | L161 |
| `employee_level_id` | `int\|null` L25 | integer L226, allowEmptyString L227 | L162 |
| `org_structure_id` | `int\|null` L26 | integer L230, allowEmptyString L231 | L163 |
| `location_id` | `int\|null` L27 | integer L234, allowEmptyString L235 | L164 |
| `position_id` | `int\|null` L28 | integer L238, allowEmptyString L239 | L165 |
| `job_title_id` | `int\|null` L29 | integer L242, allowEmptyString L243 | L166 |
| `direct_supervisor_id` | `int\|null` L30 | integer L246, allowEmptyString L247 | L167 |
| `senior_manager_id` | `int\|null` L31 | integer L250, allowEmptyString L251 | L168 |
| `labor_form_id` | `int\|null` L32 | integer L254, allowEmptyString L255 | L169 |
| `labor_type_id` | `int\|null` L33 | integer L258, allowEmptyString L259 | L170 |
| `cost_center_id` | `int\|null` L34 | integer L262, allowEmptyString L263 | L171 |
| `payroll_group_id` | `int\|null` L35 | integer L266, allowEmptyString L267 | L172 |
| `att_grade_type_id` | `int\|null` L36 | integer L270, allowEmptyString L271 | L173 |
| `payroll_table_id` | `int\|null` L37 | integer L274, allowEmptyString L275 | L174 |
| `job_rotation_type` | `int\|null` L38 | integer L278, allowEmptyString L279 | L175 |
| `date_effective` | `\Cake\I18n\DateTime\|null` L39 | dateTime L282, allowEmptyDateTime L283 | L176 |
| `business_phone` | `string\|null` L40 | scalar L286, maxLength L287, allowEmptyString L288 | L177 |
| `mobile_phone` | `string\|null` L41 | scalar L291, maxLength L292, allowEmptyString L293 | L178 |
| `home_phone` | `string\|null` L42 | scalar L296, maxLength L297, allowEmptyString L298 | L179 |
| `business_email` | `string\|null` L43 | scalar L301, maxLength L302, allowEmptyString L303 | L180 |
| `private_email` | `string\|null` L44 | scalar L306, maxLength L307, allowEmptyString L308 | L181 |
| `emergency_contact_tem_adress` | `string\|null` L45 | scalar L311, maxLength L312, allowEmptyString L313 | L182 |
| `emergency_contact_adress` | `string\|null` L46 | scalar L316, maxLength L317, allowEmptyString L318 | L183 |
| `emergency_contact_name` | `string\|null` L47 | scalar L321, maxLength L322, allowEmptyString L323 | L184 |
| `emergency_relation_type` | `string\|null` L48 | scalar L326, maxLength L327, allowEmptyString L328 | L185 |
| `emergency_contact_phone` | `string\|null` L49 | scalar L331, maxLength L332, allowEmptyString L333 | L186 |
| `date_employment` | `\Cake\I18n\DateTime\|null` L50 | dateTime L336, allowEmptyDateTime L337 | L187 |
| `date_end_probation` | `\Cake\I18n\DateTime\|null` L51 | dateTime L340, allowEmptyDateTime L341 | L188 |
| `date_quit` | `\Cake\I18n\DateTime\|null` L52 | dateTime L344, allowEmptyDateTime L345 | L189 |
| `date_quit_request` | `\Cake\I18n\DateTime\|null` L53 | dateTime L348, allowEmptyDateTime L349 | L190 |
| `termination_type` | `string\|null` L54 | scalar L352, maxLength L353, allowEmptyString L354 | L191 |
| `reason_resign_id` | `int\|null` L55 | integer L357, allowEmptyString L358 | L192 |
| `other_reason_resign` | `string\|null` L56 | scalar L361, maxLength L362, allowEmptyString L363 | L193 |
| `is_black_list` | `bool\|null` L57 | boolean L366, allowEmptyString L367 | L194 |
| `back_list_reason` | `string\|null` L58 | scalar L370, maxLength L371, allowEmptyString L372 | L195 |
| `id_number` | `string\|null` L59 | scalar L375, maxLength L376, allowEmptyString L377 | L196 |
| `date_id_number` | `\Cake\I18n\DateTime\|null` L60 | dateTime L380, allowEmptyDateTime L381 | L197 |
| `place_id_number_id` | `int\|null` L61 | integer L384, allowEmptyString L385 | L198 |
| `place_id_number` | `string\|null` L62 | scalar L388, maxLength L389, allowEmptyString L390 | L199 |
| `passport_no` | `string\|null` L63 | scalar L393, maxLength L394, allowEmptyString L395 | L200 |
| `date_passport` | `\Cake\I18n\DateTime\|null` L64 | dateTime L398, allowEmptyDateTime L399 | L201 |
| `place_passport` | `string\|null` L65 | scalar L402, maxLength L403, allowEmptyString L404 | L202 |
| `date_expiry_passport` | `\Cake\I18n\DateTime\|null` L66 | dateTime L407, allowEmptyDateTime L408 | L203 |
| `annual_leave_days` | `float\|null` L67 | numeric L411, allowEmptyString L412 | L204 |
| `nationality_id` | `int\|null` L68 | integer L415, allowEmptyString L416 | L205 |
| `origin_id` | `int\|null` L69 | integer L419, allowEmptyString L420 | L206 |
| `origin_country` | `string\|null` L70 | scalar L423, maxLength L424, allowEmptyString L425 | L207 |
| `pit_code` | `string\|null` L71 | scalar L428, maxLength L429, allowEmptyString L430 | L208 |
| `date_pit_code` | `\Cake\I18n\DateTime\|null` L72 | dateTime L433, allowEmptyDateTime L434 | L209 |
| `place_pit_code` | `string\|null` L73 | scalar L437, maxLength L438, allowEmptyString L439 | L210 |
| `ethnic_id` | `int\|null` L74 | integer L442, allowEmptyString L443 | L211 |
| `religion_id` | `int\|null` L75 | integer L446, allowEmptyString L447 | L212 |
| `graduation_id` | `int\|null` L76 | integer L450, allowEmptyString L451 | L213 |
| `education_id` | `int\|null` L77 | integer L454, allowEmptyString L455 | L214 |
| `temporary_country_id` | `int\|null` L78 | integer L458, allowEmptyString L459 | L215 |
| `temporary_province_id` | `int\|null` L79 | integer L462, allowEmptyString L463 | L216 |
| `temporary_district_id` | `int\|null` L80 | integer L466, allowEmptyString L467 | L217 |
| `temporary_ward_id` | `int\|null` L81 | integer L470, allowEmptyString L471 | L218 |
| `temporary_address` | `string\|null` L82 | scalar L474, maxLength L475, allowEmptyString L476 | L219 |
| `permanent_country_id` | `int\|null` L83 | integer L479, allowEmptyString L480 | L220 |
| `permanent_province_id` | `int\|null` L84 | integer L483, allowEmptyString L484 | L221 |
| `permanent_district_id` | `int\|null` L85 | integer L487, allowEmptyString L488 | L222 |
| `permanent_ward_id` | `int\|null` L86 | integer L491, allowEmptyString L492 | L223 |
| `permanent_address` | `string\|null` L87 | scalar L495, maxLength L496, allowEmptyString L497 | L224 |
| `household_name` | `string\|null` L88 | scalar L500, maxLength L501, allowEmptyString L502 | L225 |
| `household_phone` | `string\|null` L89 | scalar L505, maxLength L506, allowEmptyString L507 | L226 |
| `household_book_no` | `string\|null` L90 | scalar L510, maxLength L511, allowEmptyString L512 | L227 |
| `household_papers_type` | `string\|null` L91 | scalar L515, maxLength L516, allowEmptyString L517 | L228 |
| `household_id_number` | `string\|null` L92 | scalar L520, maxLength L521, allowEmptyString L522 | L229 |
| `house_hold_date_of_birth` | `string\|null` L93 | scalar L525, maxLength L526, allowEmptyString L527 | L230 |
| `house_holder_relation_type` | `string\|null` L94 | scalar L530, maxLength L531, allowEmptyString L532 | L231 |
| `house_hold_code` | `string\|null` L95 | scalar L535, maxLength L536, allowEmptyString L537 | L232 |
| `social_ins_no` | `string\|null` L96 | scalar L540, maxLength L541, allowEmptyString L542 | L233 |
| `social_ins_register_date` | `\Cake\I18n\DateTime\|null` L97 | dateTime L545, allowEmptyDateTime L546 | L234 |
| `social_ins_issued_date` | `\Cake\I18n\DateTime\|null` L98 | dateTime L549, allowEmptyDateTime L550 | L235 |
| `social_ins_issued_place` | `string\|null` L99 | scalar L553, maxLength L554, allowEmptyString L555 | L236 |
| `socical_ins_no_join` | `bool\|null` L100 | boolean L558, allowEmptyString L559 | L237 |
| `status_book_social` | `string\|null` L101 | scalar L562, maxLength L563, allowEmptyString L564 | L238 |
| `unemployment_ins_register_date` | `\Cake\I18n\DateTime\|null` L102 | dateTime L567, allowEmptyDateTime L568 | L239 |
| `union_joined_date` | `\Cake\I18n\DateTime\|null` L103 | dateTime L571, allowEmptyDateTime L572 | L240 |
| `health_type` | `string\|null` L104 | scalar L575, maxLength L576, allowEmptyString L577 | L241 |
| `blood_group` | `string\|null` L105 | scalar L580, maxLength L581, allowEmptyString L582 | L242 |
| `description_health` | `string\|null` L106 | scalar L585, maxLength L586, allowEmptyString L587 | L243 |
| `height` | `float\|null` L107 | numeric L590, allowEmptyString L591 | L244 |
| `weight` | `float\|null` L108 | numeric L594, allowEmptyString L595 | L245 |
| `shoe_size` | `string\|null` L109 | scalar L598, maxLength L599, allowEmptyString L600 | L246 |
| `pant_size` | `string\|null` L110 | scalar L603, maxLength L604, allowEmptyString L605 | L247 |
| `coat_size` | `string\|null` L111 | scalar L608, maxLength L609, allowEmptyString L610 | L248 |
| `password` | `string\|null` L112 | scalar L613, maxLength L614, allowEmptyString L615 | L249 |
| `picture` | `string\|null` L113 | scalar L618, maxLength L619, allowEmptyString L620 | L250 |
| `status` | `string\|null` L114 | scalar L623, maxLength L624, allowEmptyString L625 | L251 |
| `original_employee_id` | `int\|null` L115 | integer L628, allowEmptyString L629 | L252 |
| `file_attached` | `string\|null` L116 | scalar L632, maxLength L633, allowEmptyString L634 | L253 |
| `is_handover` | `bool\|null` L117 | boolean L637, allowEmptyString L638 | L254 |
| `date_handover` | `\Cake\I18n\DateTime\|null` L118 | dateTime L641, allowEmptyDateTime L642 | L255 |
| `file_attached1` | `string\|null` L119 | scalar L645, maxLength L646, allowEmptyString L647 | L256 |
| `description` | `string\|null` L120 | scalar L650, maxLength L651, allowEmptyString L652 | L257 |
| `user_create` | `string\|null` L121 | scalar L655, maxLength L656, allowEmptyString L657 | L258 |
| `user_update` | `string\|null` L122 | scalar L660, maxLength L661, allowEmptyString L662 | L259 |
| `date_create` | `\Cake\I18n\DateTime\|null` L123 | dateTime L665, allowEmptyDateTime L666 | L260 |
| `date_update` | `\Cake\I18n\DateTime\|null` L124 | dateTime L669, allowEmptyDateTime L670 | L261 |
| `is_deleted` | `bool\|null` L125 | boolean L673, allowEmptyString L674 | L262 |
| `candidate_id` | `int\|null` L126 | integer L677, allowEmptyString L678 | L263 |
| `ethnic` | — | — | L264 |
| `user` | — | — | L265 |

Nguồn [src/Model/Table/EmployeesTable.php](../../../hrm/src/Model/Table/EmployeesTable.php) · [src/Model/Entity/Employee.php](../../../hrm/src/Model/Entity/Employee.php) · [tests/Fixture/EmployeesFixture.php](../../../hrm/tests/Fixture/EmployeesFixture.php).

## ethnics

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L44.
- **Consumer** Ethnics. [Ethnics](../requirements/ethnics.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string` L12 | scalar L58, maxLength L59, requirePresence L60, notEmptyString L61, add L62 | L34 |
| `name` | `string` L13 | scalar L65, maxLength L66, requirePresence L67, notEmptyString L68 | L35 |
| `description` | `string\|null` L14 | scalar L71, maxLength L72, allowEmptyString L73 | L36 |
| `order_no` | `int\|null` L15 | integer L76, allowEmptyString L77 | L37 |
| `created_by` | `int\|null` L16 | integer L80, allowEmptyString L81 | L38 |
| `modified_by` | `int\|null` L17 | integer L84, allowEmptyString L85 | L39 |
| `created` | `\Cake\I18n\DateTime\|null` L18 | — | L40 |
| `modified` | `\Cake\I18n\DateTime\|null` L19 | — | L41 |
| `is_deleted` | `bool` L20 | boolean L88, notEmptyString L89 | L42 |

Nguồn [src/Model/Table/EthnicsTable.php](../../../hrm/src/Model/Table/EthnicsTable.php) · [src/Model/Entity/Ethnic.php](../../../hrm/src/Model/Entity/Ethnic.php) · [tests/Fixture/EthnicsFixture.php](../../../hrm/tests/Fixture/EthnicsFixture.php).

## fault_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** FaultTypes. [FaultTypes](../requirements/fault-types.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | requirePresence L26, notEmptyString L27, maxLength L32 | L24 |
| `fault_type_name` | `string\|null` L13 | requirePresence L29, notEmptyString L30, maxLength L34 | L25 |
| `description` | `string\|null` L14 | maxLength L36 | L26 |
| `created_by` | `string\|null` L15 | maxLength L38 | L27 |
| `modified_by` | `string\|null` L16 | maxLength L40 | L28 |
| `created` | `\Cake\I18n\DateTime\|null` L17 | — | L29 |
| `modified` | `\Cake\I18n\DateTime\|null` L18 | — | L30 |
| `is_deleted` | `bool` L19 | — | L31 |

Nguồn [src/Model/Table/FaultTypesTable.php](../../../hrm/src/Model/Table/FaultTypesTable.php) · [src/Model/Entity/FaultType.php](../../../hrm/src/Model/Entity/FaultType.php).

## graduations

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** Graduations. [Graduations](../requirements/graduations.md).
- **Associations** —.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L22, maxLength L24 | L13 |
| `graduation_name` | — | notEmptyString L23, maxLength L25 | L15 |
| `description` | — | maxLength L26 | L16 |
| `order_number` | — | — | L14 |

Nguồn [src/Model/Table/GraduationsTable.php](../../../hrm/src/Model/Table/GraduationsTable.php) · [src/Model/Entity/Graduation.php](../../../hrm/src/Model/Entity/Graduation.php).

## holidays

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** WorkdayAnalysisService, AttendanceLegacyEngine. [Holidays](../requirements/holidays.md).
- **Associations** belongsTo `Countries` foreignKey `country_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L64, maxLength L65, allowEmptyString L66 | L38 |
| `holiday_name` | `string\|null` L13 | scalar L69, maxLength L70, allowEmptyString L71 | L39 |
| `holiday_type` | `string\|null` L14 | scalar L74, maxLength L75, allowEmptyString L76 | L40 |
| `country_id` | `int\|null` L15 | nonNegativeInteger L79, allowEmptyString L80 | L41 |
| `holiday_date` | `\Cake\I18n\DateTime\|null` L16 | dateTime L83, allowEmptyDateTime L84 | L42 |
| `description` | `string\|null` L17 | scalar L87, maxLength L88, allowEmptyString L89 | L43 |
| `created_by` | `string\|null` L18 | scalar L92, maxLength L93, allowEmptyString L94 | L44 |
| `modified_by` | `string\|null` L19 | scalar L97, maxLength L98, allowEmptyString L99 | L45 |
| `created` | `\Cake\I18n\DateTime\|null` L20 | — | L46 |
| `modified` | `\Cake\I18n\DateTime\|null` L21 | — | L47 |
| `is_deleted` | `bool\|null` L22 | boolean L102, allowEmptyString L103 | L48 |
| `country` | — | — | L49 |

Nguồn [src/Model/Table/HolidaysTable.php](../../../hrm/src/Model/Table/HolidaysTable.php) · [src/Model/Entity/Holiday.php](../../../hrm/src/Model/Entity/Holiday.php) · [tests/Fixture/HolidaysFixture.php](../../../hrm/tests/Fixture/HolidaysFixture.php).

## job_titles

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** JobTitles. [JobTitles](../requirements/job-titles.md).
- **Associations** belongsTo `RefPosition` className `Positions`, foreignKey `position_id`, joinType `LEFT` L17<br>belongsTo `RefEmployeeType` className `EmployeeTypes`, foreignKey `employee_type_id`, joinType `LEFT` L22<br>belongsTo `RefEmployeeGroup` className `EmployeeGroups`, foreignKey `employee_group_id`, joinType `LEFT` L27<br>belongsTo `RefEmployeeLevel` className `EmployeeLevels`, foreignKey `employee_level_id`, joinType `LEFT` L32<br>belongsTo `RefLaborForm` className `LaborForms`, foreignKey `labor_form_id`, joinType `LEFT` L37<br>belongsTo `RefLaborType` className `LaborTypes`, foreignKey `labor_type_id`, joinType `LEFT` L42<br>belongsTo `RefPayrollTable` className `PayrollTables`, foreignKey `payroll_table_id`, joinType `LEFT` L47<br>belongsTo `RefPayrollGroup` className `PayrollGroups`, foreignKey `payroll_group_id`, joinType `LEFT` L52<br>belongsTo `RefCostCenter` className `CostCenters`, foreignKey `cost_center_id`, joinType `LEFT` L57<br>belongsTo `RefAttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L62.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L71, maxLength L73 | L13 |
| `job_title_name` | — | notEmptyString L72, maxLength L74 | L15 |
| `job_title_name_en` | — | maxLength L75 | L16 |
| `job_title_name_ins` | — | maxLength L76 | L17 |
| `color_type` | — | maxLength L77 | L30 |
| `style` | — | maxLength L78 | L31 |
| `description` | — | maxLength L79 | L35 |
| `position_id` | — | — | L14 |
| `annual_leave_days` | — | — | L18 |
| `bonus_rate` | — | — | L19 |
| `employee_type_id` | — | — | L20 |
| `employee_group_id` | — | — | L21 |
| `employee_level_id` | — | — | L22 |
| `labor_form_id` | — | — | L23 |
| `labor_type_id` | — | — | L24 |
| `payroll_table_id` | — | — | L25 |
| `payroll_group_id` | — | — | L26 |
| `cost_center_id` | — | — | L27 |
| `att_grade_type_id` | — | — | L28 |
| `max_ins_accident` | — | — | L29 |
| `is_assign_uniform` | — | — | L32 |
| `probation_days` | — | — | L33 |
| `headcount` | — | — | L34 |

Nguồn [src/Model/Table/JobTitlesTable.php](../../../hrm/src/Model/Table/JobTitlesTable.php) · [src/Model/Entity/JobTitle.php](../../../hrm/src/Model/Entity/JobTitle.php).

## labor_forms

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** LaborForms. [LaborForms](../requirements/labor-forms.md).
- **Associations** belongsTo `RefJobTitle` className `JobTitles`, foreignKey `job_title_id`, joinType `LEFT` L17.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L26, maxLength L28 | L13 |
| `labor_form_name` | — | notEmptyString L27, maxLength L29 | L14 |
| `description` | — | maxLength L30 | L17 |
| `job_title_id` | — | — | L15 |
| `bonus_rate` | — | — | L16 |

Nguồn [src/Model/Table/LaborFormsTable.php](../../../hrm/src/Model/Table/LaborFormsTable.php) · [src/Model/Entity/LaborForm.php](../../../hrm/src/Model/Entity/LaborForm.php).

## labor_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** LaborTypes. [LaborTypes](../requirements/labor-types.md).
- **Associations** —.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L22, maxLength L24 | L13 |
| `labor_type_name` | — | notEmptyString L23, maxLength L25 | L14 |
| `description` | — | maxLength L26 | L15 |

Nguồn [src/Model/Table/LaborTypesTable.php](../../../hrm/src/Model/Table/LaborTypesTable.php) · [src/Model/Entity/LaborType.php](../../../hrm/src/Model/Entity/LaborType.php).

## leave_days

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L47.
- **Consumer** LeaveDays. [LeaveDays](../requirements/leave-days.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L51<br>belongsTo `LeaveTypes` foreignKey `leave_type_id`, joinType `LEFT` L56<br>belongsTo `CurrentApprovers` className `Employees`, foreignKey `current_approve_by`, joinType `LEFT` L61<br>belongsTo `NextApprovers` className `Employees`, foreignKey `next_approve_by`, joinType `LEFT` L67.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L83, maxLength L84, allowEmptyString L85 | L49 |
| `employee_id` | `int\|null` L13 | integer L88, allowEmptyString L89 | L50 |
| `date_start` | `\Cake\I18n\DateTime\|null` L14 | dateTime L92, allowEmptyDateTime L93 | L51 |
| `date_end` | `\Cake\I18n\DateTime\|null` L15 | dateTime L96, allowEmptyDateTime L97 | L52 |
| `leave_type_id` | `int\|null` L16 | integer L100, allowEmptyString L101 | L53 |
| `duration_type` | `string\|null` L17 | scalar L104, maxLength L105, allowEmptyString L106 | L54 |
| `status` | `string\|null` L18 | scalar L109, maxLength L110, allowEmptyString L111 | L55 |
| `current_approve_by` | `int\|null` L19 | integer L114, allowEmptyString L115 | L56 |
| `next_approve_by` | `int\|null` L20 | integer L118, allowEmptyString L119 | L57 |
| `is_feedback` | `bool\|null` L21 | boolean L122, allowEmptyString L123 | L58 |
| `is_send_mail` | `bool\|null` L22 | boolean L126, allowEmptyString L127 | L59 |
| `feedback_comment` | `string\|null` L23 | scalar L130, maxLength L131, allowEmptyString L132 | L60 |
| `reject_comment` | `string\|null` L24 | scalar L135, maxLength L136, allowEmptyString L137 | L61 |
| `date_inform` | `\Cake\I18n\DateTime\|null` L25 | dateTime L140, allowEmptyDateTime L141 | L62 |
| `is_document_ins` | `bool\|null` L26 | boolean L144, allowEmptyString L145 | L63 |
| `is_pregnant` | `bool\|null` L27 | boolean L148, allowEmptyString L149 | L64 |
| `description` | `string\|null` L28 | scalar L152, maxLength L153, allowEmptyString L154 | L65 |
| `created_by` | `int\|null` L29 | integer L157, allowEmptyString L158 | L66 |
| `modified_by` | `int\|null` L30 | integer L161, allowEmptyString L162 | L67 |
| `created` | `\Cake\I18n\DateTime\|null` L31 | — | L68 |
| `modified` | `\Cake\I18n\DateTime\|null` L32 | — | L69 |
| `is_deleted` | `bool` L33 | boolean L165, notEmptyString L166 | L70 |
| `employee` | — | — | L71 |

Nguồn [src/Model/Table/LeaveDaysTable.php](../../../hrm/src/Model/Table/LeaveDaysTable.php) · [src/Model/Entity/LeaveDay.php](../../../hrm/src/Model/Entity/LeaveDay.php) · [tests/Fixture/LeaveDaysFixture.php](../../../hrm/tests/Fixture/LeaveDaysFixture.php).

## leave_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** LeaveDays, AttGradeTypes và hai bước chấm công. [LeaveTypes](../requirements/leave-types.md).
- **Associations** hasMany `LeaveDays` foreignKey `leave_type_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string` L12 | scalar L64, maxLength L65, requirePresence L66, notEmptyString L67 | L43 |
| `name` | `string` L13 | scalar L70, maxLength L71, requirePresence L72, notEmptyString L73 | L44 |
| `leave_type` | `string\|null` L14 | scalar L76, maxLength L77, allowEmptyString L78 | L45 |
| `max_per_time` | `string\|null` L15 | decimal L81, allowEmptyString L82 | L46 |
| `max_per_year` | `string\|null` L16 | decimal L85, allowEmptyString L86 | L47 |
| `ins_doc_type` | `string\|null` L17 | scalar L89, maxLength L90, allowEmptyString L91 | L48 |
| `company_rate` | `string\|null` L18 | decimal L94, allowEmptyString L95 | L49 |
| `insurance_rate` | `string\|null` L19 | decimal L98, allowEmptyString L99 | L50 |
| `remove_holiday` | `bool` L20 | boolean L102, notEmptyString L103 | L51 |
| `is_not_show_portal` | `bool` L21 | boolean L106, notEmptyString L107 | L52 |
| `description` | `string\|null` L22 | scalar L110, maxLength L111, allowEmptyString L112 | L53 |
| `created_by` | `int\|null` L23 | nonNegativeInteger L115, allowEmptyString L116 | L54 |
| `modified_by` | `int\|null` L24 | nonNegativeInteger L119, allowEmptyString L120 | L55 |
| `created` | `\Cake\I18n\DateTime\|null` L25 | — | L56 |
| `modified` | `\Cake\I18n\DateTime\|null` L26 | — | L57 |
| `is_deleted` | `bool` L27 | boolean L123, notEmptyString L124 | L58 |

Nguồn [src/Model/Table/LeaveTypesTable.php](../../../hrm/src/Model/Table/LeaveTypesTable.php) · [src/Model/Entity/LeaveType.php](../../../hrm/src/Model/Entity/LeaveType.php) · [tests/Fixture/LeaveTypesFixture.php](../../../hrm/tests/Fixture/LeaveTypesFixture.php).

## locations

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L52.
- **Consumer** Employees, OrgStructures. [Locations](../requirements/locations.md).
- **Associations** belongsTo `Countries` foreignKey `country_id` L56<br>belongsTo `Provinces` foreignKey `province_id` L59<br>belongsTo `Districts` foreignKey `district_id` L62<br>belongsTo `Wards` foreignKey `ward_id` L65<br>hasMany `Employees` foreignKey `location_id` L68<br>hasMany `OrgStructures` foreignKey `location_id` L71<br>hasMany `WorkHistories` foreignKey `location_id` L74.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L88, maxLength L89, allowEmptyString L90 | L47 |
| `location_name` | `string\|null` L13 | scalar L93, maxLength L94, allowEmptyString L95 | L48 |
| `region_type` | `string\|null` L14 | scalar L98, maxLength L99, allowEmptyString L100 | L49 |
| `country_id` | `int\|null` L15 | nonNegativeInteger L103, allowEmptyString L104 | L50 |
| `province_id` | `int\|null` L16 | nonNegativeInteger L107, allowEmptyString L108 | L51 |
| `district_id` | `int\|null` L17 | nonNegativeInteger L111, allowEmptyString L112 | L52 |
| `ward_id` | `int\|null` L18 | nonNegativeInteger L115, allowEmptyString L116 | L53 |
| `address` | `string\|null` L19 | scalar L119, maxLength L120, allowEmptyString L121 | L54 |
| `description` | `string\|null` L20 | scalar L124, maxLength L125, allowEmptyString L126 | L55 |
| `created_by` | `string\|null` L21 | scalar L129, maxLength L130, allowEmptyString L131 | L56 |
| `modified_by` | `string\|null` L22 | scalar L134, maxLength L135, allowEmptyString L136 | L57 |
| `created` | `\Cake\I18n\DateTime\|null` L23 | — | L58 |
| `modified` | `\Cake\I18n\DateTime\|null` L24 | — | L59 |
| `is_deleted` | `bool\|null` L25 | boolean L139, allowEmptyString L140 | L60 |
| `country` | — | — | L61 |
| `province` | — | — | L62 |
| `district` | — | — | L63 |
| `ward` | — | — | L64 |

Nguồn [src/Model/Table/LocationsTable.php](../../../hrm/src/Model/Table/LocationsTable.php) · [src/Model/Entity/Location.php](../../../hrm/src/Model/Entity/Location.php) · [tests/Fixture/LocationsFixture.php](../../../hrm/tests/Fixture/LocationsFixture.php).

## maternities

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** Hai bước chấm công. [Maternities](../requirements/maternities.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L64, maxLength L65, allowEmptyString L66 | L39 |
| `employee_id` | `int\|null` L13 | nonNegativeInteger L69, allowEmptyString L70 | L40 |
| `date_start` | `\Cake\I18n\DateTime\|null` L14 | dateTime L73, allowEmptyDateTime L74 | L41 |
| `date_end` | `\Cake\I18n\DateTime\|null` L15 | dateTime L77, allowEmptyDateTime L78 | L42 |
| `date_end_real` | `\Cake\I18n\DateTime\|null` L16 | dateTime L81, allowEmptyDateTime L82 | L43 |
| `is_pregnant` | `bool\|null` L17 | boolean L85, allowEmptyString L86 | L44 |
| `description` | `string\|null` L18 | scalar L89, maxLength L90, allowEmptyString L91 | L45 |
| `created_by` | `string\|null` L19 | scalar L94, maxLength L95, allowEmptyString L96 | L46 |
| `modified_by` | `string\|null` L20 | scalar L99, maxLength L100, allowEmptyString L101 | L47 |
| `created` | `\Cake\I18n\DateTime\|null` L21 | — | L48 |
| `modified` | `\Cake\I18n\DateTime\|null` L22 | — | L49 |
| `is_deleted` | `bool\|null` L23 | boolean L104, allowEmptyString L105 | L50 |
| `employee` | — | — | L51 |

Nguồn [src/Model/Table/MaternitiesTable.php](../../../hrm/src/Model/Table/MaternitiesTable.php) · [src/Model/Entity/Maternity.php](../../../hrm/src/Model/Entity/Maternity.php) · [tests/Fixture/MaternitiesFixture.php](../../../hrm/tests/Fixture/MaternitiesFixture.php).

## nationalities

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** Employees, Candidates. [Nationalities](../requirements/nationalities.md).
- **Associations** hasMany `Employees` foreignKey `nationality_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L64, maxLength L65, allowEmptyString L66, add L67 | L36 |
| `nationality_name` | `string\|null` L13 | scalar L70, maxLength L71, allowEmptyString L72 | L37 |
| `order_number` | `int\|null` L14 | integer L75, allowEmptyString L76 | L38 |
| `description` | `string\|null` L15 | scalar L79, maxLength L80, allowEmptyString L81 | L39 |
| `created_by` | `string\|null` L16 | scalar L84, maxLength L85, allowEmptyString L86 | L40 |
| `modified_by` | `string\|null` L17 | scalar L89, maxLength L90, allowEmptyString L91 | L41 |
| `created` | `\Cake\I18n\DateTime\|null` L18 | — | L42 |
| `modified` | `\Cake\I18n\DateTime\|null` L19 | — | L43 |
| `is_deleted` | `bool` L20 | boolean L94, notEmptyString L95 | L44 |

Nguồn [src/Model/Table/NationalitiesTable.php](../../../hrm/src/Model/Table/NationalitiesTable.php) · [src/Model/Entity/Nationality.php](../../../hrm/src/Model/Entity/Nationality.php) · [tests/Fixture/NationalitiesFixture.php](../../../hrm/tests/Fixture/NationalitiesFixture.php).

## org_rosters

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** OrgRosters. [OrgRosters](../requirements/org-rosters.md).
- **Associations** belongsTo `OrgStructure` className `OrgStructures`, foreignKey `org_structure_id`, joinType `LEFT` L17.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `date_effective` | — | notEmptyString L26 | L15 |
| `code` | — | — | L13 |
| `org_structure_id` | — | — | L14 |
| `mon_shift_id1` | — | — | L16 |
| `tue_shift_id1` | — | — | L17 |
| `wed_shift_id1` | — | — | L18 |
| `thu_shift_id1` | — | — | L19 |
| `fri_shift_id1` | — | — | L20 |
| `sat_shift_id1` | — | — | L21 |
| `sun_shift_id1` | — | — | L22 |
| `mon_shift_id2` | — | — | L23 |
| `tue_shift_id2` | — | — | L24 |
| `wed_shift_id2` | — | — | L25 |
| `thu_shift_id2` | — | — | L26 |
| `fri_shift_id2` | — | — | L27 |
| `sat_shift_id2` | — | — | L28 |
| `sun_shift_id2` | — | — | L29 |
| `status` | — | — | L30 |
| `description` | — | — | L31 |

Nguồn [src/Model/Table/OrgRostersTable.php](../../../hrm/src/Model/Table/OrgRostersTable.php) · [src/Model/Entity/OrgRoster.php](../../../hrm/src/Model/Entity/OrgRoster.php) · [tests/Fixture/OrgRostersFixture.php](../../../hrm/tests/Fixture/OrgRostersFixture.php).

## org_structures

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** OrgStructures. [OrgStructures](../requirements/org-structures.md).
- **Associations** belongsTo `ParentOrgStructure` className `OrgStructures`, foreignKey `parent_id`, joinType `LEFT` L17<br>belongsTo `Manager` className `Employees`, foreignKey `manager_id`, joinType `LEFT` L22<br>belongsTo `SeniorManager` className `Employees`, foreignKey `senior_manager_id`, joinType `LEFT` L27<br>belongsTo `Region` className `Regions`, foreignKey `region_id`, joinType `LEFT` L32<br>belongsTo `Province` className `Provinces`, foreignKey `province_id`, joinType `LEFT` L37<br>belongsTo `District` className `Districts`, foreignKey `district_id`, joinType `LEFT` L42<br>belongsTo `Ward` className `Wards`, foreignKey `ward_id`, joinType `LEFT` L47<br>belongsTo `Company` className `Companies`, foreignKey `company_id`, joinType `LEFT` L52<br>belongsTo `Location` className `Locations`, foreignKey `location_id`, joinType `LEFT` L57<br>hasMany `OrgRosters` foreignKey `org_structure_id` L62<br>hasMany `ChildOrgStructures` className `OrgStructures`, foreignKey `parent_id` L65.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L73 | L14 |
| `org_structure_name` | — | notEmptyString L74 | L17 |
| `parent_id` | — | — | L13 |
| `order_number` | — | — | L15 |
| `org_structure_level` | — | — | L16 |
| `org_structure_name_en` | — | — | L18 |
| `manager_id` | — | — | L19 |
| `senior_manager_id` | — | — | L20 |
| `region_id` | — | — | L21 |
| `province_id` | — | — | L22 |
| `district_id` | — | — | L23 |
| `ward_id` | — | — | L24 |
| `address` | — | — | L25 |
| `description` | — | — | L26 |
| `headcount_plan` | — | — | L27 |
| `company_id` | — | — | L28 |
| `date_start` | — | — | L29 |
| `date_end` | — | — | L30 |
| `location_id` | — | — | L31 |

Nguồn [src/Model/Table/OrgStructuresTable.php](../../../hrm/src/Model/Table/OrgStructuresTable.php) · [src/Model/Entity/OrgStructure.php](../../../hrm/src/Model/Entity/OrgStructure.php).

## overtime_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L44.
- **Consumer** Overtimes, AttendanceLegacyEngine. [OvertimeTypes](../requirements/overtime-types.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L58, maxLength L59, allowEmptyString L60 | L39 |
| `overtime_type_name` | `string\|null` L13 | scalar L63, maxLength L64, allowEmptyString L65 | L40 |
| `overtime_type` | `string\|null` L14 | scalar L68, maxLength L69, allowEmptyString L70 | L41 |
| `overtime_rate` | `string\|null` L15 | decimal L73, allowEmptyString L74 | L42 |
| `payment_type` | `string\|null` L16 | scalar L77, maxLength L78, allowEmptyString L79 | L43 |
| `cash_rate` | `string\|null` L17 | decimal L82, allowEmptyString L83 | L44 |
| `compensatory_rate` | `string\|null` L18 | decimal L86, allowEmptyString L87 | L45 |
| `tax_rate` | `string\|null` L19 | decimal L90, allowEmptyString L91 | L46 |
| `description` | `string\|null` L20 | scalar L94, maxLength L95, allowEmptyString L96 | L47 |
| `created_by` | `string\|null` L21 | scalar L99, maxLength L100, allowEmptyString L101 | L48 |
| `modified_by` | `string\|null` L22 | scalar L104, maxLength L105, allowEmptyString L106 | L49 |
| `created` | `\Cake\I18n\DateTime\|null` L23 | — | L50 |
| `modified` | `\Cake\I18n\DateTime\|null` L24 | — | L51 |
| `is_deleted` | `bool` L25 | boolean L109, notEmptyString L110 | L52 |

Nguồn [src/Model/Table/OvertimeTypesTable.php](../../../hrm/src/Model/Table/OvertimeTypesTable.php) · [src/Model/Entity/OvertimeType.php](../../../hrm/src/Model/Entity/OvertimeType.php) · [tests/Fixture/OvertimeTypesFixture.php](../../../hrm/tests/Fixture/OvertimeTypesFixture.php).

## overtimes

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L48.
- **Consumer** Overtimes. [Overtimes](../requirements/overtimes.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `Shifts` foreignKey `shift_id` L55<br>belongsTo `OvertimeTypes` className `OvertimeTypes`, foreignKey `overtime_type_id`, joinType `LEFT` L60<br>belongsTo `CurrentApprovers` className `Employees`, foreignKey `current_approve_by`, joinType `LEFT` L67<br>belongsTo `NextApprovers` className `Employees`, foreignKey `next_approve_by`, joinType `LEFT` L73.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L89, maxLength L90, allowEmptyString L91 | L58 |
| `employee_id` | `int\|null` L13 | integer L94, allowEmptyString L95 | L59 |
| `duration_type` | `string\|null` L14 | scalar L98, maxLength L99, allowEmptyString L100 | L60 |
| `shift_id` | `int\|null` L15 | integer L103, allowEmptyString L104 | L61 |
| `work_date` | `\Cake\I18n\DateTime\|null` L16 | dateTime L107, allowEmptyDateTime L108 | L62 |
| `in_time` | `\Cake\I18n\DateTime\|null` L17 | dateTime L111, allowEmptyDateTime L112 | L63 |
| `out_time` | `\Cake\I18n\DateTime\|null` L18 | dateTime L115, allowEmptyDateTime L116 | L64 |
| `register_hours1` | `string\|null` L19 | decimal L119, allowEmptyString L120 | L65 |
| `overtime_type_id1` | `int\|null` L20 | integer L123, allowEmptyString L124 | L66 |
| `register_hours2` | `string\|null` L21 | decimal L127, allowEmptyString L128 | L67 |
| `overtime_type_id2` | `int\|null` L22 | integer L131, allowEmptyString L132 | L68 |
| `register_hours3` | `string\|null` L23 | decimal L135, allowEmptyString L136 | L69 |
| `overtime_type_id3` | `int\|null` L24 | integer L139, allowEmptyString L140 | L70 |
| `register_hours4` | `string\|null` L25 | decimal L143, allowEmptyString L144 | L71 |
| `overtime_type_id4` | `int\|null` L26 | integer L147, allowEmptyString L148 | L72 |
| `approved_hours` | `string\|null` L27 | decimal L151, allowEmptyString L152 | L73 |
| `reason_ot` | `string\|null` L28 | scalar L155, maxLength L156, allowEmptyString L157 | L74 |
| `status` | `string\|null` L29 | scalar L160, maxLength L161, allowEmptyString L162 | L75 |
| `current_approve_by` | `int\|null` L30 | integer L165, allowEmptyString L166 | L76 |
| `next_approve_by` | `int\|null` L31 | integer L169, allowEmptyString L170 | L77 |
| `is_feedback` | `bool\|null` L32 | boolean L173, allowEmptyString L174 | L78 |
| `is_send_mail` | `bool\|null` L33 | boolean L177, allowEmptyString L178 | L79 |
| `feedback_comment` | `string\|null` L34 | scalar L181, maxLength L182, allowEmptyString L183 | L80 |
| `reject_comment` | `string\|null` L35 | scalar L186, maxLength L187, allowEmptyString L188 | L81 |
| `description` | `string\|null` L36 | scalar L191, maxLength L192, allowEmptyString L193 | L82 |
| `created_by` | `string\|null` L37 | scalar L196, maxLength L197, allowEmptyString L198 | L83 |
| `modified_by` | `string\|null` L38 | scalar L201, maxLength L202, allowEmptyString L203 | L84 |
| `created` | `\Cake\I18n\DateTime\|null` L39 | — | L85 |
| `modified` | `\Cake\I18n\DateTime\|null` L40 | — | L86 |
| `is_deleted` | `bool` L41 | boolean L206, notEmptyString L207 | L87 |
| `employee` | — | — | L88 |
| `shift` | — | — | L89 |

Nguồn [src/Model/Table/OvertimesTable.php](../../../hrm/src/Model/Table/OvertimesTable.php) · [src/Model/Entity/Overtime.php](../../../hrm/src/Model/Entity/Overtime.php) · [tests/Fixture/OvertimesFixture.php](../../../hrm/tests/Fixture/OvertimesFixture.php).

## payroll_groups

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L49.
- **Consumer** Employees options. [PayrollGroups](../requirements/payroll-groups.md).
- **Associations** hasMany `Employees` foreignKey `payroll_group_id` L53<br>hasMany `JobTitles` foreignKey `payroll_group_id` L56<br>hasMany `Positions` foreignKey `payroll_group_id` L59<br>hasMany `WorkHistories` foreignKey `payroll_group_id` L62.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L76, maxLength L77, allowEmptyString L78 | L38 |
| `payroll_group_name` | `string\|null` L13 | scalar L81, maxLength L82, allowEmptyString L83 | L39 |
| `description` | `string\|null` L14 | scalar L86, maxLength L87, allowEmptyString L88 | L40 |
| `created_by` | `string\|null` L15 | scalar L91, maxLength L92, allowEmptyString L93 | L41 |
| `modified_by` | `string\|null` L16 | scalar L96, maxLength L97, allowEmptyString L98 | L42 |
| `created` | `\Cake\I18n\DateTime\|null` L17 | — | L43 |
| `modified` | `\Cake\I18n\DateTime\|null` L18 | — | L44 |
| `is_deleted` | `bool\|null` L19 | boolean L101, allowEmptyString L102 | L45 |

Nguồn [src/Model/Table/PayrollGroupsTable.php](../../../hrm/src/Model/Table/PayrollGroupsTable.php) · [src/Model/Entity/PayrollGroup.php](../../../hrm/src/Model/Entity/PayrollGroup.php) · [tests/Fixture/PayrollGroupsFixture.php](../../../hrm/tests/Fixture/PayrollGroupsFixture.php).

## payroll_tables

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L48.
- **Consumer** Employees options. [PayrollTables](../requirements/payroll-tables.md).
- **Associations** hasMany `Employees` foreignKey `payroll_table_id` L52<br>hasMany `JobTitles` foreignKey `payroll_table_id` L55<br>hasMany `WorkHistories` foreignKey `payroll_table_id` L58.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L72, maxLength L73, allowEmptyString L74 | L38 |
| `payroll_table_name` | `string\|null` L13 | scalar L77, maxLength L78, allowEmptyString L79 | L39 |
| `export_id` | `int\|null` L14 | nonNegativeInteger L82, allowEmptyString L83 | L40 |
| `description` | `string\|null` L15 | scalar L86, maxLength L87, allowEmptyString L88 | L41 |
| `created_by` | `string\|null` L16 | scalar L91, maxLength L92, allowEmptyString L93 | L42 |
| `modified_by` | `string\|null` L17 | scalar L96, maxLength L97, allowEmptyString L98 | L43 |
| `created` | `\Cake\I18n\DateTime\|null` L18 | — | L44 |
| `modified` | `\Cake\I18n\DateTime\|null` L19 | — | L45 |
| `is_deleted` | `bool\|null` L20 | boolean L101, allowEmptyString L102 | L46 |

Nguồn [src/Model/Table/PayrollTablesTable.php](../../../hrm/src/Model/Table/PayrollTablesTable.php) · [src/Model/Entity/PayrollTable.php](../../../hrm/src/Model/Entity/PayrollTable.php) · [tests/Fixture/PayrollTablesFixture.php](../../../hrm/tests/Fixture/PayrollTablesFixture.php).

## permissions

DDL có trong repository. Xem [DDL vật lý](#ddl-vật-lý-trong-repository).

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** Permissions. [Permissions](../requirements/permissions.md).
- **Associations** hasMany `RolePermissions` foreignKey `permission_id` L50.
- **Audit/cờ lưu trữ** `created`, `modified`.
- **Đích** Đối chiếu Core Starter và mapping quyền/ID. Liên kết Employees chờ chính sách và DDL.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string` L12 | scalar L64, maxLength L65, requirePresence L66, notEmptyString L67, add L68 | L33 |
| `name` | `string` L13 | scalar L71, maxLength L72, requirePresence L73, notEmptyString L74 | L34 |
| `module` | `string` L14 | scalar L77, maxLength L78, requirePresence L79, notEmptyString L80 | L35 |
| `description` | `string\|null` L15 | scalar L83, maxLength L84, allowEmptyString L85 | L36 |
| `created` | `\Cake\I18n\DateTime\|null` L16 | — | L37 |
| `modified` | `\Cake\I18n\DateTime\|null` L17 | — | L38 |

Nguồn [src/Model/Table/PermissionsTable.php](../../../hrm/src/Model/Table/PermissionsTable.php) · [src/Model/Entity/Permission.php](../../../hrm/src/Model/Entity/Permission.php) · [tests/Fixture/PermissionsFixture.php](../../../hrm/tests/Fixture/PermissionsFixture.php).

## positions

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** Positions. [Positions](../requirements/positions.md).
- **Associations** belongsTo `RefSalaryRank` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L17<br>belongsTo `RefSalaryRankDetail` className `SalaryRankDetails`, foreignKey `salary_rank_detail_id`, joinType `LEFT` L22<br>belongsTo `RefAttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L27<br>belongsTo `RefPayrollGroup` className `PayrollGroups`, foreignKey `payroll_group_id`, joinType `LEFT` L32.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L41, maxLength L43 | L13 |
| `position_name` | — | notEmptyString L42, maxLength L44 | L14 |
| `position_name_en` | — | maxLength L45 | L15 |
| `position_name_ins` | — | maxLength L46 | L16 |
| `description` | — | maxLength L47 | L23 |
| `annual_leave_days` | — | — | L17 |
| `is_sign_nda` | — | — | L18 |
| `salary_rank_id` | — | — | L19 |
| `salary_rank_detail_id` | — | — | L20 |
| `att_grade_type_id` | — | — | L21 |
| `payroll_group_id` | — | — | L22 |

Nguồn [src/Model/Table/PositionsTable.php](../../../hrm/src/Model/Table/PositionsTable.php) · [src/Model/Entity/Position.php](../../../hrm/src/Model/Entity/Position.php).

## pregnancies

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** WorkdayAnalysisService. [Pregnancies](../requirements/pregnancies.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L64, maxLength L65, allowEmptyString L66 | L43 |
| `employee_id` | `int\|null` L13 | nonNegativeInteger L69, allowEmptyString L70 | L44 |
| `date_start` | `\Cake\I18n\DateTime\|null` L14 | dateTime L73, allowEmptyDateTime L74 | L45 |
| `date_end` | `\Cake\I18n\DateTime\|null` L15 | dateTime L77, allowEmptyDateTime L78 | L46 |
| `pregnancy_type` | `string\|null` L16 | scalar L81, maxLength L82, allowEmptyString L83 | L47 |
| `early_type` | `string\|null` L17 | scalar L86, maxLength L87, allowEmptyString L88 | L48 |
| `relative_id` | `int\|null` L18 | nonNegativeInteger L91, allowEmptyString L92 | L49 |
| `children_name` | `string\|null` L19 | scalar L95, maxLength L96, allowEmptyString L97 | L50 |
| `children_birthday` | `\Cake\I18n\DateTime\|null` L20 | dateTime L100, allowEmptyDateTime L101 | L51 |
| `is_pregnant` | `bool\|null` L21 | boolean L104, allowEmptyString L105 | L52 |
| `description` | `string\|null` L22 | scalar L108, maxLength L109, allowEmptyString L110 | L53 |
| `created_by` | `string\|null` L23 | scalar L113, maxLength L114, allowEmptyString L115 | L54 |
| `modified_by` | `string\|null` L24 | scalar L118, maxLength L119, allowEmptyString L120 | L55 |
| `created` | `\Cake\I18n\DateTime\|null` L25 | — | L56 |
| `modified` | `\Cake\I18n\DateTime\|null` L26 | — | L57 |
| `is_deleted` | `bool\|null` L27 | boolean L123, allowEmptyString L124 | L58 |
| `employee` | — | — | L59 |

Nguồn [src/Model/Table/PregnanciesTable.php](../../../hrm/src/Model/Table/PregnanciesTable.php) · [src/Model/Entity/Pregnancy.php](../../../hrm/src/Model/Entity/Pregnancy.php) · [tests/Fixture/PregnanciesFixture.php](../../../hrm/tests/Fixture/PregnanciesFixture.php).

## processes

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** ORM/fixture, process_id trả null trong xử lý công. [Processes](../requirements/processes.md).
- **Associations** belongsTo `Users` foreignKey `user_id` L50.
- **Audit/cờ lưu trữ** `created`, `modified`, `created_by`, `modified_by`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `created` | `DateTime\|null` | — | — |
| `modified` | `DateTime\|null` | — | — |
| `user_id` | — | nonNegativeInteger L64, allowEmptyString L65 | — |
| `code` | — | scalar L68, maxLength L69, allowEmptyString L70 | — |
| `process_type` | — | scalar L73, maxLength L74, allowEmptyString L75 | — |
| `process_name` | — | scalar L78, maxLength L79, allowEmptyString L80 | — |
| `process_content` | — | scalar L83, maxLength L84, allowEmptyString L85 | — |
| `process_percent` | — | decimal L88, allowEmptyString L89 | — |
| `sub_process_percent` | — | decimal L92, allowEmptyString L93 | — |
| `process_result` | — | scalar L96, maxLength L97, allowEmptyString L98 | — |
| `process_error` | — | scalar L101, maxLength L102, allowEmptyString L103 | — |
| `time_start` | — | dateTime L106, allowEmptyDateTime L107 | — |
| `time_end` | — | dateTime L110, allowEmptyDateTime L111 | — |
| `status` | — | scalar L114, maxLength L115, allowEmptyString L116 | — |
| `description` | — | scalar L119, maxLength L120, allowEmptyString L121 | — |
| `created_by` | — | scalar L124, maxLength L125, allowEmptyString L126 | — |
| `modified_by` | — | scalar L129, maxLength L130, allowEmptyString L131 | — |
| `is_deleted` | — | boolean L134, allowEmptyString L135 | — |

Nguồn [src/Model/Table/ProcessesTable.php](../../../hrm/src/Model/Table/ProcessesTable.php) · [src/Model/Entity/Process.php](../../../hrm/src/Model/Entity/Process.php) · [tests/Fixture/ProcessesFixture.php](../../../hrm/tests/Fixture/ProcessesFixture.php).

## provinces

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L47.
- **Consumer** Employees, OrgStructures và OptionService. [Provinces](../requirements/provinces.md).
- **Associations** belongsTo `Countries` foreignKey `country_id` L51<br>hasMany `Districts` foreignKey `province_id` L54.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `country_id` | `int\|null` L12 | integer L68, allowEmptyString L69 | L42 |
| `region_id` | `int\|null` L13 | integer L72, allowEmptyString L73 | L43 |
| `code` | `string\|null` L14 | scalar L76, maxLength L77, allowEmptyString L78 | L44 |
| `ins_code` | `string\|null` L15 | scalar L81, maxLength L82, allowEmptyString L83 | L45 |
| `tax_code` | `string\|null` L16 | scalar L86, maxLength L87, allowEmptyString L88 | L46 |
| `map_code` | `string\|null` L17 | scalar L91, maxLength L92, allowEmptyString L93 | L47 |
| `name` | `string\|null` L18 | scalar L96, maxLength L97, allowEmptyString L98 | L48 |
| `description` | `string\|null` L19 | scalar L101, maxLength L102, allowEmptyString L103 | L49 |
| `order_no` | `int\|null` L20 | integer L106, allowEmptyString L107 | L50 |
| `created_by` | `int\|null` L21 | integer L110, allowEmptyString L111 | L51 |
| `modified_by` | `int\|null` L22 | integer L114, allowEmptyString L115 | L52 |
| `created` | `\Cake\I18n\DateTime\|null` L23 | — | L53 |
| `modified` | `\Cake\I18n\DateTime\|null` L24 | — | L54 |
| `is_deleted` | `bool` L25 | boolean L118, notEmptyString L119 | L55 |
| `country` | — | — | L56 |

Nguồn [src/Model/Table/ProvincesTable.php](../../../hrm/src/Model/Table/ProvincesTable.php) · [src/Model/Entity/Province.php](../../../hrm/src/Model/Entity/Province.php) · [tests/Fixture/ProvincesFixture.php](../../../hrm/tests/Fixture/ProvincesFixture.php).

## reason_resigns

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** ReasonResigns. [ReasonResigns](../requirements/reason-resigns.md).
- **Associations** —.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L22, maxLength L24 | L13 |
| `reason_resign_name` | — | notEmptyString L23, maxLength L25 | L14 |
| `description` | — | maxLength L26 | L15 |

Nguồn [src/Model/Table/ReasonResignsTable.php](../../../hrm/src/Model/Table/ReasonResignsTable.php) · [src/Model/Entity/ReasonResign.php](../../../hrm/src/Model/Entity/ReasonResign.php).

## regions

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** Regions. [Regions](../requirements/regions.md).
- **Associations** —.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L23, maxLength L24 | L13 |
| `region_name` | — | notEmptyString L27, maxLength L28 | L14 |
| `description` | — | allowEmptyFor L31, maxLength L32 | L16 |
| `order_number` | — | allowEmptyFor L35, integer L36 | L15 |

Nguồn [src/Model/Table/RegionsTable.php](../../../hrm/src/Model/Table/RegionsTable.php) · [src/Model/Entity/Region.php](../../../hrm/src/Model/Entity/Region.php).

## religions

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** Religions. [Religions](../requirements/religions.md).
- **Associations** —.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L22, maxLength L24 | L13 |
| `religion_name` | — | notEmptyString L23, maxLength L25 | L15 |
| `description` | — | maxLength L26 | L16 |
| `order_number` | — | — | L14 |

Nguồn [src/Model/Table/ReligionsTable.php](../../../hrm/src/Model/Table/ReligionsTable.php) · [src/Model/Entity/Religion.php](../../../hrm/src/Model/Entity/Religion.php).

## reward_types

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** RewardTypes. [RewardTypes](../requirements/reward-types.md).
- **Associations** —.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | requirePresence L26, notEmptyString L27, maxLength L32 | L24 |
| `reward_type_name` | `string\|null` L13 | requirePresence L29, notEmptyString L30, maxLength L34 | L25 |
| `description` | `string\|null` L14 | maxLength L36 | L26 |
| `created_by` | `string\|null` L15 | maxLength L38 | L27 |
| `modified_by` | `string\|null` L16 | maxLength L40 | L28 |
| `created` | `\Cake\I18n\DateTime\|null` L17 | — | L29 |
| `modified` | `\Cake\I18n\DateTime\|null` L18 | — | L30 |
| `is_deleted` | `bool` L19 | — | L31 |

Nguồn [src/Model/Table/RewardTypesTable.php](../../../hrm/src/Model/Table/RewardTypesTable.php) · [src/Model/Entity/RewardType.php](../../../hrm/src/Model/Entity/RewardType.php).

## rewards

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** Rewards. [Rewards](../requirements/rewards.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L22<br>belongsTo `RewardTypes` foreignKey `reward_type_id`, joinType `LEFT` L27.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | requirePresence L36, notEmptyString L37, maxLength L48 | L34 |
| `reward_no` | `string\|null` L13 | requirePresence L39, notEmptyString L40, maxLength L50 | L35 |
| `employee_id` | `int\|null` L14 | requirePresence L42, notEmptyString L43 | L36 |
| `reward_type_id` | `int\|null` L15 | requirePresence L45, notEmptyString L46 | L37 |
| `department_submit` | `string\|null` L16 | maxLength L52 | L38 |
| `date_issued` | `\Cake\I18n\DateTime\|null` L17 | — | L39 |
| `date_effective` | `\Cake\I18n\DateTime\|null` L18 | — | L40 |
| `date_expiry` | `\Cake\I18n\DateTime\|null` L19 | — | L41 |
| `reward_reason` | `string\|null` L20 | maxLength L54 | L42 |
| `reward_material` | `string\|null` L21 | maxLength L56 | L43 |
| `reward_value` | `string\|null` L22 | numeric L66, allowEmptyString L67 | L44 |
| `description` | `string\|null` L23 | maxLength L58 | L45 |
| `created_by` | `string\|null` L24 | maxLength L60 | L46 |
| `modified_by` | `string\|null` L25 | maxLength L62 | L47 |
| `created` | `\Cake\I18n\DateTime\|null` L26 | — | L48 |
| `modified` | `\Cake\I18n\DateTime\|null` L27 | — | L49 |
| `is_deleted` | `bool` L28 | — | L50 |
| `file_attached` | `string\|null` L29 | maxLength L64 | L51 |

Nguồn [src/Model/Table/RewardsTable.php](../../../hrm/src/Model/Table/RewardsTable.php) · [src/Model/Entity/Reward.php](../../../hrm/src/Model/Entity/Reward.php).

## role_permissions

DDL có trong repository. Xem [DDL vật lý](#ddl-vật-lý-trong-repository).

- **Khóa ORM** `->setPrimaryKey(['role_id', 'permission_id']);` L47.
- **Consumer** Roles, Permissions và PermissionService. [RolePermissions](../requirements/role-permissions.md).
- **Associations** belongsTo `Roles` foreignKey `role_id`, joinType `INNER` L51<br>belongsTo `Permissions` foreignKey `permission_id`, joinType `INNER` L55.
- **Audit/cờ lưu trữ** `created`.
- **Đích** Đối chiếu Core Starter và mapping quyền/ID. Liên kết Employees chờ chính sách và DDL.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `role_id` | `int` L11 | — | L30 |
| `permission_id` | `int` L12 | — | L31 |
| `created` | `\Cake\I18n\DateTime\|null` L13 | — | L32 |
| `role` | — | — | L33 |
| `permission` | — | — | L34 |

Nguồn [src/Model/Table/RolePermissionsTable.php](../../../hrm/src/Model/Table/RolePermissionsTable.php) · [src/Model/Entity/RolePermission.php](../../../hrm/src/Model/Entity/RolePermission.php) · [tests/Fixture/RolePermissionsFixture.php](../../../hrm/tests/Fixture/RolePermissionsFixture.php).

## roles

DDL có trong repository. Xem [DDL vật lý](#ddl-vật-lý-trong-repository).

- **Khóa ORM** `->setPrimaryKey('id');` L47.
- **Consumer** Roles. [Roles](../requirements/roles.md).
- **Associations** hasMany `RolePermissions` foreignKey `role_id` L51<br>hasMany `UserRoles` foreignKey `role_id` L54.
- **Audit/cờ lưu trữ** `created`, `modified`.
- **Đích** Đối chiếu Core Starter và mapping quyền/ID. Liên kết Employees chờ chính sách và DDL.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string` L12 | scalar L68, maxLength L69, requirePresence L70, notEmptyString L71, add L72 | L34 |
| `name` | `string` L13 | scalar L75, maxLength L76, requirePresence L77, notEmptyString L78 | L35 |
| `description` | `string\|null` L14 | scalar L81, maxLength L82, allowEmptyString L83 | L36 |
| `is_active` | `bool` L15 | boolean L86, notEmptyString L87 | L37 |
| `created` | `\Cake\I18n\DateTime\|null` L16 | — | L38 |
| `modified` | `\Cake\I18n\DateTime\|null` L17 | — | L39 |

Nguồn [src/Model/Table/RolesTable.php](../../../hrm/src/Model/Table/RolesTable.php) · [src/Model/Entity/Role.php](../../../hrm/src/Model/Entity/Role.php) · [tests/Fixture/RolesFixture.php](../../../hrm/tests/Fixture/RolesFixture.php).

## rosters

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** Rosters. [Rosters](../requirements/rosters.md).
- **Associations** belongsTo `Employee` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L17.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `date_start` | — | notEmptyString L26 | L15 |
| `date_end` | — | notEmptyString L27 | L16 |
| `code` | — | — | L13 |
| `employee_id` | — | — | L14 |
| `roster_type` | — | — | L17 |
| `mon_shift_id` | — | — | L18 |
| `tue_shift_id` | — | — | L19 |
| `wed_shift_id` | — | — | L20 |
| `thu_shift_id` | — | — | L21 |
| `fri_shift_id` | — | — | L22 |
| `sat_shift_id` | — | — | L23 |
| `sun_shift_id` | — | — | L24 |
| `status` | — | — | L25 |
| `description` | — | — | L26 |

Nguồn [src/Model/Table/RostersTable.php](../../../hrm/src/Model/Table/RostersTable.php) · [src/Model/Entity/Roster.php](../../../hrm/src/Model/Entity/Roster.php) · [tests/Fixture/RostersFixture.php](../../../hrm/tests/Fixture/RostersFixture.php).

## salary_rank_details

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** Contracts, AppendixContracts, Positions. [SalaryRankDetails](../requirements/salary-rank-details.md).
- **Associations** belongsTo `SalaryRanks` className `SalaryRanks`, foreignKey `salary_rank_id`, joinType `LEFT` L20.
- **Audit/cờ lưu trữ** `user_create`, `user_update`, `date_create`, `date_update`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | integer L29 | — |
| `salary_rank_id` | — | requirePresence L32, notEmptyString L33 | L13 |
| `code` | — | — | L12 |
| `salary_rank_detail_name` | — | — | L14 |
| `amount` | — | — | L15 |
| `amount2` | — | — | L16 |
| `amount_ins` | — | — | L17 |
| `rate_amount` | — | — | L18 |
| `rate_amount_ins` | — | — | L19 |
| `rank_type` | — | — | L20 |
| `description` | — | — | L21 |
| `user_create` | — | — | L22 |
| `user_update` | — | — | L23 |
| `date_create` | — | — | L24 |
| `date_update` | — | — | L25 |
| `is_deleted` | — | — | L26 |

Nguồn [src/Model/Table/SalaryRankDetailsTable.php](../../../hrm/src/Model/Table/SalaryRankDetailsTable.php) · [src/Model/Entity/SalaryRankDetail.php](../../../hrm/src/Model/Entity/SalaryRankDetail.php).

## salary_ranks

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L17.
- **Consumer** Contracts, AppendixContracts, Positions, SalaryRankDetails. [SalaryRanks](../requirements/salary-ranks.md).
- **Associations** hasMany `SalaryRankDetails` foreignKey `salary_rank_id` L20.
- **Audit/cờ lưu trữ** `user_create`, `user_update`, `date_create`, `date_update`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | integer L27 | — |
| `code` | — | — | L12 |
| `salary_rank_name` | — | — | L13 |
| `increase_year` | — | — | L14 |
| `description` | — | — | L15 |
| `user_create` | — | — | L16 |
| `user_update` | — | — | L17 |
| `date_create` | — | — | L18 |
| `date_update` | — | — | L19 |
| `is_deleted` | — | — | L20 |

Nguồn [src/Model/Table/SalaryRanksTable.php](../../../hrm/src/Model/Table/SalaryRanksTable.php) · [src/Model/Entity/SalaryRank.php](../../../hrm/src/Model/Entity/SalaryRank.php).

## shift_overtimes

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** Shifts ORM. [ShiftOvertimes](../requirements/shift-overtimes.md).
- **Associations** belongsTo `Shifts` foreignKey `shift_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `shift_id` | `int\|null` L12 | integer L64, allowEmptyString L65 | L36 |
| `code` | `string\|null` L13 | scalar L68, maxLength L69, allowEmptyString L70 | L37 |
| `shift_overtime_name` | `string\|null` L14 | scalar L73, maxLength L74, allowEmptyString L75 | L38 |
| `description` | `string\|null` L15 | scalar L78, maxLength L79, allowEmptyString L80 | L39 |
| `created_by` | `string\|null` L16 | scalar L83, maxLength L84, allowEmptyString L85 | L40 |
| `modified_by` | `string\|null` L17 | scalar L88, maxLength L89, allowEmptyString L90 | L41 |
| `created` | `\Cake\I18n\DateTime\|null` L18 | — | L42 |
| `modified` | `\Cake\I18n\DateTime\|null` L19 | — | L43 |
| `is_deleted` | `bool` L20 | boolean L93, notEmptyString L94 | L44 |
| `shift` | — | — | L45 |

Nguồn [src/Model/Table/ShiftOvertimesTable.php](../../../hrm/src/Model/Table/ShiftOvertimesTable.php) · [src/Model/Entity/ShiftOvertime.php](../../../hrm/src/Model/Entity/ShiftOvertime.php) · [tests/Fixture/ShiftOvertimesFixture.php](../../../hrm/tests/Fixture/ShiftOvertimesFixture.php).

## shifts

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** Shifts. [Shifts](../requirements/shifts.md).
- **Associations** hasMany `Workdays` foreignKey `shift_id` L17.
- **Audit/cờ lưu trữ** —.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | notEmptyString L24 | L13 |
| `shift_name` | — | notEmptyString L25 | L15 |
| `time_start` | — | notEmptyString L26 | L18 |
| `time_end` | — | notEmptyString L27 | L19 |
| `statistic_code` | — | — | L14 |
| `work_hours` | — | — | L16 |
| `paid_hours` | — | — | L17 |
| `before_hours` | — | — | L20 |
| `after_hours` | — | — | L21 |
| `break_time_start` | — | — | L22 |
| `break_time_end` | — | — | L23 |
| `is_night_shift` | — | — | L24 |
| `night_shift_start` | — | — | L25 |
| `night_shift_end` | — | — | L26 |
| `first_half_as_full` | — | — | L27 |
| `color_shift` | — | — | L28 |
| `pregnancy_type` | — | — | L29 |
| `pregnancy_priority` | — | — | L30 |
| `description` | — | — | L31 |

Nguồn [src/Model/Table/ShiftsTable.php](../../../hrm/src/Model/Table/ShiftsTable.php) · [src/Model/Entity/Shift.php](../../../hrm/src/Model/Entity/Shift.php) · [tests/Fixture/ShiftsFixture.php](../../../hrm/tests/Fixture/ShiftsFixture.php).

## user_permissions

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey(['user_id', 'permission_id']);` L47.
- **Consumer** Permissions và PermissionService. [UserPermissions](../requirements/user-permissions.md).
- **Associations** belongsTo `Users` foreignKey `user_id`, joinType `INNER` L51<br>belongsTo `Permissions` foreignKey `permission_id`, joinType `INNER` L55.
- **Audit/cờ lưu trữ** `created`.
- **Đích** Đối chiếu Core Starter và mapping quyền/ID. Liên kết Employees chờ chính sách và DDL.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `user_id` | `int` L12 | — | L32 |
| `permission_id` | `int` L13 | — | L33 |
| `is_allowed` | `bool` L14 | boolean L70, notEmptyString L71 | L34 |
| `created` | `\Cake\I18n\DateTime` L15 | — | L35 |
| `user` | — | — | L36 |
| `permission` | — | — | L37 |

Nguồn [src/Model/Table/UserPermissionsTable.php](../../../hrm/src/Model/Table/UserPermissionsTable.php) · [src/Model/Entity/UserPermission.php](../../../hrm/src/Model/Entity/UserPermission.php) · [tests/Fixture/UserPermissionsFixture.php](../../../hrm/tests/Fixture/UserPermissionsFixture.php).

## user_roles

DDL có trong repository. Xem [DDL vật lý](#ddl-vật-lý-trong-repository).

- **Khóa ORM** `->setPrimaryKey(['user_id', 'role_id']);` L47.
- **Consumer** Users, Roles và PermissionService. [UserRoles](../requirements/user-roles.md).
- **Associations** belongsTo `Users` foreignKey `user_id`, joinType `INNER` L51<br>belongsTo `Roles` foreignKey `role_id`, joinType `INNER` L55.
- **Audit/cờ lưu trữ** `created`.
- **Đích** Đối chiếu Core Starter và mapping quyền/ID. Liên kết Employees chờ chính sách và DDL.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `user_id` | `int` L12 | — | L31 |
| `role_id` | `int` L13 | — | L32 |
| `created` | `\Cake\I18n\DateTime\|null` L14 | — | L33 |
| `user` | — | — | L34 |
| `role` | — | — | L35 |

Nguồn [src/Model/Table/UserRolesTable.php](../../../hrm/src/Model/Table/UserRolesTable.php) · [src/Model/Entity/UserRole.php](../../../hrm/src/Model/Entity/UserRole.php) · [tests/Fixture/UserRolesFixture.php](../../../hrm/tests/Fixture/UserRolesFixture.php).

## users

DDL có trong repository. Xem [DDL vật lý](#ddl-vật-lý-trong-repository).

- **Khóa ORM** `->setPrimaryKey('id');` L48.
- **Consumer** Users. [Users](../requirements/users.md).
- **Associations** hasMany `UserRoles` foreignKey `user_id` L53<br>belongsToMany `Roles` foreignKey `user_id`, targetForeignKey `role_id`, joinTable `user_roles` L59.
- **Audit/cờ lưu trữ** `created`, `modified`.
- **Đích** Đối chiếu Core Starter và mapping quyền/ID. Liên kết Employees chờ chính sách và DDL.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L13 | — | — |
| `employee_id` | `int\|null` L14 | allowEmptyString L70 | L45 |
| `username` | `string` L15 | scalar L73, maxLength L74, requirePresence L75, notEmptyString L76 | L39 |
| `password` | `string` L16 | scalar L79, maxLength L80, requirePresence L81, notEmptyString L82 | L40 |
| `email` | `string\|null` L17 | email L85, allowEmptyString L86 | L41 |
| `full_name` | `string` L18 | scalar L89, maxLength L90, requirePresence L91, notEmptyString L92 | L42 |
| `is_active` | `bool` L19 | boolean L95, allowEmptyString L96 | L46 |
| `last_login` | `\Cake\I18n\DateTime\|null` L20 | dateTime L99, allowEmptyDateTime L100 | L47 |
| `created` | `\Cake\I18n\DateTime\|null` L21 | — | L49 |
| `modified` | `\Cake\I18n\DateTime\|null` L22 | — | L50 |

Nguồn [src/Model/Table/UsersTable.php](../../../hrm/src/Model/Table/UsersTable.php) · [src/Model/Entity/User.php](../../../hrm/src/Model/Entity/User.php) · [tests/Fixture/UsersFixture.php](../../../hrm/tests/Fixture/UsersFixture.php).

## wards

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L46.
- **Consumer** Employees, OrgStructures và OptionService. [Wards](../requirements/wards.md).
- **Associations** belongsTo `Districts` foreignKey `district_id` L50.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `district_id` | `int\|null` L12 | integer L64, allowEmptyString L65 | L40 |
| `code` | `string\|null` L13 | scalar L68, maxLength L69, allowEmptyString L70 | L41 |
| `ins_code` | `string\|null` L14 | scalar L73, maxLength L74, allowEmptyString L75 | L42 |
| `tax_code` | `string\|null` L15 | scalar L78, maxLength L79, allowEmptyString L80 | L43 |
| `name` | `string\|null` L16 | scalar L83, maxLength L84, allowEmptyString L85 | L44 |
| `description` | `string\|null` L17 | scalar L88, maxLength L89, allowEmptyString L90 | L45 |
| `full_address` | `string\|null` L18 | scalar L93, maxLength L94, allowEmptyString L95 | L46 |
| `order_no` | `int\|null` L19 | integer L98, allowEmptyString L99 | L47 |
| `created_by` | `int\|null` L20 | integer L102, allowEmptyString L103 | L48 |
| `modified_by` | `int\|null` L21 | integer L106, allowEmptyString L107 | L49 |
| `created` | `\Cake\I18n\DateTime\|null` L22 | — | L50 |
| `modified` | `\Cake\I18n\DateTime\|null` L23 | — | L51 |
| `is_deleted` | `bool` L24 | boolean L110, notEmptyString L111 | L52 |
| `district` | — | — | L53 |

Nguồn [src/Model/Table/WardsTable.php](../../../hrm/src/Model/Table/WardsTable.php) · [src/Model/Entity/Ward.php](../../../hrm/src/Model/Entity/Ward.php) · [tests/Fixture/WardsFixture.php](../../../hrm/tests/Fixture/WardsFixture.php).

## work_histories

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L48.
- **Consumer** Contracts, AppendixContracts, WorkdayAnalysisService, AttendanceCalculationService. [WorkHistories](../requirements/work-histories.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `AttGradeTypes` foreignKey `att_grade_type_id` L55<br>hasMany `Attendances` foreignKey `work_history_id` L58.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | `int` L11 | — | — |
| `code` | `string\|null` L12 | scalar L72, maxLength L73, allowEmptyString L74 | L59 |
| `employee_code` | `string\|null` L13 | scalar L77, maxLength L78, allowEmptyString L79 | L60 |
| `employee_id` | `int\|null` L14 | nonNegativeInteger L82, allowEmptyString L83 | L61 |
| `employee_type_id` | `int\|null` L15 | nonNegativeInteger L86, allowEmptyString L87 | L62 |
| `payroll_table_id` | `int\|null` L16 | nonNegativeInteger L90, allowEmptyString L91 | L63 |
| `payroll_group_id` | `int\|null` L17 | nonNegativeInteger L94, allowEmptyString L95 | L64 |
| `att_grade_type_id` | `int\|null` L18 | nonNegativeInteger L98, allowEmptyString L99 | L65 |
| `employee_level_id` | `int\|null` L19 | nonNegativeInteger L102, allowEmptyString L103 | L66 |
| `employee_group_id` | `int\|null` L20 | nonNegativeInteger L106, allowEmptyString L107 | L67 |
| `org_structure_id` | `int\|null` L21 | nonNegativeInteger L110, allowEmptyString L111 | L68 |
| `location_id` | `int\|null` L22 | nonNegativeInteger L114, allowEmptyString L115 | L69 |
| `job_title_id` | `int\|null` L23 | nonNegativeInteger L118, allowEmptyString L119 | L70 |
| `position_id` | `int\|null` L24 | nonNegativeInteger L122, allowEmptyString L123 | L71 |
| `direct_supervisor_id` | `int\|null` L25 | nonNegativeInteger L126, allowEmptyString L127 | L72 |
| `senior_manager_id` | `int\|null` L26 | nonNegativeInteger L130, allowEmptyString L131 | L73 |
| `labor_form_id` | `int\|null` L27 | nonNegativeInteger L134, allowEmptyString L135 | L74 |
| `labor_type_id` | `int\|null` L28 | nonNegativeInteger L138, allowEmptyString L139 | L75 |
| `cost_center_id` | `int\|null` L29 | nonNegativeInteger L142, allowEmptyString L143 | L76 |
| `job_rotation_type` | `int\|null` L30 | nonNegativeInteger L146, allowEmptyString L147 | L77 |
| `date_effective` | `\Cake\I18n\DateTime\|null` L31 | dateTime L150, allowEmptyDateTime L151 | L78 |
| `date_expiry` | `\Cake\I18n\DateTime\|null` L32 | dateTime L154, allowEmptyDateTime L155 | L79 |
| `date_quit` | `\Cake\I18n\DateTime\|null` L33 | dateTime L158, allowEmptyDateTime L159 | L80 |
| `reason_resign_id` | `int\|null` L34 | nonNegativeInteger L162, allowEmptyString L163 | L81 |
| `other_reason_resign` | `string\|null` L35 | scalar L166, maxLength L167, allowEmptyString L168 | L82 |
| `description` | `string\|null` L36 | scalar L171, maxLength L172, allowEmptyString L173 | L83 |
| `created_by` | `string\|null` L37 | scalar L176, maxLength L177, allowEmptyString L178 | L84 |
| `modified_by` | `string\|null` L38 | scalar L181, maxLength L182, allowEmptyString L183 | L85 |
| `created` | `\Cake\I18n\DateTime\|null` L39 | — | L86 |
| `modified` | `\Cake\I18n\DateTime\|null` L40 | — | L87 |
| `is_deleted` | `bool\|null` L41 | boolean L186, allowEmptyString L187 | L88 |
| `employee` | — | — | L89 |
| `att_grade_type` | — | — | L90 |

Nguồn [src/Model/Table/WorkHistoriesTable.php](../../../hrm/src/Model/Table/WorkHistoriesTable.php) · [src/Model/Entity/WorkHistory.php](../../../hrm/src/Model/Entity/WorkHistory.php) · [tests/Fixture/WorkHistoriesFixture.php](../../../hrm/tests/Fixture/WorkHistoriesFixture.php).

## workdays

**Missing Evidence — NEEDS_DATABASE_SCHEMA** cho kiểu SQL, nullable, default, FK và unique/index của bảng nguồn.

- **Khóa ORM** `->setPrimaryKey('id');` L16.
- **Consumer** Workdays. [Workdays](../requirements/workdays.md).
- **Associations** belongsTo `Employees` foreignKey `employee_id`, joinType `LEFT` L20<br>belongsTo `Shifts` foreignKey `shift_id`, joinType `LEFT` L25.
- **Audit/cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`.
- **Đích** Giữ cấu trúc nghiệp vụ và quan hệ với Core/consumer đến khi DDL và mapping được duyệt.

| Cột theo source | Kiểu PHP từ Entity | Validator/Table | Entity accessible |
| --- | --- | --- | --- |
| `id` | — | — | — |
| `code` | — | — | L12 |
| `data_type` | — | — | L13 |
| `workday_type` | — | — | L14 |
| `employee_id` | — | — | L15 |
| `work_date` | — | — | L16 |
| `in_time` | — | — | L17 |
| `out_time` | — | — | L18 |
| `in_time_root` | — | — | L19 |
| `out_time_root` | — | — | L20 |
| `shift_id` | — | — | L21 |
| `late_min` | — | — | L22 |
| `early_min` | — | — | L23 |
| `late_min_round` | — | — | L24 |
| `early_min_round` | — | — | L25 |
| `pregnancy_hours` | — | — | L26 |
| `weekend_hours` | — | — | L27 |
| `weekend_night_hours` | — | — | L28 |
| `holiday_hours` | — | — | L29 |
| `holiday_night_hours` | — | — | L30 |
| `leave_type_id` | — | — | L31 |
| `work_hours` | — | — | L32 |
| `status` | — | — | L33 |
| `description` | — | — | L34 |
| `created_by` | — | — | L35 |
| `modified_by` | — | — | L36 |
| `created` | — | — | L37 |
| `modified` | — | — | L38 |
| `is_deleted` | — | — | L39 |

Nguồn [src/Model/Table/WorkdaysTable.php](../../../hrm/src/Model/Table/WorkdaysTable.php) · [src/Model/Entity/Workday.php](../../../hrm/src/Model/Entity/Workday.php).


## DDL vật lý trong repository

### users

[data/update.sql](../../../hrm/data/update.sql).

- `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `employee_id BIGINT UNSIGNED NULL`
- `username VARCHAR(100) NOT NULL`
- `password VARCHAR(255) NOT NULL`
- `email VARCHAR(255) NULL`
- `full_name VARCHAR(255) NOT NULL`
- `is_active TINYINT(1) NOT NULL DEFAULT 1`
- `last_login DATETIME NULL`
- `created DATETIME NULL`
- `modified DATETIME NULL`
- `UNIQUE KEY uq_users_username (username)`
- `UNIQUE KEY uq_users_email (email)`
- `UNIQUE KEY uq_users_employee (employee_id)`
- `INDEX idx_users_active (is_active`

Tùy chọn bảng `) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

### roles

[data/update.sql](../../../hrm/data/update.sql).

- `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `code VARCHAR(50) NOT NULL`
- `name VARCHAR(150) NOT NULL`
- `description VARCHAR(500) NULL`
- `is_active TINYINT(1) NOT NULL DEFAULT 1`
- `created DATETIME NULL`
- `modified DATETIME NULL`
- `UNIQUE KEY uq_roles_code (code`

Tùy chọn bảng `) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

### permissions

[data/update.sql](../../../hrm/data/update.sql).

- `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `code VARCHAR(100) NOT NULL`
- `name VARCHAR(150) NOT NULL`
- `module VARCHAR(50) NOT NULL`
- `description VARCHAR(500) NULL`
- `created DATETIME NULL`
- `modified DATETIME NULL`
- `UNIQUE KEY uq_permissions_code (code)`
- `INDEX idx_permissions_module (module`

Tùy chọn bảng `) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

### user_roles

[data/update.sql](../../../hrm/data/update.sql).

- `user_id BIGINT UNSIGNED NOT NULL`
- `role_id BIGINT UNSIGNED NOT NULL`
- `created DATETIME NULL`
- `PRIMARY KEY (user_id, role_id)`
- `INDEX idx_user_roles_role (role_id)`
- `CONSTRAINT fk_user_roles_user`
- `FOREIGN KEY (user_id) REFERENCES users(id)`
- `ON DELETE CASCADE`
- `CONSTRAINT fk_user_roles_role`
- `FOREIGN KEY (role_id) REFERENCES roles(id)`
- `ON DELETE CASCADE`

Tùy chọn bảng `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

### role_permissions

[data/update.sql](../../../hrm/data/update.sql).

- `role_id BIGINT UNSIGNED NOT NULL`
- `permission_id BIGINT UNSIGNED NOT NULL`
- `created DATETIME NULL`
- `PRIMARY KEY (role_id, permission_id)`
- `INDEX idx_role_permissions_permission (permission_id)`
- `CONSTRAINT fk_role_permissions_role`
- `FOREIGN KEY (role_id) REFERENCES roles(id)`
- `ON DELETE CASCADE`
- `CONSTRAINT fk_role_permissions_permission`
- `FOREIGN KEY (permission_id) REFERENCES permissions(id)`
- `ON DELETE CASCADE`

Tùy chọn bảng `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

### i18n

[DDL mẫu CakePHP](../../../hrm/config/schema/i18n.sql).

- `id int NOT NULL auto_increment`, PK.
- `locale varchar(6) NOT NULL`, `model varchar(255) NOT NULL`, `foreign_key int(10) NOT NULL`, `field varchar(255) NOT NULL`.
- `content text`.
- Unique index `I18N_LOCALE_FIELD(locale, model, foreign_key, field)` và index `I18N_FIELD(model, foreign_key, field)`.

### sessions

[config/schema/sessions.sql](../../../hrm/config/schema/sessions.sql).

- ``id` char(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL`
- ``created` datetime DEFAULT CURRENT_TIMESTAMP, -- optional, requires MySQL 5.6.5+`
- ``modified` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- optional, requires MySQL 5.6.5+`
- ``data` blob DEFAULT NULL, -- for PostgreSQL use bytea instead of blob`
- ``expires` int(10) unsigned DEFAULT NULL`
- `PRIMARY KEY (`id``

Tùy chọn bảng `) ENGINE=InnoDB DEFAULT CHARSET=utf8`.


### So với Starter và V2

Năm bảng Core dùng cùng cấu trúc đã đối chiếu, riêng users V1 có employee_id và unique đi kèm. [DDL Core V2](../../data/starter_system.sql)

### user_permissions (Starter/V2)

[DDL V2](../../data/starter_system.sql).

- `user_id BIGINT UNSIGNED NOT NULL`
- `permission_id BIGINT UNSIGNED NOT NULL`
- `is_allowed TINYINT(1) NOT NULL`
- `created DATETIME NULL`
- `modified DATETIME NULL`
- `PRIMARY KEY (user_id, permission_id)`
- `INDEX idx_user_permissions_permission (permission_id)`
- `CONSTRAINT fk_user_permissions_user`
- `FOREIGN KEY (user_id) REFERENCES users(id)`
- `ON DELETE CASCADE`
- `CONSTRAINT fk_user_permissions_permission`
- `FOREIGN KEY (permission_id) REFERENCES permissions(id)`
- `ON DELETE CASCADE`

Tùy chọn bảng `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

### demo_categories (Starter/V2)

[DDL V2](../../data/demo_categories.sql).

- `id INT NOT NULL AUTO_INCREMENT`
- `code VARCHAR(45) NOT NULL`
- `name VARCHAR(255) NOT NULL`
- `description VARCHAR(500) NULL DEFAULT NULL`
- `order_no INT NOT NULL DEFAULT 0`
- `is_active TINYINT(1) NOT NULL DEFAULT 1`
- `created_by BIGINT UNSIGNED NOT NULL`
- `modified_by BIGINT UNSIGNED NOT NULL`
- `created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`
- `modified DATETIME NULL DEFAULT NULL`
- `is_deleted TINYINT(1) NOT NULL DEFAULT 0`
- `PRIMARY KEY (id)`
- `UNIQUE KEY uq_demo_categories_code (code)`
- `INDEX idx_demo_categories_visible_order (is_deleted, order_no, id`

Tùy chọn bảng `) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.
