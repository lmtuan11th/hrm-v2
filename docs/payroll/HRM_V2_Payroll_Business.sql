-- HRM V2 - Payroll Phase 00 | DDL tao moi 17 bang nghiep vu luong
-- SQL Server D07_* -> MySQL / InnoDB / utf8mb4
-- 16 bang goc -> 17 bang MySQL (tach 200 cap Element/Value trong payroll_details).
-- Chi tao cau truc. Khong nap du lieu, khong sua hoac xoa bang dang co.
-- Chon dung database HRM V2 trong Navicat truoc khi chay.
-- ID va ID lien ket: INT UNSIGNED; khi migrate du lieu phai co mapping GUID -> ID.
-- Khong tao FOREIGN KEY vat ly theo convention HRM V2; quan he do ORM/service kiem soat.
-- UserCreate/UserUpdate -> created_by/modified_by: can mapping ma user cu -> ID user moi.
-- IsDelete NULL cua DB cu can chuyen thanh 0 khi migrate.
-- 19 cot tien Phase 00 dung DECIMAL(20,4) NULL. Khong ma hoa tung truong tien.
-- Giu nguyen chuoi cong thuc va cac cap element/value dong.
-- FLOAT(53) -> DECIMAL(20,4) cho don gia/thuong; DECIMAL(20,6) cho cac gia tri khac.
-- Khong chuan hoa thang/ngay hoac dat UNIQUE nghiep vu khi chua ro quy tac ban cu.
-- C07_Operation va C07_PayrollGroup: chua co DDL goc duoc xac nhan.
-- Tai su dung payroll_groups da co trong HRM V2. Index work_histories nam trong data/payroll_phase00.sql.
-- Chi giu operation_id/payroll_group_id, khong tu tao danh muc/gan sang bang khac.
-- AmoutSalary/AmoutSalary2 (loi chinh ta cu) -> amount_salary/amount_salary2.
-- Neu bang dich da ton tai, IF NOT EXISTS se khong cap nhat cau truc. Kiem tra truoc.
-- Cac bang danh muc C07 da chuyen truoc do khong duoc tao lai trong file nay.

SELECT DATABASE() AS target_database;

-- Chay rieng SELECT duoi day truoc. Chi tiep tuc khi danh sach 17 bang dich co 0 dong.
SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('sal_grades', 'basic_salaries', 'insurance_salaries', 'employee_usual_allowances', 'employee_unusual_allowances', 'payroll_formulas', 'payslip_visibilities', 'efficiencies', 'product_bonus_rates', 'product_personals', 'product_analyses', 'product_groups', 'product_group_details', 'payrolls', 'payroll_details', 'payroll_detail_items', 'payroll_bonuses')
ORDER BY TABLE_NAME;

-- Danh sach bang tham chieu da ton tai; doi chieu cot id va ten bang thuc te.
-- Neu thieu bang nao, xac nhan danh muc truoc khi code relationship.
SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('employees', 'work_histories', 'org_structures', 'currencies', 'sal_grade_types', 'usual_allowances', 'unusual_allowances', 'payroll_groups', 'payroll_tables', 'products', 'product_group_types')
ORDER BY TABLE_NAME;

-- D07_SalGrade -> sal_grades
-- Phuong thuc luong theo nhan vien va ngay hieu luc
-- sal_grade_type_id -> sal_grade_types (nguon C07_SalGradeType)
-- employee_id -> employees (nguon D04_Employee)
CREATE TABLE IF NOT EXISTS `sal_grades` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `sal_grade_type_id` INT UNSIGNED NULL,
    `date_effective` DATETIME NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_sal_grades_code` (`code`),
    KEY `idx_sal_grades_employee_effective` (`employee_id`, `date_effective`, `is_deleted`),
    KEY `idx_sal_grades_grade_type` (`sal_grade_type_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_BasicSalary -> basic_salaries
