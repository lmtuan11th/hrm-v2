-- HRM V2 - Payroll Phase 00 | Chi bo sung index cho work_histories.
-- Chon dung database trong Navicat. Chay rieng sau khi da kiem tra schema va sao luu.
-- Neu da co BTREE voi cot dau day du, giu index hien tai bat ke ten.
-- Khong thay doi du lieu, cot, bang danh muc hay 17 bang nghiep vu luong.

SELECT DATABASE() AS target_database;

SELECT INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'work_histories'
ORDER BY INDEX_NAME, SEQ_IN_INDEX;

SELECT
    COUNT(CASE WHEN COLUMN_NAME IN ('payroll_group_id', 'payroll_table_id')
        AND DATA_TYPE = 'int' AND COLUMN_TYPE LIKE '%unsigned' AND IS_NULLABLE = 'YES' THEN 1 END) = 2
    AND COUNT(CASE WHEN COLUMN_NAME IN ('date_effective', 'is_deleted') THEN 1 END) = 2
INTO @phase00_schema_ok
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'work_histories';

SELECT
    COUNT(CASE WHEN SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'payroll_group_id'
        AND SUB_PART IS NULL AND INDEX_TYPE = 'BTREE' THEN 1 END) = 0,
    COUNT(CASE WHEN SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'payroll_table_id'
        AND SUB_PART IS NULL AND INDEX_TYPE = 'BTREE' THEN 1 END) = 0,
    COUNT(CASE WHEN INDEX_NAME = 'idx_work_histories_payroll_group' THEN 1 END) > 0,
    COUNT(CASE WHEN INDEX_NAME = 'idx_work_histories_payroll_table' THEN 1 END) > 0
INTO @phase00_need_group, @phase00_need_table, @phase00_group_name_used, @phase00_table_name_used
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'work_histories';

SET @phase00_clauses = CONCAT_WS(', ',
    IF(@phase00_need_group,
        'ADD INDEX `idx_work_histories_payroll_group` (`payroll_group_id`, `date_effective`, `is_deleted`)', NULL),
    IF(@phase00_need_table,
        'ADD INDEX `idx_work_histories_payroll_table` (`payroll_table_id`, `date_effective`, `is_deleted`)', NULL)
);

SET @phase00_sql = CASE
    WHEN NOT @phase00_schema_ok THEN
        'SELECT ''CHECK SCHEMA: work_histories'' AS result'
    WHEN (@phase00_need_group AND @phase00_group_name_used)
        OR (@phase00_need_table AND @phase00_table_name_used) THEN
        'SELECT ''CHECK INDEX NAME: work_histories'' AS result'
    WHEN @phase00_clauses = '' THEN
        'SELECT ''NO CHANGE'' AS result'
    ELSE CONCAT('ALTER TABLE `work_histories` ', @phase00_clauses)
END;

SELECT @phase00_sql AS statement_to_run;
PREPARE phase00_history_indexes FROM @phase00_sql;
EXECUTE phase00_history_indexes;
DEALLOCATE PREPARE phase00_history_indexes;

SELECT INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'work_histories'
  AND SEQ_IN_INDEX = 1 AND SUB_PART IS NULL AND INDEX_TYPE = 'BTREE'
  AND COLUMN_NAME IN ('payroll_group_id', 'payroll_table_id')
ORDER BY COLUMN_NAME, INDEX_NAME;
