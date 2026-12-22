-- HRM V2 / MySQL. Run after checking these table names do not exist.
-- No DROP, no data migration, no physical foreign keys (project convention).
CREATE TABLE `leave_budgets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(32) NULL DEFAULT NULL,
  `employee_id` INT NOT NULL COMMENT 'Logical reference employees.id (signed INT in reference schema)',
  `leave_type` VARCHAR(32) NOT NULL COMMENT 'Leave category (leave_types.leave_type), e.g. AnnualLeave; not code P',
  `year_budget` INT NOT NULL,
  `month_start` DATE NOT NULL COMMENT 'First day of first budget month',
  `month_end` DATE NOT NULL COMMENT 'First day of last budget month',
  `budget` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Legacy master field; not used as monthly balance',
  `addin_last_year` DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT 'Manually configured prior-year carry',
  `expire_last_year` DATE NULL DEFAULT NULL COMMENT 'Last calendar date on which prior-year carry can be used',
  `description` VARCHAR(100) NULL DEFAULT NULL,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `modified_by` INT UNSIGNED NULL DEFAULT NULL,
  `created` DATETIME NULL DEFAULT NULL,
  `modified` DATETIME NULL DEFAULT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `uq_leave_budgets_emp_type_year` (`employee_id`, `leave_type`, `year_budget`),
  INDEX `idx_leave_budgets_year_deleted` (`year_budget`, `is_deleted`),
  INDEX `idx_leave_budgets_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Annual leave budget header by employee, leave category and year';

CREATE TABLE `leave_budget_details` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(32) NULL DEFAULT NULL,
  `leave_budget_id` INT UNSIGNED NOT NULL COMMENT 'Logical reference leave_budgets.id',
  `month` DATE NOT NULL COMMENT 'First day of month',
  `budget` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Cumulative entitlement from formula for this month',
  `add_in` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Effective carry in this snapshot: used_last_year + remain_last_year',
  `used` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Cumulative approved leave from beginning of budget year',
  `used_in_month` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Approved leave used in this month',
  `used_last_year` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Cumulative prior-year carry consumed',
  `remain_last_year` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Unexpired remaining prior-year carry at monthly close',
  `expired_last_year` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Cumulative unused prior-year carry expired',
  `remain` DECIMAL(12,4) NULL DEFAULT NULL COMMENT 'Total remaining = budget + add_in - used',
  `description` VARCHAR(100) NULL DEFAULT NULL,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `modified_by` INT UNSIGNED NULL DEFAULT NULL,
  `created` DATETIME NULL DEFAULT NULL,
  `modified` DATETIME NULL DEFAULT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `uq_leave_budget_details_month` (`leave_budget_id`, `month`),
  INDEX `idx_leave_budget_details_month_deleted` (`month`, `is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Monthly snapshots of annual leave budget';