-- Luong co ban, he so va 9 vi tri phu cap
-- salary_currency_id -> currencies (nguon C03_Currency)
-- allowance_currency_id1 -> currencies (nguon C03_Currency)
-- employee_id -> employees (nguon D04_Employee)
-- allowance_currency_id2 -> currencies (nguon C03_Currency)
-- allowance_currency_id3 -> currencies (nguon C03_Currency)
-- allowance_currency_id4 -> currencies (nguon C03_Currency)
-- allowance_currency_id5 -> currencies (nguon C03_Currency)
-- allowance_currency_id6 -> currencies (nguon C03_Currency)
-- allowance_currency_id7 -> currencies (nguon C03_Currency)
-- allowance_currency_id8 -> currencies (nguon C03_Currency)
-- allowance_currency_id9 -> currencies (nguon C03_Currency)
CREATE TABLE IF NOT EXISTS `basic_salaries` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `date_effective` DATETIME NULL,
    `basic_salary` DECIMAL(20,4) NULL,
    `salary_currency_id` INT UNSIGNED NULL,
    `personal_rate` DECIMAL(20,6) NULL,
    `allowance_value1` DECIMAL(20,4) NULL,
    `allowance_currency_id1` INT UNSIGNED NULL,
    `allowance_value2` DECIMAL(20,4) NULL,
    `allowance_currency_id2` INT UNSIGNED NULL,
    `allowance_value3` DECIMAL(20,4) NULL,
    `allowance_currency_id3` INT UNSIGNED NULL,
    `allowance_value4` DECIMAL(20,4) NULL,
    `allowance_currency_id4` INT UNSIGNED NULL,
    `allowance_value5` DECIMAL(20,4) NULL,
    `allowance_currency_id5` INT UNSIGNED NULL,
    `allowance_value6` DECIMAL(20,4) NULL,
    `allowance_currency_id6` INT UNSIGNED NULL,
    `allowance_value7` DECIMAL(20,4) NULL,
    `allowance_currency_id7` INT UNSIGNED NULL,
    `allowance_value8` DECIMAL(20,4) NULL,
    `allowance_currency_id8` INT UNSIGNED NULL,
    `allowance_value9` DECIMAL(20,4) NULL,
    `allowance_currency_id9` INT UNSIGNED NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_basic_salaries_code` (`code`),
    KEY `idx_basic_salaries_employee_effective` (`employee_id`, `date_effective`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_InsuranceSalary -> insurance_salaries
-- Luong bao hiem theo ngay hieu luc
-- employee_id -> employees (nguon D04_Employee)
-- ins_sal_currency_id -> currencies (nguon C03_Currency)
CREATE TABLE IF NOT EXISTS `insurance_salaries` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `insurance_salary` DECIMAL(20,4) NULL,
    `insurance_rate` DECIMAL(20,6) NULL,
    `ins_sal_currency_id` INT UNSIGNED NULL,
    `date_effective` DATETIME NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_insurance_salaries_code` (`code`),
    KEY `idx_insurance_salaries_employee_effective` (`employee_id`, `date_effective`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_UsualAllowance -> employee_usual_allowances
-- Phu cap thuong xuyen theo nhan vien
-- amount_currency_id -> currencies (nguon C03_Currency)
-- employee_id -> employees (nguon D04_Employee)
-- usual_allowance_id -> usual_allowances (nguon C07_UsualAllowance)
CREATE TABLE IF NOT EXISTS `employee_usual_allowances` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `usual_allowance_id` INT UNSIGNED NULL,
    `date_start` DATETIME NULL,
    `date_end` DATETIME NULL,
    `amount` DECIMAL(20,4) NULL,
    `amount_currency_id` INT UNSIGNED NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_employee_usual_allowances_code` (`code`),
    KEY `idx_employee_usual_allowances_employee_period` (`employee_id`, `date_start`, `date_end`, `is_deleted`),
    KEY `idx_employee_usual_allowances_allowance` (`usual_allowance_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_UnusualAllowance -> employee_unusual_allowances
-- Phu cap bat thuong theo nhan vien
-- employee_id -> employees (nguon D04_Employee)
-- amount_currency_id -> currencies (nguon C03_Currency)
-- unusual_allowance_id -> unusual_allowances (nguon C07_UnusualAllowance)
CREATE TABLE IF NOT EXISTS `employee_unusual_allowances` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `unusual_allowance_id` INT UNSIGNED NULL,
    `date_start` DATETIME NULL,
    `date_end` DATETIME NULL,
    `amount` DECIMAL(20,4) NULL,
    `amount_currency_id` INT UNSIGNED NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_employee_unusual_allowances_code` (`code`),
    KEY `idx_employee_unusual_allowances_employee_period` (`employee_id`, `date_start`, `date_end`, `is_deleted`),
    KEY `idx_employee_unusual_allowances_allowance` (`unusual_allowance_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_Formula -> payroll_formulas
-- Cau hinh cong thuc, thu tu tinh va hien thi
-- payroll_group_id -> payroll_groups (tai su dung bang HRM V2) (nguon C07_PayrollGroup)
CREATE TABLE IF NOT EXISTS `payroll_formulas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `formula_name` VARCHAR(500) NULL,
    `formula_type` VARCHAR(32) NULL,
    `order_no` INT NULL,
    `payroll_group_id` INT UNSIGNED NULL,
    `formula` VARCHAR(1000) NULL,
    `is_all_payroll_group` TINYINT(1) NULL,
    `payslip_order_no` INT NULL,
    `payslip_tab_index` INT NULL,
    `payslip_is_visible` TINYINT(1) NULL,
    `payslip_is_bold` TINYINT(1) NULL,
    `statistic_type` VARCHAR(32) NULL,
    `is_get_back` TINYINT(1) NULL,
    `month_get_back` INT NULL,
    `is_save_payroll` TINYINT(1) NULL,
    `is_bonus` TINYINT(1) NULL,
    `description` VARCHAR(1000) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_payroll_formulas_code` (`code`),
    KEY `idx_payroll_formulas_group_order` (`payroll_group_id`, `order_no`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_PayslipIsVisible -> payslip_visibilities
-- Cau hinh hien thi thanh phan theo mau phieu luong
-- payslip_is_visible la chuoi VARCHAR(100) nhu nguon (khong phai flag BIT).
-- payroll_table_id -> payroll_tables (nguon C07_PayrollTable)
-- formula_id -> payroll_formulas (nguon D07_Formula)
CREATE TABLE IF NOT EXISTS `payslip_visibilities` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `payslip_is_visible` VARCHAR(100) NULL,
    `formula_id` INT UNSIGNED NULL,
    `payroll_table_id` INT UNSIGNED NULL,
    `description` VARCHAR(1000) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_payslip_visibilities_code` (`code`),
    KEY `idx_payslip_visibilities_table_formula` (`payroll_table_id`, `formula_id`, `is_deleted`),
    KEY `idx_payslip_visibilities_formula` (`formula_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_Efficiency -> efficiencies
-- Cau hinh nang suat/hieu suat theo nam va thang
CREATE TABLE IF NOT EXISTS `efficiencies` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `efficiency_year` INT NULL,
    `date_from` DATETIME NULL,
    `date_to` DATETIME NULL,
    `seniority_month` INT NULL,
    `month1` DECIMAL(20,6) NULL,
    `month2` DECIMAL(20,6) NULL,
    `month3` DECIMAL(20,6) NULL,
    `month4` DECIMAL(20,6) NULL,
    `month5` DECIMAL(20,6) NULL,
    `month6` DECIMAL(20,6) NULL,
    `month7` DECIMAL(20,6) NULL,
    `month8` DECIMAL(20,6) NULL,
    `month9` DECIMAL(20,6) NULL,
    `month10` DECIMAL(20,6) NULL,
    `month11` DECIMAL(20,6) NULL,
    `month12` DECIMAL(20,6) NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_efficiencies_code` (`code`),
    KEY `idx_efficiencies_year_period` (`efficiency_year`, `date_from`, `date_to`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_ProductBonusRate -> product_bonus_rates
-- Don gia va muc thuong san pham
-- org_structure_id -> org_structures (nguon D03_OrgStructure)
-- product_id -> products (nguon C07_Product)
CREATE TABLE IF NOT EXISTS `product_bonus_rates` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `org_structure_id` INT UNSIGNED NULL,
    `product_id` INT UNSIGNED NULL,
    `revision_no` INT NULL,
    `quantity` DECIMAL(20,6) NULL,
    `total_unit_price` DECIMAL(20,4) NULL,
    `bonus_plan` DECIMAL(20,4) NULL,
    `bonus_support` DECIMAL(20,4) NULL,
    `bonus_line_leader` DECIMAL(20,4) NULL,
    `bonus_supervisor` DECIMAL(20,4) NULL,
    `bonus_manager` DECIMAL(20,4) NULL,
    `date_effective` DATETIME NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_product_bonus_rates_code` (`code`),
    KEY `idx_product_bonus_rates_org_product_effective` (`org_structure_id`, `product_id`, `date_effective`, `is_deleted`),
    KEY `idx_product_bonus_rates_product` (`product_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_ProductPersonal -> product_personals
-- San luong ca nhan theo ngay
-- org_structure_id -> org_structures (nguon D03_OrgStructure)
-- work_history_id -> work_histories (nguon D04_WorkHistory)
-- employee_id -> employees (nguon D04_Employee)
-- product_id -> products (nguon C07_Product)
-- operation_id -> operations (chua xac nhan bang dich) (nguon C07_Operation)
CREATE TABLE IF NOT EXISTS `product_personals` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `work_history_id` INT UNSIGNED NULL,
    `work_date` DATETIME NULL,
    `product_id` INT UNSIGNED NULL,
    `operation_id` INT UNSIGNED NULL,
    `revision_no` INT NULL,
    `quantity` DECIMAL(20,6) NULL,
    `amount1` DECIMAL(20,6) NULL,
    `amount2` DECIMAL(20,6) NULL,
    `amount3` DECIMAL(20,6) NULL,
    `amount4` DECIMAL(20,6) NULL,
    `amount5` DECIMAL(20,6) NULL,
    `amount6` DECIMAL(20,6) NULL,
    `amount7` DECIMAL(20,6) NULL,
    `amount8` DECIMAL(20,6) NULL,
    `org_structure_id` INT UNSIGNED NULL,
    `bonus_plan` DECIMAL(20,4) NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_product_personals_code` (`code`),
    KEY `idx_product_personals_employee_date` (`employee_id`, `work_date`, `is_deleted`),
    KEY `idx_product_personals_org_date` (`org_structure_id`, `work_date`, `is_deleted`),
    KEY `idx_product_personals_product_operation` (`product_id`, `operation_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_ProductAnalysis -> product_analyses
-- Ket qua phan tich san luong/hieu suat theo ky
-- org_structure_id -> org_structures (nguon D03_OrgStructure)
-- work_history_id -> work_histories (nguon D04_WorkHistory)
-- employee_id -> employees (nguon D04_Employee)
CREATE TABLE IF NOT EXISTS `product_analyses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `analysis_type` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `work_history_id` INT UNSIGNED NULL,
    `org_structure_id` INT UNSIGNED NULL,
    `payroll_month` DATETIME NULL,
    `amount1` DECIMAL(20,6) NULL,
    `amount2` DECIMAL(20,6) NULL,
    `amount3` DECIMAL(20,6) NULL,
    `amount4` DECIMAL(20,6) NULL,
    `amount5` DECIMAL(20,6) NULL,
    `amount6` DECIMAL(20,6) NULL,
    `amount7` DECIMAL(20,6) NULL,
    `amount8` DECIMAL(20,6) NULL,
    `paid_work_hours` DECIMAL(20,6) NULL,
    `total_leave_hours` DECIMAL(20,6) NULL,
    `total_anl_hours` DECIMAL(20,6) NULL,
    `total_train_hours` DECIMAL(20,6) NULL,
    `total_overtime_hours` DECIMAL(20,6) NULL,
    `efficiency` DECIMAL(20,6) NULL,
    `efficiency_week1` DECIMAL(20,6) NULL,
    `efficiency_week2` DECIMAL(20,6) NULL,
    `efficiency_week3` DECIMAL(20,6) NULL,
    `efficiency_week4` DECIMAL(20,6) NULL,
    `efficiency_week5` DECIMAL(20,6) NULL,
    `efficiency_week6` DECIMAL(20,6) NULL,
    `efficiency_request` DECIMAL(20,6) NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_product_analyses_code` (`code`),
    KEY `idx_product_analyses_employee_month` (`employee_id`, `payroll_month`, `is_deleted`),
    KEY `idx_product_analyses_org_month` (`org_structure_id`, `payroll_month`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_ProductGroup -> product_groups
-- Quy luong/san luong nhom theo ky
-- org_structure_id -> org_structures (nguon D03_OrgStructure)
-- currency_id -> currencies (nguon C03_Currency)
-- product_group_type_id -> product_group_types (nguon C07_ProductGroupType)
CREATE TABLE IF NOT EXISTS `product_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `org_structure_id` INT UNSIGNED NULL,
    `month_year` DATETIME NULL,
    `date_from` DATETIME NULL,
    `date_to` DATETIME NULL,
    `salary_budget` DECIMAL(20,4) NULL,
    `salary_budget2` DECIMAL(20,4) NULL,
    `salary_productivity` DECIMAL(20,4) NULL,
    `salary_productivity_other` DECIMAL(20,4) NULL,
    `currency_id` INT UNSIGNED NULL,
    `product_group_type_id` INT UNSIGNED NULL,
    `month_transfer` DATETIME NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_product_groups_code` (`code`),
    KEY `idx_product_groups_org_month` (`org_structure_id`, `month_year`, `is_deleted`),
    KEY `idx_product_groups_type` (`product_group_type_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_ProductGroupDetail -> product_group_details
-- Chi tiet phan bo luong san pham theo nhan vien
-- employee_id -> employees (nguon D04_Employee)
-- currency_id -> currencies (nguon C03_Currency)
-- product_group_id -> product_groups (nguon D07_ProductGroup)
CREATE TABLE IF NOT EXISTS `product_group_details` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `product_group_id` INT UNSIGNED NULL,
    `employee_id` INT UNSIGNED NULL,
    `rate` DECIMAL(20,6) NULL,
    `kpi` DECIMAL(20,6) NULL,
    `overtime_hours` DECIMAL(20,6) NULL,
    `paid_work_days` DECIMAL(20,6) NULL,
    `conversed_work_hours` DECIMAL(20,6) NULL,
    `date_from` DATETIME NULL,
    `date_to` DATETIME NULL,
    `amount_salary` DECIMAL(20,4) NULL,
    `amount_salary2` DECIMAL(20,4) NULL,
    `currency_id` INT UNSIGNED NULL,
    `status` VARCHAR(32) NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_product_group_details_code` (`code`),
    KEY `idx_product_group_details_group_employee` (`product_group_id`, `employee_id`, `is_deleted`),
    KEY `idx_product_group_details_employee` (`employee_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_Payroll -> payrolls
-- Ket qua bang luong theo nhan vien va thang
-- Giu nguyen 30 cap elementN/valueN tu bang goc.
-- work_history_id -> work_histories (nguon D04_WorkHistory)
-- employee_id -> employees (nguon D04_Employee)
CREATE TABLE IF NOT EXISTS `payrolls` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `payroll_month` DATETIME NULL,
    `status` VARCHAR(32) NULL,
    `description` VARCHAR(100) NULL,
    `work_history_id` INT UNSIGNED NULL,
    `element1` VARCHAR(50) NULL,
    `value1` VARCHAR(100) NULL,
    `element2` VARCHAR(50) NULL,
    `value2` VARCHAR(100) NULL,
    `element3` VARCHAR(50) NULL,
    `value3` VARCHAR(100) NULL,
    `element4` VARCHAR(50) NULL,
    `value4` VARCHAR(100) NULL,
    `element5` VARCHAR(50) NULL,
    `value5` VARCHAR(100) NULL,
    `element6` VARCHAR(50) NULL,
    `value6` VARCHAR(100) NULL,
    `element7` VARCHAR(50) NULL,
    `value7` VARCHAR(100) NULL,
    `element8` VARCHAR(50) NULL,
    `value8` VARCHAR(100) NULL,
    `element9` VARCHAR(50) NULL,
    `value9` VARCHAR(100) NULL,
    `element10` VARCHAR(50) NULL,
    `value10` VARCHAR(100) NULL,
    `element11` VARCHAR(50) NULL,
    `value11` VARCHAR(100) NULL,
    `element12` VARCHAR(50) NULL,
    `value12` VARCHAR(100) NULL,
    `element13` VARCHAR(50) NULL,
    `value13` VARCHAR(100) NULL,
    `element14` VARCHAR(50) NULL,
    `value14` VARCHAR(100) NULL,
    `element15` VARCHAR(50) NULL,
    `value15` VARCHAR(100) NULL,
    `element16` VARCHAR(50) NULL,
    `value16` VARCHAR(100) NULL,
    `element17` VARCHAR(50) NULL,
    `value17` VARCHAR(100) NULL,
    `element18` VARCHAR(50) NULL,
    `value18` VARCHAR(100) NULL,
    `element19` VARCHAR(50) NULL,
    `value19` VARCHAR(100) NULL,
    `element20` VARCHAR(50) NULL,
    `value20` VARCHAR(100) NULL,
    `element21` VARCHAR(50) NULL,
    `value21` VARCHAR(100) NULL,
    `element22` VARCHAR(50) NULL,
    `value22` VARCHAR(100) NULL,
    `element23` VARCHAR(50) NULL,
    `value23` VARCHAR(100) NULL,
    `element24` VARCHAR(50) NULL,
    `value24` VARCHAR(100) NULL,
    `element25` VARCHAR(50) NULL,
    `value25` VARCHAR(100) NULL,
    `element26` VARCHAR(50) NULL,
    `value26` VARCHAR(100) NULL,
    `element27` VARCHAR(50) NULL,
    `value27` VARCHAR(100) NULL,
    `element28` VARCHAR(50) NULL,
    `value28` VARCHAR(100) NULL,
    `element29` VARCHAR(50) NULL,
    `value29` VARCHAR(100) NULL,
    `element30` VARCHAR(50) NULL,
    `value30` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_payrolls_code` (`code`),
    KEY `idx_payrolls_employee_month` (`employee_id`, `payroll_month`, `is_deleted`),
    KEY `idx_payrolls_month` (`payroll_month`, `is_deleted`),
    KEY `idx_payrolls_history_month` (`work_history_id`, `payroll_month`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_PayrollDetail -> payroll_details
-- Dau muc chi tiet cua bang luong
-- Element1/Value1 ... Element200/Value200 -> payroll_detail_items.
-- payroll_id -> payrolls (nguon D07_Payroll)
CREATE TABLE IF NOT EXISTS `payroll_details` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `payroll_id` INT UNSIGNED NULL,
    `payroll_detail_name` VARCHAR(50) NULL,
    `description` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_payroll_details_code` (`code`),
    KEY `idx_payroll_details_payroll` (`payroll_id`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- Bang moi: 1 dong = 1 cap ElementN/ValueN trong D07_PayrollDetail.
-- slot_no = N (1..200; validate tai service). Co the bo qua dong co ca element/value NULL.
-- Khong doi slot_no thanh thu tu cong thuc; bao toan dung vi tri goc.
-- Unique theo payroll_detail_id + slot_no. Khi tinh lai: update/restore slot da co.
-- Khong xoa mem roi insert lai cung slot; cap nhat is_deleted=0 khi khoi phuc.
-- payroll_detail_id -> payroll_details
CREATE TABLE IF NOT EXISTS `payroll_detail_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `payroll_detail_id` INT UNSIGNED NOT NULL,
    `slot_no` SMALLINT UNSIGNED NOT NULL,
    `element` VARCHAR(50) NULL,
    `value` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payroll_detail_items_slot` (`payroll_detail_id`, `slot_no`),
    KEY `idx_payroll_detail_items_active` (`payroll_detail_id`, `is_deleted`),
    KEY `idx_payroll_detail_items_element` (`element`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- D07_PayrollBonus -> payroll_bonuses
-- Ket qua bang thuong theo nhan vien va ky
-- Giu nguyen 30 cap elementN/valueN tu bang goc.
-- employee_id -> employees (nguon D04_Employee)
-- work_history_id -> work_histories (nguon D04_WorkHistory)
CREATE TABLE IF NOT EXISTS `payroll_bonuses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NULL,
    `employee_id` INT UNSIGNED NULL,
    `payroll_month` DATETIME NULL,
    `payroll_bonus_name` VARCHAR(200) NULL,
    `month` INT NULL,
    `year` INT NULL,
    `status` VARCHAR(32) NULL,
    `description` VARCHAR(100) NULL,
    `work_history_id` INT UNSIGNED NULL,
    `element1` VARCHAR(50) NULL,
    `value1` VARCHAR(100) NULL,
    `element2` VARCHAR(50) NULL,
    `value2` VARCHAR(100) NULL,
    `element3` VARCHAR(50) NULL,
    `value3` VARCHAR(100) NULL,
    `element4` VARCHAR(50) NULL,
    `value4` VARCHAR(100) NULL,
    `element5` VARCHAR(50) NULL,
    `value5` VARCHAR(100) NULL,
    `element6` VARCHAR(50) NULL,
    `value6` VARCHAR(100) NULL,
    `element7` VARCHAR(50) NULL,
    `value7` VARCHAR(100) NULL,
    `element8` VARCHAR(50) NULL,
    `value8` VARCHAR(100) NULL,
    `element9` VARCHAR(50) NULL,
    `value9` VARCHAR(100) NULL,
    `element10` VARCHAR(50) NULL,
    `value10` VARCHAR(100) NULL,
    `element11` VARCHAR(50) NULL,
    `value11` VARCHAR(100) NULL,
    `element12` VARCHAR(50) NULL,
    `value12` VARCHAR(100) NULL,
    `element13` VARCHAR(50) NULL,
    `value13` VARCHAR(100) NULL,
    `element14` VARCHAR(50) NULL,
    `value14` VARCHAR(100) NULL,
    `element15` VARCHAR(50) NULL,
    `value15` VARCHAR(100) NULL,
    `element16` VARCHAR(50) NULL,
    `value16` VARCHAR(100) NULL,
    `element17` VARCHAR(50) NULL,
    `value17` VARCHAR(100) NULL,
    `element18` VARCHAR(50) NULL,
    `value18` VARCHAR(100) NULL,
    `element19` VARCHAR(50) NULL,
    `value19` VARCHAR(100) NULL,
    `element20` VARCHAR(50) NULL,
    `value20` VARCHAR(100) NULL,
    `element21` VARCHAR(50) NULL,
    `value21` VARCHAR(100) NULL,
    `element22` VARCHAR(50) NULL,
    `value22` VARCHAR(100) NULL,
    `element23` VARCHAR(50) NULL,
    `value23` VARCHAR(100) NULL,
    `element24` VARCHAR(50) NULL,
    `value24` VARCHAR(100) NULL,
    `element25` VARCHAR(50) NULL,
    `value25` VARCHAR(100) NULL,
    `element26` VARCHAR(50) NULL,
    `value26` VARCHAR(100) NULL,
    `element27` VARCHAR(50) NULL,
    `value27` VARCHAR(100) NULL,
    `element28` VARCHAR(50) NULL,
    `value28` VARCHAR(100) NULL,
    `element29` VARCHAR(50) NULL,
    `value29` VARCHAR(100) NULL,
    `element30` VARCHAR(50) NULL,
    `value30` VARCHAR(100) NULL,
    `created_by` INT UNSIGNED NULL,
    `modified_by` INT UNSIGNED NULL,
    `created` DATETIME NULL,
    `modified` DATETIME NULL,
    `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_payroll_bonuses_code` (`code`),
    KEY `idx_payroll_bonuses_employee_month` (`employee_id`, `payroll_month`, `is_deleted`),
    KEY `idx_payroll_bonuses_month` (`payroll_month`, `is_deleted`),
    KEY `idx_payroll_bonuses_year_month` (`year`, `month`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

-- Kiem tra sau khi tao: 17 bang, 426 cot, 66 index (ke ca PRIMARY).
SELECT t.TABLE_NAME, COUNT(c.COLUMN_NAME) AS column_count, t.ENGINE, t.TABLE_COLLATION
FROM information_schema.TABLES t
JOIN information_schema.COLUMNS c
  ON c.TABLE_SCHEMA = t.TABLE_SCHEMA AND c.TABLE_NAME = t.TABLE_NAME
WHERE t.TABLE_SCHEMA = DATABASE()
  AND t.TABLE_NAME IN ('sal_grades', 'basic_salaries', 'insurance_salaries', 'employee_usual_allowances', 'employee_unusual_allowances', 'payroll_formulas', 'payslip_visibilities', 'efficiencies', 'product_bonus_rates', 'product_personals', 'product_analyses', 'product_groups', 'product_group_details', 'payrolls', 'payroll_details', 'payroll_detail_items', 'payroll_bonuses')
GROUP BY t.TABLE_NAME, t.ENGINE, t.TABLE_COLLATION
ORDER BY t.TABLE_NAME;

-- Kiem tra 19 cot tien. Moi dong phai la decimal(20,4), IS_NULLABLE = YES, DEFAULT NULL.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (
      (TABLE_NAME = 'basic_salaries' AND (COLUMN_NAME = 'basic_salary' OR COLUMN_NAME REGEXP '^allowance_value[1-9]$'))
      OR (TABLE_NAME = 'insurance_salaries' AND COLUMN_NAME = 'insurance_salary')
      OR (TABLE_NAME IN ('employee_usual_allowances', 'employee_unusual_allowances') AND COLUMN_NAME = 'amount')
      OR (TABLE_NAME = 'product_groups' AND COLUMN_NAME IN (
          'salary_budget', 'salary_budget2', 'salary_productivity', 'salary_productivity_other'
      ))
      OR (TABLE_NAME = 'product_group_details' AND COLUMN_NAME IN ('amount_salary', 'amount_salary2'))
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- Kiem tra thu tu cot cua hai index moi.
SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND (TABLE_NAME, INDEX_NAME) IN (
      ('payrolls', 'idx_payrolls_history_month'),
      ('payroll_detail_items', 'idx_payroll_detail_items_element')
  )
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

-- So cot du kien: sal_grades=11, basic_salaries=31, insurance_salaries=13, employee_usual_allowances=14, employee_unusual_allowances=14, payroll_formulas=23, payslip_visibilities=11, efficiencies=24, product_bonus_rates=19, product_personals=25, product_analyses=34, product_groups=19, product_group_details=21, payrolls=72, payroll_details=10, payroll_detail_items=10, payroll_bonuses=75.
