-- Phase 9 diagnostics only. Verify a loopback MySQL/MariaDB connection and SELECT DATABASE() = hrm first.
-- Execute individual groups if needed. Schema evidence comes from data/reference/hrm.sql.
-- Output contains counts only. All source rows, including history, are counted in the reference groups.
-- NULL and zero are counted separately and may be intentional. A reference to a deleted row can be historical.
-- The separate currency script requires the currencies table.

-- Hồ sơ nhân viên
WITH checks (reference_name, checked_rows, null_values, zero_values, negative_values, orphan_values, deleted_targets, null_delete_flags) AS (
    SELECT 'employees.org_structure_id -> org_structures', COUNT(*),
        COALESCE(SUM(s.org_structure_id IS NULL), 0), COALESCE(SUM(s.org_structure_id = 0), 0), COALESCE(SUM(s.org_structure_id < 0), 0),
        COALESCE(SUM(s.org_structure_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN org_structures AS t ON t.id = s.org_structure_id
    UNION ALL
    SELECT 'employees.location_id -> locations', COUNT(*),
        COALESCE(SUM(s.location_id IS NULL), 0), COALESCE(SUM(s.location_id = 0), 0), COALESCE(SUM(s.location_id < 0), 0),
        COALESCE(SUM(s.location_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN locations AS t ON t.id = s.location_id
    UNION ALL
    SELECT 'employees.position_id -> positions', COUNT(*),
        COALESCE(SUM(s.position_id IS NULL), 0), COALESCE(SUM(s.position_id = 0), 0), COALESCE(SUM(s.position_id < 0), 0),
        COALESCE(SUM(s.position_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN positions AS t ON t.id = s.position_id
    UNION ALL
    SELECT 'employees.job_title_id -> job_titles', COUNT(*),
        COALESCE(SUM(s.job_title_id IS NULL), 0), COALESCE(SUM(s.job_title_id = 0), 0), COALESCE(SUM(s.job_title_id < 0), 0),
        COALESCE(SUM(s.job_title_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN job_titles AS t ON t.id = s.job_title_id
    UNION ALL
    SELECT 'employees.employee_type_id -> employee_types', COUNT(*),
        COALESCE(SUM(s.employee_type_id IS NULL), 0), COALESCE(SUM(s.employee_type_id = 0), 0), COALESCE(SUM(s.employee_type_id < 0), 0),
        COALESCE(SUM(s.employee_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN employee_types AS t ON t.id = s.employee_type_id
    UNION ALL
    SELECT 'employees.employee_group_id -> employee_groups', COUNT(*),
        COALESCE(SUM(s.employee_group_id IS NULL), 0), COALESCE(SUM(s.employee_group_id = 0), 0), COALESCE(SUM(s.employee_group_id < 0), 0),
        COALESCE(SUM(s.employee_group_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN employee_groups AS t ON t.id = s.employee_group_id
    UNION ALL
    SELECT 'employees.employee_level_id -> employee_levels', COUNT(*),
        COALESCE(SUM(s.employee_level_id IS NULL), 0), COALESCE(SUM(s.employee_level_id = 0), 0), COALESCE(SUM(s.employee_level_id < 0), 0),
        COALESCE(SUM(s.employee_level_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN employee_levels AS t ON t.id = s.employee_level_id
    UNION ALL
    SELECT 'employees.direct_supervisor_id -> employees', COUNT(*),
        COALESCE(SUM(s.direct_supervisor_id IS NULL), 0), COALESCE(SUM(s.direct_supervisor_id = 0), 0), COALESCE(SUM(s.direct_supervisor_id < 0), 0),
        COALESCE(SUM(s.direct_supervisor_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN employees AS t ON t.id = s.direct_supervisor_id
    UNION ALL
    SELECT 'employees.senior_manager_id -> employees', COUNT(*),
        COALESCE(SUM(s.senior_manager_id IS NULL), 0), COALESCE(SUM(s.senior_manager_id = 0), 0), COALESCE(SUM(s.senior_manager_id < 0), 0),
        COALESCE(SUM(s.senior_manager_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN employees AS t ON t.id = s.senior_manager_id
    UNION ALL
    SELECT 'employees.original_employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.original_employee_id IS NULL), 0), COALESCE(SUM(s.original_employee_id = 0), 0), COALESCE(SUM(s.original_employee_id < 0), 0),
        COALESCE(SUM(s.original_employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN employees AS t ON t.id = s.original_employee_id
    UNION ALL
    SELECT 'employees.candidate_id -> candidates', COUNT(*),
        COALESCE(SUM(s.candidate_id IS NULL), 0), COALESCE(SUM(s.candidate_id = 0), 0), COALESCE(SUM(s.candidate_id < 0), 0),
        COALESCE(SUM(s.candidate_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN candidates AS t ON t.id = s.candidate_id
    UNION ALL
    SELECT 'employees.labor_form_id -> labor_forms', COUNT(*),
        COALESCE(SUM(s.labor_form_id IS NULL), 0), COALESCE(SUM(s.labor_form_id = 0), 0), COALESCE(SUM(s.labor_form_id < 0), 0),
        COALESCE(SUM(s.labor_form_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN labor_forms AS t ON t.id = s.labor_form_id
    UNION ALL
    SELECT 'employees.labor_type_id -> labor_types', COUNT(*),
        COALESCE(SUM(s.labor_type_id IS NULL), 0), COALESCE(SUM(s.labor_type_id = 0), 0), COALESCE(SUM(s.labor_type_id < 0), 0),
        COALESCE(SUM(s.labor_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN labor_types AS t ON t.id = s.labor_type_id
    UNION ALL
    SELECT 'employees.cost_center_id -> cost_centers', COUNT(*),
        COALESCE(SUM(s.cost_center_id IS NULL), 0), COALESCE(SUM(s.cost_center_id = 0), 0), COALESCE(SUM(s.cost_center_id < 0), 0),
        COALESCE(SUM(s.cost_center_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN cost_centers AS t ON t.id = s.cost_center_id
    UNION ALL
    SELECT 'employees.place_of_birth_id -> provinces', COUNT(*),
        COALESCE(SUM(s.place_of_birth_id IS NULL), 0), COALESCE(SUM(s.place_of_birth_id = 0), 0), COALESCE(SUM(s.place_of_birth_id < 0), 0),
        COALESCE(SUM(s.place_of_birth_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN provinces AS t ON t.id = s.place_of_birth_id
    UNION ALL
    SELECT 'employees.place_id_number_id -> provinces', COUNT(*),
        COALESCE(SUM(s.place_id_number_id IS NULL), 0), COALESCE(SUM(s.place_id_number_id = 0), 0), COALESCE(SUM(s.place_id_number_id < 0), 0),
        COALESCE(SUM(s.place_id_number_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN provinces AS t ON t.id = s.place_id_number_id
    UNION ALL
    SELECT 'employees.origin_id -> provinces', COUNT(*),
        COALESCE(SUM(s.origin_id IS NULL), 0), COALESCE(SUM(s.origin_id = 0), 0), COALESCE(SUM(s.origin_id < 0), 0),
        COALESCE(SUM(s.origin_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN provinces AS t ON t.id = s.origin_id
    UNION ALL
    SELECT 'employees.nationality_id -> nationalities', COUNT(*),
        COALESCE(SUM(s.nationality_id IS NULL), 0), COALESCE(SUM(s.nationality_id = 0), 0), COALESCE(SUM(s.nationality_id < 0), 0),
        COALESCE(SUM(s.nationality_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN nationalities AS t ON t.id = s.nationality_id
    UNION ALL
    SELECT 'employees.ethnic_id -> ethnics', COUNT(*),
        COALESCE(SUM(s.ethnic_id IS NULL), 0), COALESCE(SUM(s.ethnic_id = 0), 0), COALESCE(SUM(s.ethnic_id < 0), 0),
        COALESCE(SUM(s.ethnic_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN ethnics AS t ON t.id = s.ethnic_id
    UNION ALL
    SELECT 'employees.religion_id -> religions', COUNT(*),
        COALESCE(SUM(s.religion_id IS NULL), 0), COALESCE(SUM(s.religion_id = 0), 0), COALESCE(SUM(s.religion_id < 0), 0),
        COALESCE(SUM(s.religion_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN religions AS t ON t.id = s.religion_id
    UNION ALL
    SELECT 'employees.graduation_id -> graduations', COUNT(*),
        COALESCE(SUM(s.graduation_id IS NULL), 0), COALESCE(SUM(s.graduation_id = 0), 0), COALESCE(SUM(s.graduation_id < 0), 0),
        COALESCE(SUM(s.graduation_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN graduations AS t ON t.id = s.graduation_id
    UNION ALL
    SELECT 'employees.education_id -> educations', COUNT(*),
        COALESCE(SUM(s.education_id IS NULL), 0), COALESCE(SUM(s.education_id = 0), 0), COALESCE(SUM(s.education_id < 0), 0),
        COALESCE(SUM(s.education_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN educations AS t ON t.id = s.education_id
    UNION ALL
    SELECT 'employees.att_grade_type_id -> att_grade_types', COUNT(*),
        COALESCE(SUM(s.att_grade_type_id IS NULL), 0), COALESCE(SUM(s.att_grade_type_id = 0), 0), COALESCE(SUM(s.att_grade_type_id < 0), 0),
        COALESCE(SUM(s.att_grade_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN att_grade_types AS t ON t.id = s.att_grade_type_id
    UNION ALL
    SELECT 'employees.payroll_group_id -> payroll_groups', COUNT(*),
        COALESCE(SUM(s.payroll_group_id IS NULL), 0), COALESCE(SUM(s.payroll_group_id = 0), 0), COALESCE(SUM(s.payroll_group_id < 0), 0),
        COALESCE(SUM(s.payroll_group_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN payroll_groups AS t ON t.id = s.payroll_group_id
    UNION ALL
    SELECT 'employees.payroll_table_id -> payroll_tables', COUNT(*),
        COALESCE(SUM(s.payroll_table_id IS NULL), 0), COALESCE(SUM(s.payroll_table_id = 0), 0), COALESCE(SUM(s.payroll_table_id < 0), 0),
        COALESCE(SUM(s.payroll_table_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN payroll_tables AS t ON t.id = s.payroll_table_id
    UNION ALL
    SELECT 'employees.reason_resign_id -> reason_resigns', COUNT(*),
        COALESCE(SUM(s.reason_resign_id IS NULL), 0), COALESCE(SUM(s.reason_resign_id = 0), 0), COALESCE(SUM(s.reason_resign_id < 0), 0),
        COALESCE(SUM(s.reason_resign_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN reason_resigns AS t ON t.id = s.reason_resign_id
    UNION ALL
    SELECT 'employees.permanent_country_id -> countries', COUNT(*),
        COALESCE(SUM(s.permanent_country_id IS NULL), 0), COALESCE(SUM(s.permanent_country_id = 0), 0), COALESCE(SUM(s.permanent_country_id < 0), 0),
        COALESCE(SUM(s.permanent_country_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN countries AS t ON t.id = s.permanent_country_id
    UNION ALL
    SELECT 'employees.permanent_province_id -> provinces', COUNT(*),
        COALESCE(SUM(s.permanent_province_id IS NULL), 0), COALESCE(SUM(s.permanent_province_id = 0), 0), COALESCE(SUM(s.permanent_province_id < 0), 0),
        COALESCE(SUM(s.permanent_province_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN provinces AS t ON t.id = s.permanent_province_id
    UNION ALL
    SELECT 'employees.permanent_district_id -> districts', COUNT(*),
        COALESCE(SUM(s.permanent_district_id IS NULL), 0), COALESCE(SUM(s.permanent_district_id = 0), 0), COALESCE(SUM(s.permanent_district_id < 0), 0),
        COALESCE(SUM(s.permanent_district_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN districts AS t ON t.id = s.permanent_district_id
    UNION ALL
    SELECT 'employees.permanent_ward_id -> wards', COUNT(*),
        COALESCE(SUM(s.permanent_ward_id IS NULL), 0), COALESCE(SUM(s.permanent_ward_id = 0), 0), COALESCE(SUM(s.permanent_ward_id < 0), 0),
        COALESCE(SUM(s.permanent_ward_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN wards AS t ON t.id = s.permanent_ward_id
    UNION ALL
    SELECT 'employees.temporary_country_id -> countries', COUNT(*),
        COALESCE(SUM(s.temporary_country_id IS NULL), 0), COALESCE(SUM(s.temporary_country_id = 0), 0), COALESCE(SUM(s.temporary_country_id < 0), 0),
        COALESCE(SUM(s.temporary_country_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN countries AS t ON t.id = s.temporary_country_id
    UNION ALL
    SELECT 'employees.temporary_province_id -> provinces', COUNT(*),
        COALESCE(SUM(s.temporary_province_id IS NULL), 0), COALESCE(SUM(s.temporary_province_id = 0), 0), COALESCE(SUM(s.temporary_province_id < 0), 0),
        COALESCE(SUM(s.temporary_province_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN provinces AS t ON t.id = s.temporary_province_id
    UNION ALL
    SELECT 'employees.temporary_district_id -> districts', COUNT(*),
        COALESCE(SUM(s.temporary_district_id IS NULL), 0), COALESCE(SUM(s.temporary_district_id = 0), 0), COALESCE(SUM(s.temporary_district_id < 0), 0),
        COALESCE(SUM(s.temporary_district_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN districts AS t ON t.id = s.temporary_district_id
    UNION ALL
    SELECT 'employees.temporary_ward_id -> wards', COUNT(*),
        COALESCE(SUM(s.temporary_ward_id IS NULL), 0), COALESCE(SUM(s.temporary_ward_id = 0), 0), COALESCE(SUM(s.temporary_ward_id < 0), 0),
        COALESCE(SUM(s.temporary_ward_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employees AS s LEFT JOIN wards AS t ON t.id = s.temporary_ward_id
    UNION ALL
    SELECT 'org_structures.parent_id -> org_structures', COUNT(*),
        COALESCE(SUM(s.parent_id IS NULL), 0), COALESCE(SUM(s.parent_id = 0), 0), COALESCE(SUM(s.parent_id < 0), 0),
        COALESCE(SUM(s.parent_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_structures AS s LEFT JOIN org_structures AS t ON t.id = s.parent_id
    UNION ALL
    SELECT 'org_structures.company_id -> companies', COUNT(*),
        COALESCE(SUM(s.company_id IS NULL), 0), COALESCE(SUM(s.company_id = 0), 0), COALESCE(SUM(s.company_id < 0), 0),
        COALESCE(SUM(s.company_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_structures AS s LEFT JOIN companies AS t ON t.id = s.company_id
    UNION ALL
    SELECT 'org_structures.location_id -> locations', COUNT(*),
        COALESCE(SUM(s.location_id IS NULL), 0), COALESCE(SUM(s.location_id = 0), 0), COALESCE(SUM(s.location_id < 0), 0),
        COALESCE(SUM(s.location_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_structures AS s LEFT JOIN locations AS t ON t.id = s.location_id
    UNION ALL
    SELECT 'org_structures.region_id -> regions', COUNT(*),
        COALESCE(SUM(s.region_id IS NULL), 0), COALESCE(SUM(s.region_id = 0), 0), COALESCE(SUM(s.region_id < 0), 0),
        COALESCE(SUM(s.region_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_structures AS s LEFT JOIN regions AS t ON t.id = s.region_id
    UNION ALL
    SELECT 'users.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM users AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'work_histories.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM work_histories AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'work_histories.org_structure_id -> org_structures', COUNT(*),
        COALESCE(SUM(s.org_structure_id IS NULL), 0), COALESCE(SUM(s.org_structure_id = 0), 0), COALESCE(SUM(s.org_structure_id < 0), 0),
        COALESCE(SUM(s.org_structure_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM work_histories AS s LEFT JOIN org_structures AS t ON t.id = s.org_structure_id
    UNION ALL
    SELECT 'work_histories.position_id -> positions', COUNT(*),
        COALESCE(SUM(s.position_id IS NULL), 0), COALESCE(SUM(s.position_id = 0), 0), COALESCE(SUM(s.position_id < 0), 0),
        COALESCE(SUM(s.position_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM work_histories AS s LEFT JOIN positions AS t ON t.id = s.position_id
    UNION ALL
    SELECT 'work_histories.job_title_id -> job_titles', COUNT(*),
        COALESCE(SUM(s.job_title_id IS NULL), 0), COALESCE(SUM(s.job_title_id = 0), 0), COALESCE(SUM(s.job_title_id < 0), 0),
        COALESCE(SUM(s.job_title_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM work_histories AS s LEFT JOIN job_titles AS t ON t.id = s.job_title_id
    UNION ALL
    SELECT 'work_histories.att_grade_type_id -> att_grade_types', COUNT(*),
        COALESCE(SUM(s.att_grade_type_id IS NULL), 0), COALESCE(SUM(s.att_grade_type_id = 0), 0), COALESCE(SUM(s.att_grade_type_id < 0), 0),
        COALESCE(SUM(s.att_grade_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM work_histories AS s LEFT JOIN att_grade_types AS t ON t.id = s.att_grade_type_id
    UNION ALL
    SELECT 'contracts.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'contracts.employee_signed_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_signed_id IS NULL), 0), COALESCE(SUM(s.employee_signed_id = 0), 0), COALESCE(SUM(s.employee_signed_id < 0), 0),
        COALESCE(SUM(s.employee_signed_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN employees AS t ON t.id = s.employee_signed_id
    UNION ALL
    SELECT 'contracts.work_history_id -> work_histories', COUNT(*),
        COALESCE(SUM(s.work_history_id IS NULL), 0), COALESCE(SUM(s.work_history_id = 0), 0), COALESCE(SUM(s.work_history_id < 0), 0),
        COALESCE(SUM(s.work_history_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN work_histories AS t ON t.id = s.work_history_id
    UNION ALL
    SELECT 'contracts.salary_rank_id -> salary_ranks', COUNT(*),
        COALESCE(SUM(s.salary_rank_id IS NULL), 0), COALESCE(SUM(s.salary_rank_id = 0), 0), COALESCE(SUM(s.salary_rank_id < 0), 0),
        COALESCE(SUM(s.salary_rank_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN salary_ranks AS t ON t.id = s.salary_rank_id
    UNION ALL
    SELECT 'contracts.salary_rank_detail_id -> salary_rank_details', COUNT(*),
        COALESCE(SUM(s.salary_rank_detail_id IS NULL), 0), COALESCE(SUM(s.salary_rank_detail_id = 0), 0), COALESCE(SUM(s.salary_rank_detail_id < 0), 0),
        COALESCE(SUM(s.salary_rank_detail_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN salary_rank_details AS t ON t.id = s.salary_rank_detail_id
    UNION ALL
    SELECT 'contracts.contract_type_id -> contract_types', COUNT(*),
        COALESCE(SUM(s.contract_type_id IS NULL), 0), COALESCE(SUM(s.contract_type_id = 0), 0), COALESCE(SUM(s.contract_type_id < 0), 0),
        COALESCE(SUM(s.contract_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN contract_types AS t ON t.id = s.contract_type_id
    UNION ALL
    SELECT 'appendix_contracts.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'appendix_contracts.employee_signed_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_signed_id IS NULL), 0), COALESCE(SUM(s.employee_signed_id = 0), 0), COALESCE(SUM(s.employee_signed_id < 0), 0),
        COALESCE(SUM(s.employee_signed_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN employees AS t ON t.id = s.employee_signed_id
    UNION ALL
    SELECT 'appendix_contracts.work_history_id -> work_histories', COUNT(*),
        COALESCE(SUM(s.work_history_id IS NULL), 0), COALESCE(SUM(s.work_history_id = 0), 0), COALESCE(SUM(s.work_history_id < 0), 0),
        COALESCE(SUM(s.work_history_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN work_histories AS t ON t.id = s.work_history_id
    UNION ALL
    SELECT 'appendix_contracts.salary_rank_id -> salary_ranks', COUNT(*),
        COALESCE(SUM(s.salary_rank_id IS NULL), 0), COALESCE(SUM(s.salary_rank_id = 0), 0), COALESCE(SUM(s.salary_rank_id < 0), 0),
        COALESCE(SUM(s.salary_rank_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN salary_ranks AS t ON t.id = s.salary_rank_id
    UNION ALL
    SELECT 'appendix_contracts.salary_rank_detail_id -> salary_rank_details', COUNT(*),
        COALESCE(SUM(s.salary_rank_detail_id IS NULL), 0), COALESCE(SUM(s.salary_rank_detail_id = 0), 0), COALESCE(SUM(s.salary_rank_detail_id < 0), 0),
        COALESCE(SUM(s.salary_rank_detail_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN salary_rank_details AS t ON t.id = s.salary_rank_detail_id
    UNION ALL
    SELECT 'appendix_contracts.contract_id -> contracts', COUNT(*),
        COALESCE(SUM(s.contract_id IS NULL), 0), COALESCE(SUM(s.contract_id = 0), 0), COALESCE(SUM(s.contract_id < 0), 0),
        COALESCE(SUM(s.contract_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN contracts AS t ON t.id = s.contract_id
    UNION ALL
    SELECT 'appendix_contracts.appendix_contract_type_id -> app_contract_types', COUNT(*),
        COALESCE(SUM(s.appendix_contract_type_id IS NULL), 0), COALESCE(SUM(s.appendix_contract_type_id = 0), 0), COALESCE(SUM(s.appendix_contract_type_id < 0), 0),
        COALESCE(SUM(s.appendix_contract_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN app_contract_types AS t ON t.id = s.appendix_contract_type_id
    UNION ALL
    SELECT 'salary_rank_details.salary_rank_id -> salary_ranks', COUNT(*),
        COALESCE(SUM(s.salary_rank_id IS NULL), 0), COALESCE(SUM(s.salary_rank_id = 0), 0), COALESCE(SUM(s.salary_rank_id < 0), 0),
        COALESCE(SUM(s.salary_rank_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM salary_rank_details AS s LEFT JOIN salary_ranks AS t ON t.id = s.salary_rank_id
    UNION ALL
    SELECT 'employee_qualifications.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_qualifications AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'employee_qualifications.graduation_id -> graduations', COUNT(*),
        COALESCE(SUM(s.graduation_id IS NULL), 0), COALESCE(SUM(s.graduation_id = 0), 0), COALESCE(SUM(s.graduation_id < 0), 0),
        COALESCE(SUM(s.graduation_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_qualifications AS s LEFT JOIN graduations AS t ON t.id = s.graduation_id
    UNION ALL
    SELECT 'employee_certificates.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_certificates AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'employee_bank_accounts.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_bank_accounts AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'employee_document_requests.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_document_requests AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'employee_document_requests.document_request_id -> document_requests', COUNT(*),
        COALESCE(SUM(s.document_request_id IS NULL), 0), COALESCE(SUM(s.document_request_id = 0), 0), COALESCE(SUM(s.document_request_id < 0), 0),
        COALESCE(SUM(s.document_request_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_document_requests AS s LEFT JOIN document_requests AS t ON t.id = s.document_request_id
    UNION ALL
    SELECT 'rewards.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rewards AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'rewards.reward_type_id -> reward_types', COUNT(*),
        COALESCE(SUM(s.reward_type_id IS NULL), 0), COALESCE(SUM(s.reward_type_id = 0), 0), COALESCE(SUM(s.reward_type_id < 0), 0),
        COALESCE(SUM(s.reward_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rewards AS s LEFT JOIN reward_types AS t ON t.id = s.reward_type_id
    UNION ALL
    SELECT 'disciplines.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM disciplines AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'disciplines.discipline_type_id -> discipline_types', COUNT(*),
        COALESCE(SUM(s.discipline_type_id IS NULL), 0), COALESCE(SUM(s.discipline_type_id = 0), 0), COALESCE(SUM(s.discipline_type_id < 0), 0),
        COALESCE(SUM(s.discipline_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM disciplines AS s LEFT JOIN discipline_types AS t ON t.id = s.discipline_type_id
    UNION ALL
    SELECT 'disciplines.fault_type_id -> fault_types', COUNT(*),
        COALESCE(SUM(s.fault_type_id IS NULL), 0), COALESCE(SUM(s.fault_type_id = 0), 0), COALESCE(SUM(s.fault_type_id < 0), 0),
        COALESCE(SUM(s.fault_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM disciplines AS s LEFT JOIN fault_types AS t ON t.id = s.fault_type_id
    UNION ALL
    SELECT 'disciplines.employee_signed_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_signed_id IS NULL), 0), COALESCE(SUM(s.employee_signed_id = 0), 0), COALESCE(SUM(s.employee_signed_id < 0), 0),
        COALESCE(SUM(s.employee_signed_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM disciplines AS s LEFT JOIN employees AS t ON t.id = s.employee_signed_id
)
SELECT reference_name, checked_rows, null_values, zero_values, negative_values, orphan_values, deleted_targets, null_delete_flags
FROM checks
ORDER BY reference_name;

-- Chấm công
WITH checks (reference_name, checked_rows, null_values, zero_values, negative_values, orphan_values, deleted_targets, null_delete_flags) AS (
    SELECT 'att_grades.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grades AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'att_grades.att_grade_type_id -> att_grade_types', COUNT(*),
        COALESCE(SUM(s.att_grade_type_id IS NULL), 0), COALESCE(SUM(s.att_grade_type_id = 0), 0), COALESCE(SUM(s.att_grade_type_id < 0), 0),
        COALESCE(SUM(s.att_grade_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grades AS s LEFT JOIN att_grade_types AS t ON t.id = s.att_grade_type_id
    UNION ALL
    SELECT 'att_grade_types.shift_monday_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_monday_id IS NULL), 0), COALESCE(SUM(s.shift_monday_id = 0), 0), COALESCE(SUM(s.shift_monday_id < 0), 0),
        COALESCE(SUM(s.shift_monday_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN shifts AS t ON t.id = s.shift_monday_id
    UNION ALL
    SELECT 'att_grade_types.shift_tuesday_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_tuesday_id IS NULL), 0), COALESCE(SUM(s.shift_tuesday_id = 0), 0), COALESCE(SUM(s.shift_tuesday_id < 0), 0),
        COALESCE(SUM(s.shift_tuesday_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN shifts AS t ON t.id = s.shift_tuesday_id
    UNION ALL
    SELECT 'att_grade_types.shift_wednesday_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_wednesday_id IS NULL), 0), COALESCE(SUM(s.shift_wednesday_id = 0), 0), COALESCE(SUM(s.shift_wednesday_id < 0), 0),
        COALESCE(SUM(s.shift_wednesday_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN shifts AS t ON t.id = s.shift_wednesday_id
    UNION ALL
    SELECT 'att_grade_types.shift_thursday_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_thursday_id IS NULL), 0), COALESCE(SUM(s.shift_thursday_id = 0), 0), COALESCE(SUM(s.shift_thursday_id < 0), 0),
        COALESCE(SUM(s.shift_thursday_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN shifts AS t ON t.id = s.shift_thursday_id
    UNION ALL
    SELECT 'att_grade_types.shift_friday_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_friday_id IS NULL), 0), COALESCE(SUM(s.shift_friday_id = 0), 0), COALESCE(SUM(s.shift_friday_id < 0), 0),
        COALESCE(SUM(s.shift_friday_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN shifts AS t ON t.id = s.shift_friday_id
    UNION ALL
    SELECT 'att_grade_types.shift_saturday_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_saturday_id IS NULL), 0), COALESCE(SUM(s.shift_saturday_id = 0), 0), COALESCE(SUM(s.shift_saturday_id < 0), 0),
        COALESCE(SUM(s.shift_saturday_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN shifts AS t ON t.id = s.shift_saturday_id
    UNION ALL
    SELECT 'att_grade_types.shift_sunday_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_sunday_id IS NULL), 0), COALESCE(SUM(s.shift_sunday_id = 0), 0), COALESCE(SUM(s.shift_sunday_id < 0), 0),
        COALESCE(SUM(s.shift_sunday_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN shifts AS t ON t.id = s.shift_sunday_id
    UNION ALL
    SELECT 'att_grade_types.miss_in_out_leave_id -> leave_types', COUNT(*),
        COALESCE(SUM(s.miss_in_out_leave_id IS NULL), 0), COALESCE(SUM(s.miss_in_out_leave_id = 0), 0), COALESCE(SUM(s.miss_in_out_leave_id < 0), 0),
        COALESCE(SUM(s.miss_in_out_leave_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN leave_types AS t ON t.id = s.miss_in_out_leave_id
    UNION ALL
    SELECT 'att_grade_types.pregnant_leave_id -> leave_types', COUNT(*),
        COALESCE(SUM(s.pregnant_leave_id IS NULL), 0), COALESCE(SUM(s.pregnant_leave_id = 0), 0), COALESCE(SUM(s.pregnant_leave_id < 0), 0),
        COALESCE(SUM(s.pregnant_leave_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN leave_types AS t ON t.id = s.pregnant_leave_id
    UNION ALL
    SELECT 'att_grade_types.business_leave_id -> leave_types', COUNT(*),
        COALESCE(SUM(s.business_leave_id IS NULL), 0), COALESCE(SUM(s.business_leave_id = 0), 0), COALESCE(SUM(s.business_leave_id < 0), 0),
        COALESCE(SUM(s.business_leave_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN leave_types AS t ON t.id = s.business_leave_id
    UNION ALL
    SELECT 'att_grade_types.holiday_leave_id -> leave_types', COUNT(*),
        COALESCE(SUM(s.holiday_leave_id IS NULL), 0), COALESCE(SUM(s.holiday_leave_id = 0), 0), COALESCE(SUM(s.holiday_leave_id < 0), 0),
        COALESCE(SUM(s.holiday_leave_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM att_grade_types AS s LEFT JOIN leave_types AS t ON t.id = s.holiday_leave_id
    UNION ALL
    SELECT 'shift_overtimes.shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_id IS NULL), 0), COALESCE(SUM(s.shift_id = 0), 0), COALESCE(SUM(s.shift_id < 0), 0),
        COALESCE(SUM(s.shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM shift_overtimes AS s LEFT JOIN shifts AS t ON t.id = s.shift_id
    UNION ALL
    SELECT 'rosters.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rosters AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'rosters.mon_shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.mon_shift_id IS NULL), 0), COALESCE(SUM(s.mon_shift_id = 0), 0), COALESCE(SUM(s.mon_shift_id < 0), 0),
        COALESCE(SUM(s.mon_shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rosters AS s LEFT JOIN shifts AS t ON t.id = s.mon_shift_id
    UNION ALL
    SELECT 'rosters.tue_shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.tue_shift_id IS NULL), 0), COALESCE(SUM(s.tue_shift_id = 0), 0), COALESCE(SUM(s.tue_shift_id < 0), 0),
        COALESCE(SUM(s.tue_shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rosters AS s LEFT JOIN shifts AS t ON t.id = s.tue_shift_id
    UNION ALL
    SELECT 'rosters.wed_shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.wed_shift_id IS NULL), 0), COALESCE(SUM(s.wed_shift_id = 0), 0), COALESCE(SUM(s.wed_shift_id < 0), 0),
        COALESCE(SUM(s.wed_shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rosters AS s LEFT JOIN shifts AS t ON t.id = s.wed_shift_id
    UNION ALL
    SELECT 'rosters.thu_shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.thu_shift_id IS NULL), 0), COALESCE(SUM(s.thu_shift_id = 0), 0), COALESCE(SUM(s.thu_shift_id < 0), 0),
        COALESCE(SUM(s.thu_shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rosters AS s LEFT JOIN shifts AS t ON t.id = s.thu_shift_id
    UNION ALL
    SELECT 'rosters.fri_shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.fri_shift_id IS NULL), 0), COALESCE(SUM(s.fri_shift_id = 0), 0), COALESCE(SUM(s.fri_shift_id < 0), 0),
        COALESCE(SUM(s.fri_shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rosters AS s LEFT JOIN shifts AS t ON t.id = s.fri_shift_id
    UNION ALL
    SELECT 'rosters.sat_shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.sat_shift_id IS NULL), 0), COALESCE(SUM(s.sat_shift_id = 0), 0), COALESCE(SUM(s.sat_shift_id < 0), 0),
        COALESCE(SUM(s.sat_shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rosters AS s LEFT JOIN shifts AS t ON t.id = s.sat_shift_id
    UNION ALL
    SELECT 'rosters.sun_shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.sun_shift_id IS NULL), 0), COALESCE(SUM(s.sun_shift_id = 0), 0), COALESCE(SUM(s.sun_shift_id < 0), 0),
        COALESCE(SUM(s.sun_shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM rosters AS s LEFT JOIN shifts AS t ON t.id = s.sun_shift_id
    UNION ALL
    SELECT 'org_rosters.org_structure_id -> org_structures', COUNT(*),
        COALESCE(SUM(s.org_structure_id IS NULL), 0), COALESCE(SUM(s.org_structure_id = 0), 0), COALESCE(SUM(s.org_structure_id < 0), 0),
        COALESCE(SUM(s.org_structure_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN org_structures AS t ON t.id = s.org_structure_id
    UNION ALL
    SELECT 'org_rosters.mon_shift_id1 -> shifts', COUNT(*),
        COALESCE(SUM(s.mon_shift_id1 IS NULL), 0), COALESCE(SUM(s.mon_shift_id1 = 0), 0), COALESCE(SUM(s.mon_shift_id1 < 0), 0),
        COALESCE(SUM(s.mon_shift_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.mon_shift_id1
    UNION ALL
    SELECT 'org_rosters.mon_shift_id2 -> shifts', COUNT(*),
        COALESCE(SUM(s.mon_shift_id2 IS NULL), 0), COALESCE(SUM(s.mon_shift_id2 = 0), 0), COALESCE(SUM(s.mon_shift_id2 < 0), 0),
        COALESCE(SUM(s.mon_shift_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.mon_shift_id2
    UNION ALL
    SELECT 'org_rosters.tue_shift_id1 -> shifts', COUNT(*),
        COALESCE(SUM(s.tue_shift_id1 IS NULL), 0), COALESCE(SUM(s.tue_shift_id1 = 0), 0), COALESCE(SUM(s.tue_shift_id1 < 0), 0),
        COALESCE(SUM(s.tue_shift_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.tue_shift_id1
    UNION ALL
    SELECT 'org_rosters.tue_shift_id2 -> shifts', COUNT(*),
        COALESCE(SUM(s.tue_shift_id2 IS NULL), 0), COALESCE(SUM(s.tue_shift_id2 = 0), 0), COALESCE(SUM(s.tue_shift_id2 < 0), 0),
        COALESCE(SUM(s.tue_shift_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.tue_shift_id2
    UNION ALL
    SELECT 'org_rosters.wed_shift_id1 -> shifts', COUNT(*),
        COALESCE(SUM(s.wed_shift_id1 IS NULL), 0), COALESCE(SUM(s.wed_shift_id1 = 0), 0), COALESCE(SUM(s.wed_shift_id1 < 0), 0),
        COALESCE(SUM(s.wed_shift_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.wed_shift_id1
    UNION ALL
    SELECT 'org_rosters.wed_shift_id2 -> shifts', COUNT(*),
        COALESCE(SUM(s.wed_shift_id2 IS NULL), 0), COALESCE(SUM(s.wed_shift_id2 = 0), 0), COALESCE(SUM(s.wed_shift_id2 < 0), 0),
        COALESCE(SUM(s.wed_shift_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.wed_shift_id2
    UNION ALL
    SELECT 'org_rosters.thu_shift_id1 -> shifts', COUNT(*),
        COALESCE(SUM(s.thu_shift_id1 IS NULL), 0), COALESCE(SUM(s.thu_shift_id1 = 0), 0), COALESCE(SUM(s.thu_shift_id1 < 0), 0),
        COALESCE(SUM(s.thu_shift_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.thu_shift_id1
    UNION ALL
    SELECT 'org_rosters.thu_shift_id2 -> shifts', COUNT(*),
        COALESCE(SUM(s.thu_shift_id2 IS NULL), 0), COALESCE(SUM(s.thu_shift_id2 = 0), 0), COALESCE(SUM(s.thu_shift_id2 < 0), 0),
        COALESCE(SUM(s.thu_shift_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.thu_shift_id2
    UNION ALL
    SELECT 'org_rosters.fri_shift_id1 -> shifts', COUNT(*),
        COALESCE(SUM(s.fri_shift_id1 IS NULL), 0), COALESCE(SUM(s.fri_shift_id1 = 0), 0), COALESCE(SUM(s.fri_shift_id1 < 0), 0),
        COALESCE(SUM(s.fri_shift_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.fri_shift_id1
    UNION ALL
    SELECT 'org_rosters.fri_shift_id2 -> shifts', COUNT(*),
        COALESCE(SUM(s.fri_shift_id2 IS NULL), 0), COALESCE(SUM(s.fri_shift_id2 = 0), 0), COALESCE(SUM(s.fri_shift_id2 < 0), 0),
        COALESCE(SUM(s.fri_shift_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.fri_shift_id2
    UNION ALL
    SELECT 'org_rosters.sat_shift_id1 -> shifts', COUNT(*),
        COALESCE(SUM(s.sat_shift_id1 IS NULL), 0), COALESCE(SUM(s.sat_shift_id1 = 0), 0), COALESCE(SUM(s.sat_shift_id1 < 0), 0),
        COALESCE(SUM(s.sat_shift_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.sat_shift_id1
    UNION ALL
    SELECT 'org_rosters.sat_shift_id2 -> shifts', COUNT(*),
        COALESCE(SUM(s.sat_shift_id2 IS NULL), 0), COALESCE(SUM(s.sat_shift_id2 = 0), 0), COALESCE(SUM(s.sat_shift_id2 < 0), 0),
        COALESCE(SUM(s.sat_shift_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.sat_shift_id2
    UNION ALL
    SELECT 'org_rosters.sun_shift_id1 -> shifts', COUNT(*),
        COALESCE(SUM(s.sun_shift_id1 IS NULL), 0), COALESCE(SUM(s.sun_shift_id1 = 0), 0), COALESCE(SUM(s.sun_shift_id1 < 0), 0),
        COALESCE(SUM(s.sun_shift_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.sun_shift_id1
    UNION ALL
    SELECT 'org_rosters.sun_shift_id2 -> shifts', COUNT(*),
        COALESCE(SUM(s.sun_shift_id2 IS NULL), 0), COALESCE(SUM(s.sun_shift_id2 = 0), 0), COALESCE(SUM(s.sun_shift_id2 < 0), 0),
        COALESCE(SUM(s.sun_shift_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM org_rosters AS s LEFT JOIN shifts AS t ON t.id = s.sun_shift_id2
    UNION ALL
    SELECT 'attendance_logs.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_logs AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'workdays.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM workdays AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'workdays.shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_id IS NULL), 0), COALESCE(SUM(s.shift_id = 0), 0), COALESCE(SUM(s.shift_id < 0), 0),
        COALESCE(SUM(s.shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM workdays AS s LEFT JOIN shifts AS t ON t.id = s.shift_id
    UNION ALL
    SELECT 'workdays.leave_type_id -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id IS NULL), 0), COALESCE(SUM(s.leave_type_id = 0), 0), COALESCE(SUM(s.leave_type_id < 0), 0),
        COALESCE(SUM(s.leave_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM workdays AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id
    UNION ALL
    SELECT 'attendances.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'attendances.work_history_id -> work_histories', COUNT(*),
        COALESCE(SUM(s.work_history_id IS NULL), 0), COALESCE(SUM(s.work_history_id = 0), 0), COALESCE(SUM(s.work_history_id < 0), 0),
        COALESCE(SUM(s.work_history_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN work_histories AS t ON t.id = s.work_history_id
    UNION ALL
    SELECT 'attendances.leave_type_id1 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id1 IS NULL), 0), COALESCE(SUM(s.leave_type_id1 = 0), 0), COALESCE(SUM(s.leave_type_id1 < 0), 0),
        COALESCE(SUM(s.leave_type_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id1
    UNION ALL
    SELECT 'attendances.leave_type_id2 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id2 IS NULL), 0), COALESCE(SUM(s.leave_type_id2 = 0), 0), COALESCE(SUM(s.leave_type_id2 < 0), 0),
        COALESCE(SUM(s.leave_type_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id2
    UNION ALL
    SELECT 'attendances.leave_type_id3 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id3 IS NULL), 0), COALESCE(SUM(s.leave_type_id3 = 0), 0), COALESCE(SUM(s.leave_type_id3 < 0), 0),
        COALESCE(SUM(s.leave_type_id3 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id3
    UNION ALL
    SELECT 'attendances.leave_type_id4 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id4 IS NULL), 0), COALESCE(SUM(s.leave_type_id4 = 0), 0), COALESCE(SUM(s.leave_type_id4 < 0), 0),
        COALESCE(SUM(s.leave_type_id4 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id4
    UNION ALL
    SELECT 'attendances.leave_type_id5 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id5 IS NULL), 0), COALESCE(SUM(s.leave_type_id5 = 0), 0), COALESCE(SUM(s.leave_type_id5 < 0), 0),
        COALESCE(SUM(s.leave_type_id5 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id5
    UNION ALL
    SELECT 'attendances.leave_type_id6 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id6 IS NULL), 0), COALESCE(SUM(s.leave_type_id6 = 0), 0), COALESCE(SUM(s.leave_type_id6 < 0), 0),
        COALESCE(SUM(s.leave_type_id6 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id6
    UNION ALL
    SELECT 'attendances.overtime_type_id1 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id1 IS NULL), 0), COALESCE(SUM(s.overtime_type_id1 = 0), 0), COALESCE(SUM(s.overtime_type_id1 < 0), 0),
        COALESCE(SUM(s.overtime_type_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id1
    UNION ALL
    SELECT 'attendances.overtime_type_id2 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id2 IS NULL), 0), COALESCE(SUM(s.overtime_type_id2 = 0), 0), COALESCE(SUM(s.overtime_type_id2 < 0), 0),
        COALESCE(SUM(s.overtime_type_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id2
    UNION ALL
    SELECT 'attendances.overtime_type_id3 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id3 IS NULL), 0), COALESCE(SUM(s.overtime_type_id3 = 0), 0), COALESCE(SUM(s.overtime_type_id3 < 0), 0),
        COALESCE(SUM(s.overtime_type_id3 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id3
    UNION ALL
    SELECT 'attendances.overtime_type_id4 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id4 IS NULL), 0), COALESCE(SUM(s.overtime_type_id4 = 0), 0), COALESCE(SUM(s.overtime_type_id4 < 0), 0),
        COALESCE(SUM(s.overtime_type_id4 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id4
    UNION ALL
    SELECT 'attendances.overtime_type_id5 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id5 IS NULL), 0), COALESCE(SUM(s.overtime_type_id5 = 0), 0), COALESCE(SUM(s.overtime_type_id5 < 0), 0),
        COALESCE(SUM(s.overtime_type_id5 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id5
    UNION ALL
    SELECT 'attendances.overtime_type_id6 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id6 IS NULL), 0), COALESCE(SUM(s.overtime_type_id6 = 0), 0), COALESCE(SUM(s.overtime_type_id6 < 0), 0),
        COALESCE(SUM(s.overtime_type_id6 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id6
    UNION ALL
    SELECT 'attendances.overtime_type_id7 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id7 IS NULL), 0), COALESCE(SUM(s.overtime_type_id7 = 0), 0), COALESCE(SUM(s.overtime_type_id7 < 0), 0),
        COALESCE(SUM(s.overtime_type_id7 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id7
    UNION ALL
    SELECT 'attendances.overtime_type_id8 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id8 IS NULL), 0), COALESCE(SUM(s.overtime_type_id8 = 0), 0), COALESCE(SUM(s.overtime_type_id8 < 0), 0),
        COALESCE(SUM(s.overtime_type_id8 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendances AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id8
    UNION ALL
    SELECT 'attendance_items.attendance_id -> attendances', COUNT(*),
        COALESCE(SUM(s.attendance_id IS NULL), 0), COALESCE(SUM(s.attendance_id = 0), 0), COALESCE(SUM(s.attendance_id < 0), 0),
        COALESCE(SUM(s.attendance_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN attendances AS t ON t.id = s.attendance_id
    UNION ALL
    SELECT 'attendance_items.shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_id IS NULL), 0), COALESCE(SUM(s.shift_id = 0), 0), COALESCE(SUM(s.shift_id < 0), 0),
        COALESCE(SUM(s.shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN shifts AS t ON t.id = s.shift_id
    UNION ALL
    SELECT 'attendance_items.leave_type_id1 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id1 IS NULL), 0), COALESCE(SUM(s.leave_type_id1 = 0), 0), COALESCE(SUM(s.leave_type_id1 < 0), 0),
        COALESCE(SUM(s.leave_type_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id1
    UNION ALL
    SELECT 'attendance_items.leave_type_id2 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id2 IS NULL), 0), COALESCE(SUM(s.leave_type_id2 = 0), 0), COALESCE(SUM(s.leave_type_id2 < 0), 0),
        COALESCE(SUM(s.leave_type_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id2
    UNION ALL
    SELECT 'attendance_items.leave_type_id3 -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id3 IS NULL), 0), COALESCE(SUM(s.leave_type_id3 = 0), 0), COALESCE(SUM(s.leave_type_id3 < 0), 0),
        COALESCE(SUM(s.leave_type_id3 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id3
    UNION ALL
    SELECT 'attendance_items.overtime_type_id1 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id1 IS NULL), 0), COALESCE(SUM(s.overtime_type_id1 = 0), 0), COALESCE(SUM(s.overtime_type_id1 < 0), 0),
        COALESCE(SUM(s.overtime_type_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id1
    UNION ALL
    SELECT 'attendance_items.overtime_type_id2 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id2 IS NULL), 0), COALESCE(SUM(s.overtime_type_id2 = 0), 0), COALESCE(SUM(s.overtime_type_id2 < 0), 0),
        COALESCE(SUM(s.overtime_type_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id2
    UNION ALL
    SELECT 'attendance_items.overtime_type_id3 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id3 IS NULL), 0), COALESCE(SUM(s.overtime_type_id3 = 0), 0), COALESCE(SUM(s.overtime_type_id3 < 0), 0),
        COALESCE(SUM(s.overtime_type_id3 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id3
    UNION ALL
    SELECT 'attendance_items.overtime_type_id4 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id4 IS NULL), 0), COALESCE(SUM(s.overtime_type_id4 = 0), 0), COALESCE(SUM(s.overtime_type_id4 < 0), 0),
        COALESCE(SUM(s.overtime_type_id4 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM attendance_items AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id4
    UNION ALL
    SELECT 'holidays.country_id -> countries', COUNT(*),
        COALESCE(SUM(s.country_id IS NULL), 0), COALESCE(SUM(s.country_id = 0), 0), COALESCE(SUM(s.country_id < 0), 0),
        COALESCE(SUM(s.country_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM holidays AS s LEFT JOIN countries AS t ON t.id = s.country_id
    UNION ALL
    SELECT 'leave_days.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM leave_days AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'leave_days.leave_type_id -> leave_types', COUNT(*),
        COALESCE(SUM(s.leave_type_id IS NULL), 0), COALESCE(SUM(s.leave_type_id = 0), 0), COALESCE(SUM(s.leave_type_id < 0), 0),
        COALESCE(SUM(s.leave_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM leave_days AS s LEFT JOIN leave_types AS t ON t.id = s.leave_type_id
    UNION ALL
    SELECT 'overtimes.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM overtimes AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'overtimes.shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.shift_id IS NULL), 0), COALESCE(SUM(s.shift_id = 0), 0), COALESCE(SUM(s.shift_id < 0), 0),
        COALESCE(SUM(s.shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM overtimes AS s LEFT JOIN shifts AS t ON t.id = s.shift_id
    UNION ALL
    SELECT 'overtimes.overtime_type_id1 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id1 IS NULL), 0), COALESCE(SUM(s.overtime_type_id1 = 0), 0), COALESCE(SUM(s.overtime_type_id1 < 0), 0),
        COALESCE(SUM(s.overtime_type_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM overtimes AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id1
    UNION ALL
    SELECT 'overtimes.overtime_type_id2 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id2 IS NULL), 0), COALESCE(SUM(s.overtime_type_id2 = 0), 0), COALESCE(SUM(s.overtime_type_id2 < 0), 0),
        COALESCE(SUM(s.overtime_type_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM overtimes AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id2
    UNION ALL
    SELECT 'overtimes.overtime_type_id3 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id3 IS NULL), 0), COALESCE(SUM(s.overtime_type_id3 = 0), 0), COALESCE(SUM(s.overtime_type_id3 < 0), 0),
        COALESCE(SUM(s.overtime_type_id3 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM overtimes AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id3
    UNION ALL
    SELECT 'overtimes.overtime_type_id4 -> overtime_types', COUNT(*),
        COALESCE(SUM(s.overtime_type_id4 IS NULL), 0), COALESCE(SUM(s.overtime_type_id4 = 0), 0), COALESCE(SUM(s.overtime_type_id4 < 0), 0),
        COALESCE(SUM(s.overtime_type_id4 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM overtimes AS s LEFT JOIN overtime_types AS t ON t.id = s.overtime_type_id4
    UNION ALL
    SELECT 'pregnancies.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM pregnancies AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'maternities.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM maternities AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'business_trips.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM business_trips AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'duty_policies.org_structure_id -> org_structures', COUNT(*),
        COALESCE(SUM(s.org_structure_id IS NULL), 0), COALESCE(SUM(s.org_structure_id = 0), 0), COALESCE(SUM(s.org_structure_id < 0), 0),
        COALESCE(SUM(s.org_structure_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_policies AS s LEFT JOIN org_structures AS t ON t.id = s.org_structure_id
    UNION ALL
    SELECT 'duty_policies.att_grade_type_id -> att_grade_types', COUNT(*),
        COALESCE(SUM(s.att_grade_type_id IS NULL), 0), COALESCE(SUM(s.att_grade_type_id = 0), 0), COALESCE(SUM(s.att_grade_type_id < 0), 0),
        COALESCE(SUM(s.att_grade_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_policies AS s LEFT JOIN att_grade_types AS t ON t.id = s.att_grade_type_id
    UNION ALL
    SELECT 'employee_duties.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_duties AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'employee_duties.duty_type_id -> duty_types', COUNT(*),
        COALESCE(SUM(s.duty_type_id IS NULL), 0), COALESCE(SUM(s.duty_type_id = 0), 0), COALESCE(SUM(s.duty_type_id < 0), 0),
        COALESCE(SUM(s.duty_type_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_duties AS s LEFT JOIN duty_types AS t ON t.id = s.duty_type_id
    UNION ALL
    SELECT 'employee_duties.duty_policy_id -> duty_policies', COUNT(*),
        COALESCE(SUM(s.duty_policy_id IS NULL), 0), COALESCE(SUM(s.duty_policy_id = 0), 0), COALESCE(SUM(s.duty_policy_id < 0), 0),
        COALESCE(SUM(s.duty_policy_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_duties AS s LEFT JOIN duty_policies AS t ON t.id = s.duty_policy_id
    UNION ALL
    SELECT 'employee_duties.night_shift_id -> shifts', COUNT(*),
        COALESCE(SUM(s.night_shift_id IS NULL), 0), COALESCE(SUM(s.night_shift_id = 0), 0), COALESCE(SUM(s.night_shift_id < 0), 0),
        COALESCE(SUM(s.night_shift_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM employee_duties AS s LEFT JOIN shifts AS t ON t.id = s.night_shift_id
    UNION ALL
    SELECT 'duty_rests.employee_duty_id -> employee_duties', COUNT(*),
        COALESCE(SUM(s.employee_duty_id IS NULL), 0), COALESCE(SUM(s.employee_duty_id = 0), 0), COALESCE(SUM(s.employee_duty_id < 0), 0),
        COALESCE(SUM(s.employee_duty_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_rests AS s LEFT JOIN employee_duties AS t ON t.id = s.employee_duty_id
    UNION ALL
    SELECT 'duty_rests.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_rests AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'duty_credit_rules.duty_policy_id -> duty_policies', COUNT(*),
        COALESCE(SUM(s.duty_policy_id IS NULL), 0), COALESCE(SUM(s.duty_policy_id = 0), 0), COALESCE(SUM(s.duty_policy_id < 0), 0),
        COALESCE(SUM(s.duty_policy_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_credit_rules AS s LEFT JOIN duty_policies AS t ON t.id = s.duty_policy_id
    UNION ALL
    SELECT 'duty_daily_adjustments.duty_rest_id -> duty_rests', COUNT(*),
        COALESCE(SUM(s.duty_rest_id IS NULL), 0), COALESCE(SUM(s.duty_rest_id = 0), 0), COALESCE(SUM(s.duty_rest_id < 0), 0),
        COALESCE(SUM(s.duty_rest_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_daily_adjustments AS s LEFT JOIN duty_rests AS t ON t.id = s.duty_rest_id
    UNION ALL
    SELECT 'duty_daily_adjustments.employee_id -> employees', COUNT(*),
        COALESCE(SUM(s.employee_id IS NULL), 0), COALESCE(SUM(s.employee_id = 0), 0), COALESCE(SUM(s.employee_id < 0), 0),
        COALESCE(SUM(s.employee_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_daily_adjustments AS s LEFT JOIN employees AS t ON t.id = s.employee_id
    UNION ALL
    SELECT 'duty_daily_adjustments.attendance_id -> attendances', COUNT(*),
        COALESCE(SUM(s.attendance_id IS NULL), 0), COALESCE(SUM(s.attendance_id = 0), 0), COALESCE(SUM(s.attendance_id < 0), 0),
        COALESCE(SUM(s.attendance_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_daily_adjustments AS s LEFT JOIN attendances AS t ON t.id = s.attendance_id
    UNION ALL
    SELECT 'duty_daily_adjustments.duty_policy_id -> duty_policies', COUNT(*),
        COALESCE(SUM(s.duty_policy_id IS NULL), 0), COALESCE(SUM(s.duty_policy_id = 0), 0), COALESCE(SUM(s.duty_policy_id < 0), 0),
        COALESCE(SUM(s.duty_policy_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM duty_daily_adjustments AS s LEFT JOIN duty_policies AS t ON t.id = s.duty_policy_id
)
SELECT reference_name, checked_rows, null_values, zero_values, negative_values, orphan_values, deleted_targets, null_delete_flags
FROM checks
ORDER BY reference_name;

-- Cross-reference ownership, hierarchy, time ranges and coverage. Counts only.
SELECT 'contract_history_other_employee' AS finding, COUNT(*) AS affected_rows
FROM contracts AS c JOIN work_histories AS w ON w.id = c.work_history_id
WHERE c.employee_id IS NOT NULL AND (w.employee_id IS NULL OR w.employee_id <> c.employee_id)
UNION ALL
SELECT 'appendix_history_other_employee', COUNT(*)
FROM appendix_contracts AS a JOIN work_histories AS w ON w.id = a.work_history_id
WHERE a.employee_id IS NOT NULL AND (w.employee_id IS NULL OR w.employee_id <> a.employee_id)
UNION ALL
SELECT 'appendix_other_employee_than_contract', COUNT(*)
FROM appendix_contracts AS a JOIN contracts AS c ON c.id = a.contract_id
WHERE (a.employee_id IS NULL AND c.employee_id IS NOT NULL) OR (a.employee_id IS NOT NULL AND c.employee_id IS NULL)
    OR a.employee_id <> c.employee_id
UNION ALL
SELECT 'active_appendix_parent_not_visible', COUNT(*)
FROM appendix_contracts AS a JOIN contracts AS c ON c.id = a.contract_id
WHERE a.is_deleted = 0 AND (c.is_deleted IS NULL OR c.is_deleted <> 0)
UNION ALL
SELECT 'contract_rank_detail_outside_rank', COUNT(*)
FROM contracts AS c JOIN salary_rank_details AS d ON d.id = c.salary_rank_detail_id
WHERE c.salary_rank_id IS NULL OR d.salary_rank_id IS NULL OR d.salary_rank_id <> c.salary_rank_id
UNION ALL
SELECT 'appendix_rank_detail_outside_rank', COUNT(*)
FROM appendix_contracts AS a JOIN salary_rank_details AS d ON d.id = a.salary_rank_detail_id
WHERE a.salary_rank_id IS NULL OR d.salary_rank_id IS NULL OR d.salary_rank_id <> a.salary_rank_id
UNION ALL
SELECT 'attendance_history_other_employee', COUNT(*)
FROM attendances AS a JOIN work_histories AS w ON w.id = a.work_history_id
WHERE a.employee_id IS NOT NULL AND (w.employee_id IS NULL OR w.employee_id <> a.employee_id)
UNION ALL
SELECT 'org_self_parent', COUNT(*) FROM org_structures WHERE id = parent_id
UNION ALL
SELECT 'employees_job_title_outside_position', COUNT(*)
FROM employees AS e JOIN job_titles AS j ON j.id = e.job_title_id
WHERE e.position_id > 0 AND (j.position_id IS NULL OR j.position_id <> e.position_id)
UNION ALL
SELECT 'employees_education_outside_graduation', COUNT(*)
FROM employees AS e JOIN educations AS d ON d.id = e.education_id
WHERE e.graduation_id > 0 AND (d.graduation_id IS NULL OR d.graduation_id <> e.graduation_id)
UNION ALL
SELECT 'temporary_address_parent_mismatch', COUNT(*)
FROM employees AS e
LEFT JOIN provinces AS p ON p.id = e.temporary_province_id
LEFT JOIN districts AS d ON d.id = e.temporary_district_id
LEFT JOIN wards AS w ON w.id = e.temporary_ward_id
WHERE (p.country_id > 0 AND e.temporary_country_id > 0 AND p.country_id <> e.temporary_country_id)
    OR (d.province_id > 0 AND e.temporary_province_id > 0 AND d.province_id <> e.temporary_province_id)
    OR (w.district_id > 0 AND e.temporary_district_id > 0 AND w.district_id <> e.temporary_district_id)
UNION ALL
SELECT 'permanent_address_parent_mismatch', COUNT(*)
FROM employees AS e
LEFT JOIN provinces AS p ON p.id = e.permanent_province_id
LEFT JOIN districts AS d ON d.id = e.permanent_district_id
LEFT JOIN wards AS w ON w.id = e.permanent_ward_id
WHERE (p.country_id > 0 AND e.permanent_country_id > 0 AND p.country_id <> e.permanent_country_id)
    OR (d.province_id > 0 AND e.permanent_province_id > 0 AND d.province_id <> e.permanent_province_id)
    OR (w.district_id > 0 AND e.permanent_district_id > 0 AND w.district_id <> e.permanent_district_id)
UNION ALL
SELECT 'visible_employee_without_dated_history', COUNT(*)
FROM employees AS e
WHERE (e.is_deleted = 0 OR e.is_deleted IS NULL)
    AND NOT EXISTS (SELECT 1 FROM work_histories AS w WHERE w.employee_id = e.id
        AND w.date_effective IS NOT NULL AND (w.is_deleted = 0 OR w.is_deleted IS NULL))
UNION ALL
SELECT 'visible_employee_without_dated_grade', COUNT(*)
FROM employees AS e
WHERE (e.is_deleted = 0 OR e.is_deleted IS NULL)
    AND NOT EXISTS (SELECT 1 FROM att_grades AS a JOIN att_grade_types AS t ON t.id = a.att_grade_type_id
        WHERE a.employee_id = e.id AND a.date_effective IS NOT NULL
            AND (a.is_deleted = 0 OR a.is_deleted IS NULL) AND (t.is_deleted = 0 OR t.is_deleted IS NULL))
UNION ALL
SELECT 'visible_employee_quit_before_employment', COUNT(*)
FROM employees WHERE (is_deleted = 0 OR is_deleted IS NULL) AND date_quit < date_employment
UNION ALL
SELECT 'visible_history_expiry_before_effective', COUNT(*)
FROM work_histories WHERE (is_deleted = 0 OR is_deleted IS NULL) AND date_expiry < date_effective
UNION ALL
SELECT 'visible_history_future_effective', COUNT(*)
FROM work_histories WHERE (is_deleted = 0 OR is_deleted IS NULL) AND date_effective > CURRENT_TIMESTAMP
UNION ALL
SELECT 'visible_log_without_time', COUNT(*) FROM attendance_logs
WHERE (is_deleted = 0 OR is_deleted IS NULL) AND time_log IS NULL;

-- Repeated keys and ambiguous input. Do not deduplicate from these counts.
SELECT 'user_employee_link' AS finding, COUNT(*) AS repeated_key_groups FROM (
    SELECT employee_id FROM users WHERE employee_id > 0 GROUP BY employee_id HAVING COUNT(*) > 1
) AS hits
UNION ALL
SELECT 'visible_contract_number', COUNT(*) FROM (
    SELECT contract_no FROM contracts WHERE is_deleted = 0 AND contract_no IS NOT NULL AND TRIM(contract_no) <> ''
    GROUP BY contract_no HAVING COUNT(*) > 1
) AS hits
UNION ALL
SELECT 'visible_history_same_effective_time', COUNT(*) FROM (
    SELECT employee_id, date_effective FROM work_histories
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND employee_id > 0 AND date_effective IS NOT NULL
    GROUP BY employee_id, date_effective HAVING COUNT(*) > 1
) AS hits
UNION ALL
SELECT 'visible_grade_same_effective_time', COUNT(*) FROM (
    SELECT employee_id, date_effective FROM att_grades
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND employee_id > 0 AND date_effective IS NOT NULL
    GROUP BY employee_id, date_effective HAVING COUNT(*) > 1
) AS hits
UNION ALL
SELECT 'visible_org_roster_same_effective_time', COUNT(*) FROM (
    SELECT org_structure_id, date_effective FROM org_rosters
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND org_structure_id > 0 AND date_effective IS NOT NULL
    GROUP BY org_structure_id, date_effective HAVING COUNT(*) > 1
) AS hits
UNION ALL
SELECT 'visible_attendance_same_employee_month', COUNT(*) FROM (
    SELECT employee_id, EXTRACT(YEAR_MONTH FROM attendance_month) AS month_key FROM attendances
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND employee_id > 0 AND attendance_month IS NOT NULL
    GROUP BY employee_id, EXTRACT(YEAR_MONTH FROM attendance_month) HAVING COUNT(*) > 1
) AS hits
UNION ALL
SELECT 'visible_log_possible_duplicate', COUNT(*) FROM (
    SELECT employee_id, time_log, machine_no, log_type FROM attendance_logs
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND employee_id > 0 AND time_log IS NOT NULL
    GROUP BY employee_id, time_log, machine_no, log_type HAVING COUNT(*) > 1
) AS hits;
