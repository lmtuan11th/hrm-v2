# Candidates

## Phạm vi

**NOT_IMPLEMENTED**. Consumer đã thấy gồm Employees form và OptionService. 

Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Dữ liệu, validation và associations

- **Bảng** [candidates](../migration/database-schema-evidence.md#candidates). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `modified_by`, `created_by`, `created`, `modified`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Countries` foreignKey `country_id` L59<br>belongsTo `Provinces` foreignKey `province_id` L62<br>belongsTo `Districts` foreignKey `district_id` L65<br>belongsTo `Wards` foreignKey `ward_id` L68<br>belongsTo `Educations` foreignKey `education_id` L71<br>belongsTo `Ethnics` foreignKey `ethnic_id` L74<br>belongsTo `Religions` foreignKey `religion_id` L77<br>belongsTo `Nationalities` foreignKey `nationality_id` L80<br>belongsTo `Graduations` foreignKey `graduation_id` L83<br>hasMany `Employees` foreignKey `candidate_id` L86.

| Field | Validator trong Table |
| --- | --- |
| `code` | scalar L100, maxLength L101, allowEmptyString L102 |
| `candidate_type` | scalar L105, maxLength L106, allowEmptyString L107 |
| `candidate_name` | scalar L110, maxLength L111, allowEmptyString L112 |
| `date_of_birth` | dateTime L115, allowEmptyDateTime L116 |
| `yob` | integer L119, allowEmptyString L120 |
| `place_of_birth` | scalar L123, maxLength L124, allowEmptyString L125 |
| `place_of_birth_id` | nonNegativeInteger L128, allowEmptyString L129 |
| `gender` | scalar L132, maxLength L133, allowEmptyString L134 |
| `id_number` | scalar L137, maxLength L138, allowEmptyString L139 |
| `date_id_number` | dateTime L142, allowEmptyDateTime L143 |
| `place_id_number` | scalar L146, maxLength L147, allowEmptyString L148 |
| `place_id_number_id` | nonNegativeInteger L151, allowEmptyString L152 |
| `cell_phone` | scalar L155, maxLength L156, allowEmptyString L157 |
| `email` | email L160, allowEmptyString L161 |
| `country_id` | nonNegativeInteger L164, allowEmptyString L165 |
| `province_id` | nonNegativeInteger L168, allowEmptyString L169 |
| `district_id` | nonNegativeInteger L172, allowEmptyString L173 |
| `ward_id` | nonNegativeInteger L176, allowEmptyString L177 |
| `address` | scalar L180, maxLength L181, allowEmptyString L182 |
| `tem_country_id` | nonNegativeInteger L185, allowEmptyString L186 |
| `tem_province_id` | nonNegativeInteger L189, allowEmptyString L190 |
| `tem_district_id` | nonNegativeInteger L193, allowEmptyString L194 |
| `tem_ward_id` | nonNegativeInteger L197, allowEmptyString L198 |
| `team_address` | scalar L201, maxLength L202, allowEmptyString L203 |
| `education_id` | nonNegativeInteger L206, allowEmptyString L207 |
| `candidate_source_id` | nonNegativeInteger L210, allowEmptyString L211 |
| `requisition_id` | nonNegativeInteger L214, allowEmptyString L215 |
| `years_of_experience` | decimal L218, allowEmptyString L219 |
| `achievements` | scalar L222, maxLength L223, allowEmptyString L224 |
| `strength` | scalar L227, maxLength L228, allowEmptyString L229 |
| `weakness` | scalar L232, maxLength L233, allowEmptyString L234 |
| `interests` | scalar L237, maxLength L238, allowEmptyString L239 |
| `picture` | scalar L242, maxLength L243, allowEmptyString L244 |
| `application_stage_id` | nonNegativeInteger L247, allowEmptyString L248 |
| `status` | scalar L251, maxLength L252, allowEmptyString L253 |
| `sal_current` | scalar L256, maxLength L257, allowEmptyString L258 |
| `sal_current_currency_id` | nonNegativeInteger L261, allowEmptyString L262 |
| `sal_expect` | scalar L265, maxLength L266, allowEmptyString L267 |
| `sal_expect_currency_id` | nonNegativeInteger L270, allowEmptyString L271 |
| `join_date_expect` | dateTime L274, allowEmptyDateTime L275 |
| `marital_status` | scalar L278, maxLength L279, allowEmptyString L280 |
| `ethnic_id` | nonNegativeInteger L283, allowEmptyString L284 |
| `religion_id` | nonNegativeInteger L287, allowEmptyString L288 |
| `nationality_id` | nonNegativeInteger L291, allowEmptyString L292 |
| `origin_country` | scalar L295, maxLength L296, allowEmptyString L297 |
| `origin_id` | nonNegativeInteger L300, allowEmptyString L301 |
| `graduation_id` | nonNegativeInteger L304, allowEmptyString L305 |
| `date_send_email` | dateTime L308, allowEmptyDateTime L309 |
| `is_analyse` | boolean L312, allowEmptyString L313 |
| `file_attached` | scalar L316, maxLength L317, allowEmptyString L318 |
| `file_attached1` | scalar L321, maxLength L322, allowEmptyString L323 |
| `description` | scalar L326, maxLength L327, allowEmptyString L328 |
| `modified_by` | scalar L331, maxLength L332, allowEmptyString L333 |
| `created_by` | scalar L336, maxLength L337, allowEmptyString L338 |
| `is_deleted` | boolean L341, notEmptyString L342 |

Nguồn [src/Model/Table/CandidatesTable.php](../../../hrm/src/Model/Table/CandidatesTable.php).

RulesChecker hoặc rules khai báo tại [src/Model/Table/CandidatesTable.php:356](../../../hrm/src/Model/Table/CandidatesTable.php#L356) · [src/Model/Table/CandidatesTable.php:357](../../../hrm/src/Model/Table/CandidatesTable.php#L357) · [src/Model/Table/CandidatesTable.php:358](../../../hrm/src/Model/Table/CandidatesTable.php#L358) · [src/Model/Table/CandidatesTable.php:359](../../../hrm/src/Model/Table/CandidatesTable.php#L359) · [src/Model/Table/CandidatesTable.php:360](../../../hrm/src/Model/Table/CandidatesTable.php#L360) · [src/Model/Table/CandidatesTable.php:361](../../../hrm/src/Model/Table/CandidatesTable.php#L361) · [src/Model/Table/CandidatesTable.php:362](../../../hrm/src/Model/Table/CandidatesTable.php#L362) · [src/Model/Table/CandidatesTable.php:363](../../../hrm/src/Model/Table/CandidatesTable.php#L363) · [src/Model/Table/CandidatesTable.php:364](../../../hrm/src/Model/Table/CandidatesTable.php#L364).

## Ca kiểm thử và nghiệm thu

1. Xác minh các cột và khóa trên schema-only, kiểm dữ liệu null/đã xóa và các bản ghi chưa có tham chiếu.
2. Kiểm dữ liệu ở consumer, tránh tự bổ sung nghiệp vụ ghi hoặc màn hình khi chưa được duyệt.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Có [tests/TestCase/Model/Table/CandidatesTableTest.php](../../../hrm/tests/TestCase/Model/Table/CandidatesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Model/Table/CandidatesTable.php](../../../hrm/src/Model/Table/CandidatesTable.php) · [src/Model/Entity/Candidate.php](../../../hrm/src/Model/Entity/Candidate.php) · [tests/Fixture/CandidatesFixture.php](../../../hrm/tests/Fixture/CandidatesFixture.php)
