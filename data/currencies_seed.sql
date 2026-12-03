-- Review currencies_preflight.sql and reconcile historical IDs before applying this catalog seed.
-- These are new catalog rows. Legacy IDs are neither assigned a currency nor changed by this script.
SET @currency_catalog_lock_name = CONCAT('hrm_v2_currency_', LEFT(SHA2('hrm', 256), 32));
SET @currency_catalog_lock_acquired = GET_LOCK(@currency_catalog_lock_name, 5);

START TRANSACTION;

INSERT INTO hrm.currencies
    (id, code, currency_name, is_default, created, modified, is_deleted)
SELECT bounds.max_id + candidate.seq, candidate.code, candidate.currency_name, 0, NOW(), NOW(), 0
FROM (
    SELECT 1 AS seq, 'VND' AS code, 'Đồng Việt Nam' AS currency_name
    UNION ALL SELECT 2, 'USD', 'Đô la Mỹ'
    UNION ALL SELECT 3, 'EUR', 'Euro'
    UNION ALL SELECT 4, 'THB', 'Baht Thái Lan'
    UNION ALL SELECT 5, 'JPY', 'Yên Nhật'
    UNION ALL SELECT 6, 'KRW', 'Won Hàn Quốc'
    UNION ALL SELECT 7, 'CNY', 'Nhân dân tệ Trung Quốc'
    UNION ALL SELECT 8, 'SGD', 'Đô la Singapore'
    UNION ALL SELECT 9, 'AUD', 'Đô la Úc'
    UNION ALL SELECT 10, 'GBP', 'Bảng Anh'
) AS candidate
CROSS JOIN (
    SELECT GREATEST(
        (SELECT COALESCE(MAX(id), 0) FROM hrm.currencies),
        (SELECT GREATEST(
            COALESCE(MAX(salary_currency_id), 0),
            COALESCE(MAX(ins_sal_currency_id), 0),
            COALESCE(MAX(allowance_currency_id1), 0),
            COALESCE(MAX(allowance_currency_id2), 0),
            COALESCE(MAX(allowance_currency_id3), 0),
            COALESCE(MAX(allowance_currency_id4), 0),
            COALESCE(MAX(allowance_currency_id5), 0),
            COALESCE(MAX(allowance_currency_id6), 0),
            COALESCE(MAX(allowance_currency_id7), 0),
            COALESCE(MAX(allowance_currency_id8), 0),
            COALESCE(MAX(allowance_currency_id9), 0)
        ) FROM hrm.contracts),
        (SELECT GREATEST(
            COALESCE(MAX(salary_currency_id), 0),
            COALESCE(MAX(ins_sal_currency_id), 0),
            COALESCE(MAX(allowance_currency_id1), 0),
            COALESCE(MAX(allowance_currency_id2), 0),
            COALESCE(MAX(allowance_currency_id3), 0),
            COALESCE(MAX(allowance_currency_id4), 0),
            COALESCE(MAX(allowance_currency_id5), 0),
            COALESCE(MAX(allowance_currency_id6), 0),
            COALESCE(MAX(allowance_currency_id7), 0),
            COALESCE(MAX(allowance_currency_id8), 0),
            COALESCE(MAX(allowance_currency_id9), 0)
        ) FROM hrm.appendix_contracts),
        (SELECT COALESCE(MAX(currency_id), 0) FROM hrm.business_trip_costs),
        (SELECT COALESCE(MAX(currency_id), 0) FROM hrm.business_trip_employees),
        (SELECT COALESCE(MAX(currency_id), 0) FROM hrm.business_trips),
        (SELECT GREATEST(
            COALESCE(MAX(sal_current_currency_id), 0),
            COALESCE(MAX(sal_expect_currency_id), 0)
        ) FROM hrm.candidates)
    ) AS max_id
) AS bounds
WHERE @currency_catalog_lock_acquired = 1 AND bounds.max_id <= 4294967285
AND NOT EXISTS (SELECT 1 FROM hrm.currencies AS existing WHERE existing.code = candidate.code);

SELECT @currency_catalog_lock_acquired AS catalog_lock_acquired, ROW_COUNT() AS inserted_currency_count;
COMMIT;

SELECT RELEASE_LOCK(@currency_catalog_lock_name) AS catalog_lock_released;
