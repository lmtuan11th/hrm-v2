-- Phase 16.4, reference schema data/reference/hrm.sql. Counts or metadata only.
-- NEEDS_CONTROLLED_EXECUTION. Review each statement on an approved read-only target.
-- Confirm alias, host, DATABASE(), driver/version, grants and expected columns first.
-- Select statements individually. For large tables, use an approved snapshot and narrow slices.
-- No statement in this directory has been executed on the shared runtime database.

-- DI-A01 | Masked engine and connection metadata
-- Expected: Target and connection properties match the approved endpoint
-- Source: Phase 16.4 configuration probe
-- Preconditions: Confirm expected endpoint out-of-band. Record results internally.
-- Cost: Constant expressions only.
-- Interpret: Compare version, schema, charset, collation, sql_mode and timezone before reading any business table.
SELECT
    VERSION() AS engine_version,
    DATABASE() AS active_schema,
    @@session.sql_mode AS session_sql_mode,
    @@session.time_zone AS session_timezone,
    @@character_set_connection AS connection_charset,
    @@collation_connection AS connection_collation;

-- DI-A02 | Schema and table inventory
-- Expected: Compare with 79 reference tables and the separate currencies definition
-- Source: database-schema-compatibility-matrix.md
-- Preconditions: Explicit named database approved.
-- Cost: Information schema metadata scoped to current database.
-- Interpret: Include extra/missing tables in comparison and establish which ones have a V2 consumer.
SELECT
    table_name, table_type, engine, table_collation
FROM information_schema.tables
WHERE table_schema = DATABASE()
ORDER BY table_name;

-- DI-A03 | Column metadata
-- Expected: No unexplained drift for fields used by V2
-- Source: database-field-mapping-matrix.md
-- Preconditions: Schema target verified.
-- Cost: Scoped metadata query.
-- Interpret: Distinguish declared defaults, nullable types, numeric scale, temporal precision and column collation.
SELECT
    table_name, column_name, ordinal_position, column_type, is_nullable,
    column_default, extra, character_maximum_length, numeric_precision,
    numeric_scale, datetime_precision, character_set_name, collation_name
FROM information_schema.columns
WHERE table_schema = DATABASE()
ORDER BY table_name, ordinal_position;

-- DI-A04 | Indexes and physical referential constraints
-- Expected: Compare PK/order/non-unique and named keys against snapshot
-- Source: database-table-inventory.md
-- Preconditions: Confirm metadata visibility.
-- Cost: Scoped metadata lookups.
-- Interpret: A missing unique or FK in metadata needs confirmation of grants and deployment history.
SELECT
    table_name, index_name, seq_in_index, column_name, non_unique, sub_part, collation, index_type
FROM information_schema.statistics
WHERE table_schema = DATABASE()
ORDER BY table_name, index_name, seq_in_index;

-- DI-A04-FK | Foreign key definitions and constraints
-- Expected: Compare four snapshot FKs and referential actions
-- Source: database-table-inventory.md
-- Preconditions: Verify constraint metadata visibility
-- Cost: Scoped information_schema join only
-- Interpret: Missing constraint may indicate metadata visibility or schema drift
SELECT
    k.table_name, k.constraint_name, k.column_name, k.ordinal_position,
    k.referenced_table_name, k.referenced_column_name, r.update_rule, r.delete_rule
FROM information_schema.key_column_usage AS k
JOIN information_schema.referential_constraints AS r
    ON r.constraint_schema = k.constraint_schema AND r.constraint_name = k.constraint_name
    AND r.table_name = k.table_name
WHERE k.table_schema = DATABASE() AND k.referenced_table_name IS NOT NULL
ORDER BY k.table_name, k.constraint_name, k.ordinal_position;

-- DI-A05 | Database default charset and collation
-- Expected: Charset and collation verified separately at DB, table and column
-- Source: Checkpoint 16.4.E
-- Preconditions: Current database selected and visible.
-- Cost: Scoped metadata lookup.
-- Interpret: Different collation can change comparison, grouping and unique matching.
SELECT default_character_set_name, default_collation_name
FROM information_schema.schemata
WHERE schema_name = DATABASE();
