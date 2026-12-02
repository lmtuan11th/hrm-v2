# WorkHistories

## Phạm vi

**NEEDS_BUSINESS_CONFIRMATION**. Consumer đã thấy gồm Contracts, AppendixContracts, WorkdayAnalysisService, AttendanceCalculationService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [work_histories](../migration/database-schema-evidence.md#work_histories). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `created_by`, `modified_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employees` foreignKey `employee_id` L52<br>belongsTo `AttGradeTypes` foreignKey `att_grade_type_id` L55<br>hasMany `Attendances` foreignKey `work_history_id` L58.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L72, maxLength L73, allowEmptyString L74 |
| `employee_code` | scalar L77, maxLength L78, allowEmptyString L79 |
| `employee_id` | nonNegativeInteger L82, allowEmptyString L83 |
| `employee_type_id` | nonNegativeInteger L86, allowEmptyString L87 |
| `payroll_table_id` | nonNegativeInteger L90, allowEmptyString L91 |
| `payroll_group_id` | nonNegativeInteger L94, allowEmptyString L95 |
| `att_grade_type_id` | nonNegativeInteger L98, allowEmptyString L99 |
| `employee_level_id` | nonNegativeInteger L102, allowEmptyString L103 |
| `employee_group_id` | nonNegativeInteger L106, allowEmptyString L107 |
| `org_structure_id` | nonNegativeInteger L110, allowEmptyString L111 |
| `location_id` | nonNegativeInteger L114, allowEmptyString L115 |
| `job_title_id` | nonNegativeInteger L118, allowEmptyString L119 |
| `position_id` | nonNegativeInteger L122, allowEmptyString L123 |
| `direct_supervisor_id` | nonNegativeInteger L126, allowEmptyString L127 |
| `senior_manager_id` | nonNegativeInteger L130, allowEmptyString L131 |
| `labor_form_id` | nonNegativeInteger L134, allowEmptyString L135 |
| `labor_type_id` | nonNegativeInteger L138, allowEmptyString L139 |
| `cost_center_id` | nonNegativeInteger L142, allowEmptyString L143 |
| `job_rotation_type` | nonNegativeInteger L146, allowEmptyString L147 |
| `date_effective` | dateTime L150, allowEmptyDateTime L151 |
| `date_expiry` | dateTime L154, allowEmptyDateTime L155 |
| `date_quit` | dateTime L158, allowEmptyDateTime L159 |
| `reason_resign_id` | nonNegativeInteger L162, allowEmptyString L163 |
| `other_reason_resign` | scalar L166, maxLength L167, allowEmptyString L168 |
| `description` | scalar L171, maxLength L172, allowEmptyString L173 |
| `created_by` | scalar L176, maxLength L177, allowEmptyString L178 |
| `modified_by` | scalar L181, maxLength L182, allowEmptyString L183 |
| `is_deleted` | boolean L186, allowEmptyString L187 |

Nguồn [src/Model/Table/WorkHistoriesTable.php](../../../hrm/src/Model/Table/WorkHistoriesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/WorkHistoriesTable.php:201](../../../hrm/src/Model/Table/WorkHistoriesTable.php#L201) · [src/Model/Table/WorkHistoriesTable.php:202](../../../hrm/src/Model/Table/WorkHistoriesTable.php#L202).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/WorkHistoriesTableTest.php](../../../hrm/tests/TestCase/Model/Table/WorkHistoriesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/WorkHistoriesTable.php](../../../hrm/src/Model/Table/WorkHistoriesTable.php) · [src/Model/Entity/WorkHistory.php](../../../hrm/src/Model/Entity/WorkHistory.php) · [tests/Fixture/WorkHistoriesFixture.php](../../../hrm/tests/Fixture/WorkHistoriesFixture.php)
