-- Kiểm tra chỉ đọc trước khi tạo schema và trước khi import DDL.
-- Trước CREATE: hàng hrm_v2_dev phải vắng. Sau CREATE: có đúng schema và không có đối tượng.
SELECT DATABASE() AS selected_schema, VERSION() AS server_version,
    @@session.sql_mode AS session_sql_mode, @@session.time_zone AS session_time_zone,
    @@port AS server_port, @@character_set_client AS client_character_set,
    @@collation_connection AS connection_collation, @@innodb_page_size AS innodb_page_size,
    @@session.innodb_strict_mode AS innodb_strict_mode,
    @@innodb_default_row_format AS innodb_default_row_format;

SELECT COLLATION_NAME, CHARACTER_SET_NAME
FROM information_schema.COLLATIONS
WHERE COLLATION_NAME = 'utf8mb4_unicode_ci' AND CHARACTER_SET_NAME = 'utf8mb4';

SELECT ENGINE, SUPPORT
FROM information_schema.ENGINES
WHERE ENGINE = 'InnoDB';

SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME = 'hrm_v2_dev';

SELECT 'tables_or_views' AS object_kind, COUNT(*) AS object_count
FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'hrm_v2_dev'
UNION ALL
SELECT 'routines', COUNT(*)
FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = 'hrm_v2_dev'
UNION ALL
SELECT 'events', COUNT(*)
FROM information_schema.EVENTS WHERE EVENT_SCHEMA = 'hrm_v2_dev'
UNION ALL
SELECT 'triggers', COUNT(*)
FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = 'hrm_v2_dev';
